# Test Report

Date: 2026-12-01. Per the owner's instruction, verification is done in the browser (Claude in Chrome), not with Pest/PHPUnit.

## Setup used
- Local DB `marketplace_platform_live` (dev machine). Fresh test accounts were created: `e2e.admin@nawy.test` (super_admin), `e2e.vendor@nawy.test` (owner login on TechZone Electronics, UAE), `e2e.customer@nawy.test` (UAE, one test address). Credentials: `backend/tests/admin/.auth/e2e-credentials.env` (git-ignored).
- Panels served on `*.noon.localhost:8099` (`APP_DOMAIN=noon.localhost php artisan serve`, no file changes). Storefront: `next dev` on `localhost:3000` against the local API (`.claude/launch.json` → `storefront-local-api`).

## Browser results (Claude in Chrome / built-in browser)

| Req | Check | Result |
|---|---|---|
| M2-32 | New + Edit open the modal, create and update save | ✓ (also found + fixed a 2nd bug: blank "max file size" caused an SQL error) |
| M1-05 | FBN storage fees, FBN inbound, wishlists, returns, packaging: Excel/CSV/Word download + PDF print view | ✓ 20/20 |
| M2-24 | Brand created with logo in one step; logo shows on edit | ✓ |
| M1-03 | COD min/fee fields in gateway modal; saved values persist; checkout shows COD disabled with "requires a wallet balance of at least 50 AED"; clearing the minimum re-enables COD | ✓ |
| M1-12 | COD-only product → checkout offers only COD with note | ✓ |
| M2-28 | Listing create: fulfillment select (FBN, FBP; FBM hidden without third-party warehouse) | ✓ |
| M2-26 | Partner history "View contract text" opens the signed version; admin vendor contract view 200 for own, 404 for other vendor | ✓ |
| M2-27 | Admin toggle present; with permission off, partner abaya chart is read-only with notice | ✓ |
| M2-31 | Vendor with an unsigned applicable agreement is redirected to the mandatory Seller Agreement screen | ✓ |
| M2-04 | Marketer settings shows "Parent › Child" classified paths | ✓ |
| M2-19 | Voucher form has image upload; gift-card pages load | ✓ (page level) |
| M2-23 | Admin + partner warranty purchase pages load | ✓ (page level, no local purchases) |
| M1-06 | Packaging requests / returns pages load | ✓ (page level, no images in local data) |
| M1-13, M1-08, M2-14, X-01, X-03 | Storefront | ✓ (by hand + 6/6 Playwright storefront run earlier) |
| X-05 | `/deals` route | ✓ route; local home has no Mega Deals block, so list is empty |

## Not verified in a browser
- M2-30 portal sign-up flow (latest agreement + country restriction) — needs a full new-vendor registration.
- X-02 marketer invitation links — needs a marketer account with accepted invitations.
- COD non-receipt fee button — needs a COD order with a refused/not-home delivery.
- Storefront `/my-warranties`, gift-card QR in the customer dialog — no purchases in local data.
- T-0704 (commission on discounted price) — not implemented yet.

## Other runs
- PHPUnit (before the switch): Marketer settings 10/10 ✓, export test 5/5 ✓, Contracts 168 ✓ / 2 ✗ (fixed after, not re-run). New PHPUnit tests were written but not run.
- Static: `php -l`, Pint, `route:list`, `view:cache`, `tsc`, eslint clean; backend assets rebuilt.

## Test data left in the local DB
Test accounts above, document type `e2e_test_doc` (renamed "E2E Test Document Edited"), brand "E2E Logo Brand", one cart item + address for the test customer. COD settings and the COD-only flag were reset after testing.

## Known issues (pre-existing, not changed)
- Fulfillment naming differs: `MarketingFeeType` (fbm→FBP, cross_dock→FBM) vs checkout `shipping_type` (cross_dock→fbp). The listing select shows "FBP (fbm)".
- React hydration warnings on the storefront header and product cards (nested `<button>`).
- `GiftCardService::generateBatch` drops storefront fields; admin gift-card datatable columns mismatch.
- Profile-edit form still offers "Prefer not to say".
