<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Store;
use App\Models\StoreSale;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Services\ActivityLoggerService;
use App\Services\LedgerService;
use App\Services\Pos\StoreSaleService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nawy loyalty sale at a vendor's own shop (in person): the customer asks "do you take Nawy?", the vendor identifies
 * them exactly like the Nawy POS (dynamic card QR, or phone + OTP), types the amount, and the customer earns points
 * per the country's admin earn rules (in-store channel) and may spend points as part-payment when verified.
 *
 * The sale is a store_sales row of the vendor's shop (stores.vendor_id, created on first use) so it shows in the
 * customer's Nawy card history and the admin POS reports. The money itself is paid to the vendor at the shop, so no
 * platform revenue is booked. Points spent are, per `loyalty_vendor_redemption_settlement`:
 *  - platform_reimburses (default): Dr loyalty_redemption_expense / Cr seller_payable (vendor) and
 *    vendor_loyalty_credit is added to the vendor's next payout (PayoutCalculationService);
 *  - vendor_absorbs: the vendor gives the discount at its own cost, nothing is owed.
 */
class VendorInstoreSaleService
{
    public const SETTLE_PLATFORM = 'platform_reimburses';

    public function __construct(
        private readonly StoreSaleService $storeSales,
        private readonly LedgerService $ledger,
        private readonly LoyaltyLedgerService $loyalty,
        private readonly LoyaltyProgramResolver $programs,
        private readonly LoyaltyEarnCalculator $calculator,
        private readonly ActivityLoggerService $activity,
    ) {}

    public static function isAvailable(?Vendor $vendor): bool
    {
        return $vendor !== null
            && $vendor->loyalty_instore_enabled
            && $vendor->country_id !== null
            && (bool) setting('loyalty_vendor_instore_enabled', true);
    }

    /** The vendor's shop (stores.vendor_id), created the first time it is needed. */
    public function storeFor(Vendor $vendor): Store
    {
        return Store::firstOrCreate(['vendor_id' => $vendor->id], [
            'country_id' => $vendor->country_id,
            'code' => 'V'.strtoupper(substr(str_replace('-', '', (string) $vendor->id), 0, 12)),
            'name_en' => $vendor->store_name ?: $vendor->name,
            'name_ar' => $vendor->store_name ?: $vendor->name,
            'phone' => $vendor->contact_phone,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array{amount: float|int|string, points_to_use?: float|int|string|null, notes?: ?string}  $data
     * @param  array{id: string, via: string, verified: bool}|null  $identification  from the session (never the browser)
     */
    public function complete(Vendor $vendor, VendorAdmin $admin, array $data, ?array $identification, ?string $idempotencyKey): StoreSale
    {
        if ($idempotencyKey && ($existing = StoreSale::where('idempotency_key', $idempotencyKey)->first())) {
            return $existing;
        }

        $store = $this->storeFor($vendor);
        $program = $this->programs->forCountryId($store->country_id);
        $customer = $identification ? Customer::find($identification['id']) : null;
        if (! $customer) {
            throw ValidationException::withMessages(['customer' => __('pos.errors.no_customer')]);
        }
        if (! $program?->is_enabled) {
            throw ValidationException::withMessages(['amount' => __('loyalty.errors.disabled')]);
        }

        $verified = (bool) ($identification['verified'] ?? false);
        $currency = $store->country->currency_code;
        $vatRate = (float) ($store->country->vat_rate ?? 0);
        $total = Money::round((float) $data['amount']);

        $pointsDiscount = 0.0;
        $pointsRedeemed = 0.0;
        $pointsToUse = (float) ($data['points_to_use'] ?? 0);
        if ($pointsToUse > 0) {
            if (! $verified) {
                throw ValidationException::withMessages(['points_to_use' => __('pos.errors.redeem_needs_verification')]);
            }
            [$pointsDiscount, $pointsRedeemed] = $this->storeSales->pointsDiscount($program, $pointsToUse, $total);
            if ($this->loyalty->availableBalance($customer->id, $store->country_id) < $pointsRedeemed) {
                throw ValidationException::withMessages(['points_to_use' => __('loyalty.errors.insufficient_balance')]);
            }
        }
        $moneyDue = Money::round($total - $pointsDiscount);

        // The shop never earns on its own phone numbers.
        $canEarn = ! in_array($customer->phone, array_filter([$vendor->phone, $vendor->contact_phone, $vendor->whatsapp_number]), true);
        if ($canEarn && ! $verified && $program->instore_otp_above_amount !== null && $total > (float) $program->instore_otp_above_amount) {
            throw ValidationException::withMessages(['customer' => __('pos.errors.earn_needs_otp', ['amount' => Money::format($program->instore_otp_above_amount).' '.$currency])]);
        }

        $credit = setting('loyalty_vendor_redemption_settlement', self::SETTLE_PLATFORM) === self::SETTLE_PLATFORM ? $pointsDiscount : 0.0;

        return DB::transaction(function () use ($vendor, $admin, $data, $identification, $idempotencyKey, $store, $program, $customer, $currency, $vatRate, $total, $pointsDiscount, $pointsRedeemed, $moneyDue, $canEarn, $credit) {
            $lockedStore = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $lockedStore->increment('sale_sequence');
            $number = sprintf('S-%s-%06d', $lockedStore->code, $lockedStore->sale_sequence);
            $vatShare = $vatRate > 0 ? $vatRate / (100 + $vatRate) : 0;
            $tax = Money::round($total * $vatShare);

            $sale = StoreSale::create([
                'sale_number' => $number,
                'store_id' => $store->id,
                'vendor_admin_id' => $admin->id,
                'customer_id' => $customer->id,
                'country_id' => $store->country_id,
                'currency' => $currency,
                'subtotal' => $total,
                'discount_total' => 0,
                'tax_total' => $tax,
                'total' => $total,
                'points_redeemed' => $pointsRedeemed,
                'points_discount' => $pointsDiscount,
                'vendor_loyalty_credit' => $credit,
                'customer_identified_via' => $identification['via'] ?? 'phone',
                'status' => StoreSale::STATUS_COMPLETED,
                'idempotency_key' => $idempotencyKey,
                'ip_address' => request()->ip(),
            ]);

            $sale->items()->create([
                'description' => mb_substr(trim((string) ($data['notes'] ?? '')) ?: __('loyalty.vendor_instore.default_item'), 0, 255),
                'qty' => 1,
                'unit_price' => $total,
                'line_discount' => 0,
                'tax' => $tax,
                'line_total' => $total,
                'is_manual' => true,
            ]);
            if ($moneyDue > 0) {
                $sale->payments()->create(['method' => 'other', 'amount' => $moneyDue]);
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
                    'created_by_type' => 'vendor_admin',
                    'created_by_id' => $admin->id,
                ]);

                if ($credit > 0) {
                    $this->creditVendor($sale, $vendor, $credit);
                }
            }

            if ($canEarn && $moneyDue > 0) {
                // Same base as the POS: the share paid with money, excluding VAT.
                $earnLines = [['amount' => $moneyDue * (1 - $vatShare), 'category_id' => null, 'product_id' => null, 'brand_id' => null]];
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
                        'base_amount' => $earnLines[0]['amount'],
                        'currency' => $currency,
                        'note' => $number,
                        'created_by_type' => 'vendor_admin',
                        'created_by_id' => $admin->id,
                    ]);
                    $sale->update(['points_earned' => $result['points']]);
                }
            }

            $this->activity->log('vendor_loyalty_sale_completed', $sale, $admin, [
                'vendor_id' => $vendor->id,
                'store_id' => $store->id,
                'total' => $total,
                'points_redeemed' => $pointsRedeemed,
                'identified_via' => $sale->customer_identified_via,
                'ip' => request()->ip(),
            ], 'loyalty', 'vendor_sale_completed');

            return $sale->fresh(['items', 'payments', 'customer', 'store']);
        });
    }

    /** Platform pays the vendor the value of the points spent at its shop (settled on the next payout). */
    private function creditVendor(StoreSale $sale, Vendor $vendor, float $amount): void
    {
        $description = 'Nawy points spent at vendor shop '.$sale->sale_number;
        $base = ['currency' => $sale->currency, 'reference_type' => 'store_sale', 'reference_id' => $sale->id, 'description' => $description];

        $this->ledger->record($this->ledger->newGroupId(), [
            $base + ['account_type' => 'loyalty_redemption_expense', 'account_holder_type' => 'store', 'account_holder_id' => $sale->store_id, 'debit' => $amount, 'credit' => 0],
            $base + ['account_type' => 'seller_payable', 'account_holder_type' => 'vendor', 'account_holder_id' => $vendor->id, 'debit' => 0, 'credit' => $amount],
        ]);
    }
}
