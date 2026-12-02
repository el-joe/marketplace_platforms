# M2-02 — Tiered gamification for marketers (التحديات والمكافآت التصاعدية)

Task T-0802. Written 2026-12-01.

## 1. Goal and client wording

Reward marketers who keep selling during a period: commission rises with the number of sales in the period, with an optional per-unit amount bonus, a fixed platform bonus and a homepage feature for the top tier. Tiers are set **per category** by the admin.

> «ربط نسبة العمولة بحجم المبيعات خلال فترة الحملة (مثلاً: أسبوع واحد)»
> «من 51 الى 150 مبيعة تكون للمؤثر 1 ريال إضافية … لكل منتج مابين هذه الرقمين»
> «هنا في العمولات التصاعدية الادمن يضع النسبة بناء على الفئة»

Client example: 1–50 sales → 10%; 51–150 → 15% + fixed platform bonus; >150 → 20% + homepage feature. Alternative: +1 SAR per unit for units 51–150, +2 SAR per unit beyond 150.

## 2. What exists today

- v3 commission engine `App\Services\Marketer\MarketerCommissionCalculator`: affiliate = % × basis (profile rule), broker = fixed + %, influencer = one fixed amount per campaign (no per-sale conversions). Basis for products = item price excl. VAT after discounts.
- `CampaignSaleRecorder` writes `marketer_campaign_conversions`; `ApproveMarketerConversionsJob` (03:15) approves after the return window; `ReleaseMarketerPendingCommissionJob` (03:30) releases after clearing days; `MarketerConversionReversalService` reverses.
- Old per-campaign `marketer_campaign_tiered_rules` (from sale number → amount) is no longer used by app code (removed in the v3 refactor). Nothing in code does period-based tiers.
- Flash-sale marketer bonus (`flash_sale_marketer_invitations`) is a separate per-sale bonus.
- No "featured marketers" homepage source; public directory exists (`PublicMarketerDirectoryService`).

## 3. Decisions

| # | Decision |
|---|---|
| D1 | New object **Challenge** (التحدي): admin-defined, per country (one currency), with a start and end date (any length, e.g. one week), eligible marketer types, and a category scope (all / selected / all except, shared `ScopeMatcher` from PROMO-ENGINE). |
| D2 | Tiers are defined **per category** inside a challenge (a row with `category_id = NULL` is the default for categories without their own tiers; nearest ancestor wins). Each tier: `from_units`, `to_units` (null = open), optional `commission_rate_pct`, optional `per_unit_bonus_amount`, optional `fixed_bonus_amount`, optional `homepage_feature_days`. One tier may use % and amount together (client wants both available). |
| D3 | **What counts**: units in product conversions of the marketer, attributed to a marketer link/code/listing, with the order **placed inside the period**, in scope categories, not cancelled/returned at evaluation time. Counting is per marketer **per tier category bucket** (the category that owns the tier row). |
| D4 | Normal commission is paid as today during the period. At settlement the challenge pays the **difference**: for each counted unit, `max(0, tier_rate − rate actually applied) × basis` plus the per-unit amount, plus the fixed bonus of the highest tier reached. Never lowers what was already earned. |
| D5 | **Per-unit amount bands are marginal** (as the client wrote: units 51–150 get +1, units after 150 get +2). Percentage tiers follow the same marginal rule by default (see Q1). |
| D6 | Settlement runs after `period_end + return window (category max) + 1 day`; awards are credited to the marketer wallet `pending_balance`, then released by the existing clearing rule. A return after settlement claws back the unit's award (negative adjustment on the next award or wallet debit, like conversion reversal). |
| D7 | Homepage feature: reaching a tier with `homepage_feature_days` creates a featured-marketer entry for that country for N days starting at settlement; shown by a new page-builder block "Featured marketers" (admin can hide the block or unfeature a marketer). |
| D8 | Bonuses are platform-funded by default (Q2 confirms). |

## 4. User stories

- **Admin**: create a challenge (name AR/EN, country, dates, eligible types, category scope); add tier tables per category (copy default to categories); preview leaderboard; cancel before end; approve settlement report; manage featured marketers.
- **Marketer**: sees active challenges on dashboard with progress bar per category ("62 sales — tier 2; 88 to tier 3"), current earnings estimate, leaderboard rank (optional, masked names); notification on tier reached; award lines in earnings.
- **Vendor**: no action; sees nothing new unless Q2 makes vendors fund the uplift (then a statement line).
- **Customer**: sees featured marketers on the homepage block.

## 5. Data model (additive)

- `marketer_challenges` (`id`, `country_id`, `currency`, `name_ar`, `name_en`, `description_ar/en`, `starts_at`, `ends_at`, `marketer_types` json, `category_scope_mode`, `category_ids` json, `status` enum `draft, scheduled, active, evaluating, settled, cancelled`, `settle_after_at`, `created_by_admin_id`, timestamps).
- `marketer_challenge_tiers` (`id`, `marketer_challenge_id`, `category_id` null, `from_units`, `to_units` null, `commission_rate_pct` null, `per_unit_bonus_amount` null, `fixed_bonus_amount` null, `homepage_feature_days` null, `sort_order`).
- `marketer_challenge_progress` (`id`, `marketer_challenge_id`, `marketer_id`, `category_id` (bucket), `units_provisional`, `units_confirmed`, `current_tier_id` null, `updated_at`) — denormalised for dashboards, recomputed by job.
- `marketer_challenge_awards` (`id`, `marketer_challenge_id`, `marketer_id`, `category_id`, `units_counted`, `tier_id`, `rate_uplift_amount`, `per_unit_bonus_amount`, `fixed_bonus_amount`, `total_amount`, `currency`, `status` enum `calculated, approved, credited, released, reversed`, `wallet_tx_id` null, `calculation` json (unit-level breakdown), timestamps).
- `homepage_featured_marketers` (`id`, `country_id`, `marketer_id`, `starts_at`, `ends_at`, `source_type` challenge|manual, `source_id` null, `is_active`).
- `ledger_entries.account_type` enum extension: `marketer_incentive_expense`.

## 6. Backend

- `Marketer\ChallengeService` (new): CRUD, validation (tiers contiguous, no overlap, `from ≥ 1`), status transitions.
- `Marketer\ChallengeProgressService` (new): counts units per D3 from `marketer_campaign_conversions` (+ order placed_at, item category); idempotent recompute.
- `Marketer\ChallengeSettlementService` (new): computes awards per D4/D5 with unit-level breakdown; posts wallet + ledger; handles clawbacks.
- Jobs: `RefreshChallengeProgressJob` (hourly while active), `CloseChallengesJob` (every 15 min: active → evaluating at `ends_at`), `SettleMarketerChallengesJob` (daily 03:40, after conversion approval jobs), `ExpireFeaturedMarketersJob` (daily).
- Hook: `MarketerConversionReversalService` notifies `ChallengeSettlementService::onReversal()` for settled challenges.
- Page builder: new block type `featured_marketers` (country-aware, reads active `homepage_featured_marketers`), API resource for the storefront.
- Permissions: admin `marketer_challenges.view`, `marketer_challenges.manage`, `marketer_challenges.settle`.

## 7. Money flow & ledger

Award credit (per award, award currency):
- Dr `marketer_incentive_expense` (platform) total
- Cr `marketer_payable` (marketer) total
`reference_type = marketer_challenge_award`. Wallet: `pending_balance += total` on credit; release after `marketer_payout_clearing_days` (existing job extended to award rows or a sibling job).
Clawback: reverse group for the unit's share; wallet debit from pending or balance (existing reversal pattern).
If Q2 = vendor funds the % uplift: Dr `seller_payable` (vendor) instead of the expense account for the uplift part only; shown on vendor statement as "Challenge commission uplift — {challenge}".
Never sum awards across currencies: a challenge has one country/currency; reports group by currency.

## 8. APIs

- Marketer web/API: `GET /challenges`, `GET /challenges/{id}` (tiers, progress, leaderboard), `GET /earnings?type=challenge`.
- Admin: CRUD `challenges`, `challenges/{id}/tiers`, `challenges/{id}/preview`, `challenges/{id}/settlement` (review + approve), `featured-marketers` CRUD.
- Storefront: page-builder block payload `featured_marketers[] {name, avatar, slug, badge}`.

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers*: `Admin / Challenge form + tier table`, `Admin / Settlement review`, `Marketer / Challenge progress card`, `Marketer / Leaderboard`, `Storefront / Featured marketers block`.
- Admin: form with category scope picker and a tier table per category (columns: from, to, %, amount per unit, fixed bonus, homepage days); "copy default tiers to…" action; settlement page with per-marketer breakdown and export (Excel/PDF like other exports).
- Marketer dashboard: progress card per active challenge with category tabs and next-tier hint; earnings list shows "Challenge award".
- Storefront: horizontal carousel of featured marketers (mobile first, RTL).

## 10. Edge cases

- Order placed in period, returned after settlement → clawback (D6).
- Marketer reaches a tier with sales in several categories: counted per category bucket, no mixing (per-category tiers).
- Category moved in the tree mid-challenge: bucket resolved at order time (category snapshot from order item).
- Challenge edited while active: only `ends_at` extension and name/description; tiers locked once active.
- Two overlapping challenges on the same categories: allowed only if admin confirms; each pays its own difference vs the rate applied (never double the same uplift: the second challenge's "rate applied" includes the first's uplift).
- Marketer suspended before settlement: award held in `calculated` until admin decides.
- Flash-sale marketer bonus already paid on a unit: not counted in "rate actually applied" (it is a separate bonus); allowed to stack.

## 11. Acceptance criteria

1. With tiers 1–50 10%, 51–150 15% + 100 SAR, >150 20% + 7 homepage days, a marketer with 160 units (base 10%) gets, at settlement: 5% uplift on units 51–150, 10% uplift on units 151–160, 100 SAR fixed, and a 7-day homepage feature.
2. With amount tiers (+1 SAR for 51–150, +2 SAR beyond), 160 units → 100 × 1 + 10 × 2 = 120 SAR.
3. A return of one counted unit after settlement claws back exactly that unit's award.
4. Progress card updates within an hour of a new order.
5. Award ledger group balances; wallet pending/balance moves match the existing clearing rule.

## 12. Browser QA

Admin creates a 1-week UAE challenge (AR/EN), tiers for two categories; test marketer places attributed test orders (local data generator / factories); run jobs locally (`php artisan schedule:test` or direct job dispatch); marketer dashboard progress; settlement review page; wallet; homepage block visible on `/uae-ar` and `/uae-en`, mobile and desktop.

## 13. Dependencies

PROMO-ENGINE `ScopeMatcher`; M2-29 (eligible marketers); conversion approval jobs; page builder.

## 14. Risks

- Cost exposure for the platform (uplift on high volume). Mitigation: optional `max_award_per_marketer` and `max_total_budget` on the challenge (included as nullable columns).
- Fraud (self-purchases to reach tiers). Mitigation: count only non-reversed orders after the return window; exclude orders where buyer = marketer account; admin approves settlement.

## 15. Estimate

BE 7 · FE 4 · QA 2.5 · Design 1.5 → **15 dev-days**.

## 16. Open questions for the client

1. **Percentage tiers: marginal or retroactive?** When a marketer passes 50 sales, does 15% apply to sales 51+ only (our default) or to all sales in the period from the first one?
2. **Who pays the extra commission %** (the uplift from 10% to 15%/20%)? Default: the platform, like the fixed bonus. Alternative: the vendor whose product was sold.
3. **Influencers**: they are paid one fixed amount per campaign today and have no per-sale records. Should challenges count influencer sales (we would start recording tracking-only sales for them), or are challenges for affiliates/brokers only?
