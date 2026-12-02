# Project Audit

Audit date: 2026-12-01. Branch `main`, clean tree at start (HEAD `34e5ebd3`).

## Architecture (verified)

| Layer | Location | Notes |
|---|---|---|
| Backend + all panels | `backend/` — Laravel 13, PHP 8.3, Blade + Tailwind 4 + jQuery/DataTables, Vite | One app, panels split by subdomain: `admin.`, `portal.`, `partner.`, `marketer.`, `delivery.`, `carrier.`, `travel-agency.` (routes in `routes/{admin,partner,marketer,…}.php`, APIs in `routes/api_*.php`) |
| Storefront | `frontend/` — Next.js 16, React 19, React Query, next-intl | Feature folders under `src/features/<domain>/…`, RSC-first (see `frontend/CLAUDE.md`) |
| Mobile apps | `partner_app/`, `delivery_app/`, `carrier_app/`, `travel_app/`, `customer_app/` (Flutter) | Out of scope for this document's notes |
| DB | MySQL, 338 migrations; local DB `marketplace_platform_live`, tests on `marketplace_test` | Rule: never edit/remove migrations; additive only |
| Auth | Guards per panel (`admin`, `vendor`, marketer, `customer` JWT); Spatie roles/permissions for admins | Admin routes use permission middleware per section |
| Tests | PHPUnit, `tests/Feature/*` (Contracts, Checkout, Coupon, Fbn, Marketer, …), Playwright config present | Suite shares one test DB |
| Runtime | PM2: `mp-frontend` (Next :3000), `mp-reverb`, `mp-queue` | |

## Key modules relevant to the notes

| Area | Where | Finding |
|---|---|---|
| Checkout pricing / commission | `app/Services/Checkout/CheckoutPricingEngine.php` | Platform commission base is `listing->price` (line 1105), which is also the price the customer is charged, so commission already follows the charged price. **But flash-sale prices are never charged:** `flash_sale_submissions.flash_price` is not used by the cart (`CartService` uses `listing->price`) or checkout; going live only changes statuses (`FlashSaleSchedulerJob`, `TransitionFlashSaleStatusJob`); `quantity_sold` is never incremented and `FlashSaleOrder` rows are never created. The storefront shows a flash-sale badge/countdown with the regular price. M2-16's commission rule therefore depends on flash prices being applied first. Fulfillment models in code: `fbm`, `fbn`, `cross_dock`. |
| Flash sales / campaigns | `app/Services/FlashSaleService.php`, `app/Models/FlashSale.php`, admin `flash-sales` | One min-discount per sale; eligible categories; marketer invitations with extra commission. No campaign type, no fulfillment-model targeting, no per-category minimum. |
| Coupons | `CouponService`, partner `/coupons` | %, fixed, free shipping, BOGO. No quantity tiers (M2-03). |
| Marketers | `MarketerCampaignService`, `MarketerJob`, product-link commission (`app/Services/ProductLink`) | Product-link rule per country + fulfillment model; no per-section rule (M2-22). |
| QR / barcodes | `BrandedQrService`, `GenerateEntityQrCodeJob` | QR images generated per entity URL; no attribution to the admin as promoter (M2-20). |
| Page builder | `PageBuilderService`, `resources/views/admin/page-builder` | `link_url` accepts any URL in ad-image, promo-tile and video-banner blocks (answer to M2-33). |
| AI | `app/Services/Ai/MockAiProvider.php`, `AiProviderFactory`, admin `/ai` | Only a mock provider exists — no real AI integration (M1-09, M2-09, M2-10, M2-35). |
| Soft deletes | 50 models use `SoftDeletes` | Basis for a trash bin (M2-25), no trash UI. |
| Loyalty | referral/loyalty points in `AccountDashboardService`, `ReferralRewardJob` | No in-store purchase flow (M1-02). |
| Vendor document types | `resources/views/admin/vendor-document-types/index.blade.php` | **Root cause M2-32:** `<x-form.input id="dt-code">` renders id `dt-code`, script read `dt_code` → `null.value` TypeError. Fixed. |

## Requirement-to-code status (verified)

Wave-1 items are verified by the implementing workstream; results are folded into [PROGRESS.md](PROGRESS.md) and the final traceability matrix. Wave-2 status below is from code inspection.

| Req | Verified status | Evidence |
|---|---|---|
| M2-32 | Implemented incorrectly → fixed | id mismatch (above) |
| M2-16 | Partial; flash-sale prices are not charged at all, so the campaign commission rule cannot apply yet | `CartService.php:617`, `CheckoutPricingEngine.php:1105`, `FlashSaleSchedulerJob` |
| M2-13 | Partial | single `min_discount` on flash sale request |
| M2-03 | Partial | coupons lack quantity tiers |
| M2-22 | Partial | product-link rules keyed by country + model only |
| M2-09/10/35, M1-09 | Not implemented (mock AI only) | `app/Services/Ai` |
| M2-25 | Not implemented | no trash UI; SoftDeletes present |
| M1-02 | Not implemented | no POS/in-store model |
| M1-11, M1-07 | Not implemented (no category scope field) | no `scope`/`is_global` columns on categories |
