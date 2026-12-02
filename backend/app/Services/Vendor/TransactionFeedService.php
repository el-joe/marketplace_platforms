<?php

namespace App\Services\Vendor;

use App\Enums\MarketerType;
use App\Models\CampaignProposalFee;
use App\Models\MarketerCampaign;
use App\Models\MarketerCampaignConversion;
use App\Models\MarketerCampaignInvitation;
use App\Models\MarketerCampaignSample;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\PayoutItem;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TransactionFeedService
{
    private const EARNED_STATUSES = ['delivered', 'completed'];

    private const CACHE_TTL = 300; // 5 minutes

    public function getFeed(
        Vendor $vendor,
        ?string $type,
        ?string $dateFrom,
        ?string $dateTo,
        int $page,
        int $perPage
    ): array {
        $cacheKey = "txn_feed_{$vendor->id}_".md5("{$type}|{$dateFrom}|{$dateTo}");

        $allItems = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vendor, $type, $dateFrom, $dateTo) {
            $items = collect();

            if (! $type || $type === 'sale') {
                $items = $items->merge($this->fetchSales($vendor, $dateFrom, $dateTo));
            }
            if (! $type || $type === 'refund') {
                $items = $items->merge($this->fetchRefunds($vendor, $dateFrom, $dateTo));
            }
            if (! $type || $type === 'payout') {
                $items = $items->merge($this->fetchPayouts($vendor, $dateFrom, $dateTo));
            }

            if (! $type || $type === 'promotion_sample') {
                $items = $items->merge($this->fetchPromotionSamples($vendor, $dateFrom, $dateTo));
            }

            if (! $type || $type === 'campaign_fee') {
                $items = $items->merge($this->fetchCampaignFees($vendor, $dateFrom, $dateTo));
            }

            if (! $type || $type === 'campaign_budget_commission') {
                $items = $items->merge($this->fetchCampaignBudgetCommissions($vendor, $dateFrom, $dateTo));
            }

            return $items->sortByDesc('date')->values()->all();
        });

        $collection = collect($allItems);
        $total = $collection->count();

        return [
            'items' => $collection->forPage($page, $perPage)->values()->all(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $total > 0 ? (int) ceil($total / $perPage) : 1,
            ],
            'summary' => $this->computeSummary($collection),
        ];
    }

    private function fetchSales(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        $subOrders = SubOrder::where('vendor_id', $vendor->id)
            ->whereIn('status', self::EARNED_STATUSES)
            ->when($dateFrom, fn ($q) => $q->where('delivered_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('delivered_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->get(['id', 'sub_order_number', 'subtotal', 'platform_commission', 'platform_promotion_fee', 'vendor_payout', 'delivered_at']);

        // Resolve which payout (if any) has settled each sub_order
        $payoutItems = PayoutItem::whereIn('sub_order_id', $subOrders->pluck('id'))
            ->with('payout:id,payout_number,status')
            ->get()
            ->keyBy('sub_order_id');

        // M2-15: campaign lines are labelled with the campaign name and the discount given.
        $campaignLabels = $this->campaignLabels($subOrders->pluck('id')->all());

        return $subOrders->map(function ($so) use ($payoutItems, $campaignLabels) {
            $pi = $payoutItems->get($so->id);
            $payoutStatus = $pi
                ? $pi->payout->payout_number.' ('.$pi->payout->status?->value.')'
                : 'unsettled';

            // M2-20: a sale Nawy brought through its promotion link carries the promotion fee (already out of vendor_payout).
            $promotionFee = Money::number($so->platform_promotion_fee ?? 0);

            return [
                'type' => 'sale',
                'date' => $so->delivered_at?->toISOString(),
                'reference' => $so->sub_order_number,
                'description' => "Order {$so->sub_order_number} commission"
                    .($promotionFee > 0 ? ' + رسوم ترويج ناوي / Nawy promotion fee '.Money::format($promotionFee) : '')
                    .($campaignLabels[$so->id] ?? ''),
                'gross' => $so->subtotal,
                'commission' => $so->platform_commission,
                'fee' => $promotionFee,
                'net' => $so->vendor_payout,
                'payout_status' => $payoutStatus,
            ];
        });
    }

    /**
     * " · Campaign discount — {name} −X · Quantity offer discount −Y" per sub-order with campaign lines (M2-15).
     *
     * @param  list<string>  $subOrderIds
     * @return array<string, string>
     */
    private function campaignLabels(array $subOrderIds): array
    {
        if ($subOrderIds === []) {
            return [];
        }

        return OrderItem::query()
            ->whereIn('sub_order_id', $subOrderIds)
            ->whereNotNull('flash_sale_id')
            ->with('flashSale:id,name_en,name_ar')
            ->get(['sub_order_id', 'flash_sale_id', 'campaign_discount_amount', 'quantity_offer_discount_amount'])
            ->groupBy('sub_order_id')
            ->map(function ($items) {
                return $items->groupBy('flash_sale_id')->map(function ($lines) {
                    $campaign = $lines->first()->flashSale;
                    $name = trim(($campaign?->name_ar ?? '').' / '.($campaign?->name_en ?? ''), ' /');
                    $text = ' · خصم الحملة / Campaign discount — '.$name;
                    $discount = (float) $lines->sum('campaign_discount_amount');
                    $offer = (float) $lines->sum('quantity_offer_discount_amount');
                    if ($discount > 0) {
                        $text .= ' −'.Money::format($discount);
                    }
                    if ($offer > 0) {
                        $text .= ' · خصم عرض الكمية / Quantity offer discount −'.Money::format($offer);
                    }

                    return $text;
                })->implode('');
            })
            ->all();
    }

    /**
     * Statement lines for promotion samples taken from stock: price 0, only the
     * admin sale commission (snapshotted at dispatch) is charged, once.
     */
    private function fetchPromotionSamples(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        $samples = MarketerCampaignSample::whereNotNull('stock_deducted_at')
            ->where('status', '!=', 'cancelled')
            ->whereHas('campaign', fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when($dateFrom, fn ($q) => $q->where('stock_deducted_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('stock_deducted_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->with(['campaign.vendorListing.productVariant.product', 'payoutItems.payout:id,payout_number,status'])
            ->get();

        return $samples->map(function ($s) {
            $product = $s->campaign?->vendorListing?->productVariant?->product;
            $payout = $s->payoutItems->first()?->payout;
            $commission = Money::number($s->commission_amount);

            return [
                'type' => 'promotion_sample',
                'date' => $s->stock_deducted_at?->toISOString(),
                'reference' => $s->campaign?->title,
                'description' => 'عينة ترويج مع المسوقين / Promotion sample — '.($product?->name_en ?? $product?->name_ar ?? '—').' × '.$s->quantity,
                'gross' => 0,
                'commission' => $commission,
                'net' => -$commission,
                'payout_status' => $payout ? $payout->payout_number.' ('.$payout->status?->value.')' : 'unsettled',
            ];
        });
    }

    /**
     * Campaign fee lines (fixed + variable fee of a campaign): charged once when the campaign goes live, from the
     * wallet or as a line of the next weekly statement (payout_items.campaign_id).
     */
    private function fetchCampaignFees(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        $dateColumn = DB::raw('COALESCE(campaign_fee_paid_at, updated_at)');

        $campaigns = MarketerCampaign::where('vendor_id', $vendor->id)
            ->whereIn('campaign_fee_status', ['pending', 'paid'])
            ->where('marketing_fee_total', '>', 0)
            ->when($dateFrom, fn ($q) => $q->where($dateColumn, '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where($dateColumn, '<=', Carbon::parse($dateTo)->endOfDay()))
            ->with('payoutItems.payout:id,payout_number,status')
            ->get();

        return $campaigns->map(function (MarketerCampaign $c) {
            $payout = $c->payoutItems->first()?->payout;
            $fee = Money::number($c->marketing_fee_total);

            return [
                'type' => 'campaign_fee',
                'date' => ($c->campaign_fee_paid_at ?? $c->updated_at)?->toISOString(),
                'reference' => $c->title,
                'description' => 'رسوم الحملة / Campaign fee (fixed '.Money::format($c->marketing_fee_fixed).' + variable '.Money::format($c->marketing_fee_variable).')',
                'gross' => 0,
                'commission' => 0,
                'fee' => $fee,
                'net' => -$fee,
                'payout_status' => $payout
                    ? $payout->payout_number.' ('.$payout->status?->value.')'
                    : ($c->campaign_fee_status === 'paid' ? 'wallet' : 'unsettled'),
            ];
        })->concat(
            // M2-18: fees of accepted vendor campaign proposals (fixed fee and % of campaign sales).
            CampaignProposalFee::where('vendor_id', $vendor->id)
                ->whereIn('status', ['pending', 'paid'])
                ->when($dateFrom, fn ($q) => $q->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay()))
                ->with('proposal:id,title')
                ->get()
                ->map(fn ($f) => [
                    'type' => 'campaign_fee',
                    'date' => ($f->settled_at ?? $f->created_at)?->toISOString(),
                    'reference' => $f->proposal?->title,
                    'description' => 'رسوم مقترح حملة / Campaign proposal fee — '.($f->kind === 'fixed' ? 'fixed' : '% of '.Money::format($f->base_amount)),
                    'gross' => 0,
                    'commission' => 0,
                    'fee' => Money::number($f->amount),
                    'net' => -Money::number($f->amount),
                    'payout_status' => $f->status === 'paid' ? ($f->settlement === 'wallet' ? 'wallet' : 'payout #'.$f->payout_id) : 'unsettled',
                ])
        );
    }

    /**
     * Commissions paid out of a campaign's Max Commission Budget: one line per approved affiliate / broker conversion
     * and one per influencer fixed amount paid at campaign completion. The seller pays the gross commission; the
     * platform commission fee is taken from the marketer's side and never charged to the seller.
     */
    private function fetchCampaignBudgetCommissions(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        $conversions = MarketerCampaignConversion::where('status', 'approved')
            ->whereHas('campaign', fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when($dateFrom, fn ($q) => $q->where('approved_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('approved_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->with(['campaign:id,title', 'payoutItems.payout:id,payout_number,status'])
            ->get();

        $rows = $conversions->map(function (MarketerCampaignConversion $c) {
            $payout = $c->payoutItems->first()?->payout;
            $gross = Money::number($c->gross_commission_amount ?? $c->commission_amount);

            return [
                'type' => 'campaign_budget_commission',
                'date' => $c->approved_at?->toISOString(),
                'reference' => $c->campaign?->title,
                'description' => 'عمولة مسوق / Marketer commission — '.($c->marketer_type ? (MarketerType::tryFrom($c->marketer_type)?->label() ?? $c->marketer_type) : ''),
                'gross' => 0,
                'commission' => $gross,
                'net' => -$gross,
                'payout_status' => $payout ? $payout->payout_number.' ('.$payout->status?->value.')' : 'unsettled',
            ];
        });

        $fixed = MarketerCampaignInvitation::where('influencer_fixed_status', MarketerCampaignInvitation::FIXED_PAID)
            ->whereHas('campaign', fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when($dateFrom, fn ($q) => $q->where('influencer_fixed_paid_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('influencer_fixed_paid_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->with(['campaign:id,title', 'marketer:id,name', 'payoutItems.payout:id,payout_number,status'])
            ->get()
            ->map(function (MarketerCampaignInvitation $i) {
                $payout = $i->payoutItems->first()?->payout;
                $gross = Money::number($i->influencer_fixed_amount);

                return [
                    'type' => 'campaign_budget_commission',
                    'date' => $i->influencer_fixed_paid_at?->toISOString(),
                    'reference' => $i->campaign?->title,
                    'description' => 'مبلغ ثابت لمؤثر / Influencer fixed amount — '.($i->marketer?->name ?? '—'),
                    'gross' => 0,
                    'commission' => $gross,
                    'net' => -$gross,
                    'payout_status' => $payout ? $payout->payout_number.' ('.$payout->status?->value.')' : 'unsettled',
                ];
            });

        return $rows->merge($fixed);
    }

    private function fetchRefunds(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        // Scope to this vendor's sub_orders only — never accept vendor_id from refunds table
        // directly since refunds only carry sub_order_id (no vendor_id column).
        $vendorSubOrderIds = SubOrder::where('vendor_id', $vendor->id)->pluck('id');

        $refunds = Refund::whereIn('sub_order_id', $vendorSubOrderIds)
            ->where('vendor_charged_back', true)
            ->where('status', 'completed')
            ->when($dateFrom, fn ($q) => $q->where('updated_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('updated_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->with('subOrder:id,sub_order_number')
            ->get(['id', 'sub_order_id', 'amount', 'reason', 'updated_at']);

        return $refunds->map(fn ($r) => [
            'type' => 'refund',
            'date' => $r->updated_at?->toISOString(),
            'reference' => $r->subOrder?->sub_order_number,
            'description' => 'Refund — '.str_replace('_', ' ', $r->reason?->value ?? ''),
            'amount' => Money::number(-(float) $r->amount),
        ]);
    }

    private function fetchPayouts(Vendor $vendor, ?string $dateFrom, ?string $dateTo): Collection
    {
        $payouts = Payout::where('vendor_id', $vendor->id)
            ->when($dateFrom, fn ($q) => $q->where('processed_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo, fn ($q) => $q->where('processed_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->get(['id', 'payout_number', 'period_start', 'period_end', 'net_amount', 'currency', 'receipt_url', 'processed_at']);

        return $payouts->map(fn ($p) => [
            'type' => 'payout',
            'date' => $p->processed_at?->toISOString(),
            'reference' => $p->payout_number,
            'description' => 'Payout — '.$p->period_start->toDateString().' to '.$p->period_end->toDateString(),
            'amount' => Money::number($p->net_amount),
            'currency' => $p->currency,
            'receipt_url' => $p->receipt_url,
        ]);
    }

    private function computeSummary(Collection $items): array
    {
        return [
            'total_sales' => Money::number(round((float) $items->where('type', 'sale')->sum('net'), 2)),
            'total_refunds' => Money::number(round((float) $items->where('type', 'refund')->sum('amount'), 2)),
            'total_paid_out' => Money::number(round((float) $items->where('type', 'payout')->sum('amount'), 2)),
        ];
    }
}
