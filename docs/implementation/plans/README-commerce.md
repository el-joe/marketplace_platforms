# Commerce and catalog plans — summary (client notes Dec 2026)

Written on 2026-12-01 from the client notes (`../SOURCE-REQUIREMENTS-ar.txt`), the owner decisions (`../CLIENT-DECISIONS-2026-12-01.md`) and an inspection of the current code. Each plan lists the real files and tables it reuses. UI frames go to the Figma file **"Nawy — Client Notes Dec 2026"**. Every schema change is an additive migration only (no edits to existing migrations).

## Summary

| Item | Plan | Size | Estimate (dev-days) BE / FE / QA / Design (+other) = total | Depends on | Open Qs | Order |
|---|---|---|---|---|---|---|
| X-04 Duplicate categories | [X-04-duplicate-categories-cleanup.md](X-04-duplicate-categories-cleanup.md) | S–M | 2 / 0.5 / 1 / 0 (+0.5 admin data) = **3.5** | Run before M1-11 | 1 | 1 |
| X-03 Egypt homepage content | [X-03-egypt-homepage-content.md](X-03-egypt-homepage-content.md) | S | 0.5 / 0.5 / 0.5 / 0.5 (+1 content) = **3** | M1-07 optional | 1 | 2 |
| M2-34 Abaya size on product page | [M2-34-abaya-size-on-product-page.md](M2-34-abaya-size-on-product-page.md) | M | 1 / 3.5 / 1 / 1 (+1 catalog data) = **7.5** | Client size values | 1 | 3 |
| M1-11 Category scopes + filter/sort + extra placement | [M1-11-category-scopes.md](M1-11-category-scopes.md) | L | 4.5 / 5.5 / 2 / 1 = **13** | X-04 | 2 | 4 |
| M1-07 Homepage quick entries | [M1-07-homepage-quick-entries.md](M1-07-homepage-quick-entries.md) | M | 1.5 / 3 / 1 / 1 = **6.5** | M1-11 (Global tile) | 0 | 5 |
| M1-01 Cart upsell of Nawy Options | [M1-01-cart-upsell-nawy-options.md](M1-01-cart-upsell-nawy-options.md) | M–L | 2.5 / 3.5 / 1.5 / 1 = **8.5** | none (M1-11 nice to have) | 1 | 6 |
| M1-04 FBN inbound processing fee | [M1-04-fbn-inbound-processing-fee.md](M1-04-fbn-inbound-processing-fee.md) | M | 3 / 1.5 / 1.5 / 0.5 = **6.5** | none | 2 | 7 |
| M2-07 FBN minimum price / vendor pays delivery | [M2-07-fbn-minimum-price.md](M2-07-fbn-minimum-price.md) | M | 4 / 2 / 2 / 0.5 = **8.5** | M2-28 (done) | 3 | 8 |
| M2-25 Admin trash bin | [M2-25-admin-trash-bin.md](M2-25-admin-trash-bin.md) | L (+ phase 2) | 6 / 3 / 2.5 / 1 = **12.5** (+3–4 phase 2) | none | 2 | 9 |
| M1-02 In-store purchases + loyalty | [M1-02-in-store-loyalty.md](M1-02-in-store-loyalty.md) | XL (4 phases) | 16 / 13 / 6 / 4 = **39** | Client answers before phase 2 | 4 | 10 (phase 1 can start now in parallel) |
| **Total** | | | **41 / 36 / 19 / 10.5 (+2) = 108.5** | | **17** | |

FE above includes the admin/partner Blade work, the Next.js storefront and the Flutter `customer_app` where relevant. Phase 2 of the trash bin (adding soft-delete to entities that are deleted permanently today) is not in the total.

## Recommended build order and streams
Four streams can run in parallel without touching the same files:

1. **Catalog stream:** X-04 → M1-11 → M1-07 → M1-01. X-03 and M2-34 can be slotted into gaps.
   - Clean the duplicates first, so scopes are not assigned to categories that will be merged.
   - The Global tile in M1-07 needs the scopes from M1-11.
2. **FBN fees stream:** M1-04 → M2-07.
   - Both change vendor payout statements (`PayoutCalculationService`, `partner/payouts/show.blade.php`), so they run one after the other.
3. **Platform stream:** M2-25 trash bin. It is independent; X-04's merge uses it if it is ready.
4. **Loyalty stream:** M1-02 phase 1 (points ledger and a loyalty programme per country) can start now. It also fixes current online gaps: points are given before returns close, are never taken back on refunds, and one global rate is applied across currencies.
   - Phases 2–4 (stores, cashier screen, redemption, reports) start after the client answers.

**Files more than one stream changes:**
- Checkout/shipping code is changed by M1-01 (`CheckoutService`, attribution column), M2-07 (`ShippingFeeCalculator`) and M1-02 (redemption, `RefundService`). Merge these in sequence and run the Checkout, Refund and Shipping feature tests after each one.
- Category code is changed by M1-11 and X-04 (`Category`, `ListingQueryService`, `RecalculateCategoryStatsJob`). Keep both in the catalog stream.

## Top open questions for the client (all 17 are in the plans)
1. **M1-02:** Are the stores only Nawy-owned branches, or vendors' shops too? Do they already use a cash-register (POS) system we should connect to instead of building our own cashier screen? Should in-store sales take stock from the same inventory as the website?
2. **M1-02:** Confirm the default points rules per country: earn rate, point value, minimum, expiry and tiers.
3. **M1-04:** How is the fee charged (per shipment, per unit or per kg), and how much per country? Does the free window follow the date the goods are received (recommended)?
4. **M2-07:** Which default policy: refuse prices below the minimum, or accept them with the vendor paying the delivery fee? What happens to listings already live below a new minimum?
5. **M1-11:** Is "Global (عالمي)" just a grouping the admin chooses (recommended), or must it be tied to cross-border products?
6. **M2-25:** Which entities that are deleted permanently today must become restorable, and what default retention period?
7. **X-04:** Are «المنزل» / «المنزل والمعيشة» and «البقالة» / «البقالة والطعام» the same category (merge) or different (rename)?

## Main code facts these plans rely on
- `CartRecommendationService` and its `/cart/recommendations` endpoint already exist but are not shown anywhere on the storefront. The cart page shows only sponsored products, and only on desktop.
- Categories have no scope columns, and a product has exactly one category (`products.category_id`).
- Loyalty is one number per customer (`customers.loyalty_points`) with no history. The customer QR code only contains the referral link, so it cannot be used to identify a customer in a store.
- FBN inbound receiving happens in `Admin\FbnController::receiveInbound`. Storage fees reach payouts through `PayoutCalculationService`. The `inbound_shipments` tables are not used.
- "Vendor pays delivery" already exists (`vendor_covers_delivery` → `ShippingFeeCalculator` step 13 → `sub_orders.vendor_contribution_amount` → payout).
- 41 models use `SoftDeletes`. Nothing records who deleted an item, and many admin entities (banners, coupons, flash sales, …) are deleted permanently.
- The product page already shows size chips for variant attributes. The abaya product is set up without a size variant, and made-to-measure values are entered when adding to cart or in the cart.
- No category-merge tool exists. About 30 tables reference `category_id`.
