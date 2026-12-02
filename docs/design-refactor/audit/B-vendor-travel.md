# Audit B — Vendor (partner.), Seller Sign-up Portal (portal.), Travel Agency (travel-agency.), In-store POS (pos.)

> Phase 1 discovery for the UI/UX redesign. Read-only. Everything here is **document-only** under Strict Preservation Mode (owner brief §4): nothing below authorises removing a route, menu destination, permission check or workflow.
> Sources: `backend/routes/{partner,portal,travel,pos}.php`, `docs/design-refactor/baseline/routes-before.json`, the layouts in `backend/resources/views/layouts/`, the views in `backend/resources/views/{partner,vendor,portal,travel-agency,pos}/`, `backend/resources/views/components/`, `backend/resources/{css,js}/`, controllers, models and enums.
> Date: 2026-12-02.

## 0. Cross-panel snapshot

| Panel | Host | Guard | Layout | JS entry | Named routes (baseline) | Blade views | Brand colours actually used |
|---|---|---|---|---|---|---|---|
| Vendor / Partner | `partner.` | `vendor` (VendorAdmin → Vendor) | `layouts/partner.blade.php` + `partner/partials/{sidebar,topbar}` | `resources/js/partner/app.js` (imports `../app.js` = jQuery+Alpine+Toastify+Swal, and `components/layout.js`) | 382 `partner.*` (incl. ~40 `partner.api.*` JSON) + 147 `vendor.*` (former mobile API `api/vendor/v1`; since 2026-12-02 the 99 non-overlapping ones live under `api/partner/v1`) | 109 in `partner/` + 4 in `vendor/` | `gray-800` sidebar, `yellow-400` brand/active, `primary` (sky) CTAs, plus `blue-600`, `emerald-600`, `indigo-600` |
| Seller portal | `portal.` | none (public) | `layouts/portal.blade.php` (+ `advertise`, `adsupport`, `helpcenter` layouts) | `resources/js/portal/app.js` (Alpine only) | 69 `portal.*` | 84 in `portal/` | black page, Nawy teal `#0F807E` + noon yellow `#feee00`, 411 arbitrary hex classes |
| Travel agency | `travel-agency.` | `travel_agency` (TravelAgency owner **or** TravelAgencyMember) | `layouts/travel-agency.blade.php` (single file, 475 lines, own `<style>`) | **`resources/js/portal/app.js`** (the portal bundle) | 108 `travel-agency.*` | 39 | slate `#0f172a` sidebar, `#3b82f6` blue brand/active, `primary`/`blue-600` CTAs |
| POS | `pos.` | `store_staff` (StoreStaff: cashier/supervisor/manager) | `layouts/pos.blade.php` (top bar, no sidebar) | `resources/js/pos/app.js` (Alpine `posSale`, `posSaleActions`, `posRefund`) | 28 `pos.*` | 9 | Nawy brand hex: `#11535F` teal, `#F8B200` amber, `#F3F4F8` page, 176 arbitrary hex classes |

**Headline:** four panels, four different visual languages, three different language-switch mechanisms, two different sidebar engines (Blade components vs. hand-written CSS), and none of them share the admin's `#sidebar` / `.nav-group` chrome even though `components.css` already defines it.

---

## 1. Vendor panel — `partner.` (Laravel guard `vendor`)

### 1.1 Target user and responsibilities
- **Users:** the vendor owner (VendorAdmin with owner flag) and vendor staff whose access comes from vendor-scoped Spatie roles (`partner.roles.*`, `partner.team.*`). Two vendor *types* change the whole panel: `product_vendor` (sells catalogue products) and `classified_vendor` (Open Souq / classifieds). `Vendor::isClassifiedVendor()` switches the sidebar and the dashboard (`DashboardController@index` → `classifiedDashboard()`).
- **Responsibilities:** list products (listings on shared catalogue products), request new products, keep inventory, process sub-orders (confirm → ship → out for delivery → delivered / cancel), handle returns, warranty and carrier claims, disputes, choose fulfilment (FBM / FBN / FBP, warehouses, transfers, storage fees, packaging supplies), run promotions (flash sales, coupons, coupon participation invites, campaign proposals, Nawy promotions, sponsored ads, paid ad slots), fund marketer/affiliate campaigns, sign category contracts and the seller agreement, manage finance (payouts, transactions, sales report, wallet, subscription), store profile, shipping companies, payment methods, bank accounts, documents, team and roles, API tokens.
- **Access gates (route middleware):** `vendor.auth` → `vendor.active` (suspended accounts are redirected to `partner.suspended`) → `vendor.agreement.enforce` (click-wrap gate for a new Seller Agreement version). Per route: `vendor.type:product_vendor|classified_vendor` (wrong type renders `partner/section-unavailable.blade.php` with a 403) and `vendor.can:<perm>` (on failure it **redirects back with a hard-coded English flash** "You don't have permission to perform this action." — `app/Http/Middleware/VendorPermissionMiddleware.php`).

### 1.2 Navigation inventory (sidebar `resources/views/partner/partials/sidebar.blade.php`)
Rendered with `<x-partner-nav-group>` (collapsible, Alpine) and `<x-partner-nav-item>`. "Shown when" is the Blade condition in the sidebar. "Route guard" is what the route itself enforces, from the baseline. **PV** = product vendor only, **CV** = classified vendor only.

| # | Group (label key) | Item label | Route name | Shown when (sidebar) | Route guard (middleware) | Badge |
|---|---|---|---|---|---|---|
| 1 | Main `partner.nav.main` | Home | `partner.dashboard` | always | auth only | — |
| 2 | Main | Notifications | `partner.notifications.index` | always | auth only (shared `NotificationController`, view `notifications/index.blade.php` with `$layout`) | — (bell in topbar has live count) |
| 3 | Sales `partner.nav.sales` | My Orders | `partner.orders.index` | PV | `vendor.type:product_vendor`, `vendor.can:orders.view` | — |
| 4 | Sales | Returns | `partner.returns.index` | PV | PV, `returns.view` | — |
| 5 | Sales | Warranty Claims | `partner.warranty-claims.index` | PV | PV | — |
| 6 | Sales | Warranty Purchases | `partner.warranty-purchases.index` | PV | PV | — |
| 7 | Sales | Carrier Claims | `partner.claims.index` | PV | PV | — |
| 8 | Sales | Disputes | `partner.disputes.index` | PV | PV, `disputes.view` — **redirects** to `partner.support.tickets.index?tab=disputes` | — |
| 9 | Catalog `partner.nav.catalog` | Listings | `partner.listings.index` | PV | PV, `listings.view` | — |
| 10 | Catalog | Product Requests | `partner.product-requests.index` | PV **and** `can('listings.view')` | PV, `listings.view` | — |
| 11 | Catalog | Size Guides | `partner.size-guides.index` | PV | PV, `listings.view` | — |
| 12 | Catalog | Inventory | `partner.inventory.index` | PV | PV | — |
| 13 | Catalog | Change Requests | `partner.change-requests.index` | PV (route itself is type-agnostic) | auth | — |
| — | Catalog | ~~AI Credits~~ `partner.ai.credits` | commented out in Blade | — | PV | — |
| 14 | Catalog | "حاسبة الوزن / Weight Calculator" (hard-coded bilingual string) | `partner.tools.weight-calculator` | PV | auth | — |
| 15 | Fulfillment & Storage | Fulfillment | `partner.fulfillment.index` | PV | PV | — |
| 16 | Fulfillment & Storage | My Warehouses | `partner.warehouses.index` | PV | PV | — |
| 17 | Fulfillment & Storage | Transfers | `partner.warehouses.transfers.index` | PV | PV | — |
| — | Fulfillment & Storage | ~~City Shipping Surcharges~~ `partner.city-surcharges.index` | commented out (route + view `city-surcharges.blade.php` still live) | — | PV | — |
| 18 | Fulfillment & Storage | "Exceptional Zones" (hard-coded English; key `partner.nav.exceptional_zones` exists but unused) | `partner.exceptional-zone-alerts.index` | PV | PV | **red** = pending `VendorExceptionalZoneAlert` count (uncached query in the sidebar) |
| 19 | Fulfillment & Storage | Packaging Supplies | `partner.packaging-supplies.index` | PV | PV | — |
| 20 | Vendor Campaigns | My Campaigns | `partner.marketer-campaigns.index` | PV | PV/CV, `marketer_campaigns.view` | — |
| 21 | Vendor Campaigns | Offers market | `partner.offers-market.index` | PV | PV, `marketer_campaigns.view` | — |
| 22 | Marketing `partner.nav.marketing` | Flash Sales | `partner.flash-sales.index` | PV | PV | — |
| 23 | Marketing | Campaign proposals | `partner.campaign-proposals.index` | PV **and** `can('campaigns.manage')` | PV, `campaigns.manage` | — |
| 24 | Marketing | Coupons | `partner.coupons.index` (view lives in `vendor/coupons/index.blade.php`) | PV | PV | — |
| 25 | Marketing | "دعوات مشاركة القسائم" (hard-coded Arabic only) | `partner.coupon-participation.index` | PV | PV | — |
| 26 | Marketing | Ads (sponsored product ads) | `partner.ads.index` | PV | PV | — |
| 27 | Marketing | Nawy promotions | `partner.nawy-promotions.index` | PV | PV, **`finance.payouts.view`** (odd coupling — preserve) | — |
| 28 | Contracts | Legal documents | `partner.legal.index` | always | auth | — |
| 29 | Contracts | Pending Contracts | `partner.contracts.pending` | always | auth | — |
| 30 | Contracts | Contract History | `partner.contracts.history` | always | auth | — |
| 31 | Advertising | Nawy Ads (paid ad-slot market) | `partner.ad-slots.index` | always | `ad_slots.view` | — |
| 32 | Advertising | My Ad Bookings | `partner.ad-bookings.index` | always | auth | **red** = approved-but-unpaid `PaidAdBooking` count (uncached) |
| 33 | Classifieds `partner.nav.open_market` | My Classifieds | `partner.classifieds.index` | CV | CV | — |
| 34 | Classifieds | My Campaigns | `partner.marketer-campaigns.index` (same route as #20) | CV | `marketer_campaigns.view` | — |
| 35 | Other | Performance | `partner.performance.index` | PV | auth | — |
| 36 | Other | Support | `partner.support.tickets.index` | always | auth | — |
| 37 | Finance | Payouts | `partner.payouts.index` | always | `finance.payouts.view` | — |
| 38 | Finance | Transactions | `partner.finance.transactions` | always | `finance.view` | — |
| 39 | Finance | Sales Report | `partner.finance.sales-report` | always | `finance.view` | — |
| 40 | Finance | Wallet | `partner.wallet.index` | always | auth | — |
| 41 | Finance | My Subscription | `partner.subscription.index` | always | auth | — |
| 42 | "Developer" (hard-coded) | "API & Tokens" (hard-coded) | `partner.developer.index` | always | auth | — |
| 43 | Settings `partner.nav.settings` | My Profile | `partner.profile.index` (tabs: store / documents / password) | always | `settings.view` | — |
| 44 | Settings | Shipping Companies | `partner.shipping-companies.index` | always | `settings.view` | — |
| 45 | Settings | Payment Methods | `partner.payment-methods.index` | always | `settings.view` | — |
| 46 | Settings | Team | `partner.team.index` | `can('team.view')` | `team.view` | — |
| 47 | Settings | Roles | `partner.roles.index` | `can('roles.view')` | `roles.view` | — |
| 48 | Settings | Bank Accounts | `partner.bank-accounts.index` | always | auth | — |
| 49 | Settings | Documents | `partner.documents.index` | always | `settings.view` — **redirects** to `partner.profile.index?tab=documents` | — |
| 50 | footer | Logout (POST form) | `partner.logout` | always | `vendor.auth` | — |

**Topbar** (`partner/partials/topbar.blade.php`): page title (`@yield('page-title')`), AR/EN pill (two hidden POST forms `#form-locale-ar` / `#form-locale-en` → `partner.locale.switch`, buttons `#lang-btn-ar` / `#lang-btn-en`), `<x-notification-bell guard="vendor">`, user dropdown. In that dropdown **"My Profile" and "Settings" are `href="#"` dead links**; only Logout works.

**Pages reachable only from inside pages (not in the sidebar):** `listings.create`, `listings.show/edit`, `ai.index/{listing}` (AI tools, `partner/ai-tools/index.blade.php`), `product-certifications.index` (only linked from `listings/edit.blade.php`), `inventory.low-stock`, `inventory.out-of-stock`, `inventory.movements`, `fulfillment.fbn.requests`, `fulfillment.fbp.inventory`, `fulfillment.storage-fees`, `packaging-supplies.request`, `packaging-supplies.my-requests`, `warehouses.create`, `warehouses.transfers.create`, `claims.create`, `coupons.create`, `campaign-proposals.create`, `product-requests.create`, `size-guides.create`, `roles.create`, `roles.permissions`, `support.tickets.create`, `legal.agreement`, `legal.collaborations`, `ads.categories`, `classifieds.categories`, `contracts.preview/signed`, `disputes.show`, `payouts.show`. Orphaned (no route/controller reference found): `resources/views/vendor/promotion_requests/{index,create,show}.blade.php`. Hidden but live: `city-surcharges.index`, `ai.credits` (only `fetch('/partner/ai/credits')` from the AI tools page).

### 1.3 Module inventory
| Module | Main views | JS | Notes |
|---|---|---|---|
| Dashboard (product) | `partner/dashboard.blade.php` | `js/partner/dashboard.js` (`#revenue-chart`, `window.DASHBOARD`) | see 1.5 |
| Dashboard (classified) | `partner/dashboard-classified.blade.php` | — | 7 stat cards + recent listings |
| Orders | `orders/index` (DataTable `#orders-table`, status tabs, date filter `#filter-date-from/to`, `#apply-date-filter`, `#clear-date-filter`), `orders/show` (562 lines; `#btn-confirm`, `#btn-ship`, `#btn-out-for-delivery`, `#btn-deliver`, `#btn-cancel`) | `orders.js` (`window.ORDERS`, `window.ORDER_DETAIL`) | actions: confirm/ship/out-for-delivery/deliver need `orders.process`, cancel needs `orders.cancel`, ship preview |
| Returns | `returns/index`, `returns/show` | `returns.js` (`window.RETURN_CONFIG`) | |
| Warranty | `warranty-claims/{index,show}`, `warranty-purchases/index` | — | |
| Carrier claims | `claims/{index,create,show}` | — | label "Carrier Claims" vs "Warranty Claims", easy to confuse |
| Disputes | `disputes/show` (index = tab in support) | `disputes.js` (`window.DISPUTE`) | |
| Listings | `listings/{index,create,edit,show}` (show = 1054 lines, tabs `details` / `marketer_campaign`, modals `#update-price-modal`, `#update-shipping-modal`, `#update-dimensions-modal`, `#adjust-stock-modal`) | `listings.js` (111 DOM hooks; `window.LISTINGS`, `LISTINGS_CREATE`, `LISTING_DETAIL`) | biggest re-skin risk |
| Product requests | `product-requests/*` → `@include('shared.product-requests.index', ['panel' => 'partner'])` | — | shared with admin |
| Size guides | `size-guides/{index,form}` | — | |
| Inventory | `inventory/{index,low-stock,out-of-stock,movements}` | `inventory.js` (`window.INVENTORY`) | |
| Change requests | `change-requests/index` | — | linked from profile and bank accounts too |
| AI tools | `ai-tools/index` | inline script | entry from listing |
| Fulfilment | `fulfillment/index` (649 lines; Alpine tabs `fbm`, `fbn`, `fbp`, `fees`, `marketplace`) | inline | |
| Warehouses and transfers | `warehouses/{index,create,show}`, `warehouses/transfers/{index,create,show}` | `warehouses.js`, `warehouse-create.js` (40 hooks), `warehouse-detail.js` (43 hooks) | |
| Exceptional zones | `exceptional-zone-alerts/index` | inline | |
| Packaging supplies | `packaging-supplies/{index,request,my-requests,show-request}` | — | |
| Vendor campaigns (marketer) | `marketer_campaigns/{index,create,create_classified,edit,show}` | shared `<x-marketer-campaign-wizard>`, `-info`, `-marketers`, `-conversions`, `-calculations`, `-cost`, `-commission-preview` | **shared with travel agency** |
| Offers market | `offers-market/index` | — | |
| Flash sales | `flash-sales/{index,show}` | `flash-sales.js` (24 hooks) | |
| Campaign proposals | `campaign-proposals/{index,form,show}` | — | |
| Coupons | `vendor/coupons/{index,create}` | `js/vendor/coupons.js` (`window.COUPONS`) | view folder mismatch (`vendor/` not `partner/`) |
| Coupon participation | `coupon-participation/index` | — | |
| Ads (sponsored) | `ads/{index,show}` | `ads.js` (809 lines) | |
| Nawy promotions | `nawy-promotions/index` | — | |
| Paid ad slots / bookings | `ad-slots/{index,show}`, `ad-bookings/{index,show}` | `ad-slot-wizard.js`, `ad-bookings.js`, `ad-booking-show.js` | |
| Contracts and legal | `contracts/*`, `legal/*` | — | |
| Classifieds (CV) | `classifieds/{index,show}` | `classifieds.js` (1596 lines, `window.CLASSIFIEDS_CFG`) | |
| Performance | `performance/index` | `performance.js` (`window.PERFORMANCE`) | |
| Support and disputes | `support/{index,create,show}` (tabs `tickets` / `disputes`) | `support.js` | |
| Finance | `payouts/{index,show}`, `finance/{transactions,sales-report,_marketing_totals}`, `wallet/index`, `subscription/index` | `payouts.js` | |
| Developer | `developer/index` | inline | |
| Settings | `profile/index` (580 lines, tabs store/documents/password), `shipping-companies`, `payment-methods`, `bank-accounts` (`bank-accounts.js`, 21 hooks), `team` (`team.js`), `roles/*` (`roles.js`) | | |
| Certifications | `vendor/product_certifications/index` | — | |
| Weight calculator | `tools/weight-calculator` | inline | |
| Account state | `suspended.blade.php` (stand-alone HTML), `section-unavailable.blade.php` | | |
| Auth | `auth/{login,forgot-password,reset-password}` (stand-alone HTML) | | forgot/reset are hard-coded `lang="ar" dir="rtl"` |

### 1.4 Workflows
**Primary (product vendor)**
1. **Order fulfilment:** dashboard SLA banner / "Process orders" → `orders.index?status=placed` → `orders.show` → Confirm → Ship (ship preview first) → Out for delivery → Delivered, or Cancel. SLA deadline colours appear on the dashboard and in the orders table.
2. **Listing a product:** `listings.create` (contract check, category samples, shipping methods, FBN minimum price, warehouses by country) → listing show (price, shipping, dimensions, stock adjust, status toggle, marketer campaign tab) → product certification when required. If the product is not in the catalogue, use `product-requests.create`.
3. **Inventory upkeep:** inventory → low/out-of-stock lists → adjust stock (modal on listing show) → movements.
4. **Returns, warranty and disputes:** returns.show actions; warranty claims; disputes handled inside the Support tab.
5. **Getting paid:** payouts (and payout detail), transactions, sales report and export, wallet, plus the payout-hold banner from the layout.

**Secondary:** fulfilment model choice (FBN requests, FBP inventory, storage fees), warehouses and transfers, packaging-supply orders, exceptional zone alerts, flash-sale submissions, coupons and coupon-participation invites, campaign proposals, Nawy promotions, sponsored ads, paid ad-slot booking (wizard → pay → upload creative), marketer campaigns (wizard with wallet funding) and the offers market, contracts (pending → preview → sign → history), the seller-agreement click-wrap, team and roles, API tokens, subscription, bank-account change requests (locked sections go through change requests).

**Classified vendor:** dashboard-classified → My Classifieds (create, edit, inquiries) → marketer campaigns for classifieds → ad slots → contracts → finance and settings.

### 1.5 Dashboard contents (`partner/dashboard.blade.php`)
- Campaign popup (`@include('shared.promotions.campaign-popup')`, fetched from `partner.campaign-popups.index`) on every open.
- SLA-urgent red alert with a "view urgent orders" CTA (`orders.index?sla_urgent=1`).
- KPI row 1: revenue this month, orders today, pending orders (linked), pending payout. KPI row 2: low stock (linked), open disputes (**not linked**), store rating, active strikes (not linked).
- Revenue for the last 7 days (Chart.js canvas `#revenue-chart`, data in `window.DASHBOARD.revenueChart`).
- Quick actions: process orders, add product, update inventory, pending payout.
- Recent orders table: number, status (`<x-status-badge>`), vendor payout, ship deadline with SLA colour, date. **Headers are hard-coded `text-right`**, so they are misaligned in English/LTR.
- Classified dashboard: 7 `<x-partner-stat-card>` (total, active, pending, paused, sold listings, new inquiries, rating) plus recent listings (headers use `pr-4`, a physical padding).

### 1.6 UI component inventory and inconsistencies
- **Used:** `<x-partner-stat-card>` (19 uses), `<x-heroicon>` (24), `<x-partner-nav-group>` / `<x-partner-nav-item>`, `<x-notification-bell>`, `<x-status-badge>` (only 2 uses), `<x-badge>` (2), `<x-card>` (2), `<x-modal>` (3), `<x-export-dropdown>` (2), `<x-store-location-form>`, the marketer-campaign component family.
- **Not used although they exist in `resources/views/components/`:** `stat-card` (an admin twin of `partner-stat-card`), `empty-state`, `confirm-modal`, `filter-card`, `filter/*`, `table/*`, `date-range-filter`, `info-callout`, `flash-message`, `form/*` (only 1 use).
- **Hand-rolled instead:** 28 `fixed inset-0` modals shown/hidden by `showModal/hideModal` in `js/partner/datatable.js` (toggles `hidden`/`flex`); 7 inline `confirm()` dialogs plus Swal in 3 places; per-page status→colour maps (e.g. listings tabs `border-yellow-400`, orders tabs); flash messages are inline `div`s in the layout.
- **Radius soup:** `rounded-2xl` ×245, `rounded-xl` ×366, `rounded-lg` ×414 across partner views. Cards are `rounded-2xl border-gray-200` (stat cards, dashboard panels) while many forms and tables use `rounded-xl` or `rounded-lg`.
- **CTA colour soup:** `bg-primary-600` ×58 (sky blue), `bg-blue-600` ×22, `bg-emerald-600` ×7, `bg-indigo-600` ×2, `bg-yellow-600` ×2, and only 16 uses of the shared `.btn-*` classes from `components.css`. The brand accent (`yellow-400` sidebar logo and active state) never appears as a primary button.
- **Two DataTable factories:** `js/partner/datatable.js` (`createPartnerTable`, used by inventory, warehouses, listings, orders) and `js/components/datatable.js` (admin's, loaded by orders, ads, ad-bookings, transfers, city-surcharges views), so tables differ in pagination and search styling.
- **Toasts:** `toast()` in `js/partner/datatable.js` hard-codes `position: 'left'`, which ignores direction.
- **Icons:** sidebar uses heroicons, but the topbar dropdown and many pages use inline SVG. Emoji are used as icons (`⚠` SLA alert, `⭐` rating suffix).
- **Inline scripts:** 45 partner views contain `<script>` blocks; 30 `style="..."` attributes.
- **RTL-unsafe classes:** 319 occurrences of `text-right|text-left|pl-|pr-|ml-|mr-|left-|right-` in partner views.

### 1.7 Design problems
1. Dark gray-800 sidebar + noon-style yellow logo badge ("Nawy" on `bg-yellow-400`), while the content uses sky-blue primary. This does not match the Nawy brand teal/amber used by POS, portal and the customer app.
2. Sidebar: 11 groups and about 50 items, all collapsible, with group labels in uppercase tracking (meaningless in Arabic). Several items share the same icon (`megaphone` ×5, `shield-check` ×3, `credit-card` ×3, `truck` ×2, `ticket` ×2, `exclamation-triangle` ×2), so scanning by icon fails.
3. Mixed-language and hard-coded labels in the nav: "حاسبة الوزن / Weight Calculator", "Exceptional Zones", "دعوات مشاركة القسائم", "Developer", "API & Tokens"; vendor `promotion_requests` views have Arabic-only titles.
4. Flat gray-100 page with white `rounded-2xl` cards everywhere, no hierarchy between primary and secondary panels, and inconsistent page headers (some pages use `page-title`, some render their own H1).
5. Dashboard KPI tiles use inconsistent colour semantics (pending payout uses `primary`, rating uses `yellow`), half are not clickable, and the emoji star is inside the value.

### 1.8 UX problems
1. **No mobile navigation.** The sidebar is a fixed `w-60` flex child with no collapse, and the topbar "Mobile sidebar toggle (placeholder)" button has no handler or ID. `components/layout.js` is imported but targets `#sidebar` / `#mobile-menu-btn`, which this layout does not render. On phones the panel loses 240px of width.
2. **Active state only on exact route.** `x-partner-nav-item` uses `request()->routeIs($route)` with the exact index name, so on `orders.show`, `listings.edit`, `warehouses.transfers.show` and so on nothing is highlighted and the group collapses (group open-state is detected from the child HTML, see 1.11).
3. **Links that lead to denials.** Items such as Orders, Payouts, Transactions, Sales Report, Profile, Shipping Companies, Payment Methods, Nawy promotions, Ad slots, Offers market and Disputes are shown to staff who lack the route permission. Clicking redirects back with an untranslated English error. Only 4 items are permission-gated in Blade.
4. Navigation redirects that hide structure: "Disputes" opens Support (tab disputes), "Documents" opens Profile (tab documents). Users see the "wrong" active item.
5. Topbar user menu has two dead links (`href="#"`).
6. Finance is split across Payouts, Transactions, Sales Report, Wallet and Subscription with no overview. Promotion tools are split across 3 groups (Vendor Campaigns, Marketing, Advertising) and 8 entries.
7. Sidebar badges cover only 2 items. There are no badges for new orders, pending returns, open disputes or pending contracts, though these are the main daily triggers.
8. Confirmations mix native `confirm()`, Swal and custom modals. Empty states are plain gray text.
9. Permission-denied and wrong-vendor-type pages use different patterns (redirect + flash vs. a 403 page).

### 1.9 Duplicated functionality
**Within the panel**
- `marketer-campaigns.index` appears in two groups (PV "Vendor Campaigns" and CV "Classifieds"). The conditions are exclusive, so this is fine, but it is the same route.
- Promotions: Flash sales / Coupons / Coupon participation / Campaign proposals / Nawy promotions / Ads / Ad slots / Ad bookings / Marketer campaigns / Offers market are 10 entries that are all "promote my products".
- Finance overview: Payouts vs Wallet vs Transactions vs Sales report (and `finance/_marketing_totals` partial). The dashboard "pending payout" duplicates the payouts summary.
- Claims naming: Warranty Claims vs Carrier Claims vs Disputes vs Returns.
- Change requests are reachable from the sidebar, Profile and Bank Accounts.
- Two stat-card components (`partner-stat-card` vs `stat-card`) and two DataTable factories.

**Versus admin (same entities, admin-side management)**
admin `orders`, `returns.index`, `disputes.index`, `payouts.index`, `flash-sales.index`, `vendor-change-requests.index`, `vendor-product-certifications.index`, `product-requests.index` (same `shared/product-requests` partial), `ad-slots.*`, `paid-ad-bookings.index`, `packaging.{catalog,requests,types}`, `warranty-{claims,purchases,plans}`, `classifieds.listings.index`. These are **SHARE** candidates (same data, role-specific views), not MERGE.

### 1.10 Dependencies on other panels
- **Portal:** onboarding (`portal.register` wizard) creates the vendor application. **Admin:** approves applications, contracts, change requests, product requests, certifications, flash-sale submissions, campaign proposals and ad bookings.
- **Marketer panel:** vendor-funded marketer campaigns and offers market (same engine as travel campaigns).
- **Delivery / carrier:** order shipping states and carrier claims. **Storefront:** listing visibility, coupons and flash prices.
- **Mobile `partner_app`:** consumes `api/partner/v1` (`partner.api.*`, plus the merged seller routes still named `vendor.*`). Re-skinning Blade does not affect it, but route names must stay.

### 1.11 Technical observations for a re-skin
- **Nav construction:** plain Blade (no NavigationService; `app/Services/NavigationService.php` is admin-only). Sidebar badge counts are computed in the sidebar `@php` block with 2 uncached queries per page.
- **Class-coupled logic (critical):** `components/partner-nav-group.blade.php` decides whether a group starts open with `str_contains($slot->toHtml(), 'bg-yellow-400/10')`, i.e. by searching for the active class of `partner-nav-item`. Changing the active colour **silently breaks group auto-expand**. Replace it with a data attribute or a prop when re-skinning; this is presentation-only, but it must be done together.
- **IDs/hooks that must not be renamed:** `#form-locale-ar`, `#form-locale-en`, `#lang-btn-ar`, `#lang-btn-en`, `#revenue-chart`, `#orders-table`, `#orders-table-info`, `#orders-table-pagination`, `#filter-date-from`, `#filter-date-to`, `#apply-date-filter`, `#clear-date-filter`, `#btn-confirm`, `#btn-ship`, `#btn-out-for-delivery`, `#btn-deliver`, `#btn-cancel`, listing modals (`#update-price-modal`, `#update-shipping-modal`, `#update-dimensions-modal`, `#adjust-stock-modal` and their close buttons), and every ID referenced by the JS in `resources/js/partner/*.js` (counts: listings 111, warehouse-detail 43, warehouse-create 40, orders 25, flash-sales 24, bank-accounts 21, performance 18, inventory 14, ads 12, support 12, disputes 11, warehouses 11, city-surcharges 11, team 9, profile 8, returns 8, roles 6, payouts 5, ad-booking-show 5). Also the global config objects `window.ORDERS`, `ORDER_DETAIL`, `LISTINGS`, `LISTINGS_CREATE`, `LISTING_DETAIL`, `INVENTORY`, `WAREHOUSE_CFG`, `WAREHOUSE_ID`, `IS_OWNED`, `WAREHOUSE_CREATE`, `TRANSFER_CREATE_CFG`, `TRANSFERS_CFG`, `TRANSFER_SHOW_CFG`, `WAREHOUSES_INDEX_CFG`, `FLASH_SALES`, `ADS_CONFIG`, `AD_SLOT_CONFIG`, `AD_BOOKINGS_CONFIG`, `AD_BOOKING_CONFIG`, `CLASSIFIEDS_CFG`, `PERFORMANCE`, `PROFILE`, `TEAM`, `ROLES`, `SUPPORT`, `SUPPORT_TICKET`, `DISPUTE`, `RETURN_CONFIG`, `PAYOUTS`, `BANK_ACCOUNTS`, `COUPONS`, `INFLUENCER_PROMOTION`, `CITY_SURCHARGE_ROUTES`, `PARTNER_TRANSLATIONS`, `DASHBOARD`, and `window.trans` / `window.t` from the layout.
- **Modal contract:** `showModal(id)` / `hideModal(id)` toggle the `hidden` and `flex` classes. A re-skinned modal must keep `hidden` ↔ `flex` on the same element ID.
- **Alpine state:** tab state in `fulfillment/index` (`tab='fbm'…`), `profile/index`, `support/index`, `listings/show` is read from query strings by controllers (`?tab=disputes`, `?tab=documents`). Keep the tab keys.
- **Layout stacks:** `@stack('head')`, `@stack('styles')`, `@stack('scripts')`, and sections `title` and `page-title`. Views depend on all of them.
- **Per-panel CSS:** none. Tailwind utilities only, plus `<style>[x-cloak]</style>`. Font is Cairo via an inline `style` on `<body>` (Bunny fonts). The `app.css` theme font is Inter/Figtree, so the panel overrides it.
- **RTL/LTR:** `<html lang dir>` comes from `session('locale','ar')`. `SetVendorLocale` syncs session ↔ app locale (vendor's `locale` field unless `locale_override` is set by the switcher). The switch is a **POST** to `partner.locale.switch`, which sets `locale`, `locale_override` and `dir` and returns back. The sidebar uses logical `border-e`; the topbar user block toggles `text-right/left` and `flex-row-reverse` by `$isAr` instead of using logical utilities. `forgot-password` and `reset-password` are hard-coded Arabic RTL.

### 1.12 Presentation-only improvement opportunities
1. Responsive off-canvas sidebar (reuse admin's `#sidebar` / `body.sidebar-open` pattern from `css/app.css` and `components/layout.js`), and wire the existing hamburger.
2. Active state by route prefix (`partner.orders.*`) **only in the presentation layer**, keeping the `route` prop. Use a data-attribute based group-open check.
3. Regroup the 11 nav groups into about 7 (Home · Orders & After-sales · Catalog & Inventory · Fulfilment & Shipping · Marketing & Ads · Finance · Store & Account), keeping every one of the 50 destinations (mapping table required per brief §4.3). Hide items the user cannot open using the **same permission names the routes already enforce** (visual only; route guards unchanged). Flag this for approval because it changes visibility.
4. Translate the 5 hard-coded labels using existing keys (`partner.nav.exceptional_zones` already exists).
5. Fix the dead topbar links by pointing them at the existing `partner.profile.index` / tabs.
6. Standardise on one stat card, one modal shell, one confirm dialog, one status-badge map, one empty state and one DataTable skin, keeping IDs.
7. Dashboard: make every KPI tile a link to its existing filtered list (disputes → support?tab=disputes, strikes → performance). Add a "needs attention" strip (SLA urgent, pending zone alerts, unpaid ad bookings, pending contracts) using data already available.
8. Replace physical direction classes with logical ones (`text-start`, `ps-`, `ms-`, `start-`), and make the toast position direction-aware.

---

## 2. Seller sign-up portal — `portal.` (public, no guard)

### 2.1 Target user and responsibilities
Prospective partners: product sellers, classified (Open Souq) advertisers, travel agencies, and influencers/creators/affiliates. Public marketing and education site (noon-partners style) plus the **registration wizards**. The content is admin-editable via the `portal_content()`, `portal_link()` and `portal_image()` helpers (`app/Helpers/portal_content.php`; 869 `data-portal-section` / helper usages; edited from admin `portal-content.index`, tracked in `portal-analytics`).

### 2.2 Navigation inventory
Top nav `portal/partials/nav.blade.php` (fixed, blurred, 72px; mobile drawer via Alpine `mobileOpen`):

| Item | Route | Sub-items (anchors) |
|---|---|---|
| Home | `portal.home` (redirects to `portal.join`) | — |
| Getting Started | `portal.how-it-works` | `#registering`, `#listings`, `#fulfilment` |
| Shipping & Fulfilment | `portal.fulfillment` | `#fbn`, `#fbp` |
| Grow Smarter | `portal.smart-tools` | `#ads`, `#fees`, `#insights` |
| Blog | `portal.blog.index` | — |
| Join Us | `portal.join` | — |
| Language toggle | `portal.language/{locale}` (**GET**) | — |
| Mobile CTA "Sign Up Now" | `portal_link(...)` default `portal.join` | — |

Other entry points: `portal.join` (choice cards product_vendor / open_souq / travel_agency / marketer, filtered by admin settings `join_option_*_enabled`), `join.select`, `join.options` (JSON), `join.continue`, `portal.vendors`, `portal.marketers`, `portal.marketers.type`, `portal.companies.open-souq(.category)`, `portal.companies.travel-agency`, `companies.travel-agency.register.{show,step,complete,success,logo.remove}`, `portal.register` (vendors/register, `register.{step,check-slug,cities,document-requirements,upload,document.remove,complete,track,success}`), `legal.seller-agreement(.file)`, `pages.show/{slug}`, `faq`, `blog.{index,show}`, and the country-prefixed `{country}/advertise/{sellers,brands,advertisers,product,display,request}`, `{country}/adsupport/*`, `{country}/helpcenter/*` (each with an un-prefixed redirect twin). Country switcher: `portal.country/{country}`. Legacy redirects: `/register`, `/register/success`, `/companies`.

Sub-sites use their own layouts and headers: `layouts/advertise.blade.php` + `partials/advertise-nav`, `layouts/adsupport.blade.php` + `partials/adsupport-header/footer`, `layouts/helpcenter.blade.php` + `partials/helpcenter-header/footer`.

### 2.3 Modules and workflows
- **Primary workflow, vendor registration:** `/join` → choose card → (`/vendors` landing) → `vendors/register`: Alpine `registrationWizard()` with **5 UI steps** (`portal/register/step-1..5`) posting to server steps 1–3, document upload, slug check, city lookup, contract display for the step-1 country (the page reloads if the country changes, line 46), tracking beacon (`register.track`), then `complete` → success page.
- **Travel agency registration:** `/companies/travel-agency` landing → `register` (2 server steps, logo upload) → success. Creates a *pending* TravelAgency plus owner.
- **Marketer path:** `/marketers` → `/marketers/{type}` (registration continues in the marketer panel).
- **Secondary:** education pages, blog, help center search, ad-support knowledge hub, advertise-request lead form (`advertise.request.store`), seller agreement download, static CMS pages.

### 2.4 Dashboard
None (public site).

### 2.5 Components and inconsistencies
- `<x-portal.choice-screen>`, `<x-portal.section-landing>`, `<x-portal.wavy-text>` plus 47 partials (heroes, solutions, testimonials, FAQs).
- Dark theme (`bg-black text-white`). The wizard mixes Nawy teal `#0F807E` with noon yellow `#feee00` borders (`register.blade.php` lines 55–57). 411 arbitrary hex classes and 17 inline styles. Scroll-to-top uses `bg-[#0F807E] text-gray-950`, which gives poor contrast.
- Fonts: Figtree + Cairo (two Bunny requests); body `font-family: 'Cairo','Figtree'`.
- Four separate header and footer systems (portal nav, advertise nav, adsupport header, helpcenter header).

### 2.6 Design and UX problems
1. Brand mix (noon yellow vs Nawy teal) and copied noon/advertise.noon/adsupport.noon structure. This should move to the Nawy identity (presentation only).
2. The wizard has 5 visual steps but 3 server steps, so validation errors can surface on a different visual step than expected. Check before restyling the progress bar.
3. The language switch is GET `/language/{locale}` and strips the fragment, so the user loses the anchor position on long pages. It differs from every authenticated panel (POST).
4. 102 physical-direction utilities in portal views.
5. Home (`/`) is a redirect to `/join`, so the logo always lands on the choice screen. The "Home" and "Join Us" nav items go to the same place.

### 2.7 Duplication and dependencies
- Two registration wizards (vendor vs travel agency) with different step components and JS (`js/portal/registration.js` vs `travel-agency-registration.js`). Visual unification is possible; the flows stay separate.
- `/companies` folded into `/join`; Open Souq reuses the vendor wizard.
- Depends on admin (portal content, analytics, join-option settings, application review, travel agency approval), the partner panel (post-approval login) and the travel panel.

### 2.8 Technical observations
- **Hooks:** `#scroll-top` (portal app.js), `x-data="registrationWizard()"`, `data-portal-section="*"` (admin content editor/analytics mapping; **must be kept**), `data-testid="classified-account-notice"`, `Alpine.store('locale')`.
- **RTL/LTR:** `dir` from `session('locale','ar')`. The adsupport and helpcenter layouts use `app()->getLocale()` instead, which is an inconsistent source within the same subdomain.
- `@include('portal.partials.safari-fixes')` holds Safari CSS workarounds. Keep it.

### 2.9 Presentation-only opportunities
Unify the 4 header systems visually, move hex colours to tokens, give the wizard a progress component that maps the 5 visual steps clearly, use RTL-logical utilities, and design a light/dark-aware portal theme consistent with the storefront.

---

## 3. Travel agency panel — `travel-agency.` (guard `travel_agency`)

### 3.1 Target user and the real agency workflow
- **Users:** the agency owner (`TravelAgency` model is itself authenticatable) and staff (`TravelAgencyMember`), with permissions from agency roles (`travel_agency.can:<perm>`; `TravelAgencyPermissionMiddleware`). Agency status: `pending → active → suspended` (`TravelAgencyStatus`).
- **Package lifecycle** (`TravelPackageStatus`): `draft` → (`packages.submit`, perm `packages.publish`) `pending_review` → admin approves → `active` → automatically `sold_out` when a confirmed booking fills capacity (`BookingController@updateStatus` line ~279) or `expired`. `packages.withdraw` (perm `packages.unpublish`) returns `pending_review` → `draft`. Editing a published package sends it back to `pending_review` (`PackageController@update` line ~255). Packages carry media, pricing tiers, inclusions and a contract file (`packages.contract.download`).
- **Inquiry, lead to booking** (`TravelPackageInquiryStatus`): `new` (sidebar badge) → `contacted` (`inquiries.manage`) → `converted` (`inquiries.convert`, links to a booking) or `closed` (`inquiries.close`).
- **Booking** (`TravelBookingStatus`): created by the customer on the storefront or by agency staff (`bookings.create` with `customer-search`; converting an inquiry marks it `converted`) → `pending_documents` (badge) → passport upload (`bookings.manage`) → **confirm** (requires passport; may set the package sold out) or **cancel** with reason (from pending or confirmed) → `completed` (system/admin; feeds revenue, payouts and wallet).
- **Bookable units** (chalets/hotel rooms on a daily calendar): CRUD, availability (single and bulk), time slots, photos (primary), link to a package. **No permission middleware** on these routes, only ownership checks in the controller.
- **Campaigns:** the agency funds marketer campaigns for trips through the same engine and wizard as vendors (`<x-marketer-campaign-wizard>`, wallet-funded) with pause, resume and cancel.
- **Finance:** revenue (completed bookings minus commission), payouts (derived monthly from completed bookings; there is no payout-batch table), wallet (per currency, transactions, withdrawal request — guarded by `bank_accounts.view`), sales report and export. Bank accounts sit behind feature flag `features.travel_agency_bank_accounts` (env `FEATURE_TA_BANK_ACCOUNTS`, default false). Edits go through **change requests** (`TravelAgencyChangeRequest`, locked sections).
- **Team and roles, support tickets, performance, profile and password.**

### 3.2 Navigation inventory (`layouts/travel-agency.blade.php`, hand-written `<a>` list, no groups)

| # | Label (key) | Route | Active match | Shown when | Route guard | Badge |
|---|---|---|---|---|---|---|
| 1 | Dashboard | `travel-agency.dashboard` | exact | always | auth | — |
| 2 | Packages | `travel-agency.packages.index` | `packages.*` | always | `packages.view` | — |
| 3 | Bookable Units (`travel.bookable_units.title`) | `travel-agency.bookable-units.index` | `bookable-units.*` | always | auth only | — |
| 4 | Bookings | `travel-agency.bookings.index` | `bookings.*` | always | `bookings.view` | amber = bookings `pending_documents` (cached 60s, `TravelAgencySidebarComposer`) |
| 5 | Interested Customers (`travel.inquiries.interested_clients`) | `travel-agency.inquiries.index` | `inquiries.*` | always | `inquiries.view` | rose = inquiries `new` |
| 6 | Campaigns | `travel-agency.campaigns.index` | `campaigns.*` | `can('campaigns.view')` | `campaigns.view` | — |
| 7 | Revenue Report | `travel-agency.reports.revenue` | exact | `can('reports.view')` | `reports.view` | — |
| 8 | Bookings Report | `travel-agency.reports.bookings` | exact | `can('reports.view')` | `reports.view` | — |
| 9 | Packages Performance | `travel-agency.reports.packages` | exact | `can('reports.view')` | `reports.view` | — |
| 10 | Performance | `travel-agency.performance.index` | `performance.*` | `can('reports.view')` | `reports.view` | — |
| 11 | Support | `travel-agency.support.index` | `support.*` | `can('support.view')` | `support.view` | amber = open tickets |
| 12 | Revenue (finance) | `travel-agency.finance.revenue` | exact | `can('reports.view')` | `reports.view` | — |
| 13 | Payouts | `travel-agency.finance.payouts` | exact | `can('reports.view')` | `reports.view` | — |
| 14 | Sales Report | `travel-agency.finance.sales-report` | exact | `can('reports.view')` | `reports.view` | — |
| 15 | Wallet | `travel-agency.finance.wallet` | exact | `can('bank_accounts.view')` | `bank_accounts.view` | — |
| 16 | Profile | `travel-agency.profile.edit` | `profile.*` | always | auth | — |
| 17 | Bank Accounts | `travel-agency.bank-accounts.index` | `bank-accounts.*` or `change-requests.*` | `can('bank_accounts.view')` **but rendered with `class="hidden"`** (never visible) | `bank_accounts.view` | — |
| 18 | Team | `travel-agency.team.index` | `team.*` | **`isOwner()`** | `team.view` | — |
| 19 | Roles | `travel-agency.roles.index` | `roles.*` | **`isOwner()`** | `roles.view` | — |
| 20 | Logout (POST) | `travel-agency.logout` | — | always | auth | — |

Topbar: hamburger (`onclick="toggleMobileSidebar()"`, matched by `aria-label`), page title, `<x-notification-bell guard="travel_agency">` (its "view all" goes to `travel-agency.notifications.index`, which is otherwise not in the nav), and the language dropdown (2 POST forms → `travel-agency.locale.switch`).
**Reachable only from inside pages:** `packages.create/show/edit`, `bookable-units.create/show/edit`, `bookings.create/show`, `campaigns.create` (select-trip) and `create-trip/{package}`, `campaigns.show`, `change-requests.index` (only linked from the hidden Bank Accounts page, so effectively **unreachable while the link is hidden**), `team.create/edit`, `roles.create/edit/permissions`, `support.create/show`, all `*.export` routes (CSV/Excel/Word links).

### 3.3 Module inventory
Packages (`packages/{index,show,create,edit,_form}`; the form is 445 lines), Bookable units (`bookable-units/{index,create,edit,show}`), Bookings (`bookings/{index,create(437 lines),show}`), Inquiries (`inquiries/index`, inline row actions), Campaigns (`campaigns/{index,select-trip,create,show}` using shared marketer-campaign components), Reports (`reports/{revenue,bookings,packages}` + `js/travel_agency/reports.js`, `window.REVENUE_CHART_DATA`, `BOOKINGS_OVER_TIME_DATA`, `BOOKINGS_STATUS_DATA`), Performance (`performance/index` + `performance.js`, `window.PERFORMANCE`), Finance (`finance/{revenue,payouts,sales-report,wallet}`), Bank accounts and change requests (`bank-accounts/index` + `bank-accounts.js`, `change-requests/index`), Team (`team/{index,create,edit}` + `team.js` using `components/datatable.js`; `window.TEAM_ROUTES`, `TEAM_LABELS`, `TEAM_CAN_MANAGE`), Roles (`roles/*` + `roles.js`, a copy of partner's), Support (`support/*`), Profile (`profile/edit`), Auth (`auth/login`, stand-alone and **hard-coded `lang="ar" dir="rtl"`**).

### 3.4 Dashboard (`travel-agency/dashboard.blade.php`)
Welcome heading with the agency name; 5 counters (active packages, pending review, total bookings, pending documents, new inquiries) in hand-built tiles (not `partner-stat-card`, not `stat-card`); a total-revenue block per currency; a package status breakdown (inline status→colour map); recent bookings table; recent inquiries (link → `inquiries.index?status=new`); recent packages with "+ add package". No chart, no quick actions for "confirm booking / upload passport", and the counters are not linked.

### 3.5 Component inventory and inconsistencies
- Sidebar and topbar are styled by a 150-line `<style>` block in the layout (`#ta-sidebar`, `#ta-content`, `#ta-topbar`, `#ta-main`, `.nav-badge`, `.nav-badge.rose`, `.brand`, `.sidebar-footer`). Inline SVG icons per item (no heroicon component). Logout uses an inline `style`.
- Status maps are duplicated inline in `dashboard.blade.php` (2 maps), `bookings/show.blade.php` (`$statusColors` / `$statusLabels`) and other list views. There is no shared `<x-status-badge>` mapping for travel enums.
- Flash colours differ from partner (`emerald` / `amber` vs `green` / `red`). Confirmations use native `confirm()` (4 places, e.g. campaign pause/resume/cancel). Only `<x-card>` (3 uses) comes from the shared library.
- Brand block shows `auth()->guard('travel_agency')->user()->name`, which for a **member** is the member's name, not the agency's (`$taAgency` from the composer is available but unused there). The icon is the emoji "✈".
- The layout loads the **portal** JS bundle (Alpine + echo only). jQuery is only present on pages that import `components/datatable.js` (team). Pages that need Swal, Toastify or select2 must import them individually.

### 3.6 Design problems
Slate + blue palette unrelated to both partner and the Nawy brand; a flat list of 19 links with no grouping (reports, finance and performance are 7 separate peers); inconsistent card radii (`rounded-xl` ×146, `rounded-lg` ×188, `rounded-2xl` ×16); and there is no visual hierarchy in the dashboard.

### 3.7 UX problems
1. Revenue appears twice under different names ("Revenue Report" `reports.revenue` vs "Revenue" `finance.revenue`); both are computed from completed bookings minus commission. "Sales Report" (finance) vs "Bookings Report" (reports) overlap too.
2. Bank Accounts is permanently hidden by CSS, so Change Requests has no entry point. Members with `team.view` / `roles.view` permission cannot see Team or Roles (owner-only Blade check vs permission-based route).
3. Inquiries are labelled "Interested Customers" in the nav but "Inquiries" elsewhere.
4. Bookable Units vs Packages: two separate products in a flat list with no explanation. The routes have no permission middleware, so every member sees and edits them.
5. No dashboard shortcuts for the daily queue (pending documents → upload passport → confirm). The badge exists, but the dashboard counters are not links.
6. Login is Arabic-only regardless of preference.
7. Mobile sidebar exists (translateX off-canvas) but has no backdrop, and close-on-outside-click relies on `aria-label` text matching.

### 3.8 Duplicated functionality
- **Within:** reports vs finance (above), and the performance vs packages-performance report.
- **Vs partner:** support tickets, team, roles (copy-pasted `roles/_form.blade.php` and `roles.js` exist in both panels), bank accounts and change requests, wallet, sales report, notifications, marketer campaigns (already shared via components — a good precedent).
- **Vs admin:** `admin.travel.{agencies,bookable-units,bookings,change-requests,categories,cities,countries,…}` manage the same records. Classify as **SHARE** (admin oversight vs agency operations); keep separate UIs.

### 3.9 Dependencies
Portal (agency registration), admin (agency approval, package review, change requests, commission rate, payouts), storefront (customer inquiries and bookings), marketer panel (trip campaigns), mobile `travel_app`.

### 3.10 Technical observations
- **Nav:** hard-coded in the layout. Badges come from `TravelAgencySidebarComposer` (registered for `travel-agency.*` and `layouts.travel-agency`, cache key `travel-agency.{id}.sidebar-badges`, TTL 60s). It also exposes `$taAgency` and `$taIsOwner`.
- **Hooks to keep:** `#ta-sidebar`, `#ta-content`, `#ta-topbar`, `#ta-main`, the `.open` class, `toggleMobileSidebar()`, the `aria-label="{{ __('travel.nav.toggle_menu') }}"` selector used by the outside-click handler, chart globals (`REVENUE_CHART_DATA`, `BOOKINGS_OVER_TIME_DATA`, `BOOKINGS_STATUS_DATA`, `PERFORMANCE`), `TEAM_*`, `BANK_ACCOUNTS`, `ROLES`, the marketer-campaign wizard props, and the query keys `status` and `package_id` on inquiries.
- **RTL/LTR:** `<html lang dir>` from `app()->getLocale()`. The switch is a POST to `travel-agency.locale.switch` (sets `locale`, `locale_override`, `dir`). The layout CSS uses logical `inset-inline-start` / `margin-inline-start` and explicitly flips `translateX` for RTL (good). There are 47 physical-direction utilities in views, and the login page is hard-coded RTL.
- **Per-panel CSS:** the inline `<style>` in the layout is the only per-panel stylesheet. Moving it into tokens or Tailwind must keep the IDs.

### 3.11 Presentation-only opportunities
Group the nav into **Operations** (Dashboard, Bookings, Inquiries, Packages, Bookable Units), **Growth** (Campaigns), **Money** (Revenue, Payouts, Wallet, Sales Report, [Bank Accounts when flag on]), **Insights** (Revenue / Bookings / Packages reports, Performance) and **Agency** (Profile, Team, Roles, Support), keeping all 19 destinations. Show the agency name and logo in the brand block. Build a "today's queue" dashboard from the existing counts, with linked tiles. Add a shared travel status-badge component for the 3 enums. Add a backdrop to the mobile drawer. Localise the login. Visibility changes (Bank Accounts `hidden`, Team/Roles owner check) are **behaviour changes and need owner approval**; document them, do not just flip them.

---

## 4. In-store POS — `pos.` (guard `store_staff`, tablet-first)

### 4.1 Target user and responsibilities
Cashiers, supervisors and store managers at physical Nawy branches (`Store` model; `vendor_id` is reserved for future vendor shops; stock comes from the linked warehouse). Capabilities by role (`StoreStaff::CAPABILITIES`): cashier `pos.sell`, `pos.shift_close`; supervisor adds `pos.refund`, `pos.void`, `pos.manual_line`, `pos.override_price`; manager adds `pos.reports`. Cashier actions that need more ask for a **supervisor PIN**. Stores and staff are managed in admin (`admin.stores.*`, `admin.store-staff.*`, `admin.pos-reports.*`).

### 4.2 Navigation inventory (`layouts/pos.blade.php`, top bar, shown only when `$posStaff` is set)

| Item | Route | Active match | Guard |
|---|---|---|---|
| New sale | `pos.home` | exact | `auth.pos` |
| Today's sales | `pos.sales.index` | `pos.sales.*` | `auth.pos` |
| Shift | `pos.shift.close-form` | `pos.shift.*` | `auth.pos` |
| EN / ع toggle (POST) | `pos.locale.switch` | — | web |
| Sign out (POST) | `pos.logout` | — | `auth.pos` |

Other pages: `pos.login`, `pos.stores.select` / `stores.choose` (multi-store staff), `pos.shift.create` (open shift with float), `pos.shift.report`, `pos.sales.receipt`, `pos.sales.refund-form`, the public signed e-receipt `pos.receipt.public`. AJAX: `customers.{lookup,scan,enrol,otp.send,otp.verify,clear}`, `catalog.{scan,search}`, `sales.{store,send-receipt,void,refund}`.

### 4.3 Workflows
Primary: login → choose store → open shift → sale screen (scan or search items → attach a customer by phone lookup / QR scan / enrol with OTP → points-earn preview → complete → success modal → print or send receipt) → today's sales (void or refund, PIN if needed) → close shift → shift report. There is no dashboard; the sale screen is home.

### 4.4 Components and inconsistencies
- `pos/sale.blade.php` is one Alpine component `posSale(@js($config))` with a cart grid `lg:grid-cols-[1fr_360px]` and modals (`modal === 'success'`, OTP, QR). `posSaleActions` and `posRefund` handle void and refund.
- Styling is arbitrary-value Tailwind with the Nawy palette (`#11535F`, `#F8B200`, `#F3F4F8`, `#0E0E0E`, `#E12413`, `#38AE04`, `#EFFDF2`; 176 hex utilities), radius `rounded-[10px]` / `rounded-2xl`, and custom shadows. This is the closest panel to the Nawy brand, but it is not tokenised.
- **Void reason and supervisor PIN are collected with `window.prompt()`** (`js/pos/app.js` lines ~284, 297, 321). The PIN is typed into a plain native prompt (visible text, no masking, not styled, not localised in the chrome). This is the biggest UX and visual issue; replace it with a masked modal while keeping the same payload (`reason`, `supervisor_pin`).
- The header nav does not collapse on narrow screens (5 inline items plus the store/staff block). Fine on tablet, cramped on phone widths.

### 4.5 Duplication and dependencies
POS reports duplicate admin `pos-reports`; the customer, loyalty-points and wallet engines are shared with the storefront; inventory is shared with warehouses (FBN). No overlap with the partner panel today (but see `Store.vendor_id` future).

### 4.6 Technical observations
- **Hooks to keep:** `data-testid` attributes (`pos-scan`, `pos-line`, `pos-phone`, `pos-customer-card`, `pos-due`, `pos-points-preview`, `pos-error`, `pos-complete`, `pos-success`, `pos-otp`, `pos-qr-input`) are used by e2e tests. Also `x-ref="otp"` and `x-ref="qrInput"`, `window.posApi`, `Alpine.data('posSale'|'posSaleActions'|'posRefund')`, `.no-print` (print CSS for receipts), and `window.trans = {pos: __('pos.js')}` (a reduced translation payload, unlike the other panels).
- **RTL/LTR:** `dir` from `app()->getLocale()`. A single POST toggle sets `locale`, `locale_override` and `dir`. Phone, OTP and QR inputs are forced `dir="ltr"` (correct). There are 0 physical-direction utilities.
- The viewport sets `maximum-scale=1` (blocks pinch-zoom, an accessibility issue; possibly intentional for kiosks, so confirm before changing).

### 4.7 Presentation-only opportunities
Tokenise the Nawy palette into the shared design system (POS colours are a good seed for the brand tokens). Use masked PIN and reason modals instead of `prompt()`, keeping the same JS payloads. Make the header responsive. Give the receipt and shift-report print layouts the design-system type scale.

---

## 5. Cross-panel findings

### 5.1 RTL/LTR and language switching

| Panel | `dir` source | Switch mechanism | Session keys set | Known gaps |
|---|---|---|---|---|
| partner | `session('locale','ar')` + `SetVendorLocale` middleware (vendor's preferred locale unless overridden) | POST `partner.locale.switch` via hidden forms + AR/EN pill | `locale`, `locale_override`, `dir` | forgot/reset hard-coded RTL; `text-right` table headers; toast `position:'left'`; 319 physical classes |
| portal | `session('locale','ar')` (adsupport/helpcenter layouts use `app()->getLocale()`) | GET `portal.language/{locale}` (drops URL fragment) | `locale` | 102 physical classes; `Alpine.store('locale')` toggles via `/language/` |
| travel-agency | `app()->getLocale()` | POST `travel-agency.locale.switch`, dropdown | `locale`, `locale_override`, `dir` | login hard-coded RTL; 47 physical classes |
| pos | `app()->getLocale()` | POST `pos.locale.switch`, single toggle | `locale`, `locale_override`, `dir` | none significant |

There are three UI patterns for the same action (pill, dropdown, single button). Standardise on one visual component (an `<x-lang-toggle>` component already exists, unused) that still posts to each panel's **existing** route.

### 5.2 Shared building blocks worth formalising (presentation layer)
Sidebar shell (admin has the most complete one: `#sidebar`, `.nav-group`, collapse, mobile, RTL in `css/app.css`), stat/KPI card (3 implementations), status badge with per-domain maps (orders, listings, travel bookings, packages, inquiries, POS sales), modal shell that keeps the `hidden`/`flex` contract, confirm dialog (replace `confirm()` and `prompt()`), empty state, data-table skin for both DataTable factories, flash/toast (direction-aware), page header with breadcrumb and primary action, and the language toggle.

### 5.3 Risks for implementation
- The `partner-nav-group` active detection depends on the `bg-yellow-400/10` class string.
- About 450 JS-referenced IDs across partner and travel, plus `window.*` config objects and `data-testid` / `data-portal-section` attributes, must survive.
- Query-string tab keys (`?tab=disputes|documents|…`) are produced by controllers.
- Changing nav *visibility* (hiding unauthorised items, un-hiding travel Bank Accounts, member access to Team/Roles) changes behaviour as perceived by users and needs approval, even though route guards stay the same.
- The travel layout relies on the portal JS bundle. Moving it to a different bundle could change which globals (Alpine plugins, echo) exist.
