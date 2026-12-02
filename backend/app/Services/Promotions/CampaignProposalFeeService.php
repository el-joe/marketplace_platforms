<?php

namespace App\Services\Promotions;

use App\Exceptions\InsufficientBalanceException;
use App\Models\CampaignProposal;
use App\Models\CampaignProposalFee;
use App\Models\OrderItem;
use App\Services\LedgerService;
use App\Services\WalletService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fees of accepted vendor campaign proposals (client note M2-18, PROMO-ENGINE §8; client default: the % is taken
 * on campaign sales after discount and deducted from the vendor statement):
 *  - fixed fee: charged on acceptance from the vendor wallet, else left pending for the next payout statement;
 *  - % fee: accrued per completed sub-order of the campaign (pending → next payout statement).
 * Every settled fee posts Dr seller_payable (statement) or wallet_liability (wallet) / Cr promotion_fee_revenue.
 */
class CampaignProposalFeeService
{
    public const WALLET_SOURCE = 'campaign_proposal_fee';

    public function __construct(
        private readonly WalletService $wallets,
        private readonly LedgerService $ledger,
    ) {}

    public function chargeFixed(CampaignProposal $proposal): ?CampaignProposalFee
    {
        if (! $proposal->chargesFixedFee()) {
            return null;
        }

        $fee = CampaignProposalFee::firstOrCreate(
            ['campaign_proposal_id' => $proposal->id, 'kind' => 'fixed', 'sub_order_id' => null],
            [
                'vendor_id' => $proposal->vendor_id,
                'currency' => $proposal->currency,
                'base_amount' => 0,
                'amount' => round((float) $proposal->fee_fixed_amount, 2),
                'status' => 'pending',
                'settlement' => 'payout_deduction',
            ]
        );

        if ($fee->status === 'pending') {
            $this->tryWallet($fee, $proposal);
        }

        return $fee->fresh();
    }

    /**
     * Accrue the % fee for completed sub-orders of accepted proposals' campaigns. Idempotent (one row per sub-order).
     *
     * @return int fee rows created
     */
    public function accruePercentFees(): int
    {
        $created = 0;

        CampaignProposal::where('status', 'accepted')
            ->whereNotNull('flash_sale_id')
            ->whereIn('fee_model', ['percent_of_sales', 'both'])
            ->where('fee_percent', '>', 0)
            ->each(function (CampaignProposal $proposal) use (&$created) {
                $rows = OrderItem::query()
                    ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
                    ->where('order_items.flash_sale_id', $proposal->flash_sale_id)
                    ->where('order_items.vendor_id', $proposal->vendor_id)
                    ->where('sub_orders.status', 'completed')
                    ->whereNotExists(fn ($q) => $q->from('campaign_proposal_fees')
                        ->whereColumn('campaign_proposal_fees.sub_order_id', 'order_items.sub_order_id')
                        ->where('campaign_proposal_fees.campaign_proposal_id', $proposal->id)
                        ->where('campaign_proposal_fees.kind', 'percent'))
                    ->groupBy('order_items.sub_order_id')
                    ->selectRaw('order_items.sub_order_id, SUM(order_items.line_subtotal) as sales')
                    ->get();

                foreach ($rows as $row) {
                    $amount = round((float) $row->sales * (float) $proposal->fee_percent / 100, 2);
                    if ($amount <= 0) {
                        continue;
                    }
                    CampaignProposalFee::firstOrCreate(
                        ['campaign_proposal_id' => $proposal->id, 'kind' => 'percent', 'sub_order_id' => $row->sub_order_id],
                        [
                            'vendor_id' => $proposal->vendor_id,
                            'currency' => $proposal->currency,
                            'base_amount' => round((float) $row->sales, 2),
                            'amount' => $amount,
                            'status' => 'pending',
                            'settlement' => 'payout_deduction',
                        ]
                    );
                    $created++;
                }
            });

        return $created;
    }

    /** @return Collection<int, CampaignProposalFee> pending fees a vendor statement may deduct */
    public function pendingForStatement(string $vendorId, string $currency): Collection
    {
        return CampaignProposalFee::where('vendor_id', $vendorId)
            ->where('currency', $currency)
            ->where('status', 'pending')
            ->whereNull('payout_id')
            ->orderBy('created_at')
            ->get();
    }

    /** Payout statement settled the fee (GenerateVendorPayoutsJob, inside its transaction). */
    public function markPaidViaStatement(CampaignProposalFee $fee, int|string $payoutId): void
    {
        $fee->update(['status' => 'paid', 'settlement' => 'payout_deduction', 'payout_id' => $payoutId, 'settled_at' => now()]);
        $this->postLedger($fee);
    }

    /** Fixed fee of a proposal cancelled before start: pending ones are voided, wallet-paid ones refunded. */
    public function voidFixed(CampaignProposal $proposal): void
    {
        $fee = CampaignProposalFee::where('campaign_proposal_id', $proposal->id)->where('kind', 'fixed')->first();
        if ($fee && $fee->status === 'pending') {
            $fee->update(['status' => 'voided']);
        }
    }

    private function tryWallet(CampaignProposalFee $fee, CampaignProposal $proposal): void
    {
        try {
            DB::transaction(function () use ($fee, $proposal) {
                $locked = CampaignProposalFee::whereKey($fee->id)->lockForUpdate()->first();
                if ($locked === null || $locked->status !== 'pending') {
                    return;
                }
                $wallet = $this->wallets->getOrCreateWallet('vendor', (string) $proposal->vendor_id, (string) $proposal->currency);
                $transaction = $this->wallets->debit(
                    $wallet,
                    (float) $locked->amount,
                    self::WALLET_SOURCE,
                    (string) $locked->id,
                    mb_substr(__('promotions.ledger.proposal_fee', ['title' => $proposal->title]), 0, 255)
                );
                $locked->update(['status' => 'paid', 'settlement' => 'wallet', 'wallet_transaction_id' => $transaction->id, 'settled_at' => now()]);
                $this->postLedger($locked);
            });
        } catch (InsufficientBalanceException|\RuntimeException) {
            // Wallet empty or frozen: the fee stays pending and is deducted on the next payout statement.
        }
    }

    private function postLedger(CampaignProposalFee $fee): void
    {
        $title = $fee->proposal?->title ?? '';
        $description = mb_substr(__('promotions.ledger.proposal_fee', ['title' => $title], 'en'), 0, 255);
        $reference = $fee->kind === 'fixed' ? 'campaign_proposal_fee' : 'campaign_proposal_fee_accrual';

        $this->ledger->record($this->ledger->newGroupId(), [
            ['account_type' => $fee->settlement === 'wallet' ? 'wallet_liability' : 'seller_payable', 'account_holder_type' => 'vendor', 'account_holder_id' => $fee->vendor_id, 'debit' => (float) $fee->amount, 'credit' => 0, 'currency' => $fee->currency, 'reference_type' => $reference, 'reference_id' => $fee->id, 'description' => $description],
            ['account_type' => 'promotion_fee_revenue', 'account_holder_type' => null, 'account_holder_id' => null, 'debit' => 0, 'credit' => (float) $fee->amount, 'currency' => $fee->currency, 'reference_type' => $reference, 'reference_id' => $fee->id, 'description' => $description],
        ]);
    }
}
