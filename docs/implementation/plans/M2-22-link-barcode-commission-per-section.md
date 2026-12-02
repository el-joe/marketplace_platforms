# M2-22 — Link / barcode commission per section (products + classified barcodes)

Task T-0805. Written 2026-12-01.

## 1. Goal and client wording

The product-link / QR commission rule (the platform lowers its commission when the vendor brings the buyer with its own link or barcode) must be set **per section**, for products and also for **classified barcodes**.

> «في عمولة رابط / باركود: في المنتجات وايضا في باركودات الاعلانات المبوبة حسب كل قسم نوع خصم محدد»

## 2. Current state (verified)

- `product_link_commission_rules` (`ProductLinkCommissionRule`): per **country**, `fulfillment_models` (fbm / fbn / cross_dock), `discount_type` (`percent` of platform commission, `fixed` per unit, `both`, `zero` = whole commission waived), `discount_percent`, `discount_fixed`, `attribution_window_days` (7 default, 90 max), `is_active`. Admin page `admin/product-link-commission` (`ProductLinkCommissionRuleController`, permission `product_link_commission.view/manage`), one rule per country.
- Attribution: `ProductShareLinkService` signs vendor+listing tokens (link / QR channel); `Api\ProductLinkTrackingController` records the click; `ProductLinkAttributionService::resolveForCart()` picks lines (vendor's own listing, same product, inside the window, no newer marketer click). `CheckoutPricingEngine::computeMoneySplit()` (~L523) lowers that line's commission by `rule->discountOn()`.
- **No section dimension**: `resolveForCart()` loads the first active rule of the country.
- **Classified barcodes**: `ClassifiedListingService::generateBarcode()` writes a QR to `classified_listings.barcode_path` pointing at `url('/classifieds/{listing_number}')` — the **backend** host, not the storefront `FRONTEND_URL` (same class of bug as X-02), and with no tracking. Classified sales happen off-platform (`ClassifiedSaleService::markSold()`), so the platform takes **no sale commission** on classifieds that a "discount" could reduce.

## 3. Decisions

| # | Decision |
|---|---|
| D1 | Rules become **per country × section**: new nullable `category_id`. A row with `category_id = NULL` is the country default (today's row). Resolution per cart line: nearest ancestor category with an active rule that covers the line's fulfillment model, else the country default. |
| D2 | Each section rule keeps the full existing shape (models, type, %, fixed, window). The attribution window used for a click is the longest active window in the country (as today `retentionDays()`), the check per line uses the matched rule's window. |
| D3 | Classified barcodes: regenerate them to a **signed, tracked storefront URL** (`/{country}-{lang}/classifieds/{slug}?s=…&c=qr`) with a click record per scan (section, listing, seller, channel), and a backfill command for existing listings (`classifieds:regenerate-barcodes`, idempotent, owner runs it). |
| D4 | The **benefit** of a classified barcode rule per section is held behind Q1, because there is no platform sale commission on classifieds today. The data model stores the same rule shape with `category_type = classified`, and tracking/reporting ships now; the money effect is switched on once Q1 is answered. |

## 4. User stories

- **Admin**: add a section rule (e.g. Electronics: 50% off commission for FBP only; Fashion: fixed 2 AED per unit); see rules tree with inherited default; for classifieds, add per-section barcode rules and see scan stats.
- **Vendor**: on the listing page, sees "Share link / QR — your commission discount for this section: …" (resolved rule text); classified seller downloads the new QR and sees scan count.
- **Marketer**: unaffected (a newer marketer click still wins).
- **Customer**: unaffected.

## 5. Data model (additive)

- `product_link_commission_rules`: `category_type` enum `product, classified` default `product`; `category_id` uuid null; drop nothing; new index (`country_id`, `category_type`, `category_id`, `is_active`). If a unique index on `country_id` exists, add a new composite unique and leave the old index (cannot be dropped under "never edit migrations" without a new migration — a new migration that drops the single-column unique is additive-safe; confirm with owner first).
- New `share_link_clicks` (`id`, `subject_type` vendor_listing|classified_listing|vendor_store, `subject_id`, `owner_type`, `owner_id`, `country_id`, `category_type`, `category_id`, `channel` link|qr, `session_id_hash`, `created_at`) — persistent stats (today clicks live only in cache).
- `classified_listings`: `barcode_version` smallint default 1 (2 = tracked URL).

## 6. Backend

- `ProductLinkAttributionService::resolveForCart()`: load the country's active product rules once, resolve per line via category chain (cache category ancestors per request).
- `ProductLinkCommissionRuleController`: index tree + CRUD for section rules (`store`, `update`, `destroy`).
- `ClassifiedShareLinkService` (new, mirrors `ProductShareLinkService`): token, URL on `FRONTEND_URL`, QR via `BrandedQrService`.
- `Api\ClassifiedLinkTrackingController` (new): records the scan (cache + `share_link_clicks`).
- Command `classifieds:regenerate-barcodes` (chunked, idempotent).
- Snapshot of the applied rule (`snapshot()`) stored on the order item as today, now including `category_id`.

## 7. Money flow & ledger

Products: unchanged mechanism — the platform commission on the attributed line is lowered by the matched section rule; `platform_commission_after_discount` and the vendor payout reflect it; ledger `postOrderCapture` uses the lowered commission. Refund/cancel reverse with the order. Classified: no money effect until Q1. Per country currency.

## 8. APIs

- Storefront: `GET /classified-link/{token}` (track + redirect), unchanged product tracking endpoint.
- Partner: `GET /listings/{id}/share` returns link, QR and the resolved rule text.
- Admin web: `GET|POST|PUT|DELETE /product-link-commission/rules`.

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers & links*: `Admin / Link commission — section rules`, `Partner / Share link card`.
- Admin: country selector → default rule card + section rules table (category path, models, type, value, window, active) + "Classified barcodes" tab with the same table over the classified tree and a scans column.
- Partner: share card on listing and classified detail with resolved rule and scan counts.

## 10. Edge cases

- Two rules on sibling sections; product in both via extra category (M1-11 later): use the product's primary category.
- Rule deactivated after the click, before checkout: no discount (rule read at checkout).
- Marketer click after vendor click: marketer wins (unchanged).
- Old classified QR codes already printed: the old URL keeps working (redirect from backend `/classifieds/{number}` to the storefront) but is untracked; sellers are told to download the new code.

## 11. Acceptance criteria

1. With a UAE default "percent 20%" and an Electronics rule "zero", a vendor-link sale of a phone pays no commission; a vendor-link sale of a shirt pays 80% of the commission.
2. A sub-category without its own rule inherits the nearest parent rule.
3. A new classified QR opens the storefront listing (AR/EN) and the scan is counted in admin and seller views.
4. Existing country rules keep working without edits.

## 12. Browser QA

Admin rules page (AR/EN); partner share card; scan the product QR (open URL) in a fresh session, add to cart, checkout test order, inspect order item commission; classified QR open + scan count.

## 13. Dependencies

None hard. M2-20 builds on `share_link_clicks` and the per-section resolution.

## 14. Risks

Category-chain resolution on every checkout line — cache ancestors per request. Regenerating many classified QR images — queued, chunked.

## 15. Estimate

BE 3.5 · FE 2 · QA 1 · Design 0.5 → **7 dev-days**.

## 16. Open questions for the client

1. **Classified barcodes:** classified sales happen outside the platform, so Nawy earns no sale commission there. When a buyer comes through the seller's own classified barcode, what should the per-section rule reduce — (a) the seller's campaign marketing fee for that section, (b) a future classified sale commission, or (c) nothing (tracking and statistics only)? Default until answered: (c).
