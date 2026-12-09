<?php

namespace App\Services\Ai;

use App\Models\AiVendorCharge;
use App\Models\Vendor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\LedgerService;
use App\Services\Payments\CurrencyConversionService;
use Illuminate\Support\Facades\Log;

/**
 * Item 20 (client 9 Dec 2026): sellers share the cost of AI services once their free monthly credits are used up.
 * Admin → Settings → Integrations → AI: mode none | percent | fixed, the percent / fixed USD per use, and monthly caps
 * (paid uses and USD spend, 0 = unlimited). Each paid use stores an ai_vendor_charges row in the vendor's country
 * currency and posts a ledger pair (Dr seller_payable / Cr platform_revenue); PayoutCalculationService deducts pending
 * rows from the next payout in that currency.
 */
class AiVendorCostShareService
{
    public const LEDGER_REFERENCE = 'ai_usage_fee';

    public const MODE_NONE = 'none';

    public const MODE_PERCENT = 'percent';

    public const MODE_FIXED = 'fixed';

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly CurrencyConversionService $currencies,
    ) {}

    public function mode(): string
    {
        $mode = (string) config('ai.vendor_cost_share.mode', self::MODE_NONE);

        return in_array($mode, [self::MODE_PERCENT, self::MODE_FIXED], true) ? $mode : self::MODE_NONE;
    }

    public function isEnabled(): bool
    {
        return $this->mode() !== self::MODE_NONE;
    }

    /** @return array{mode: string, percent: float, fixed_per_use: float, usage_cap: int, spend_cap_usd: float} */
    public function rule(): array
    {
        return [
            'mode' => $this->mode(),
            'percent' => max(0.0, (float) config('ai.vendor_cost_share.percent', 0)),
            'fixed_per_use' => max(0.0, (float) config('ai.vendor_cost_share.fixed_per_use', 0)),
            'usage_cap' => max(0, (int) config('ai.vendor_cost_share.monthly_usage_cap', 0)),
            'spend_cap_usd' => max(0.0, (float) config('ai.vendor_cost_share.monthly_spend_cap_usd', 0)),
        ];
    }

    /** @return array{uses: int, spend_usd: float, amounts: array<string, float>} paid uses + charges this month */
    public function monthSummary(string $vendorId): array
    {
        $rows = AiVendorCharge::where('vendor_id', $vendorId)->where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('currency, COUNT(*) as uses, SUM(charge_usd_micros) as micros, SUM(amount) as amount')
            ->groupBy('currency')->get();

        return [
            'uses' => (int) $rows->sum('uses'),
            'spend_usd' => round((int) $rows->sum('micros') / 1_000_000, 4),
            'amounts' => $rows->mapWithKeys(fn ($r) => [$r->currency => round((float) $r->amount, 4)])->all(),
        ];
    }

    /** Throws a friendly refusal when the vendor reached a monthly cap (called once free credits are used up). */
    public function ensureWithinCaps(string $vendorId): void
    {
        $rule = $this->rule();
        $month = $this->monthSummary($vendorId);

        if ($rule['usage_cap'] > 0 && $month['uses'] >= $rule['usage_cap']) {
            throw new AiUnavailableException(AiUnavailableException::LIMIT, __('ai.cost_share.usage_cap_reached', ['cap' => $rule['usage_cap']]));
        }

        if ($rule['spend_cap_usd'] > 0 && $month['spend_usd'] >= $rule['spend_cap_usd']) {
            throw new AiUnavailableException(AiUnavailableException::LIMIT, __('ai.cost_share.spend_cap_reached', ['cap' => $rule['spend_cap_usd']]));
        }
    }

    /** Charges one paid AI use; $costUsdMicros is the real provider cost of that use (ai_usage_events.cost_usd_micros). */
    public function charge(string $vendorId, int $costUsdMicros, string $feature): ?AiVendorCharge
    {
        $rule = $this->rule();
        if ($rule['mode'] === self::MODE_NONE) {
            return null;
        }

        $rate = $rule['mode'] === self::MODE_PERCENT ? $rule['percent'] : $rule['fixed_per_use'];
        $chargeMicros = (int) round($rule['mode'] === self::MODE_PERCENT ? $costUsdMicros * $rate / 100 : $rate * 1_000_000);

        $currency = Vendor::with('country:id,currency_code')->find($vendorId)?->country?->currency_code ?: 'USD';
        // Uses the admin-maintained currencies.exchange_rate_to_base; converted in micros so tiny AI costs are not rounded away.
        $converted = $this->currencies->convert($chargeMicros, 'USD', $currency);
        if ($currency !== 'USD' && (float) $converted['rate'] === 1.0) {
            Log::warning('AI vendor charge kept in USD: no exchange rate', ['vendor_id' => $vendorId, 'currency' => $currency]);
            $currency = 'USD';
        }
        $amount = round(($currency === 'USD' ? $chargeMicros : $converted['amount']) / 1_000_000, 4);

        $charge = AiVendorCharge::create([
            'vendor_id' => $vendorId,
            'feature' => $feature,
            'mode' => $rule['mode'],
            'rate' => $rate,
            'cost_usd_micros' => $costUsdMicros,
            'charge_usd_micros' => $chargeMicros,
            'amount' => $amount,
            'currency' => $currency,
            'status' => AiVendorCharge::STATUS_PENDING,
        ]);

        if ($amount > 0) {
            $this->postLedger($charge);
        }

        return $charge;
    }

    private function postLedger(AiVendorCharge $charge): void
    {
        $line = [
            'currency' => $charge->currency,
            'reference_type' => self::LEDGER_REFERENCE,
            'reference_id' => (string) $charge->id,
            'description' => 'AI usage fee ('.$charge->feature.')',
        ];

        $this->ledger->record($this->ledger->newGroupId(), [
            $line + ['account_type' => 'seller_payable', 'account_holder_type' => 'vendor', 'account_holder_id' => $charge->vendor_id, 'debit' => (float) $charge->amount, 'credit' => 0],
            $line + ['account_type' => 'platform_revenue', 'account_holder_type' => null, 'account_holder_id' => null, 'debit' => 0, 'credit' => (float) $charge->amount],
        ]);
    }
}
