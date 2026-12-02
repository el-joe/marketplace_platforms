<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Models\StoreSale;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * M1-02: what the customer sees on "Nawy card & points" (web + app) and what admin shows on the customer page:
 * balance, pending, value, tier progress, next expiry, member number and the localized points history.
 */
class LoyaltyAccountService
{
    public const FILTERS = ['all', 'in_store', 'online', 'redeemed', 'expired'];

    public function __construct(
        private readonly LoyaltyLedgerService $ledger,
        private readonly LoyaltyProgramResolver $programs,
    ) {}

    /** @return array<string, mixed> */
    public function summary(Customer $customer, ?string $countryId = null): array
    {
        $program = $countryId ? $this->programs->forCountryId($countryId) : $this->programs->forCustomer($customer);
        $memberNumber = $this->ledger->ensureMemberNumber($customer);
        if (! $program) {
            return ['enabled' => false, 'member_number' => $memberNumber];
        }

        $balance = $this->ledger->availableBalance($customer->id, $program->country_id);
        $tiers = LoyaltyTier::where('country_id', $program->country_id)->orderBy('min_qualifying_points')->get();
        $tier = $customer->loyalty_tier_id ? $tiers->firstWhere('id', $customer->loyalty_tier_id) : null;
        $tier ??= $tiers->first(fn (LoyaltyTier $t) => (float) $t->min_qualifying_points <= 0);
        $qualifying = (float) $customer->loyalty_qualifying_points;
        $next = $tiers->first(fn (LoyaltyTier $t) => (float) $t->min_qualifying_points > max($qualifying, (float) ($tier?->min_qualifying_points ?? 0)));
        $from = (float) ($tier?->min_qualifying_points ?? 0);

        return [
            'enabled' => $program->is_enabled,
            'currency' => $program->country?->currency_code,
            'balance' => $balance,
            'pending' => $this->ledger->pendingBalance($customer->id, $program->country_id),
            'balance_value' => max(0, $program->valueOf(max(0, $balance))),
            'point_value' => (float) $program->point_value,
            'earn_rate' => (float) $program->earn_points_per_unit,
            'instore_earn_rate' => (float) $program->instore_earn_points_per_unit,
            'min_redeem' => $program->min_redeem_points,
            'max_redeem_pct' => $program->max_redeem_pct,
            'expiry_months' => $program->expiry_months,
            'qualifying_points' => $qualifying,
            'tier' => $tier ? $this->tierPayload($tier) : null,
            'next_tier' => $next ? $this->tierPayload($next) + ['points_needed' => max(0, round((float) $next->min_qualifying_points - $qualifying, 2))] : null,
            'tier_progress_pct' => $next ? (int) min(100, max(0, round(($qualifying - $from) / max(1, (float) $next->min_qualifying_points - $from) * 100))) : 100,
            'next_expiry' => $this->ledger->nextExpiry($customer->id, $program->country_id),
            'member_number' => $memberNumber,
            'member_since' => $customer->loyalty_member_since?->toDateString(),
        ];
    }

    public function history(Customer $customer, string $filter = 'all', int $perPage = 20, ?string $countryId = null): LengthAwarePaginator
    {
        $query = LoyaltyTransaction::with('store:id,name_en,name_ar')
            ->where('customer_id', $customer->id)
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId))
            ->latest('created_at');

        match ($filter) {
            'in_store' => $query->where('channel', LoyaltyTransaction::CHANNEL_IN_STORE),
            'online' => $query->where('channel', LoyaltyTransaction::CHANNEL_ONLINE),
            'redeemed' => $query->whereIn('type', [LoyaltyTransaction::TYPE_REDEEM, LoyaltyTransaction::TYPE_REVERSE_REDEEM]),
            'expired' => $query->where('type', LoyaltyTransaction::TYPE_EXPIRE),
            default => null,
        };

        return $query->paginate(min(50, max(5, $perPage)));
    }

    /** @return array<string, mixed> */
    public function transactionPayload(LoyaltyTransaction $txn, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return [
            'id' => $txn->id,
            'type' => $txn->type,
            'label' => __('loyalty.types.'.$txn->type, [], $locale),
            'status' => $txn->status,
            'status_label' => __('loyalty.statuses.'.$txn->status, [], $locale),
            'channel' => $txn->channel,
            'points' => (float) $txn->points,
            'balance_after' => (float) $txn->balance_after,
            'store' => $txn->store ? ($locale === 'ar' ? $txn->store->name_ar : $txn->store->name_en) : null,
            'reference' => $txn->note,
            'expires_at' => $txn->points > 0 ? $txn->expires_at?->toDateString() : null,
            'created_at' => $txn->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function salePayload(StoreSale $sale, bool $withItems = false): array
    {
        $locale = app()->getLocale();
        $payload = [
            'sale_number' => $sale->sale_number,
            'store' => $sale->store ? $sale->store->localizedName($locale) : null,
            'status' => $sale->status,
            'status_label' => __('pos.sale_statuses.'.$sale->status),
            'currency' => $sale->currency,
            'total' => (float) $sale->total,
            'points_earned' => (float) $sale->points_earned,
            'points_redeemed' => (float) $sale->points_redeemed,
            'items_count' => (int) ($sale->items_count ?? $sale->items()->sum('qty')),
            'created_at' => $sale->created_at?->toIso8601String(),
        ];

        if ($withItems) {
            $payload['items'] = $sale->items->map(fn ($item) => [
                'description' => $item->description,
                'qty' => $item->qty,
                'refunded_qty' => $item->refunded_qty,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ])->all();
            $payload['payments'] = $sale->payments->map(fn ($p) => [
                'method' => $p->method,
                'method_label' => __('pos.methods.'.$p->method),
                'amount' => (float) $p->amount,
            ])->all();
            $payload['subtotal'] = (float) $sale->subtotal;
            $payload['discount_total'] = (float) $sale->discount_total;
            $payload['tax_total'] = (float) $sale->tax_total;
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    private function tierPayload(LoyaltyTier $tier): array
    {
        return [
            'code' => $tier->code,
            'name' => $tier->localizedName(),
            'name_ar' => $tier->name_ar,
            'name_en' => $tier->name_en,
            'min_points' => (float) $tier->min_qualifying_points,
            'multiplier' => (float) $tier->earn_multiplier,
            'color' => $tier->badge_color,
            'benefits' => app()->getLocale() === 'ar' ? $tier->benefits_ar : $tier->benefits_en,
        ];
    }

    public function program(?string $countryId): ?LoyaltyProgram
    {
        return $this->programs->forCountryId($countryId);
    }
}
