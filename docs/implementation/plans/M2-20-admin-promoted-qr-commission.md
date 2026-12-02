# M2-20 — Platform commission when the admin promotes a vendor's QR / link

Task T-1203 follow-up (answered as feasible in IMPLEMENTATION-DECISIONS, M2-20). Written 2026-12-01.

## 1. Goal and client wording

When the **admin** (Nawy) promotes a vendor's store or product QR/link (ads, social, print), sales that come through it should earn the platform a commission — the opposite of the vendor's own link, which lowers the platform commission.

> «الباركود الذي يروج عنه الادمن لمتجر البائع لو منتج البائع ان يحسب لادمن عمولة»

## 2. Current state (verified)

- QR images per entity: `GenerateEntityQrCodeJob` + `BrandedQrService` write `qr_code_path` on `Product`, `Vendor`, `MarketerProfile`, `MarketerCampaignInvitation`; `Api\QrCodeController` serves product/vendor/marketer QR PNGs. These encode the **public URL** with **no promoter attribution**.
- Vendor own links: `ProductShareLinkService` + `ProductLinkAttributionService` lower the platform commission (M2-22).
- Marketer links: `LastClickAttributionService` (cache, attribution window setting).
- Staff earnings precedent: vendor acquisition agent commission (`VendorAcquisitionCommission`, admin earns on vendor sales) — reporting by admin user exists.
- Nothing lets the platform be a "promoter".

## 3. Decisions

| # | Decision |
|---|---|
| D1 | New **platform promo links**: admin creates a tracked link + QR for a vendor store, a vendor listing/product, or a classified listing, with a label (e.g. "Instagram story 12/12"), channel, optional end date. Created by an admin user (recorded for staff reporting). |
| D2 | Attribution is last-touch across the three link kinds: **marketer link**, **vendor own link**, **platform promo link** — the most recent click inside its window wins for the matching vendor/product. Store links cover every product of that vendor; product links cover that product. Window: per country setting `platform_promo_attribution_days` (default 7). |
| D3 | On an attributed line the platform applies a **platform promotion fee** configured per country × section (same rule shape and section resolution as M2-22: percent of line, fixed per unit, or both). Default = 0 until the client sets values (Q1). The vendor product-link discount never applies to a line attributed to a platform link. |
| D4 | The fee is a separate line from the category commission (`sub_orders.platform_promotion_fee`), shown on the vendor statement as "Nawy promotion fee — {link label}", and deducted in the payout. |
| D5 | Before a vendor can be promoted with a fee, the vendor's signed agreement must include the promotion-fee clause (contract module, M2-30/31 mechanics). Promo links without fee (0) need no clause. |

## 4. User stories

- **Admin**: create promo link/QR for a store or product, download branded QR, see clicks, orders, sales, fee earned per link (per currency); set fee rules per country and section; deactivate a link.
- **Vendor**: sees which sales came from Nawy promotion, the fee per line, and the link label on statements; can see the list of active Nawy promotions of their store (transparency).
- **Marketer**: unaffected except precedence (newest click wins).
- **Customer**: normal browsing; no price change.

## 5. Data model (additive)

- `platform_promo_links` (`id`, `country_id`, `subject_type` vendor|vendor_listing|product|classified_listing, `subject_id`, `vendor_id` null, `label`, `channel` enum social|print|ads|other, `token` unique, `qr_code_path`, `created_by_admin_id`, `starts_at`, `ends_at` null, `is_active`, timestamps).
- `platform_promotion_fee_rules` (`id`, `country_id`, `category_type`, `category_id` null, `fee_type` percent|fixed|both, `fee_percent`, `fee_fixed`, `is_active`, `updated_by_admin_id`).
- `share_link_clicks` (from M2-22) gets `platform_promo_link_id` null.
- `order_items`: `platform_promo_link_id` null, `platform_promotion_fee` decimal default 0, `platform_promotion_fee_snapshot` json null.
- `sub_orders`: `platform_promotion_fee` decimal default 0.
- `ledger_entries.account_type` enum extension: `platform_promotion_fee`.

## 6. Backend

- `PlatformPromo\PromoLinkService` (new): create, token, QR (BrandedQrService), deactivate.
- `PlatformPromo\PromoAttributionService` (new): `recordClick()`; `resolveForCart()` returns lines attributed to platform links after comparing click times with `ProductLinkAttributionService` and `LastClickAttributionService` (single arbiter function used by both services so precedence is in one place).
- `CheckoutPricingEngine::computeMoneySplit()`: add `platform_promotion_fee` per line (computed on the charged line price after campaign discounts, before coupon, like commission), subtract from vendor payout, add to platform net.
- `CheckoutController` persists the new columns; `PayoutCalculationService`, `TransactionFeedService`, `FinancialReportService` read them.
- Refund/cancel: `RefundService`, `OrderCancellationService`, `ReturnRequestService` zero/reverse the fee with the line (same as commission today).
- Permissions: `platform_promo_links.view`, `platform_promo_links.manage`, `platform_promotion_fees.manage`.

## 7. Money flow & ledger

At order capture (inside `postOrderCapture`):
- Cr `platform_promotion_fee` = fee; Cr `seller_payable` (vendor) reduced by the same amount. Group still balances against `customer_payment`.
Refund: proportional reversal in `reversePartialCapture` / `reverseOrderCapture`.
Payout: vendor payout formula gains `− platform_promotion_fee`.
Currency: per order currency; admin link report groups by currency.

## 8. APIs

- Storefront: `GET /p/n/{token}` (track + redirect to store/product/classified page with locale).
- Admin web: `GET|POST /platform-promo-links`, `GET /platform-promo-links/{id}` (stats), `POST /platform-promo-links/{id}/deactivate`, `GET /platform-promo-links/{id}/qr`; `GET|PUT /platform-promotion-fees`.
- Partner: `GET /nawy-promotions` (read-only list + stats for the vendor).

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers & links*: `Admin / Promo links list + create`, `Admin / Promo link stats`, `Admin / Promotion fee rules`, `Partner / Nawy promotions`.
- Admin: create drawer (subject search, label, channel, dates) → shows QR preview + copy link; stats page with clicks/orders/sales/fee per currency; fee rules table per section (same component as M2-22).
- Partner: read-only table; statement label.

## 10. Edge cases

- Vendor link clicked after platform link: vendor link wins (no fee, vendor discount applies); and vice versa.
- Platform link to a store, customer buys from two vendors: only that vendor's lines are attributed.
- Admin listing (platform as seller): no fee (platform already keeps 100%).
- Fee larger than vendor net on a tiny line: capped so vendor payout never goes negative for the line.
- Link expired: click ignored, redirect still works.

## 11. Acceptance criteria

1. A test order through an admin store QR with a 5% UAE rule shows `platform_promotion_fee = 5% × line` on the order item, reduces vendor payout, appears on the vendor statement with the label, and the ledger group balances.
2. A newer marketer click on the same product removes the fee and credits the marketer.
3. Fee 0 (default) → no statement line, stats still counted.
4. Refunding the line reverses the fee.

## 12. Browser QA

Admin creates store link (AR/EN), downloads QR; open link in a fresh session; checkout test order; vendor statement; admin stats; refund the order and re-check.

## 13. Dependencies

M2-22 (`share_link_clicks`, per-section resolution); contract clause (contracts module) before enabling non-zero fees.

## 14. Risks

- Vendor trust: an unexpected fee would cause disputes — D5 (contract clause) and the vendor-visible list mitigate.
- Three-way attribution precedence must be in one place to avoid double benefits.

## 15. Estimate

BE 4 · FE 2.5 · QA 1.5 · Design 0.5 → **8.5 dev-days**.

## 16. Open questions for the client

1. **Fee value and payer:** what does Nawy earn on a sale it brought — a % of the sale, a fixed amount per unit, or both — and is it always paid by the vendor (deducted from the payout, our default)?
2. Should the vendor be able to **opt out** of Nawy promotion of their store/products, or is it accepted for all vendors through the agreement?
