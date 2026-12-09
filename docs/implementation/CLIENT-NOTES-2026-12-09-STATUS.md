# Client notes 9 Dec 2026: status (all items)

Source: `CLIENT-NOTES-2026-12-09-ar.md`. The thread has no item 6. Every item was tested in Chrome (Claude in Chrome) on the local panels, in English and Arabic.

| # | Item | Status | Where |
|---|------|--------|-------|
| 1 | Carriers chosen by admin only | Done | Vendor private shipping companies page and routes removed. |
| 2 | FBN: free up to N units per shipment; removal fee | Done | Admin → FBN → Inbound processing fee ("Free units per shipment"). FBN withdrawals: vendor `/fbn-removals`, admin `/fbn/removals` and `/fbn/removals/settings`. The fee is deducted from the next statement or paid from the wallet. |
| 3 | Nawy loyalty in-person at the merchant | Done | Admin vendor page → "Nawy loyalty in-store". Vendor Orders → "Nawy loyalty sale": earn and spend points. Nawy reimburses spent points on the next payout. Points show on vendor order pages. |
| 4 | Usage guide on every panel page | Done | "Page guide" button in the admin, vendor and marketer top bars (`lang/*/page_help.php`, 261 entries). |
| 5 | Pages that needed "save first" | Done | Shipping method image, product FBT and cost, country payment/shipping/category tabs, flash-sale campaign engine, warehouse default limit, travel unit photos and gateway test connection all work on create. |
| 7 | Payment methods by sub-type/category. Vendor QR on own media, no commission | Done | Admin → Payment Gateways → "Rules by product type & category". Vendor listing → "Promo media with my code" (images ZIP; videos via ffmpeg). Sales via the vendor's own link carry zero commission (setting `vendor_own_link_commission_free`). |
| 8 | Vendor picks ship-to countries | Done | Vendor Profile → Store → "Countries you ship to" (admin can edit too). Enforced at checkout. |
| 9 | International shipping paid by customer | Already in place | Checkout re-prices international groups. |
| 10 | Brand requests | Done | Vendor `/brand-requests`. Admin queue next to Brands. |
| 11 | No vendor quantity control on FBN | Done | Stock adjust is blocked (web and API). The page shows a "Managed by Nawy" lock. Initial quantity is ignored for FBN. |
| 12 | Shipping time per category/model; tailored abayas | Done | Per-offer "Preparation days" (vendor and admin), added to delivery dates. |
| 13 | Product sub-type (General/Global/Nawy Options) | Done | "Product section" on product requests (General/Global for sellers). Approval creates the section placement. |
| 14 | Same product form as admin; subcategories | Done | Vendors and celebrities fill the admin product form. Category → subcategory cascade. Admin "Approve & create product". |
| 15 | Abaya size chart | Already in place | Size guides with an abaya template on the product page. |
| 16 | Hide celebrity products/pages | Done | Admin → Settings → General → "Show celebrity stores…" (off). |
| 17 | Admin changes default cart image | Already in place | Admin → Banners → "Cart Page Banner". |
| 18 | Vendor sets affiliate commission | Already in place | Per listing and per offers-market offer. |
| 19 | Affiliate/sponsored: no buyer discount | Done | Offers-market codes are tracking-only. |
| 20 | Merchant shares AI cost | Done | Admin → Settings → Integrations → AI: mode none/percent/fixed plus monthly caps. Vendor "AI usage & charges" page. Charges are deducted at payout. |
| 21 | Auto-reschedule dropped streams | Done | Heartbeat plus `streams:reschedule-interrupted` every minute. Settings are in General. |
| 22 | Translate and categorise ads in admin | Done | Admin classified listing → Edit (AI translate, category). |
| 23 | Required-field alerts on all forms | Done | `resources/js/shared/required-fields.js`: highlight, translated message, toast, scroll and `*`, plus server-error highlighting. |

## Decisions taken without the client (please confirm)
- **3:** Nawy reimburses the vendor for points spent in-store (setting `loyalty_vendor_redemption_settlement`, can be switched to `vendor_absorbs`). Each vendor must be enabled by the admin.
- **7:** In "Allow only" payment rules, every cart line must match. Vendor-own-link sales are commission-free by default.
- **16:** "Temporarily hidden" = admin switch, off by default.
- **20:** The cost share is global (no per-vendor override). Fixed amounts are in USD, converted with the admin currency rates.
- **21:** Dropped after 2 minutes without a heartbeat. Rescheduled +15 minutes. Ended after 3 automatic reschedules.
