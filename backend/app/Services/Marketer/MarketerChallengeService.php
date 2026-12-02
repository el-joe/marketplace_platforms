<?php

namespace App\Services\Marketer;

use App\Enums\MarketerType;
use App\Models\Category;
use App\Models\HomepageFeaturedMarketer;
use App\Models\LedgerEntry;
use App\Models\Marketer;
use App\Models\MarketerCampaignConversion;
use App\Models\MarketerChallenge;
use App\Models\MarketerChallengeAward;
use App\Models\MarketerChallengeTier;
use App\Services\LedgerService;
use App\Services\WalletService;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * M2-02: tiered gamification ("challenges").
 *
 * What counts: units of order items attributed to a marketer (order_items.marketer_campaign_invitation_id — set for
 * affiliates, brokers and influencers alike) of orders placed inside the challenge period in its country, in the
 * challenge's category scope, by eligible marketer types; cancelled / returned lines and reversed conversions never
 * count. At settlement only delivered lines past their return window count (confirmed units).
 *
 * Buckets: units are counted per tier category (the nearest ancestor of the line's category that has tiers in the
 * challenge, else the default tiers with category NULL).
 *
 * Award per unit (marginal tiers, client default): the unit's number n in its bucket selects the tier covering n;
 * the unit earns max(0, tier rate − rate already applied) x unit basis + the tier's per-unit amount. Every tier reached
 * pays its fixed bonus once; the homepage feature uses the most days among the tiers reached. The platform pays (client default):
 * Dr marketer_incentive_expense / Cr marketer_payable; the net is credited to the marketer wallet at settlement,
 * which runs after the return window (settle_after_at). A later reversal of a counted line claws its share back.
 */
class MarketerChallengeService
{
    public const WALLET_SOURCE = 'marketer_challenge_award';

    public const REF_AWARD = 'marketer_challenge_award';

    public const REF_CLAWBACK = 'marketer_challenge_clawback';

    public function __construct(
        private readonly WalletService $wallets,
        private readonly LedgerService $ledger,
    ) {}

    /**
     * Attributed sale lines of the challenge, one row per order item.
     *
     * @return Collection<int, object{order_item_id: string, marketer_id: string, category_id: ?string, quantity: int, basis: float, placed_at: string, applied_rate: float}>
     */
    public function lines(MarketerChallenge $challenge, ?string $marketerId = null, bool $confirmedOnly = false): Collection
    {
        $rows = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('sub_orders as so', 'so.id', '=', 'oi.sub_order_id')
            ->join('marketer_campaign_invitations as inv', 'inv.id', '=', 'oi.marketer_campaign_invitation_id')
            ->leftJoin('marketer_campaign_conversions as conv', 'conv.order_item_id', '=', 'oi.id')
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'oi.product_variant_id')
            ->leftJoin('products as p', 'p.id', '=', 'pv.product_id')
            ->where('o.country_id', $challenge->country_id)
            ->whereBetween('o.created_at', [$challenge->starts_at, $challenge->ends_at])
            ->whereNotIn('so.status', ['cancelled', 'returned', 'refunded', 'failed'])
            ->where(fn ($q) => $q->whereNull('conv.id')->orWhere('conv.status', '!=', 'reversed'))
            ->when($marketerId, fn ($q) => $q->where('inv.marketer_id', $marketerId))
            ->when($confirmedOnly, fn ($q) => $q->whereIn('so.status', ['delivered', 'completed'])
                ->where(fn ($w) => $w->whereNull('oi.return_eligible_until')->orWhere('oi.return_eligible_until', '<', now())))
            ->orderBy('o.created_at')
            ->get([
                'oi.id as order_item_id', 'inv.marketer_id', DB::raw('COALESCE(oi.commission_category_id, p.category_id) as category_id'),
                'oi.quantity', DB::raw('(oi.line_subtotal - oi.line_discount) as basis'), 'o.created_at as placed_at',
                'conv.commission_amount as conv_commission', 'conv.sale_amount as conv_sale',
            ]);

        $types = array_values((array) ($challenge->marketer_types ?? []));
        $typeCache = [];

        return $rows->filter(function ($row) use ($challenge, $types, &$typeCache) {
            if (! ScopeMatcher::matches($challenge->category_scope_mode ?: ScopeMatcher::ALL, (array) ($challenge->category_ids ?? []), ScopeMatcher::chain(Category::class, $row->category_id))) {
                return false;
            }
            if ($types === []) {
                return true;
            }
            $typeCache[$row->marketer_id] ??= ($m = Marketer::find($row->marketer_id))
                ? array_map(fn (MarketerType $t) => $t->value, MarketerType::heldBy($m))
                : [];

            return array_intersect($typeCache[$row->marketer_id], $types) !== [];
        })->map(function ($row) {
            $row->quantity = max(1, (int) $row->quantity);
            $row->basis = max(0.0, round((float) $row->basis, 2));
            $row->applied_rate = (float) $row->conv_sale > 0 ? round((float) $row->conv_commission / (float) $row->conv_sale * 100, 4) : 0.0;

            return $row;
        })->values();
    }

    /**
     * Awards per marketer x bucket (no writes). Each entry carries the unit-level breakdown.
     *
     * @return list<array{marketer_id: string, category_id: ?string, units: int, tier: ?MarketerChallengeTier, uplift: float, per_unit: float, fixed: float, feature_days: int, total: float, units_detail: list<array{order_item_id: string, n: int, tier_id: string, uplift: float, per_unit: float}>}>
     */
    public function computeAwards(MarketerChallenge $challenge, bool $confirmedOnly = true, ?string $marketerId = null): array
    {
        $challenge->loadMissing('tiers');
        $tiersByBucket = $challenge->tiers->groupBy(fn (MarketerChallengeTier $t) => $t->category_id ?? '_default');
        if ($tiersByBucket->isEmpty()) {
            return [];
        }

        $groups = [];
        foreach ($this->lines($challenge, $marketerId, $confirmedOnly) as $line) {
            $bucket = $this->bucketFor($tiersByBucket, $line->category_id);
            if ($bucket === null) {
                continue;
            }
            $groups[$line->marketer_id.'|'.$bucket][] = $line;
        }

        $awards = [];
        foreach ($groups as $key => $lines) {
            [$marketerIdKey, $bucket] = explode('|', $key, 2);
            $tiers = $tiersByBucket->get($bucket)->sortBy('from_units')->values();
            $n = 0;
            $uplift = 0.0;
            $perUnit = 0.0;
            $reached = null;
            $detail = [];

            foreach ($lines as $line) {
                $unitBasis = $line->basis / $line->quantity;
                for ($i = 0; $i < $line->quantity; $i++) {
                    $n++;
                    $tier = $tiers->first(fn (MarketerChallengeTier $t) => $t->covers($n));
                    if (! $tier) {
                        continue;
                    }
                    $reached = $tier;
                    $u = $tier->commission_rate_pct !== null ? max(0.0, ((float) $tier->commission_rate_pct - $line->applied_rate)) * $unitBasis / 100 : 0.0;
                    $p = (float) ($tier->per_unit_bonus_amount ?? 0);
                    $uplift += $u;
                    $perUnit += $p;
                    if ($u > 0 || $p > 0) {
                        $detail[] = ['order_item_id' => $line->order_item_id, 'n' => $n, 'tier_id' => $tier->id, 'uplift' => round($u, 4), 'per_unit' => round($p, 2)];
                    }
                }
            }

            // Every tier reached pays its fixed bonus once (reaching 151+ also earned the 51–150 bonus); homepage days of the
            // highest tier that grants them.
            $reachedTiers = $tiers->filter(fn (MarketerChallengeTier $t) => $t->from_units <= $n);
            $fixed = (float) $reachedTiers->sum(fn (MarketerChallengeTier $t) => (float) ($t->fixed_bonus_amount ?? 0));
            $featureDays = (int) $reachedTiers->max(fn (MarketerChallengeTier $t) => (int) ($t->homepage_feature_days ?? 0));
            $total = round($uplift + $perUnit + $fixed, 2);
            if ($challenge->max_award_per_marketer !== null) {
                $total = min($total, (float) $challenge->max_award_per_marketer);
            }

            $awards[] = [
                'marketer_id' => $marketerIdKey,
                'category_id' => $bucket === '_default' ? null : $bucket,
                'units' => $n,
                'tier' => $reached,
                'next_tier' => $tiers->first(fn (MarketerChallengeTier $t) => $t->from_units > $n),
                'uplift' => round($uplift, 2),
                'per_unit' => round($perUnit, 2),
                'fixed' => round($fixed, 2),
                'feature_days' => $featureDays,
                'total' => $total,
                'units_detail' => $detail,
            ];
        }

        return $awards;
    }

    /**
     * Running challenges of the marketer's country with his provisional progress (all attributed units so far).
     *
     * @return list<array{challenge: MarketerChallenge, buckets: list<array<string, mixed>>}>
     */
    public function progressFor(Marketer $marketer): array
    {
        $types = array_map(fn (MarketerType $t) => $t->value, MarketerType::heldBy($marketer));

        return MarketerChallenge::query()
            ->where('country_id', $marketer->country_id)
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('settle_after_at', '>', now()->subDays(7))
            ->with('tiers.category')
            ->orderBy('ends_at')
            ->get()
            ->filter(fn (MarketerChallenge $c) => empty($c->marketer_types) || array_intersect($types, (array) $c->marketer_types) !== [])
            ->map(fn (MarketerChallenge $c) => [
                'challenge' => $c,
                'buckets' => $this->computeAwards($c, false, $marketer->id),
            ])
            ->values()
            ->all();
    }

    /**
     * Post the awards of a challenge whose settlement date passed (or forced by an admin). Idempotent: a settled
     * challenge is skipped, and each award row is unique per marketer x bucket.
     *
     * @return int awards credited
     */
    public function settle(MarketerChallenge $challenge, bool $force = false): int
    {
        if ($challenge->status !== 'active' || (! $force && ! $challenge->isDueForSettlement()) || $challenge->ends_at->isFuture()) {
            return 0;
        }

        $count = 0;
        DB::transaction(function () use ($challenge, &$count) {
            $locked = MarketerChallenge::whereKey($challenge->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'active') {
                return;
            }

            foreach ($this->computeAwards($locked, true) as $a) {
                if ($a['total'] <= 0 && $a['feature_days'] <= 0) {
                    continue;
                }

                $award = MarketerChallengeAward::firstOrCreate(
                    ['marketer_challenge_id' => $locked->id, 'marketer_id' => $a['marketer_id'], 'category_id' => $a['category_id']],
                    [
                        'units_counted' => $a['units'],
                        'tier_id' => $a['tier']?->id,
                        'rate_uplift_amount' => $a['uplift'],
                        'per_unit_bonus_amount' => $a['per_unit'],
                        'fixed_bonus_amount' => $a['fixed'],
                        'total_amount' => $a['total'],
                        'currency' => $locked->currency,
                        'status' => 'credited',
                        'calculation' => ['units' => $a['units_detail']],
                    ]
                );

                if (! $award->wasRecentlyCreated) {
                    continue;
                }

                if ($a['total'] > 0) {
                    $wallet = $this->wallets->getOrCreateWallet('marketer', $a['marketer_id'], $locked->currency);
                    $tx = $this->wallets->credit($wallet, $a['total'], self::WALLET_SOURCE, $award->id, mb_substr(__('marketer_challenges.wallet_award', ['name' => $locked->name_en]), 0, 255));
                    $award->update(['wallet_tx_id' => $tx->id]);
                    $this->postLedger($locked->currency, $a['marketer_id'], $a['total'], self::REF_AWARD, (string) $award->id, false);
                }

                if ($a['feature_days'] > 0) {
                    HomepageFeaturedMarketer::create([
                        'country_id' => $locked->country_id,
                        'marketer_id' => $a['marketer_id'],
                        'starts_at' => now(),
                        'ends_at' => now()->addDays($a['feature_days']),
                        'source_type' => 'challenge',
                        'source_id' => $locked->id,
                        'is_active' => true,
                    ]);
                }

                $count++;
            }

            $locked->update(['status' => 'settled', 'settled_at' => now()]);
        });

        return $count;
    }

    /** Settle every challenge whose settlement date passed (daily job). */
    public function settleDue(): int
    {
        $total = 0;
        MarketerChallenge::query()->where('status', 'active')->where('settle_after_at', '<=', now())
            ->each(function (MarketerChallenge $challenge) use (&$total) {
                $total += $this->settle($challenge);
            });

        return $total;
    }

    /**
     * A counted line was reversed after settlement: claw back its units' share of the awards (the fixed bonus stays —
     * the tier was reached when settled). Wallet debit as far as the balance allows; the ledger mirrors the amount.
     */
    public function onReversal(MarketerCampaignConversion $conversion): void
    {
        if (! $conversion->order_item_id) {
            return;
        }

        MarketerChallengeAward::query()
            ->where('status', 'credited')
            ->whereJsonContains('calculation->units', ['order_item_id' => (string) $conversion->order_item_id])
            ->get()
            ->each(function (MarketerChallengeAward $award) use ($conversion) {
                DB::transaction(function () use ($award, $conversion) {
                    $calc = (array) $award->calculation;
                    $share = 0.0;
                    foreach ($calc['units'] ?? [] as $i => $unit) {
                        if (($unit['order_item_id'] ?? null) === (string) $conversion->order_item_id && empty($unit['clawed_back'])) {
                            $share += (float) $unit['uplift'] + (float) $unit['per_unit'];
                            $calc['units'][$i]['clawed_back'] = true;
                        }
                    }
                    $share = round(min($share, (float) $award->total_amount - (float) $award->clawed_back_amount), 2);
                    if ($share <= 0) {
                        return;
                    }

                    $wallet = $this->wallets->getOrCreateWallet('marketer', $award->marketer_id, $award->currency);
                    $debit = round(min($share, max(0.0, (float) $wallet->balance)), 2);
                    if ($debit > 0) {
                        $this->wallets->debit($wallet, $debit, self::WALLET_SOURCE, $award->id, mb_substr(__('marketer_challenges.wallet_clawback'), 0, 255));
                    }
                    if ($debit < $share) {
                        $calc['unrecovered'] = round(($calc['unrecovered'] ?? 0) + $share - $debit, 2);
                    }

                    $this->postLedger($award->currency, $award->marketer_id, $share, self::REF_CLAWBACK, $award->id.':'.$conversion->order_item_id, true);
                    $award->update(['clawed_back_amount' => round((float) $award->clawed_back_amount + $share, 2), 'calculation' => $calc]);
                });
            });
    }

    /**
     * @param  Collection<string, Collection<int, MarketerChallengeTier>>  $tiersByBucket
     */
    private function bucketFor(Collection $tiersByBucket, ?string $categoryId): ?string
    {
        foreach (ScopeMatcher::chain(Category::class, $categoryId) as $id) {
            if ($tiersByBucket->has($id)) {
                return $id;
            }
        }

        return $tiersByBucket->has('_default') ? '_default' : null;
    }

    private function postLedger(string $currency, string $marketerId, float $amount, string $referenceType, string $referenceId, bool $reverse): void
    {
        if ($amount <= 0 || LedgerEntry::where('reference_type', $referenceType)->where('reference_id', $referenceId)->exists()) {
            return;
        }

        $expense = ['account_type' => 'marketer_incentive_expense', 'account_holder_type' => null, 'account_holder_id' => null];
        $payable = ['account_type' => 'marketer_payable', 'account_holder_type' => 'marketer', 'account_holder_id' => $marketerId];
        [$debitSide, $creditSide] = $reverse ? [$payable, $expense] : [$expense, $payable];
        $base = ['currency' => $currency, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'description' => $reverse ? 'Marketer challenge award clawback' : 'Marketer challenge award'];

        $this->ledger->record($this->ledger->newGroupId(), [
            $debitSide + $base + ['debit' => $amount, 'credit' => 0],
            $creditSide + $base + ['debit' => 0, 'credit' => $amount],
        ]);
    }
}
