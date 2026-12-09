<?php

namespace App\Jobs;

use App\Enums\FbnStorageFeeStatus;
use App\Enums\VendorGlobalStatus;
use App\Enums\VendorSubscriptionInvoiceStatus;
use App\Models\Admin;
use App\Models\AiVendorCharge;
use App\Models\CampaignProposalFee;
use App\Models\FbnDailyOverageFee;
use App\Models\FbnInboundFee;
use App\Models\FbnRemovalRequest;
use App\Models\FbnStorageFee;
use App\Models\MarketerCampaign;
use App\Models\PackagingSupplyRequest;
use App\Models\PaidAdCharge;
use App\Models\Payout;
use App\Models\PayoutItem;
use App\Models\StoreSale;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Models\VendorBankAccount;
use App\Models\VendorSubscriptionInvoice;
use App\Notifications\Admin\PayoutBatchReadyForApproval;
use App\Services\Marketer\CampaignFeeService;
use App\Services\PayoutCalculationService;
use App\Services\Promotions\CampaignProposalFeeService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class GenerateVendorPayoutsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param  Carbon  $periodStart  Start of the payout period (inclusive)
     * @param  Carbon  $periodEnd  End of the payout period (inclusive)
     * @param  string|null  $scheduleFilter  When set (enhancement.md P-11 task 3), only
     *                                       run for vendors whose `payout_schedule` matches this value ('weekly',
     *                                       'biweekly', 'monthly'), so routes/console.php can dispatch one run per
     *                                       cadence with the right period for that cadence. Null (default) processes
     *                                       every active vendor regardless of schedule, preserving prior behaviour
     *                                       for manual/on-demand runs.
     */
    public function __construct(
        private readonly Carbon $periodStart,
        private readonly Carbon $periodEnd,
        private readonly ?string $scheduleFilter = null
    ) {}

    public function handle(PayoutCalculationService $calculationService): void
    {
        $generated = 0;

        Vendor::where('global_status', VendorGlobalStatus::Active)
            ->when($this->scheduleFilter !== null, fn ($q) => $q->where('payout_schedule', $this->scheduleFilter))
            ->whereHas('bankAccounts', fn ($q) => $q->where('is_primary', true)
                ->where('verification_status', 'verified'))
            ->chunkById(50, function ($vendors) use ($calculationService, &$generated) {
                foreach ($vendors as $vendor) {
                    // Skip if a payout already exists for this vendor/period
                    $exists = Payout::where('vendor_id', $vendor->id)
                        ->where('period_start', $this->periodStart->toDateString())
                        ->where('period_end', $this->periodEnd->toDateString())
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $primaryAccount = VendorBankAccount::where('vendor_id', $vendor->id)
                        ->where('is_primary', true)
                        ->where('verification_status', 'verified')
                        ->first();

                    if (! $primaryAccount) {
                        continue;
                    }

                    // Returns one entry per currency found in payable sub-orders.
                    $calcByCurrency = $calculationService->calculateForVendor(
                        $vendor,
                        $this->periodStart,
                        $this->periodEnd
                    );

                    foreach ($calcByCurrency as $currency => $calc) {
                        if ($calc['net_amount'] <= 0) {
                            continue;
                        }

                        // Skip if a payout for this vendor/period/currency already exists.
                        $exists = Payout::where('vendor_id', $vendor->id)
                            ->where('period_start', $this->periodStart->toDateString())
                            ->where('period_end', $this->periodEnd->toDateString())
                            ->where('currency', $currency)
                            ->exists();

                        if ($exists) {
                            continue;
                        }

                        DB::transaction(function () use ($calc, $currency, $vendor, $primaryAccount) {
                            // Campaign fees: lock each campaign and re-check the fee is still `pending` (the wallet
                            // charge may have paid it since the calculation). One that is not pending is not charged here.
                            $campaignFeeLines = [];
                            foreach ($calc['campaign_fee_items'] ?? [] as $entry) {
                                $locked = MarketerCampaign::whereKey($entry['item']->id)->lockForUpdate()->first();
                                if ($locked
                                    && $locked->campaign_fee_status === CampaignFeeService::STATUS_PENDING
                                    && ! $locked->payoutItems()->exists()) {
                                    $campaignFeeLines[] = ['campaign' => $locked, 'fee' => round((float) $locked->marketing_fee_total, 2)];
                                }
                            }

                            // Budget commissions: same lock + re-check, so a row already on a statement is never charged twice.
                            $commissionLines = [];
                            foreach ($calc['budget_commission_items'] ?? [] as $entry) {
                                $model = $entry['item']::query()->whereKey($entry['item']->id)->lockForUpdate()->first();
                                if ($model && ! $model->payoutItems()->exists()) {
                                    $commissionLines[] = ['type' => $entry['type'], 'model' => $model, 'amount' => $entry['amount']];
                                }
                            }

                            // M2-18: vendor campaign-proposal fees — same lock + re-check (still pending, not on a statement).
                            $proposalFeeLines = CampaignProposalFee::whereIn('id', $calc['proposal_fee_ids'] ?? [])
                                ->where('status', 'pending')->whereNull('payout_id')->lockForUpdate()->get();

                            $skipped = round(
                                (float) $calc['campaign_fees'] - array_sum(array_column($campaignFeeLines, 'fee'))
                                - (float) $proposalFeeLines->sum('amount')
                                + (float) $calc['budget_commissions'] - array_sum(array_column($commissionLines, 'amount')),
                                2
                            );
                            if (abs($skipped) > 0) {
                                $calc['net_amount'] = round($calc['net_amount'] + $skipped, 2);
                                $calc['other_adjustments'] = round($calc['other_adjustments'] + $skipped, 2);
                            }

                            $payout = Payout::create([
                                'payout_number' => $this->generatePayoutNumber(),
                                'vendor_id' => $vendor->id,
                                'period_start' => $calc['period_start'],
                                'period_end' => $calc['period_end'],
                                'gross_sales' => $calc['gross_sales'],
                                'commission' => $calc['commission'],
                                'gateway_fee_deducted' => $calc['gateway_fee_deducted'],
                                'refunds_deducted' => $calc['refunds_deducted'],
                                'chargebacks_deducted' => $calc['chargebacks_deducted'],
                                'storage_fees' => $calc['storage_fees'],
                                'inbound_fees' => $calc['inbound_fees'] ?? 0,
                                'ad_fees' => $calc['ad_fees'],
                                'other_adjustments' => $calc['other_adjustments'],
                                'net_amount' => $calc['net_amount'],
                                'currency' => $currency, // sales currency — see PayoutCalculationService note on FX
                                'status' => 'pending',
                                'bank_account_id' => $primaryAccount->id,
                                'payout_method' => 'bank_transfer',
                            ]);

                            // enhancement.md P-11: one payout_items row per sub-order
                            // paid, so the NEXT payout run's whereDoesntHave('payoutItems')
                            // guard in PayoutCalculationService can exclude it — this is
                            // the double-pay fix.
                            $subOrders = SubOrder::whereIn('id', $calc['sub_order_ids'] ?? [])->get();
                            foreach ($subOrders as $subOrder) {
                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => 'sub_order',
                                    'sub_order_id' => $subOrder->id,
                                    'gross' => round((float) $subOrder->subtotal, 2),
                                    'commission' => round((float) $subOrder->platform_commission, 2),
                                    'net' => round((float) $subOrder->vendor_payout, 2),
                                ]);
                            }

                            if (! empty($calc['storage_fee_ids'])) {
                                FbnStorageFee::whereIn('id', $calc['storage_fee_ids'])
                                    ->update(['status' => FbnStorageFeeStatus::Invoiced, 'payout_id' => $payout->id, 'invoiced_at' => now()]);
                            }
                            // M1-04: FBN inbound processing fees (and credits) settle on this statement.
                            if (! empty($calc['inbound_fee_ids'])) {
                                FbnInboundFee::whereIn('id', $calc['inbound_fee_ids'])
                                    ->where('status', FbnInboundFee::STATUS_PENDING)
                                    ->update(['status' => FbnInboundFee::STATUS_INVOICED, 'payout_id' => $payout->id, 'invoiced_at' => now()]);
                            }
                            // Item 20: AI usage fees settle on this statement.
                            if (! empty($calc['ai_charge_ids'])) {
                                AiVendorCharge::whereIn('id', $calc['ai_charge_ids'])
                                    ->where('status', AiVendorCharge::STATUS_PENDING)
                                    ->update(['status' => AiVendorCharge::STATUS_INVOICED, 'payout_id' => $payout->id, 'invoiced_at' => now()]);
                            }
                            if (! empty($calc['loyalty_sale_ids'])) {
                                StoreSale::whereIn('id', $calc['loyalty_sale_ids'])->whereNull('vendor_payout_id')->update(['vendor_payout_id' => $payout->id]);
                            }
                            if (! empty($calc['overage_fee_ids'])) {
                                FbnDailyOverageFee::whereIn('id', $calc['overage_fee_ids'])
                                    ->update(['status' => FbnStorageFeeStatus::Invoiced]);
                            }
                            if (! empty($calc['removal_request_ids'])) {
                                FbnRemovalRequest::whereIn('id', $calc['removal_request_ids'])
                                    ->where('fee_status', FbnRemovalRequest::FEE_PENDING)
                                    ->update(['fee_status' => FbnRemovalRequest::FEE_DEDUCTED, 'payout_id' => $payout->id, 'fee_deducted_at' => now()]);
                            }
                            if (! empty($calc['packaging_request_ids'])) {
                                PackagingSupplyRequest::whereIn('id', $calc['packaging_request_ids'])
                                    ->update(['fee_deducted_at' => now()]);
                            }
                            if (! empty($calc['subscription_invoice_ids'])) {
                                VendorSubscriptionInvoice::whereIn('id', $calc['subscription_invoice_ids'])
                                    ->update(['status' => VendorSubscriptionInvoiceStatus::Paid, 'paid_at' => now()]);
                            }

                            foreach ($calc['promotion_fee_requests'] ?? [] as $request) {
                                $listing = $request->vendorListing ?? $request->adminListing;
                                $product = $listing?->productVariant?->product;
                                $productName = $product?->name_en ?? $product?->name_ar ?? '—';
                                $slots = $request->items->count();
                                $feePerSlot = $request->items->first()?->slot_promotion_fee ?? 0;

                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => 'promotion_fee',
                                    'promotion_request_id' => $request->id,
                                    'gross' => 0,
                                    'commission' => 0,
                                    'net' => -$request->total_promotion_fee,
                                    'description' => "Influencer Promotion Fee — {$productName} — {$slots} slots × {$feePerSlot}",
                                ]);

                                $request->update([
                                    'fee_deducted' => true,
                                    'fee_deducted_at' => now(),
                                ]);
                            }

                            // Promotion samples: price 0 for the seller, only the admin
                            // sale commission is deducted. campaign_sample_id is unique, so
                            // a sample can never appear on two statements.
                            foreach ($calc['sample_items'] ?? [] as $entry) {
                                $sample = $entry['item'];
                                $product = $sample->campaign?->vendorListing?->productVariant?->product;
                                $productName = $product?->name_en ?? $product?->name_ar ?? '—';

                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => 'promotion_sample',
                                    'campaign_sample_id' => $sample->id,
                                    'gross' => 0,
                                    'commission' => $entry['commission_amount'],
                                    'net' => -$entry['commission_amount'],
                                    'description' => "عينة ترويج مع المسوقين — Promotion sample — {$productName} × {$sample->quantity}",
                                ]);
                            }

                            // Campaign fee: one line per campaign, then the campaign is marked paid in the same transaction.
                            foreach ($campaignFeeLines as $line) {
                                $campaign = $line['campaign'];
                                $title = $campaign->title ?: $campaign->getPromotedTitle();

                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => PayoutItem::TYPE_CAMPAIGN_FEE,
                                    'campaign_id' => $campaign->id,
                                    'gross' => 0,
                                    'commission' => 0,
                                    'marketing_fee_amount' => $line['fee'],
                                    'net' => -$line['fee'],
                                    'description' => "رسوم الحملة — Campaign fee — {$title}",
                                ]);

                                app(CampaignFeeService::class)->markPaidViaStatement($campaign);
                            }

                            // M2-18: campaign-proposal fees, one line each, marked paid (with ledger) in the same transaction.
                            foreach ($proposalFeeLines as $proposalFee) {
                                $proposalTitle = $proposalFee->proposal?->title ?? '';
                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => PayoutItem::TYPE_CAMPAIGN_FEE,
                                    'gross' => 0,
                                    'commission' => 0,
                                    'marketing_fee_amount' => (float) $proposalFee->amount,
                                    'net' => -(float) $proposalFee->amount,
                                    'description' => mb_substr("رسوم مقترح حملة — Campaign proposal fee — {$proposalTitle}", 0, 255),
                                ]);
                                app(CampaignProposalFeeService::class)->markPaidViaStatement($proposalFee, $payout->id);
                            }

                            // Commissions the campaign budget paid: one line per released conversion / paid influencer.
                            foreach ($commissionLines as $line) {
                                $model = $line['model'];
                                $isInfluencer = $line['type'] === 'influencer_fixed';
                                $title = $model->campaign?->title ?: $model->campaign?->getPromotedTitle();
                                $label = $isInfluencer
                                    ? 'مبلغ ثابت لمؤثر — Influencer fixed amount — '.($model->marketer?->name ?? '—')
                                    : 'عمولة مسوق — Marketer commission';

                                PayoutItem::create([
                                    'payout_id' => $payout->id,
                                    'item_type' => PayoutItem::TYPE_CAMPAIGN_BUDGET_COMMISSION,
                                    ($isInfluencer ? 'invitation_id' : 'marketer_conversion_id') => $model->id,
                                    'gross' => 0,
                                    'commission' => $line['amount'],
                                    'net' => -$line['amount'],
                                    'description' => "{$label} — {$title}",
                                ]);
                            }

                            if (! empty($calc['ad_charge_ids'])) {
                                PaidAdCharge::whereIn('id', $calc['ad_charge_ids'])->update([
                                    'payout_id' => $payout->id,
                                    'settled_at' => now(),
                                ]);
                            }
                        });

                        $generated++;
                    }
                }
            });

        Log::info("GenerateVendorPayoutsJob: generated {$generated} payout(s) for period {$this->periodStart->toDateString()} → {$this->periodEnd->toDateString()}.");

        if ($generated > 0) {
            Notification::send(
                Admin::permission('payouts.approve')->get(),
                new PayoutBatchReadyForApproval(
                    batchType: 'vendor',
                    payoutCount: $generated,
                    periodStart: $this->periodStart->toDateString(),
                    periodEnd: $this->periodEnd->toDateString(),
                ),
            );
        }
    }

    private function generatePayoutNumber(): string
    {
        $sequence = str_pad((string) (Payout::count() + 1), 5, '0', STR_PAD_LEFT);

        return 'PO-'.now()->format('Y').'-'.$sequence;
    }
}
