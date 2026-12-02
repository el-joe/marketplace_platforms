# Campaigns, promotions & marketer plans — summary

Written 2026-12-01 (Business Analyst / Solution Architect). Plans only; no code changed. Assumes the in-progress, owner-approved change **FS-LIVE** (checkout charges live flash-sale prices; commission on the discounted price; `quantity_sold` + `flash_sale_orders` written) is merged first.

## Plans

| Plan | Reqs | What it delivers | Builds on (existing code) | BE | FE | QA | Design | Total (dev-days) | Open client Qs |
|---|---|---|---|---|---|---|---|---|---|
| [PROMO-ENGINE.md](PROMO-ENGINE.md) | M2-03, M2-12, M2-13, M2-15, M2-16, M2-17, M2-18 | One campaign engine: type (discount / quantity / both), scope all/selected/all-except (categories, fulfillment, vendors), per-category min (% or amount), listing opt-in with max discount + auto-enrol, quantity offers, live lock + statement labels, dashboard popup with countdown, vendor proposals + admin review, coupon stacking rules | `FlashSale*` models/jobs, `FlashSaleService`, `CheckoutPricingEngine`, coupons, `CampaignFeeService`, paid ad slots | 20 | 15.5 | 8 | 4 | 47.5 | 3 |
| [M2-01-open-affiliate-pool.md](M2-01-open-affiliate-pool.md) | M2-01 | Offers market: vendor publishes listing with commission %, samples, materials; marketer browses and claims → link + QR + code; min-stock guard | `open_to_affiliates`, `joinOpenCampaign()` (no UI today), listing affiliate %/sample quotas, `min_stock_for_campaign`, `MonitorCampaignStockJob` | 6 | 5 | 2 | 1.5 | 14.5 | 2 |
| [M2-02-tiered-gamification.md](M2-02-tiered-gamification.md) | M2-02 | Challenges per country/period with per-category tiers (%, per-unit amount, fixed bonus, homepage feature), settlement after return window, clawbacks | v3 `MarketerCommissionCalculator`, conversions + approval/release jobs, page builder | 7 | 4 | 2.5 | 1.5 | 15 | 3 |
| [M2-04-M2-05-classified-commission-split-and-marketer-list.md](M2-04-M2-05-classified-commission-split-and-marketer-list.md) | M2-04, M2-05 | M2-04 confirmed done (per-section classified commissions); optional per-section classified marketing fee; marketer list of classified items sorted by commission / demand / category with join | `MarketerDefaultCommissionResolver` (tree inheritance), `open_market` rules, `ClassifiedSaleService` | 2 | 2 | 1 | 0.5 | 5.5 | 0 |
| [M2-06-marketing-fees-fulfillment-scope.md](M2-06-marketing-fees-fulfillment-scope.md) | M2-06 | Audit (fees already apply to FBM/FBN/FBP) + "all except" for fixed and variable fees | `MarketingFeeService`, `MarketingFeeController` | 1.5 | 1 | 0.5 | 0 | 3 | 0 |
| [M2-20-admin-promoted-qr-commission.md](M2-20-admin-promoted-qr-commission.md) | M2-20 | Admin-created tracked links/QR for vendor stores/products; platform promotion fee per country × section on attributed sales; three-way attribution precedence | `BrandedQrService`, `ProductLinkAttributionService`, `LastClickAttributionService` | 4 | 2.5 | 1.5 | 0.5 | 8.5 | 2 |
| [M2-22-link-barcode-commission-per-section.md](M2-22-link-barcode-commission-per-section.md) | M2-22 | Product-link commission rules per section (ancestor fallback); tracked classified barcodes on the storefront domain + scan stats | `ProductLinkCommissionRule`, `ProductShareLinkService`, `ClassifiedListingService::generateBarcode()` | 3.5 | 2 | 1 | 0.5 | 7 | 1 |
| [M2-29-influencer-job-section-scoping.md](M2-29-influencer-job-section-scoping.md) | M2-29 | Influencer job enabled + verified; job sections all / selected / all except / none, actually **enforced** (today stored but never read) | `MarketerJob*`, `MarketerType::heldBy()`, `MarketerCampaignService` | 2.5 | 1.5 | 1 | 0.25 | 5.25 | 0 |
| **Total** | 14 reqs | | | **46.5** | **33.5** | **17.5** | **8.75** | **≈ 106** | **11** |

## Recommended order

```
FS-LIVE (teammate, in progress)
 │
 1. Shared ScopeMatcher + M2-29 job scoping ─┐   (small, unblocks 4/5/6/7)
 2. M2-06 marketing fees "all except"        │   (quick win, uses ScopeMatcher)
 3. PROMO-ENGINE P1: M2-16 targeting/type, M2-13 per-category min, M2-15 lock + statement labels
 4. PROMO-ENGINE P2: M2-12 opt-in + auto-enrol, M2-17 dashboard popup
 5. M2-22 link rules per section  ──► 6. M2-20 platform promo links (needs client fee answer)
 7. M2-04/05 marketer classified list ──► 8. M2-01 open affiliate pool (shares the claim flow)
 9. PROMO-ENGINE P3: M2-03 quantity offers / buy-more-save-more
10. M2-02 tiered gamification (after answers Q1–Q3)
11. PROMO-ENGINE P4: M2-18 vendor proposals
```

Parallelism: 3–4 and 9 touch checkout/cart pricing; 5–6 touch `computeMoneySplit()` — do not run those two chains at the same time on the pricing files. 7–8 and 10 live in the marketer module and can run beside the promotions chain. All migrations are additive; enum extensions of `ledger_entries.account_type` (`promotion_fee_revenue`, `marketer_incentive_expense`, `platform_promotion_fee`) should go in **one** new migration.

## Cross-cutting rules applied in every plan

- Additive migrations only; backfills are idempotent artisan commands the owner runs.
- Money per country currency; reports group by currency, never sum across currencies.
- Commission on campaign lines = commission on the charged (discounted) price, before coupons (D1 kept).
- Coupons: one coupon slot per order today (+ affiliate code if stackable). PROJECT_OVERVIEW's "1 platform + 1 vendor coupon" is not what the cart stores; plans keep the current slots and add per-campaign coupon permissions.
- Fulfillment labels follow the marketing-fees convention: FBM = `cross_dock`, FBN = `fbn`, FBP = `fbm`.
- Designs: Figma "Nawy — Client Notes Dec 2026" — frame names proposed in each plan for the designer.

## Findings worth raising now (from the code read)

1. Marketer job sections (`marketer_job_categories`, `marketer_marketer_job_categories`) are saved but **not enforced anywhere** (M2-29).
2. `joinOpenCampaign()` exists but **no route or page** lets an affiliate find and join open campaigns (M2-01 / M2-05).
3. `vendor_listings.affiliate_commission_percentage` is validated and stored but **not used** by the commission engine (M2-01 makes it the offer rate).
4. Classified QR codes point at the **backend** host (`url('/classifieds/…')`) and are untracked (M2-22).
5. `affiliate_promo_codes` has no creator in app code (M2-01 creates them on claim).

## Open questions for the client (all plans)

| # | Plan | Question |
|---|---|---|
| 1 | M2-02 | Percentage tiers marginal (only sales after 50 get 15%) or retroactive (all sales get 15% once past 50)? |
| 2 | M2-02 | Who pays the commission uplift (10% → 15/20%): platform (default) or vendor? |
| 3 | M2-02 | Do challenges include influencers (paid a fixed amount per campaign today), or affiliates/brokers only? |
| 4 | M2-20 | Platform promotion fee: %, fixed per unit or both, and always paid by the vendor? |
| 5 | M2-20 | Can a vendor opt out of being promoted by Nawy with a fee? |
| 6 | M2-22 | Classified barcode rule: what does it discount (campaign fee / future sale commission / nothing — tracking only, default)? |
| 7 | M2-01 | May influencers claim pool offers and be paid per sale? |
| 8 | M2-01 | Must pool codes give the buyer a discount, and who funds it (vendor default)? |
| 9 | PROMO | Cross-product bundles needed now, or same-product quantity offers only? |
| 10 | PROMO | Proposal "% of sales" fee: on sales after discount, deducted from statements (default)? |
| 11 | PROMO | Can Nawy campaigns discount marketers' own listings like vendor listings (default yes)? |
