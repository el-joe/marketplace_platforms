<?php

namespace App\Services\Fbn;

use App\Models\Admin;
use App\Models\Country;
use App\Models\FbnInboundFee;
use App\Models\FbnInboundFeeSetting;
use App\Models\FbnInboundRequest;
use App\Models\Warehouse;
use App\Services\ActivityLoggerService;
use App\Services\LedgerService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * M1-04: FBN inbound shipment processing fee.
 *
 * When an FBN inbound request is received into a Nawy warehouse the vendor is charged a processing fee configured per
 * country (Admin → FBN → Inbound processing fee): per shipment, per unit received or per chargeable kg, with an
 * optional min/max per shipment. Receipts whose date (received date by default, or the submitted date) falls inside the
 * monthly free window (day-from → day-to, wrapping the month end when from > to) are free: a 0 row with reason
 * free_window is still stored so the vendor and admin can see it.
 *
 * Money: every charge posts a balanced ledger pair (Dr seller_payable / Cr platform_revenue) and every reversal posts
 * the mirror pair. The fee is deducted on the vendor's next payout (PayoutCalculationService) in the warehouse
 * country's currency; currencies are never mixed.
 */
class InboundProcessingFeeService
{
    public const LEDGER_REFERENCE = 'fbn_inbound_fee';

    public function __construct(
        private readonly StorageFeeCalculator $calculator,
        private readonly LedgerService $ledger,
        private readonly ActivityLoggerService $activity,
    ) {}

    public function settingFor(?Warehouse $warehouse): ?FbnInboundFeeSetting
    {
        if (! $warehouse?->country_id) {
            return null;
        }

        return FbnInboundFeeSetting::where('country_id', $warehouse->country_id)->first();
    }

    /**
     * Whether a date is inside the monthly free window. A `to` day past the month's last day is clamped to it
     * (29 → 31 in February = 29 → end of month); a `from` day past the month's end means no free day that month.
     */
    /** NW-16: inside the admin's one-off free period (from → to, inclusive, dates in the country timezone). */
    public function isInFreePeriod(FbnInboundFeeSetting $setting, CarbonInterface $date): bool
    {
        return $setting->hasFreePeriod()
            && $date->toDateString() >= $setting->free_period_from->toDateString()
            && $date->toDateString() <= $setting->free_period_to->toDateString();
    }

    public function isInFreeWindow(FbnInboundFeeSetting $setting, CarbonInterface $date): bool
    {
        if (! $setting->hasFreeWindow()) {
            return false;
        }

        $day = (int) $date->day;
        $lastDay = (int) $date->daysInMonth;
        $from = (int) $setting->free_day_from;
        $to = min((int) $setting->free_day_to, $lastDay);

        if ($from <= (int) $setting->free_day_to) {
            return $from <= $lastDay && $day >= $from && $day <= $to;
        }

        // Wraps the month end, e.g. 25 → 5: free on the 25th..end and on the 1st..5th.
        return $day >= $from || $day <= $to;
    }

    /**
     * The current or next free window starting from $now (inclusive), as dates in the country timezone.
     *
     * @return array{from: CarbonImmutable, to: CarbonImmutable, active: bool}|null
     */
    public function nextFreeWindow(FbnInboundFeeSetting $setting, ?CarbonInterface $now = null): ?array
    {
        if (! $setting->hasFreeWindow()) {
            return null;
        }

        $day = CarbonImmutable::parse($now ?? $this->nowFor($setting->country_id))->startOfDay();
        for ($i = 0; $i < 70; $i++) {
            $candidate = $day->addDays($i);
            if ($this->isInFreeWindow($setting, $candidate)) {
                $end = $candidate;
                while ($this->isInFreeWindow($setting, $end->addDay()) && $end->diffInDays($candidate, true) < 62) {
                    $end = $end->addDay();
                }

                return ['from' => $candidate, 'to' => $end, 'active' => $i === 0];
            }
        }

        return null;
    }

    /**
     * Price a receipt without saving anything.
     *
     * @return array{applies: bool, free: bool, free_reason: string|null, basis: string, quantity_basis: float, rate: float, amount: float, currency: string}|null
     */
    public function quote(FbnInboundFeeSetting $setting, FbnInboundRequest $request, int $quantity, CarbonInterface $windowDate): ?array
    {
        if (! $setting->is_enabled) {
            return null;
        }

        $rate = (float) $setting->fee_amount;
        // Client note 2: up to `free_units_per_shipment` units the shipment is free; above it the fee applies
        // (per-unit basis charges only the units above the free allowance).
        $freeUnits = (int) ($setting->free_units_per_shipment ?? 0);
        $freeQuantity = $freeUnits > 0 && $quantity <= $freeUnits;
        $quantityBasis = match ($setting->fee_basis) {
            FbnInboundFeeSetting::BASIS_PER_UNIT => (float) max(0, $quantity - $freeUnits),
            FbnInboundFeeSetting::BASIS_PER_KG => round($quantity * $this->chargeableKgPerUnit($request), 3),
            default => 1.0,
        };

        $amount = $rate * $quantityBasis;
        if ($setting->min_fee !== null && (float) $setting->min_fee > 0) {
            $amount = max($amount, (float) $setting->min_fee);
        }
        if ($setting->max_fee !== null && (float) $setting->max_fee > 0) {
            $amount = min($amount, (float) $setting->max_fee);
        }

        $freePeriod = $this->isInFreePeriod($setting, $windowDate);
        $freeWindow = ! $freePeriod && $this->isInFreeWindow($setting, $windowDate);
        $free = $freePeriod || $freeWindow || $freeQuantity;

        return [
            'applies' => true,
            'free' => $free,
            'free_reason' => match (true) {
                $freePeriod => FbnInboundFee::WAIVE_FREE_PERIOD,
                $freeWindow => FbnInboundFee::WAIVE_FREE_WINDOW,
                $freeQuantity => FbnInboundFee::WAIVE_FREE_QUANTITY,
                default => null,
            },
            'basis' => $setting->fee_basis,
            'quantity_basis' => $quantityBasis,
            'rate' => $rate,
            'amount' => $free ? 0.0 : Money::round($amount),
            'currency' => $setting->currency,
        ];
    }

    /**
     * Charge the fee for a received request. Idempotent (one row per request, unique charge_key); does nothing for
     * Nawy's own admin listings (no vendor) or when the warehouse country has no enabled fee. Call it inside the
     * receive transaction, after quantity_received / received_at are stored.
     */
    public function chargeForReceipt(FbnInboundRequest $request): ?FbnInboundFee
    {
        if (! $request->vendor_id) {
            return null;
        }

        $existing = FbnInboundFee::where('charge_key', $request->id)->first();
        if ($existing) {
            return $existing;
        }

        $warehouse = $request->warehouse ?? Warehouse::find($request->warehouse_id);
        $setting = $this->settingFor($warehouse);
        if (! $setting || ! $setting->is_enabled) {
            return null;
        }

        $windowDate = $this->windowDateFor($setting, $request);
        $quote = $this->quote($setting, $request, (int) $request->quantity_received, $windowDate);
        if ($quote === null) {
            return null;
        }

        $waiveReason = $quote['free'] ? $quote['free_reason'] : ($quote['amount'] <= 0 ? FbnInboundFee::WAIVE_ZERO_RATE : null);

        $fee = FbnInboundFee::create([
            'charge_key' => $request->id,
            'fbn_inbound_request_id' => $request->id,
            'vendor_id' => $request->vendor_id,
            'warehouse_id' => $request->warehouse_id,
            'country_id' => $setting->country_id,
            'fee_basis' => $quote['basis'],
            'quantity_basis' => $quote['quantity_basis'],
            'rate' => $quote['rate'],
            'amount' => $quote['amount'],
            'currency' => $quote['currency'],
            'waived' => $waiveReason !== null,
            'waive_reason' => $waiveReason,
            'status' => FbnInboundFee::STATUS_PENDING,
            'settings_snapshot' => [
                'fee_basis' => $setting->fee_basis,
                'fee_amount' => (float) $setting->fee_amount,
                'min_fee' => $setting->min_fee !== null ? (float) $setting->min_fee : null,
                'max_fee' => $setting->max_fee !== null ? (float) $setting->max_fee : null,
                'free_day_from' => $setting->free_day_from,
                'free_day_to' => $setting->free_day_to,
                'free_window_date' => $setting->free_window_date,
                'free_period' => $setting->hasFreePeriod() ? [$setting->free_period_from->toDateString(), $setting->free_period_to->toDateString()] : null,
                'window_date' => $windowDate->toDateString(),
                'quantity_received' => (int) $request->quantity_received,
            ],
            'charged_at' => now(),
        ]);

        if ((float) $fee->amount > 0) {
            $this->postLedger($fee, (float) $fee->amount, 'FBN inbound processing fee '.$request->request_number);
        }

        return $fee;
    }

    /**
     * Reverse a charged fee (admin correction, logged). A fee not yet on a payout is simply marked reversed; a fee a
     * payout already deducted stays on that statement and a negative credit row gives the amount back on the next one.
     */
    public function reverse(FbnInboundFee $fee, Admin $admin, string $reason): FbnInboundFee
    {
        return DB::transaction(function () use ($fee, $admin, $reason) {
            /** @var FbnInboundFee $locked */
            $locked = FbnInboundFee::whereKey($fee->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canBeReversed()) {
                throw new \DomainException(__('admin.fbn_inbound_fees.cannot_reverse'));
            }

            $amount = (float) $locked->amount;
            $previousStatus = $locked->status;
            $credit = null;

            if ($locked->status === FbnInboundFee::STATUS_PENDING) {
                $locked->status = FbnInboundFee::STATUS_REVERSED;
            } else {
                $credit = FbnInboundFee::create([
                    'charge_key' => 'credit:'.$locked->id,
                    'fbn_inbound_request_id' => $locked->fbn_inbound_request_id,
                    'credit_for_fee_id' => $locked->id,
                    'vendor_id' => $locked->vendor_id,
                    'warehouse_id' => $locked->warehouse_id,
                    'country_id' => $locked->country_id,
                    'fee_basis' => $locked->fee_basis,
                    'quantity_basis' => $locked->quantity_basis,
                    'rate' => $locked->rate,
                    'amount' => -$amount,
                    'currency' => $locked->currency,
                    'status' => FbnInboundFee::STATUS_PENDING,
                    'reversal_reason' => $reason,
                    'charged_at' => now(),
                ]);
            }

            $locked->reversed_at = now();
            $locked->reversed_by_admin_id = $admin->id;
            $locked->reversal_reason = $reason;
            $locked->save();

            $this->postLedger($locked, -$amount, 'Reversal of FBN inbound processing fee '.$locked->inboundRequest?->request_number);

            $this->activity->log(
                description: 'FBN inbound processing fee reversed',
                subject: $locked,
                causer: $admin,
                properties: [
                    'amount' => $amount,
                    'currency' => $locked->currency,
                    'previous_status' => $previousStatus,
                    'credit_fee_id' => $credit?->id,
                    'reason' => $reason,
                    'request_number' => $locked->inboundRequest?->request_number,
                ],
                logName: 'fbn',
                event: 'reversed',
            );

            return $locked;
        });
    }

    /** Human summary of a country's rule for the vendor ("1.50 AED per unit · free from the 1st to the 7th of every month"). */
    public function describe(?FbnInboundFeeSetting $setting): ?string
    {
        if (! $setting || ! $setting->is_enabled) {
            return null;
        }

        $text = __('partner.fbn_inbound_fee.rule_'.$setting->fee_basis, [
            'amount' => Money::format($setting->fee_amount),
            'currency' => $setting->currency,
        ]);

        if ($setting->min_fee !== null && (float) $setting->min_fee > 0) {
            $text .= ' · '.__('partner.fbn_inbound_fee.min', ['amount' => Money::format($setting->min_fee), 'currency' => $setting->currency]);
        }
        if ($setting->max_fee !== null && (float) $setting->max_fee > 0) {
            $text .= ' · '.__('partner.fbn_inbound_fee.max', ['amount' => Money::format($setting->max_fee), 'currency' => $setting->currency]);
        }
        if ($setting->hasFreePeriod()) {
            $text .= ' · '.__('partner.fbn_inbound_fee.free_period', ['from' => $setting->free_period_from->toDateString(), 'to' => $setting->free_period_to->toDateString()]);
        }
        if ($setting->hasFreeWindow()) {
            $text .= ' · '.__('partner.fbn_inbound_fee.free_window', ['from' => $setting->free_day_from, 'to' => $setting->free_day_to]);
        }

        return $text;
    }

    /** The date the free window is judged by, in the warehouse country's timezone. */
    public function windowDateFor(FbnInboundFeeSetting $setting, FbnInboundRequest $request): CarbonImmutable
    {
        $date = $setting->free_window_date === FbnInboundFeeSetting::WINDOW_SUBMITTED_AT
            ? ($request->created_at ?? now())
            : ($request->received_at ?? now());

        return CarbonImmutable::parse($date)->setTimezone($this->timezoneFor($setting->country_id));
    }

    public function nowFor(?string $countryId): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezoneFor($countryId));
    }

    private function timezoneFor(?string $countryId): string
    {
        $timezone = $countryId ? Country::whereKey($countryId)->value('timezone') : null;

        return $timezone ?: (string) config('app.timezone');
    }

    private function chargeableKgPerUnit(FbnInboundRequest $request): float
    {
        $listing = $request->vendorListing;
        if (! $listing) {
            return 0.0;
        }

        $declared = (int) ($listing->declared_weight_grams ?? 0);
        $volumetric = $this->calculator->volumetricWeightGrams(
            $listing->declared_length_cm !== null ? (float) $listing->declared_length_cm : null,
            $listing->declared_width_cm !== null ? (float) $listing->declared_width_cm : null,
            $listing->declared_height_cm !== null ? (float) $listing->declared_height_cm : null,
        );

        return max($declared, $volumetric) / 1000;
    }

    /** Positive amount = charge (Dr seller_payable / Cr platform_revenue); negative = reversal (mirror pair). */
    private function postLedger(FbnInboundFee $fee, float $amount, string $description): void
    {
        $value = abs($amount);
        $isCharge = $amount > 0;

        $this->ledger->record($this->ledger->newGroupId(), [
            [
                'account_type' => 'seller_payable',
                'account_holder_type' => 'vendor',
                'account_holder_id' => $fee->vendor_id,
                'debit' => $isCharge ? $value : 0,
                'credit' => $isCharge ? 0 : $value,
                'currency' => $fee->currency,
                'reference_type' => self::LEDGER_REFERENCE,
                'reference_id' => (string) $fee->id,
                'description' => $description,
            ],
            [
                'account_type' => 'platform_revenue',
                'account_holder_type' => null,
                'account_holder_id' => null,
                'debit' => $isCharge ? 0 : $value,
                'credit' => $isCharge ? $value : 0,
                'currency' => $fee->currency,
                'reference_type' => self::LEDGER_REFERENCE,
                'reference_id' => (string) $fee->id,
                'description' => $description,
            ],
        ]);
    }
}
