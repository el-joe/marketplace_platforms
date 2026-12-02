# M2-04 / M2-05 — Classified commission split + marketer list of classified items

Tasks T-0803 (M2-04) and T-0804 (M2-05). Written 2026-12-01.

## 1. Goal and client wording

- **M2-04**: classifieds are always split into sections, and marketer commissions follow that split. «الإعلانات المبوبة دائما تقسم ومن ضمنها تقسيم عمولات المسوقين»
- **M2-05**: the marketer sees every classified item available to promote, sorted by highest commission, best-selling or category. «يرى المؤثر قائمة بجميع المنتجات المتاحة في "الإعلانات المبوبة" مرتبة حسب (الأعلى عمولة، الأكثر مبيعاً، أو الفئة)»

## 2. Current state (verified)

**M2-04 is already implemented** (PROGRESS: T-0803 COMPLETED; dropdown now shows the full classified path):
- Platform defaults per classified category: `marketer_default_commissions` (`category_type = classified`): influencer fixed amount per campaign and commission fee (% + fixed). `MarketerDefaultCommissionResolver` walks **up the classified tree** (a new sub-category inherits its section's values; NULL = inherit, 0 = explicit zero).
- Per-marketer rules: `marketer_commission_rules` scope `open_market` with `category_id` on classified categories; `MarketerCommissionCalculator::profileRule()` walks the classified category chain, then the vertical default (honouring `excluded_category_ids`).
- Classified sale: `ClassifiedSaleService::markSold()` → `CampaignSaleRecorder` with basis = sold price, category = `classified_category_id`.

Remaining gap related to "always split": the **campaign marketing fee** for classifieds is configured per country × vertical only (`marketing_fee_vertical_settings`), not per classified section, while product fees are per category × fulfillment type.

**M2-05 is not implemented**: marketers only see invitations they received (`/campaigns/active`, `/invitations`), peer products and "promoted by others". Open classified campaigns (`open_to_affiliates = true`) can only be joined through `joinOpenCampaign()`, which has no route/page.

## 3. Decisions

| # | Decision |
|---|---|
| D1 | M2-04 is closed functionally. Add only the optional per-section classified **marketing fee** (`marketing_fee_category_settings` style rows for classified categories, nearest-ancestor fallback, then the vertical row) so fees follow the same split as commissions. |
| D2 | "Available" classified items = active, non-expired classified listings in the marketer's country whose live campaign is **open to affiliates** (joinable now), plus listings whose campaign already invited this marketer (flag "Invited"). Listings without a campaign are not shown (no commission possible). |
| D3 | "Highest commission" = the amount **this marketer** would earn if the item sells at its listed price: affiliate = his rate × price; broker = fixed + rate × price; influencer = fixed amount for the campaign (the campaign's snapshot/default). Computed with the same `MarketerCommissionCalculator` (no second formula), net of the commission fee, shown in the listing currency. |
| D4 | "Best-selling": a classified item sells once, so the sort uses **demand** = inquiries + views in the last 30 days, with the seller's sold-via-campaign count as tie-breaker. Label in UI: "Most in demand / الأكثر طلباً". |
| D5 | Category filter = classified tree (section → sub-section), counts per node; respects the marketer's job scope (M2-29). |
| D6 | Joining from the list = the same claim action as the affiliate pool (M2-01) (`joinOpenCampaign()` → link, QR, code). |

## 4. User stories

- **Admin**: (D1) set per-section classified marketing fees; sees the same marketer list in admin preview "as marketer X" (optional, not in estimate).
- **Vendor / classified seller**: no change; their open campaigns appear in the list automatically.
- **Marketer**: open "Classifieds to promote"; filter by section, city, price range; sort by highest commission, most in demand, newest, category; see expected commission per item; join → get link/QR.
- **Customer**: nothing new.

## 5. Data model (additive)

- `marketing_fee_category_settings`: add `category_type` enum `product, classified` default `product` (existing rows = product), nullable `fulfillment_type` for classified rows. Alternative if the unique index blocks it: new table `marketing_fee_classified_category_settings` (`country_id`, `classified_category_id`, `fixed_amount`, `percentage`). Pick after checking the unique index; both are additive.
- No new tables for M2-05. Add index on `classified_listings (country_id, status, classified_category_id)` if missing, and on `classified_inquiries (classified_listing_id, created_at)`.

## 6. Backend

- `MarketingFeeService::calculateForVertical()` → for classified campaigns, look up the classified category row (ancestor walk) before the vertical row.
- `Marketer\ClassifiedOpportunityService` (new): query builder for D2; precomputes the marketer's rate map per classified category (one call per category chain, cached per request) and turns it into an SQL `CASE classified_category_id …` expression so sorting by expected commission paginates in SQL; demand score via subqueries on inquiries and views (or the existing `views_count` column + inquiries count).
- Controller `Marketer\ClassifiedOpportunityController` (`index`, `show`, `join`).
- Permissions: marketer guard; admin `marketer_commission_settings.manage` for D1 (existing permission name used by marketing fees).

## 7. Money flow & ledger

Unchanged: classified conversions on `markSold()` at sold price; postings by `MarketerCommissionPostingService` (Dr `seller_payable` vendor or platform revenue / Cr `marketer_payable` / Cr `platform_commission` fee). D1 only changes the campaign fee amount charged at campaign creation. Sold price and expected commission are in the listing currency; list never totals across currencies.

## 8. APIs

Marketer web: `GET /classified-opportunities?section=&sort=commission|demand|newest|category&city=&min_price=&max_price=`, `GET /classified-opportunities/{listing}`, `POST /classified-opportunities/{listing}/join`. Marketer API mirrors them (JSON with `expected_commission {gross, fee, net, currency}`).
Admin: marketing-fees page gets a "Classified sections" tab (`PUT /marketing-fees/classified`).

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers*: `Marketer / Classifieds to promote (list + filters)`, `Admin / Marketing fees — classified sections tab`.
- Marketer: list with image, title, full section path, city, price, expected commission badge, demand indicator, Join/Invited state; sort dropdown; section tree filter (collapsible on mobile).
- Admin: table section × fixed × % with inherit indicator.

## 10. Edge cases

- Listing sold or expired between list and join → join refused with message; list refreshes.
- Price "negotiable": expected commission uses listed price, label "estimate".
- Marketer with no rule for affiliates → expected commission 0; item still listed but sorted last; show "No commission rule — contact admin".
- Currency: Egypt listings in EGP, UAE in AED — a marketer sees only his country.

## 11. Acceptance criteria

1. A marketer sees only joinable/invited classified items of his country and job scope.
2. Sorting by highest commission orders items by the same net amount the calculator returns (spot-check 3 items).
3. "Most in demand" puts the item with more inquiries in 30 days first.
4. Join returns link + QR and the item flips to "Joined".
5. A classified campaign in a section with its own fee row charges that fee; a sub-section without a row inherits the section's.

## 12. Browser QA

Marketer (affiliate and influencer test accounts): list, filters, each sort, join, AR/EN, mobile. Admin: set section fee; create classified campaign as seller; check fee on quote.

## 13. Dependencies

M2-01 claim component (shared), M2-29 job scoping.

## 14. Risks

Sorting by a computed commission is heavier than a plain column sort — mitigated by the CASE expression and pagination; cache rate maps per marketer for 10 minutes.

## 15. Estimate

BE 2 · FE 2 · QA 1 · Design 0.5 → **5.5 dev-days** (M2-04 fee split 1 day of it).

## 16. Open questions for the client

None blocking. (D4 "best-selling = most in demand" is a reasonable reading because each classified item sells once; the client can rename it.)
