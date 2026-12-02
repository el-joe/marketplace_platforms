# Stream: partner (vendor panel, seller portal, POS)

Date: 2026-12-02. Scope per brief: `layouts/{partner,portal,pos}`, `components/partner-*`, `components/portal/**`, views under `partner/ vendor/ portal/ pos/`, presentational JS under `js/{partner,pos}`, `css/redesign/{partner,portal,pos}.css`. No controllers, routes, requests, models, lang files, seeders or migrations touched. No git state changes.

## 1. Files changed (and why)

### Vendor panel (partner.)
| File | Change |
|---|---|
| `resources/views/layouts/partner.blade.php` | New shell: `body.partner-shell`, `.pn-app` flex (rail + main column), main scrolls, content max-width 1440, flash messages restyled (same `session('success'/'error')`), Inter + Cairo from Google Fonts, `theme-color`. All stacks/sections (`head`, `styles`, `scripts`, `title`, `page-title`, `content`), `window.trans`/`window.t`, payout-hold banner unchanged. |
| `resources/views/partner/partials/sidebar.blade.php` | White rail (`#sidebar`), brand mark, collapse button (`#sidebar-toggle`), menu search (`#sidebar-search` / `#sidebar-search-empty`), regrouped nav (table §2), backdrop `#sidebar-backdrop`. Same `@php` block (badge queries), same conditions, same routes. 5 hard-coded labels now use existing translation keys. |
| `resources/views/partner/partials/topbar.blade.php` | Sticky 64 px bar (`#topbar`), working drawer button `#mobile-menu-btn` (was a dead placeholder), title + optional `@section('breadcrumb')`, optional `@section('topbar-search')` slot, AR/EN pill (same `#form-locale-ar/en`, `#lang-btn-ar/en`, same POST), `<x-notification-bell guard="vendor">`, account menu with the same 3 entries (incl. the two existing `href="#"` links) and logout form. Physical `text-right`/`flex-row-reverse` by `$isAr` replaced with `text-start`. |
| `resources/views/components/partner-nav-group.blade.php` | Renders `.nav-group` (+ `is-open` when a child is active) so `resources/js/components/layout.js` (already imported by `js/partner/app.js`) handles toggle + search. **Auto-open detection now looks for `data-nav-active="1"`**, which `partner-nav-item` prints from the very same `request()->routeIs()` boolean that styles it active (previously it searched the class string `bg-yellow-400/10`). |
| `resources/views/components/partner-nav-item.blade.php` | Same props + new optional `match` (extra `routeIs` patterns, presentation only — `href` is always `route($route)`). Prints `data-nav-active`, `aria-current`, `data-nav-search`, `title` (tooltip in collapsed rail). |
| `resources/views/components/partner-stat-card.blade.php` | Same props/colour map; design-system KPI layout (label → value, icon chip at end, tabular numbers, wraps on phones). Now merges extra attributes. |
| `resources/views/partner/dashboard.blade.php` | Cards `rounded-xl`, emoji ⚠/⭐ replaced by heroicon / plain "/ 5", `.btn-danger btn-sm` for the SLA CTA, quick actions on one teal style, recent-orders table → `.table-responsive` + `.table-base` (fixes hard-coded `text-right` headers in EN), empty state → `<x-empty-state>`. Fixed double-escaped KPI titles (`Today&#039;s Orders`) by passing `:title`. Same links, same data, `#revenue-chart` kept (now in a fixed-height wrapper). |
| `resources/views/partner/dashboard-classified.blade.php` | Same treatment (table-base, empty state, `pr-4` physical padding removed, `:title`). |
| `resources/views/partner/inventory/index.blade.php` | Only `title="{{ }}"` → `:title` on the 4 stat cards (double-escape fix). |
| `resources/js/partner/dashboard.js` | Chart colours → brand teal; labels/ticks formatted in page language (was always `ar-SA`), `maintainAspectRatio:false` to fill the wrapper. Same data source `window.DASHBOARD`. |
| `resources/js/partner/datatable.js`, `orders.js`, `listings.js` | Class strings only: active pagination button and loading spinner yellow → teal. |
| 31 partner/vendor views (list below) | `<th>` physical `text-right`/`text-left` → `text-start` in files that used only one direction (5 files with mixed directions left untouched). |
| ~20 partner/vendor views | Primary CTAs in `bg-blue-600` / `bg-emerald-600` / `bg-indigo-600` / noon `bg-yellow-400` → `bg-primary-600` (+ `text-white`, `hover:bg-primary-700`); active tab underline `border-yellow-400 text-yellow-600` → teal; input focus rings `focus:ring-yellow-400/40`, `focus:border-yellow-400` → teal. Excluded on purpose: `listings/create` contract-language buttons (JS toggles `bg-blue-600`), status/semantic colours (pause = yellow, success = green, rating star), `auth/*` and `suspended` stand-alone pages. |
| `resources/css/redesign/partner.css` | All shell styles (rail, groups, collapsed rail, mobile drawer, top bar, account menu, flashes, `table-base` logical alignment) scoped to `body.partner-shell`, plus overrides that neutralise the admin dark-rail rules in `shell.css` that also match `#sidebar` (see §6). |

`<th>` alignment files: ad-bookings/index, ads/index, change-requests/index, developer/index, flash-sales/show, fulfillment/index, inventory/{index,low-stock,out-of-stock,movements}, listings/{index,show}, marketer_campaigns/{index,show}, orders/index, packaging-supplies/show-request, payouts/{index,show}, performance/index, returns/index, roles/index, subscription/index, support/index, team/index, warehouses/transfers/index, vendor/promotion_requests/{index,show}, vendor/product_certifications/index.

CTA/tab/focus files: ai-tools/index, classifieds/{index,show}, contracts/{pending,preview,signed}, legal/{index,agreement}, profile/index, wallet/index, orders/{index,show}, flash-sales/{index,show}, coupon-participation/index, listings/{index,show,create,edit}, ads/{index,show}, ad-slots/show, tools/weight-calculator, developer/index, size-guides/{index,form}, marketer_campaigns/index, bank-accounts/index, shipping-companies/index, inventory/index, vendor/coupons/{index,create}, vendor/promotion_requests/{index,create}, vendor/product_certifications/index.

### Seller portal (portal.)
| File | Change |
|---|---|
| `resources/views/layouts/portal.blade.php` | Inter + Cairo (Google), removed inline Figtree/Cairo body style (fonts now follow `[dir]`), `body.portal-shell`, `#scroll-top` teal with white icon (was teal + near-black, poor contrast) + aria-label. |
| `resources/views/portal/register.blade.php`, `portal/register/step-1..5.blade.php` | Vendor sign-up wizard → calm light funnel: gray-50 page, centred white card with border, teal stepper (current = solid teal, done = teal outline + check, upcoming = gray), light inputs with teal focus, teal primary buttons with white text, light error/notice colours. Pure class substitutions; every `data-portal-section`, `x-model`, `@click`, `:disabled` expression, `data-testid="classified-account-notice"`, `window._routes` untouched. |
| `resources/views/components/portal/choice-screen.blade.php`, `portal/join.blade.php` | Noon yellow `#feee00` → brand teal (selected card border, check badge, Continue button, focus rings, status alert); `pr-5/pl-5` by locale → `ps-5`. |
| 16 more portal views/partials (travel-agency-register, open-souq, blog/index, product-listings, advertise-request-form, section-landing, …) | Every `#feee00` accent → teal tokens; every `[#0F807E]`/`[#0c6665]` arbitrary class → `primary-*` tokens; teal buttons that used near-black text now use white text. |
| `resources/css/redesign/portal.css` | `#scroll-top` focus ring; RTL select chevron moved to the inline-end side. |

### POS (pos.)
| File | Change |
|---|---|
| `resources/views/layouts/pos.blade.php` | Tokens instead of hex (`primary-800`, `gray-100`, `brand-yellow`), Inter + Cairo (Google), header wraps and the nav becomes its own scrollable row on phones, active item gets `aria-current` + yellow underline. Adds `<template id="pos-ask-dialog">` (masked PIN / reason dialog markup with server-rendered labels). |
| `resources/js/pos/app.js` | `posAsk(kind)` replaces the 3 `window.prompt()` calls (void reason, supervisor PIN ×2). Same contract as `prompt()`: resolves the typed string on confirm (Enter or button), `null` on Cancel / Esc / backdrop; falls back to `prompt()` if the template is missing. Call sites unchanged otherwise (`if (!reason) return;`, `if (entered) { … }`). |
| `resources/views/pos/**` (sale, sales/{index,refund}, shift/*, auth/{login,stores}) | Exact-match hex arbitrary classes → tokens (`#06807F`→primary-600, `#11535F`→primary-800, `#7E859B`→gray-500, `#E5E5E5`→gray-200, `#F3F4F8`→gray-100, `#F8B200`→brand-yellow, `#F36302`→brand-coral, `#E4F1EE`→primary-50, `#404553`→gray-700, `#0E0E0E`→gray-950). Semantic hexes (red `#E12413`, green `#38AE04`, status chips) kept. Login: Google fonts, solid deep-teal background instead of gradient. `data-testid`s untouched (sale screen still exposes 9). |
| `resources/css/redesign/pos.css` | Hidden scrollbar for the phone nav row. |

## 2. Vendor nav mapping (every original item kept, same condition, same route)

PV = `$isProductVendor`, CV = `$isClassifiedVendor`. "Same users" = the item is rendered under exactly the same Blade condition as before.

| # | Item | Route | Original group | New group | Condition | Same users? |
|---|---|---|---|---|---|---|
| 1 | Home | partner.dashboard | Main | (top, ungrouped) | always | yes |
| 2 | Notifications | partner.notifications.index | Main | (top, ungrouped) | always | yes |
| 3 | Performance | partner.performance.index | Other | (top, ungrouped) | PV | yes |
| 4 | My Orders | partner.orders.index | Sales | Orders | PV | yes |
| 5 | Returns | partner.returns.index | Sales | Orders | PV | yes |
| 6 | Warranty Claims | partner.warranty-claims.index | Sales | Orders | PV | yes |
| 7 | Warranty Purchases | partner.warranty-purchases.index | Sales | Orders | PV | yes |
| 8 | Carrier Claims | partner.claims.index | Sales | Orders | PV | yes |
| 9 | Disputes | partner.disputes.index | Sales | Orders | PV | yes |
| 10 | Listings | partner.listings.index | Catalog | Catalog | PV | yes |
| 11 | Product Requests | partner.product-requests.index | Catalog | Catalog | PV + `can('listings.view')` | yes |
| 12 | Size Guides | partner.size-guides.index | Catalog | Catalog | PV | yes |
| 13 | Inventory | partner.inventory.index | Catalog | Catalog | PV | yes |
| 14 | Change Requests | partner.change-requests.index | Catalog | Catalog | PV | yes |
| 15 | Weight Calculator (label now `partner.weight_calculator.title`) | partner.tools.weight-calculator | Catalog | Catalog | PV | yes |
| 16 | Fulfillment | partner.fulfillment.index | Fulfillment & Storage | Fulfillment & Storage | PV | yes |
| 17 | My Warehouses | partner.warehouses.index | Fulfillment & Storage | Fulfillment & Storage | PV | yes |
| 18 | Transfers | partner.warehouses.transfers.index | Fulfillment & Storage | Fulfillment & Storage | PV | yes |
| 19 | Exceptional Zones (label now `partner.nav.exceptional_zones`) + badge | partner.exceptional-zone-alerts.index | Fulfillment & Storage | Fulfillment & Storage | PV | yes |
| 20 | Packaging Supplies | partner.packaging-supplies.index | Fulfillment & Storage | Fulfillment & Storage | PV | yes |
| 21 | My Classifieds | partner.classifieds.index | Classifieds | Classifieds | CV | yes |
| 22 | My Campaigns (CV) | partner.marketer-campaigns.index | Classifieds | Classifieds | CV | yes |
| 23 | Flash Sales | partner.flash-sales.index | Marketing | Marketing (Promotions & ads) | PV | yes |
| 24 | Campaign proposals | partner.campaign-proposals.index | Marketing | Marketing | PV + `can('campaigns.manage')` | yes |
| 25 | Coupons | partner.coupons.index | Marketing | Marketing | PV | yes |
| 26 | Coupon participation invitations (label now `partner.coupon_participation_invitations`, was Arabic-only) | partner.coupon-participation.index | Marketing | Marketing | PV | yes |
| 27 | Ads | partner.ads.index | Marketing | Marketing | PV | yes |
| 28 | Nawy promotions | partner.nawy-promotions.index | Marketing | Marketing | PV | yes |
| 29 | My Campaigns (PV) | partner.marketer-campaigns.index | Vendor Campaigns | Marketing | PV | yes |
| 30 | Offers market | partner.offers-market.index | Vendor Campaigns | Marketing | PV | yes |
| 31 | Nawy Ads | partner.ad-slots.index | Advertising | Marketing | always | yes |
| 32 | My Ad Bookings + badge | partner.ad-bookings.index | Advertising | Marketing | always | yes |
| 33 | Payouts | partner.payouts.index | Finance | Finance | always | yes |
| 34 | Transactions | partner.finance.transactions | Finance | Finance | always | yes |
| 35 | Sales Report | partner.finance.sales-report | Finance | Finance | always | yes |
| 36 | Wallet | partner.wallet.index | Finance | Finance | always | yes |
| 37 | My Subscription | partner.subscription.index | Finance | Finance | always | yes |
| 38 | Legal documents | partner.legal.index | Contracts | Contracts | always | yes |
| 39 | Pending Contracts | partner.contracts.pending | Contracts | Contracts | always | yes |
| 40 | Contract History | partner.contracts.history | Contracts | Contracts | always | yes |
| 41 | My Profile | partner.profile.index | Settings | Settings (Store & account) | always | yes |
| 42 | Shipping Companies | partner.shipping-companies.index | Settings | Settings | always | yes |
| 43 | Payment Methods | partner.payment-methods.index | Settings | Settings | always | yes |
| 44 | Bank Accounts | partner.bank-accounts.index | Settings | Settings | always | yes |
| 45 | Documents | partner.documents.index | Settings | Settings | always | yes |
| 46 | Team | partner.team.index | Settings | Settings | `can('team.view')` | yes |
| 47 | Roles | partner.roles.index | Settings | Settings | `can('roles.view')` | yes |
| 48 | Developer API (label now `partner.static_text.partner_developer_index.developer_api`, was "API & Tokens") | partner.developer.index | Developer | Settings | always | yes |
| 49 | Support | partner.support.tickets.index | Other | (bottom, ungrouped) | always | yes |
| 50 | Logout (POST) | partner.logout | footer | footer | always | yes |

Commented-out items (`partner.ai.credits`, `partner.city-surcharges.index`) stay commented out. Mechanically verified: the multiset of `route="…"` in the sidebar is identical before/after (49 + logout).

Group headers use existing keys (`partner.nav.orders/catalog/fulfillment_storage/open_market/marketing/finance/settings`, `partner.contracts.nav_group`). The brief's "Promotions & Ads" / "Store & Account" / "Overview" wording has no translation key and lang files are outside this stream → used `Marketing` / `Settings` / ungrouped top items (see §5).

**Active state on detail pages** (presentation only, same `request()->routeIs` data): items now also light up on their own sub-routes via the `match` prop, e.g. `partner.orders.*`, `partner.listings.*`, `partner.warehouses.transfers.*`; My Warehouses uses an explicit list (`create`, `show`, `inventory.movements`) so it never competes with Transfers. Verified: on an order detail page "My Orders" is active and the Orders group opens (AR + EN).

## 3. Preservation checklist
- [x] Every nav destination, condition, badge query and route unchanged (route multiset diff = identical).
- [x] All JS hooks kept: `#form-locale-ar/en`, `#lang-btn-ar/en`, `#revenue-chart`, all page IDs/`window.*` config objects (no page IDs touched), modal `hidden`/`flex` contract untouched.
- [x] `bg-yellow-400/10` trap handled: group auto-open now keyed on `data-nav-active="1"` printed from the same boolean that renders the active style.
- [x] Layout stacks/sections kept (`head`, `styles`, `scripts`, `title`, `page-title`, `content`); new optional `breadcrumb` / `topbar-search` sections render nothing unless a page defines them.
- [x] Portal: all `data-portal-section` (9 on the register page, before and after), form fields, Alpine bindings and `data-testid` kept.
- [x] POS: all `data-testid`s kept; `posAsk` sends identical bodies — verified with intercepted requests: void → `{reason:"…", supervisor_pin:null}`, then on 423 + PIN → `{reason:"…", supervisor_pin:"4321"}`; Esc on reason = no request (as with prompt cancel); Cancel on PIN = error message shown, no retry (as before).
- [x] No controllers/routes/requests/models/lang/migrations/seeders touched; no PHP files changed (pint not needed); no .env.
- [x] Builds via the shared flock.

## 4. Verification (headless Chrome via @playwright/test, channel chrome)
Scripts + screenshots: `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/partner/` (`shots.mjs`, `interact.mjs`, `portal.mjs`, `steps.mjs`, `pos.mjs`).
- Partner, AR + EN, 1440 + 390: dashboard, orders, listings, profile, inventory, support → HTTP 200; console: only the pre-existing Reverb WebSocket refusal (`ws://localhost:8080`, also present in "before").
- Interactions (AR + EN): group toggle opens; menu search ("wallet"/"المحفظة") → 1 match; collapse → 72 px, expand → 264 px; account menu opens; order detail highlights My Orders; mobile drawer hidden initially, opens from the hamburger (EN at left 0–264, AR at right 126–390), closes on backdrop click and on Esc; no horizontal scroll at 390.
- All 47 sidebar links requested: all < 400 except `/warranty-claims` (500 both locales — pre-existing SQL error `Unknown column 'name'` on `products`, controller side, not this stream) and a one-off `/ad-bookings` 500 that was "Vite manifest not found" during another stream's concurrent build (200 on retry in EN).
- Portal (AR + EN, 1440 + 390): `/join`, `/vendors/register`, `/how-it-works` 200, no console errors; wizard steps 2–5 rendered by switching the Alpine step (screens `portal-step{2..5}-{ar,en}.png`).
- POS (cashier from `QaInStoreLoyaltySeeder`, AR + EN, 1280 + 390): sale screen + today's sales 200, 9 `data-testid`s on the sale screen, dialog parity test above; screens `pos-reason-dialog-*.png`, `pos-pin-dialog-*.png`. No sale was created (the dialog was exercised on a synthetic `posSaleActions` instance with intercepted requests, so the DB is untouched).

Screenshots: `before/_{dashboard,orders,listings,profile}-{ar,en}-{1440,390}.png`; `after/` same set + inventory, support, `group-open-*`, `search-*`, `collapsed-*`, `account-*`, `order-detail-*`, `drawer-open-*-390`, `portal_*`, `portal-step*`, `pos_*`, `pos-login-*`, `pos-*-dialog-*`. No "before" for portal/POS (changes were made before capturing; git state may not be changed to recreate them).

## 5. Stopped for preservation
- Topbar account menu "My Profile" and "Settings" are still `href="#"` (pre-existing dead links). Pointing them at `partner.profile.index` adds a working destination that staff without `settings.view` would be denied → owner decision.
- Dashboard KPI tiles that are not links (open disputes, strikes, revenue, rating) stay non-links; linking them (support?tab=disputes, performance) adds navigation paths.
- Physical `ml-/mr-/pl-/pr-/left-/right-` in page bodies (~280 left) were not converted wholesale: the codebase mixes AR-first and EN-first authoring, so a mechanical swap would flip some layouts. Only unambiguous `<th>` alignment was changed; 5 files with mixed `text-left`/`text-right` headers (warehouses/index, warehouses/show, warehouses/transfers/show, finance/sales-report, finance/transactions) were left.
- `listings/create` contract EN/AR buttons keep `bg-blue-600` because `listings.js` toggles that exact class.
- New group header wording ("Promotions & Ads", "Store & Account", "Overview") needs new lang keys; lang files are outside this stream.
- Partner auth pages (`partner/auth/*`, `suspended`) are stand-alone dark/yellow pages; not restyled in this pass.
- Portal marketing pages (dark theme, 4 header systems) only had the yellow → teal accent swap; the light theme was applied only to the sign-up wizard. Light-theming the rest touches shared portal nav/footer partials used by every marketing page.

## 6. Needs owner approval / notes for the lead
1. Hide sidebar items the user cannot open (audit §1.8.3) — changes visibility.
2. Fix the two dead account-menu links (§5).
3. Add lang keys for the new group names and use them.
4. **Lead (`shell.css`)**: its admin rail rules target bare `#sidebar`, `#sidebar-search`, `#sidebar-toggle`, `#topbar` and leak into any panel that reuses the shared `layout.js` hooks (yellow active inset, white search text, dark separators). partner.css neutralises them with `body.partner-shell` overrides; scoping them to the admin body/class would remove the need.
5. `x-stat-card` was not swapped in for `x-partner-stat-card` (different props: `href` vs `link`, no `suffix`/`color`); `x-partner-stat-card` was restyled to match instead. A `suffix` prop on `x-stat-card` would allow consolidation.
6. POS viewport keeps `maximum-scale=1` (kiosk choice; blocks pinch-zoom).

## 7. Known issues
- `/warranty-claims` returns 500 (pre-existing backend SQL error, see §4).
- The shared build was failing for a while because another stream's `resources/js/admin/page-builder.js` imports a missing `./page-builder-ui`; it recovered; the final build (incl. the portal RTL select chevron fix) succeeded and checks were re-run on it.
- Collapsed rail shows icons only; several items share an icon (limited `x-heroicon` set — lead-owned component), so labels appear as tooltips (`title`).
