<?php

namespace App\Services\Pos;

use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Store;
use App\Models\StoreSale;
use App\Models\StoreShift;
use App\Models\StoreStaff;
use App\Services\ActivityLoggerService;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\InventoryService;
use App\Services\LedgerService;
use App\Services\Loyalty\LoyaltyEarnCalculator;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: records a walk-in sale in ONE transaction — prices from the store country's Nawy listings, stock from the
 * same inventory as the website, money to the ledger (instore_cash / instore_card / loyalty_redemption_expense →
 * platform_revenue + tax_payable), points redeemed and earned on the single loyalty ledger. In-store sales never
 * touch orders/sub_orders. Retries with the same Idempotency-Key return the first sale.
 *
 * Fraud controls: redemption only with a verified identification (dynamic QR or OTP); a phone-only customer earns,
 * but above the program's OTP amount only after an OTP; a cashier never earns on their own phone; manual lines and
 * discounts above the limit need a supervisor PIN; prices of catalogue lines are never taken from the browser.
 * Prices are VAT-inclusive (the tax share is computed from the country VAT rate); points are earned on the amount
 * paid with money, excluding VAT.
 */
class StoreSaleService
{
    public function __construct(
        private readonly PosCatalogService $catalog,
        private readonly PosApprovalService $approvals,
        private readonly InventoryService $inventory,
        private readonly LedgerService $ledgerService,
        private readonly LoyaltyLedgerService $loyalty,
        private readonly LoyaltyProgramResolver $programs,
        private readonly LoyaltyEarnCalculator $calculator,
        private readonly ActivityLoggerService $activity,
    ) {}

    /**
     * @param  array{lines: array<int, array<string, mixed>>, payments: array<int, array<string, mixed>>, points_to_use?: float|int|null, supervisor_pin?: ?string, external_receipt_no?: ?string}  $data
     * @param  array{id: string, via: string, verified: bool}|null  $identification  from the cashier session
     */
    public function complete(Store $store, StoreStaff $staff, StoreShift $shift, array $data, ?array $identification, ?string $idempotencyKey): StoreSale
    {
        if ($idempotencyKey && ($existing = StoreSale::where('idempotency_key', $idempotencyKey)->first())) {
            return $existing;
        }

        $program = $this->programs->forCountryId($store->country_id);
        $customer = $identification ? Customer::find($identification['id']) : null;
        $vatRate = (float) ($store->country->vat_rate ?? 0);
        $currency = $store->country->currency_code;

        [$lines, $approver] = $this->priceLines($store, $staff, $data);
        $subtotal = Money::round(array_sum(array_map(fn ($l) => $l['unit_price'] * $l['qty'], $lines)));
        $discount = Money::round(array_sum(array_column($lines, 'line_discount')));
        $total = Money::round($subtotal - $discount);
        if ($total < 0) {
            throw ValidationException::withMessages(['lines' => __('pos.errors.negative_total')]);
        }

        // ── points redemption ────────────────────────────────────────────
        $pointsToUse = (float) ($data['points_to_use'] ?? 0);
        $pointsDiscount = 0.0;
        $pointsRedeemed = 0.0;
        if ($pointsToUse > 0) {
            if (! $customer || ! ($identification['verified'] ?? false)) {
                throw ValidationException::withMessages(['points_to_use' => __('pos.errors.redeem_needs_verification')])->status(428);
            }
            [$pointsDiscount, $pointsRedeemed] = $this->pointsDiscount($program, $pointsToUse, $total);
        }

        // ── payments ─────────────────────────────────────────────────────
        $moneyDue = Money::round($total - $pointsDiscount);
        $payments = $this->normalizePayments($data['payments'] ?? [], $moneyDue);

        // ── earning rules ────────────────────────────────────────────────
        $canEarn = $customer && $program?->is_enabled && $customer->phone !== $staff->phone;
        if ($canEarn && ! ($identification['verified'] ?? false) && $program->instore_otp_above_amount !== null && $total > (float) $program->instore_otp_above_amount) {
            throw ValidationException::withMessages(['otp' => __('pos.errors.earn_needs_otp', ['amount' => Money::format($program->instore_otp_above_amount).' '.$currency])])->status(428);
        }

        return DB::transaction(function () use ($store, $staff, $shift, $data, $identification, $idempotencyKey, $program, $customer, $vatRate, $currency, $lines, $approver, $subtotal, $discount, $total, $pointsDiscount, $pointsRedeemed, $moneyDue, $payments, $canEarn) {
            $lockedStore = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $lockedStore->increment('sale_sequence');
            $number = sprintf('S-%s-%06d', strtoupper($lockedStore->code), $lockedStore->sale_sequence);
            $taxTotal = $vatRate > 0 ? Money::round($total * $vatRate / (100 + $vatRate)) : 0.0;

            $sale = StoreSale::create([
                'sale_number' => $number,
                'store_id' => $store->id,
                'store_shift_id' => $shift->id,
                'store_staff_id' => $staff->id,
                'customer_id' => $customer?->id,
                'country_id' => $store->country_id,
                'currency' => $currency,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'tax_total' => $taxTotal,
                'total' => $total,
                'points_redeemed' => $pointsRedeemed,
                'points_discount' => $pointsDiscount,
                'customer_identified_via' => $customer ? ($identification['via'] ?? 'phone') : 'none',
                'status' => StoreSale::STATUS_COMPLETED,
                'approved_by_supervisor_id' => $approver && $approver->id !== $staff->id ? $approver->id : null,
                'external_receipt_no' => $data['external_receipt_no'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'ip_address' => request()->ip(),
            ]);

            foreach ($lines as $line) {
                $lineTotal = Money::round($line['unit_price'] * $line['qty'] - $line['line_discount']);
                $allocations = [];
                if ($line['listing']) {
                    try {
                        $allocations = $this->inventory->sellInStore($line['listing'], $line['qty'], $store->warehouse_id, $sale->id, $staff->id);
                    } catch (InsufficientStockException) {
                        throw ValidationException::withMessages(['lines' => __('pos.errors.no_stock', ['item' => $line['description']])]);
                    }
                }
                $sale->items()->create([
                    'product_variant_id' => $line['variant_id'],
                    'admin_listing_id' => $line['listing']?->id,
                    'warehouse_inventory_id' => array_key_first($allocations),
                    'stock_allocations' => $allocations ?: null,
                    'sku' => $line['sku'],
                    'barcode' => $line['barcode'],
                    'description' => $line['description'],
                    'category_id' => $line['category_id'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'line_discount' => $line['line_discount'],
                    'tax' => $vatRate > 0 ? Money::round($lineTotal * $vatRate / (100 + $vatRate)) : 0,
                    'line_total' => $lineTotal,
                    'is_manual' => $line['is_manual'],
                ]);
            }

            foreach ($payments as $payment) {
                $sale->payments()->create($payment);
            }
            if ($pointsDiscount > 0) {
                $sale->payments()->create(['method' => 'points', 'amount' => $pointsDiscount, 'reference' => (string) $pointsRedeemed]);
                $this->loyalty->redeem($customer, $store->country_id, $pointsRedeemed, [
                    'idempotency_key' => 'redeem:store_sale:'.$sale->id,
                    'source_type' => 'store_sale',
                    'source_id' => $sale->id,
                    'channel' => LoyaltyTransaction::CHANNEL_IN_STORE,
                    'store_id' => $store->id,
                    'base_amount' => $pointsDiscount,
                    'currency' => $currency,
                    'note' => $number,
                    'created_by_type' => 'store_staff',
                    'created_by_id' => $staff->id,
                ]);
            }

            $this->postLedger($sale, $payments, $pointsDiscount, $taxTotal);

            if ($canEarn && $moneyDue > 0) {
                $netShare = $total > 0 ? ($moneyDue / $total) * (1 - ($vatRate > 0 ? $vatRate / (100 + $vatRate) : 0)) : 0;
                $earnLines = array_map(fn ($l) => [
                    'amount' => ($l['unit_price'] * $l['qty'] - $l['line_discount']) * $netShare,
                    'category_id' => $l['category_id'],
                    'product_id' => $l['product_id'],
                    'brand_id' => $l['brand_id'],
                ], $lines);
                $result = $this->calculator->calculate($program, $customer, LoyaltyTransaction::CHANNEL_IN_STORE, $earnLines, $store->id);
                if ($result['points'] > 0) {
                    $this->loyalty->credit($customer, $store->country_id, $result['points'], [
                        'idempotency_key' => 'earn:store_sale:'.$sale->id,
                        'pending' => $program->pending_days_instore > 0,
                        'available_at' => $program->pending_days_instore > 0 ? now()->addDays($program->pending_days_instore) : null,
                        'source_type' => 'store_sale',
                        'source_id' => $sale->id,
                        'channel' => LoyaltyTransaction::CHANNEL_IN_STORE,
                        'store_id' => $store->id,
                        'base_amount' => array_sum(array_column($earnLines, 'amount')),
                        'currency' => $currency,
                        'note' => $number,
                        'created_by_type' => 'store_staff',
                        'created_by_id' => $staff->id,
                    ]);
                    $sale->update(['points_earned' => $result['points']]);
                }
            }

            $this->activity->log('pos_sale_completed', $sale, $staff, [
                'store_id' => $store->id,
                'total' => $total,
                'manual_lines' => count(array_filter($lines, fn ($l) => $l['is_manual'])),
                'approved_by' => $sale->approved_by_supervisor_id,
                'identified_via' => $sale->customer_identified_via,
                'ip' => request()->ip(),
                'device' => substr((string) request()->userAgent(), 0, 200),
            ], 'pos', 'sale_completed');

            return $sale->fresh(['items', 'payments', 'customer', 'store']);
        });
    }

    /**
     * Money value and points actually taken for $pointsToUse on a $total bill, per the program's minimum and
     * max-% rules. Shared with the vendor in-person Nawy sale.
     *
     * @return array{0: float, 1: float} [discount, points redeemed]
     */
    public function pointsDiscount(?LoyaltyProgram $program, float $pointsToUse, float $total): array
    {
        if (! $program?->is_enabled) {
            throw ValidationException::withMessages(['points_to_use' => __('loyalty.errors.disabled')]);
        }
        if ($pointsToUse < $program->min_redeem_points) {
            throw ValidationException::withMessages(['points_to_use' => __('loyalty.errors.min_redeem', ['points' => $program->min_redeem_points])]);
        }
        $discount = Money::round(min($program->valueOf($pointsToUse), floor($total * min(100, max(1, $program->max_redeem_pct)) + 1e-9) / 100));

        return [$discount, min($pointsToUse, $program->pointsFor($discount))];
    }

    /** Cancel a sale inside its still-open shift (supervisor PIN unless the actor may void). Reverses everything once. */
    public function void(StoreSale $sale, Store $store, StoreStaff $staff, ?string $pin, string $reason): StoreSale
    {
        $approver = $this->approvals->authorize($staff, $store, 'pos.void', $pin);

        return DB::transaction(function () use ($sale, $staff, $approver, $reason) {
            $sale = StoreSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->status !== StoreSale::STATUS_COMPLETED || ! $sale->shift?->isOpen()) {
                throw ValidationException::withMessages(['sale' => __('pos.errors.cannot_void')]);
            }

            foreach ($sale->items as $item) {
                $this->restockItem($item, $item->qty, $sale->id, 'store_sale', 'In-store sale voided');
            }
            $this->reverseLedger($sale, 1.0, 'void:'.$sale->id, 'Void '.$sale->sale_number);
            $this->reverseLoyalty($sale, 1.0, 'void', $sale->sale_number);

            $sale->update(['status' => StoreSale::STATUS_VOIDED, 'voided_by' => $approver->id, 'voided_at' => now(), 'void_reason' => $reason]);
            $this->activity->log('pos_sale_voided', $sale, $staff, ['approved_by' => $approver->id, 'reason' => $reason, 'ip' => request()->ip()], 'pos', 'sale_voided');

            return $sale->fresh();
        });
    }

    /**
     * Restock one line's units (exact warehouse rows taken at sale time).
     */
    public function restockItem($item, int $qty, string $referenceId, string $referenceType, string $reason): void
    {
        $left = $qty;
        foreach ((array) $item->stock_allocations as $rowId => $taken) {
            $back = min($left, (int) $taken);
            if ($back > 0) {
                $this->inventory->restock($rowId, $back, $referenceType === 'store_sale' ? 'store_sale' : 'store_refund', $referenceId, 'store_staff', null, $reason);
                $left -= $back;
            }
        }
    }

    /** Mirror the sale's ledger group, scaled by $fraction (1 = void). */
    public function reverseLedger(StoreSale $sale, float $fraction, string $groupSeed, string $description, ?float $moneyAmount = null, ?string $moneyMethod = null): void
    {
        $net = Money::round(((float) $sale->total - (float) $sale->tax_total) * $fraction);
        $tax = Money::round((float) $sale->tax_total * $fraction);
        $pointsShare = Money::round((float) $sale->points_discount * $fraction);
        $entries = [
            $this->entry('platform_revenue', $net, 0, $sale, $description),
            $this->entry('tax_payable', $tax, 0, $sale, $description),
        ];

        if ($moneyMethod !== null) {
            $money = Money::round($moneyAmount ?? ($net + $tax - $pointsShare));
            $entries[] = $this->entry($moneyMethod === 'card' ? 'instore_card' : 'instore_cash', 0, $money, $sale, $description);
            $pointsShare = Money::round($net + $tax - $money);
        } else {
            foreach ($sale->payments->whereIn('method', ['cash', 'card']) as $payment) {
                $entries[] = $this->entry('instore_'.$payment->method, 0, Money::round((float) $payment->amount * $fraction), $sale, $description);
            }
            $pointsShare = Money::round($net + $tax - array_sum(array_column(array_slice($entries, 2), 'credit')));
        }
        if ($pointsShare > 0) {
            $entries[] = $this->entry('loyalty_redemption_expense', 0, $pointsShare, $sale, $description);
        }

        $this->ledgerService->record($this->ledgerService->newGroupId(), array_values(array_filter($entries, fn ($e) => $e['debit'] > 0 || $e['credit'] > 0)));
    }

    /** Take back the share of points earned, and give back the share of points spent. */
    public function reverseLoyalty(StoreSale $sale, float $fraction, string $reason, string $reference): array
    {
        $reversed = 0.0;
        $returned = 0.0;
        $earn = LoyaltyTransaction::where('idempotency_key', 'earn:store_sale:'.$sale->id)->first();
        if ($earn) {
            $txn = $this->loyalty->reverseEarn($earn, round((float) $earn->points * $fraction, 2), [
                'idempotency_key' => 'reverse_earn:store_sale:'.$sale->id.':'.$reason,
                'source_type' => 'store_sale',
                'source_id' => $sale->id,
                'note' => $reference,
            ]);
            $reversed = abs((float) ($txn?->points ?? 0));
        }

        $redeem = LoyaltyTransaction::where('idempotency_key', 'redeem:store_sale:'.$sale->id)->first();
        if ($redeem) {
            $txn = $this->loyalty->reverseRedeem($redeem, round(abs((float) $redeem->points) * $fraction, 2), [
                'idempotency_key' => 'reverse_redeem:store_sale:'.$sale->id.':'.$reason,
                'note' => $reference,
            ]);
            $returned = (float) ($txn?->points ?? 0);
        }

        return [$reversed, $returned];
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: ?StoreStaff}
     */
    private function priceLines(Store $store, StoreStaff $staff, array $data): array
    {
        $lines = [];
        $approver = null;
        $maxDiscountPct = (float) setting('pos_manual_discount_max_pct', 10);

        foreach ($data['lines'] ?? [] as $i => $input) {
            $qty = max(1, (int) ($input['qty'] ?? 1));
            if (! empty($input['listing_id'])) {
                $listing = $this->catalog->find($store, (string) $input['listing_id']);
                if (! $listing) {
                    throw ValidationException::withMessages(["lines.{$i}" => __('pos.errors.item_unavailable')]);
                }
                $info = $this->catalog->line($store, $listing);
                $line = $info + ['listing' => $listing, 'qty' => $qty, 'is_manual' => false];
            } else {
                $price = Money::round((float) ($input['unit_price'] ?? 0));
                if ($price <= 0 || trim((string) ($input['description'] ?? '')) === '') {
                    throw ValidationException::withMessages(["lines.{$i}" => __('pos.errors.manual_line_invalid')]);
                }
                $approver ??= $this->approvals->authorize($staff, $store, 'pos.manual_line', $data['supervisor_pin'] ?? null);
                $line = [
                    'listing' => null, 'listing_id' => null, 'variant_id' => null, 'product_id' => null, 'category_id' => null, 'brand_id' => null,
                    'sku' => null, 'barcode' => null, 'description' => mb_substr(trim((string) $input['description']), 0, 255),
                    'unit_price' => $price, 'qty' => $qty, 'is_manual' => true,
                ];
            }

            $lineDiscount = Money::round(min(max(0, (float) ($input['line_discount'] ?? 0)), $line['unit_price'] * $qty));
            if ($lineDiscount > 0 && $lineDiscount > ($line['unit_price'] * $qty) * $maxDiscountPct / 100) {
                $approver ??= $this->approvals->authorize($staff, $store, 'pos.override_price', $data['supervisor_pin'] ?? null);
            }
            $line['line_discount'] = $lineDiscount;
            $lines[] = $line;
        }

        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => __('pos.errors.no_lines')]);
        }

        return [$lines, $approver];
    }

    /** @return array<int, array{method: string, amount: float, tendered: ?float, reference: ?string}> */
    private function normalizePayments(array $input, float $moneyDue): array
    {
        $payments = [];
        foreach ($input as $payment) {
            $method = $payment['method'] ?? null;
            $amount = Money::round((float) ($payment['amount'] ?? 0));
            if (! in_array($method, ['cash', 'card'], true) || $amount <= 0) {
                continue;
            }
            if ($method === 'card' && trim((string) ($payment['reference'] ?? '')) === '' && (bool) setting('pos_card_reference_required', false)) {
                throw ValidationException::withMessages(['payments' => __('pos.errors.card_reference')]);
            }
            $payments[] = [
                'method' => $method,
                'amount' => $amount,
                'tendered' => $method === 'cash' && isset($payment['tendered']) ? Money::round(max($amount, (float) $payment['tendered'])) : null,
                'reference' => isset($payment['reference']) ? mb_substr((string) $payment['reference'], 0, 100) : null,
            ];
        }

        $paid = Money::round(array_sum(array_column($payments, 'amount')));
        if (abs($paid - $moneyDue) >= 0.01) {
            throw ValidationException::withMessages(['payments' => __('pos.errors.payment_mismatch', ['due' => Money::format($moneyDue), 'paid' => Money::format($paid)])]);
        }

        return $payments;
    }

    private function postLedger(StoreSale $sale, array $payments, float $pointsDiscount, float $taxTotal): void
    {
        $description = 'In-store sale '.$sale->sale_number;
        $entries = [];
        foreach ($payments as $payment) {
            $entries[] = $this->entry('instore_'.$payment['method'], $payment['amount'], 0, $sale, $description);
        }
        if ($pointsDiscount > 0) {
            $entries[] = $this->entry('loyalty_redemption_expense', $pointsDiscount, 0, $sale, $description);
        }
        $entries[] = $this->entry('platform_revenue', 0, Money::round((float) $sale->total - $taxTotal), $sale, $description);
        if ($taxTotal > 0) {
            $entries[] = $this->entry('tax_payable', 0, $taxTotal, $sale, $description);
        }

        if ((float) $sale->total > 0) {
            $this->ledgerService->record($this->ledgerService->newGroupId(), $entries);
        }
    }

    /** @return array<string, mixed> */
    private function entry(string $account, float $debit, float $credit, StoreSale $sale, string $description): array
    {
        return [
            'account_type' => $account,
            'account_holder_type' => 'store',
            'account_holder_id' => $sale->store_id,
            'debit' => $debit,
            'credit' => $credit,
            'currency' => $sale->currency,
            'reference_type' => 'store_sale',
            'reference_id' => $sale->id,
            'description' => $description,
        ];
    }
}
