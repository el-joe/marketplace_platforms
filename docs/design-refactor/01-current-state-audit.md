# 01 — Current-State Audit (Phase 1 deliverable)

> Synthesis of the six discovery audits, written 2026-12-02 against commit `34e5ebd3` plus uncommitted work.
> **Strict Preservation Mode ([00-OWNER-BRIEF.md](00-OWNER-BRIEF.md) §4) applies to every line of this document.** Words like
> "duplicated", "orphaned", "dead" or "defect" describe what was found. They never authorise removing or changing behaviour.
> Each section links to the detailed audit, which holds the full tables, file and line references, and selector lists:
>
> | Code | Audit file | Scope |
> |---|---|---|
> | A | [audit/A-admin.md](audit/A-admin.md) | Admin panel (`admin.`) |
> | B | [audit/B-vendor-travel.md](audit/B-vendor-travel.md) | Vendor (`partner.`), seller portal (`portal.`), travel agency (`travel-agency.`), POS (`pos.`) |
> | C | [audit/C-marketer-carrier-delivery.md](audit/C-marketer-carrier-delivery.md) | Marketer (`marketer.`), supervisor/carrier (`carrier.`), delivery (`delivery.`) |
> | D | [audit/D-mobile-apps.md](audit/D-mobile-apps.md) | Five Flutter apps |
> | E | [audit/E-page-builder.md](audit/E-page-builder.md) | Page Builder engine, editor and renderers |
> | F | [audit/F-storefront-design-system.md](audit/F-storefront-design-system.md) | Next.js storefront and token inventory for every codebase |
>
> Route counts come from [baseline/routes-before.json](baseline/routes-before.json) (2,700 routes).

---

## 1. Executive summary

1. **Ten separate surfaces, ten visual languages.** There are 8 Blade web panels (admin, vendor, portal, travel agency, marketer, carrier, delivery, POS), one Next.js storefront and five Flutter apps. Between them they use **7 different primary colours** (teal `#06807F`, sky `#0284C7`, amber `#FBBF24`, IBM blue `#0F62FE`, indigo `#6366F1`, sky `#0EA5E9`, portal teal `#0F807E`), 4 "brand" teals and 4 font stacks. Only the storefront, `customer_app`, the portal (approximately) and POS carry the Nawy brand. ([F §7.4](audit/F-storefront-design-system.md))
2. **The admin is the biggest surface**: 1,227 named routes, 289 full pages and a data-driven sidebar with **17 groups and about 150 links**. The Documentation group alone has 24 rows. Several items sit in the wrong group: Flash Sales is under Inventory, Custom Pages is under Catalog, and shipping configuration is split between Platform Settings and Delivery. ([A §2, §6.1](audit/A-admin.md))
3. **Working pages have no navigation path.** These include 8 or more admin pages (the wallet withdrawal queue, which the dashboard counter refers to; wallet COD settlements; bestsellers; FBT; currency exchange rates; travel change requests; international shipping rates; banner placements), 4 marketer routes (Inventory ×3 and My promote bookings) and the travel-agency change-requests page (its only link is hidden by CSS). Each needs a visible home, which is an additive change.
4. **There is no "Supervisor" panel as the brief imagines it.** The external supervisor is the **shipping-company supervisor** in the `carrier.` panel. Inside admin, the "supervisor" role is the scoped vendor-relations / `vendors.assigned_only` admin. ([A §1.2](audit/A-admin.md), [C §2](audit/C-marketer-carrier-delivery.md))
5. **Mobile web is broken for three panels.** Vendor and marketer have fixed 240 px sidebars with no drawer; on a phone the marketer panel leaves about 135 px for content. Delivery has 7 bottom tabs in 480 px with 10 px labels. ([B §1.8](audit/B-vendor-travel.md), [C §1.7, §3.7](audit/C-marketer-carrier-delivery.md))
6. **A shared component library exists but is barely used.** The `resources/views/components` library (card, stat-card, status-badge, empty-state, modal, confirm-modal, table, filter, flash-message, lang-toggle) is used only partly by admin, little by vendor, and **not at all** by marketer, carrier and delivery. Admin alone has four table patterns, three confirmation mechanisms and five card variants. This is the main lever for a re-skin that touches no logic.
7. **Silent visual fallbacks.** 21 icon names used by the admin navigation are missing from the inline heroicon map, so about 50 sidebar rows render the same "cube" icon. The classes `btn-xs`, `btn-warning`, `btn-outline` and `badge-*` are used in 50+ files but never defined. ([A §5.2, §6.4](audit/A-admin.md))
8. **One CSS bundle (`resources/css/app.css` + `components.css`) styles every Blade panel.** A token change spreads to every Blade panel at once. That is good for consistency and risky for isolation. Hundreds of IDs, classes, `data-*` attributes and `window.*` globals are JS contracts that must not be renamed. ([A §8](audit/A-admin.md), [B §5.3](audit/B-vendor-travel.md))
9. **The Page Builder is a sound relational engine with a rough editor.** Its canvas is a structural outline, not WYSIWYG. Autosave writes straight to live data, and "draft" exists only at page level. Next.js renders 13 of the 22 block types. **Form field `name`s are the saved schema**, so renaming an input rewrites data. ([E §0, §6](audit/E-page-builder.md))
10. **Security defect (pre-existing):** `text_block` HTML reaches the Next.js storefront unsanitised through `dangerouslySetInnerHTML`, which is a stored-XSS path for anyone holding `pages.manage`. ([E §5](audit/E-page-builder.md))
11. **The storefront CTAs are off-brand.** Money-path buttons (add to cart, checkout, coupons, travel booking) use noon blue in three different hex values. The shadcn `primary` is black and the Button `default` variant is white. 23 assets are still hot-linked from `f.nooncdn.com`, including 12 fake "customer photos" shown on every product's reviews. ([F §4–5](audit/F-storefront-design-system.md))
12. **Visibility and permissions disagree.** The seeded `finance_admin` role cannot see any Finance menu item. Vendor staff see sidebar items whose routes then deny them with a hard-coded English flash message. The admin Settings link is shown to everyone and returns 403. Travel-agency Team and Roles are owner-only in the menu but permission-based on the route. All of these need **owner approval** before any change.
13. **Arabic, RTL and i18n gaps.** Every web panel mixes physical and logical direction utilities (admin about 900 physical vs about 1,260 logical; vendor 319 physical; storefront 131). Some login pages are hard-coded RTL. The delivery OTP boxes run right-to-left. 64 views display `name_ar` directly instead of the localised value. The four operator Flutter apps are **English-only**.
14. **`customer_app` is the de-facto design system.** It has a full token set (teal, Cairo, spacing, radius, elevation), 944/944 EN/AR keys, and shared empty, error and skeleton states. It should seed the single token source for every codebase. ([D §0, §6–7](audit/D-mobile-apps.md))
15. **Overlap between panels is a SHARE pattern, not a MERGE pattern.** COD, payouts, listings, campaigns, ad slots, support, team/roles and classifieds each appear in 3–6 panels with role-specific views of the same data. Consolidation should happen in navigation and shared visual components, never by merging screens (decision D3 in [MASTER-PLAN.md](MASTER-PLAN.md)).

---

## 2. Panel inventory

Route counts are named routes in the baseline, counted by name prefix. Web and API routes are split where the prefix covers both.

| Panel | Host / app | Target user | Guard | # routes (baseline) | # menu items | Layout file | Nav source | Audit |
|---|---|---|---|---|---|---|---|---|
| **Admin** | `admin.` (Blade) | Nawy platform staff; scoped account managers | `admin` (Spatie, about 257 permissions) | **1,227** `admin.*` (478 GET) | 17 groups, ~150 items (148 distinct routes) + 3 bottom links | `layouts/admin.blade.php` + `partials/{sidebar,topbar}` | `NavigationService::adminNavigation()` (data array, permission-filtered, bilingual search) | [A](audit/A-admin.md) |
| **Vendor / Partner** | `partner.` (Blade) | Vendor owner and staff (product **or** classified vendor) | `vendor` + `vendor.can:*`, `vendor.type:*` | **382** `partner.*` (309 web + 73 `api/partner`) + **147** `vendor.*` (former `api/vendor/v1`, mobile — since 2026-12-02 the 99 non-overlapping ones live under `api/partner/v1`) | 11 groups, 49 items + logout | `layouts/partner.blade.php` + `partner/partials/{sidebar,topbar}` | Hand-written Blade using `<x-partner-nav-group>` / `<x-partner-nav-item>` | [B §1](audit/B-vendor-travel.md) |
| **Seller portal** | `portal.` (Blade, public) | Prospective vendors, agencies, marketers | none | **69** `portal.*` | 6 top items + language toggle (+ 3 sub-site headers) | `layouts/portal.blade.php` (+ `advertise`, `adsupport`, `helpcenter`) | `portal/partials/nav.blade.php` | [B §2](audit/B-vendor-travel.md) |
| **Travel agency** | `travel-agency.` (Blade) | Agency owner and members | `travel_agency` + `travel_agency.can:*` | **108** `travel-agency.*` (the 6 `travel.*` names are storefront `{country}/travel` API routes, not part of the panel) | 19 flat links + logout | `layouts/travel-agency.blade.php` (single file, inline `<style>`) | Hard-coded `<a>` list; badges from `TravelAgencySidebarComposer` | [B §3](audit/B-vendor-travel.md) |
| **Marketer** | `marketer.` (Blade) | Affiliates, influencers, brokers | `marketer` (`auth.marketer`) | **196** `marketer.*` (153 web + 43 `api/marketer`) | 27 flat links + logout | `layouts/marketer.blade.php` (414 lines) | Inline `<a>` blocks with inline badge queries | [C §1](audit/C-marketer-carrier-delivery.md) |
| **Supervisor (carrier)** | `carrier.` (Blade) | Shipping-company supervisors | `shipping_supervisor` + JSON `permissions` (4 permissions) | **80** `carrier.*` (43 web + 37 `api/carrier`) | 6 top-nav items + 6 report tabs | `layouts/carrier.blade.php` (169 lines) | Inline in the layout, wrapped in `hasPermission()` | [C §2](audit/C-marketer-carrier-delivery.md) |
| **Delivery** | `delivery.` (Blade, phone shell) | Delivery agents | `delivery` | **26** `delivery.*` (the delivery mobile API routes are unnamed) | 7 bottom tabs | `layouts/delivery.blade.php` (445 lines, ~200 lines of inline CSS) | Inline bottom bar | [C §3](audit/C-marketer-carrier-delivery.md) |
| **POS** | `pos.` (Blade, tablet) | Cashiers, supervisors, store managers | `store_staff` (capabilities by role) | **28** `pos.*` | 3 items + language toggle + sign out | `layouts/pos.blade.php` (top bar) | Inline | [B §4](audit/B-vendor-travel.md) |
| **Storefront** | Next.js 16 (`/{country}-{lang}`) | Shoppers | customer session; `proxy.ts` gate | 52 route entries (~63 `page.tsx`); consumes **260** `customer.*` API routes | Header + mega menu, mobile bottom nav (5), account sidebar (20 links in 3 groups) | `(noon)`, `(pages-with-footer)`, `(profile)`, `(flights)`, `checkout` shells | `Header.tsx`, `categories-nav.tsx`, `MobileNav.tsx`, `profile/nav-links.ts` | [F §2–3](audit/F-storefront-design-system.md) |
| **Mobile apps** | Flutter: `customer_app`, `partner_app`, `delivery_app`, `carrier_app`, `travel_app` | Shopper / vendor / agent / supervisor / agency | API tokens | `api_customer_v1`, `api/partner`, `api/delivery`, `api/carrier`, `api/travel-agency` | 5 bottom tabs each | `go_router` shells | `routes.dart` / `app_router.dart` per app | [D](audit/D-mobile-apps.md) |

Page-level size: admin has 418 Blade files (289 full pages), vendor 113, portal 84, marketer 76, travel 39, carrier 17, delivery 9 and POS 9. The Page Builder editor is a 41-file sub-app inside admin.

---

## 3. Module inventory (business domain × panel)

Legend: **M** manage (configure and approve, full CRUD) · **O** operate (does the daily work on their own records) · **Mon** monitor (reads aggregate status, may assign) · **V** view only · blank = not exposed. Apps: `c` customer, `p` partner, `d` delivery, `k` carrier, `t` travel.

| Domain | Admin | Vendor | Travel | Marketer | Carrier | Delivery | POS | Portal | Storefront | Apps |
|---|---|---|---|---|---|---|---|---|---|---|
| Orders & fulfilment | M | O (sub-order confirm → ship → deliver) | O (bookings) | V (attributed and own orders) | Mon (assignments) | O (deliver) | O (in-store sale) | | O (place, track, cancel) | c O, p V, d O, k Mon |
| Returns, disputes, warranty | M (split across Orders, Catalog, Finance) | O | | | V (claims) | | O (refund, void) | | O (request) | c O, p V |
| Catalog & listings | M (products, platform/vendor/marketer listings, categories, brands, attributes) | O (listings, product requests, size guides) | O (packages, bookable units) | O (own listings, product requests) | | | V (scan/search) | | V | c V, p V |
| Inventory, warehouses, FBN | M | O | | O (inventory pages are orphans) | | | V (warehouse stock) | | | p V |
| Delivery & logistics | M (agents, zones, assignments, live map, shipping rules, carriers) | O (shipping companies, carrier claims, exceptional zones) | | | O (agents, assign, reassign) | O | | | V (tracking) | d O, k O |
| Finance (payouts, wallets, COD, ledger) | M | V (payouts, transactions, sales report) + O (wallet, bank change requests) | V + O (wallet withdrawal) | V + O (withdraw) | Mon (earnings, payouts, COD reports) | V + O (withdraw, COD remit) | O (shift close) | | O (wallet, credits) | c O, p V, d O, k Mon |
| Promotions (flash sales, coupons, vouchers, gift cards, upsell) | M | O (submissions, coupons, participation, proposals, Nawy promotions) | | O (flash and coupon invites) | | | | | V / O (redeem) | c O |
| Affiliate / marketer campaigns | M (approve, settings, challenges, jobs) | O (fund campaigns, offers market) | O (trip campaigns) | O (accept, claim, share) | | | | V (marketer landing) | V (referral links, marketer stores) | c V |
| Advertising (ad slots, bookings, sponsored ads) | M | O | | O (promote, ad packages) | | | | V (advertise lead form) | V (ads) | |
| Content, CMS & Page Builder | M | | | | | | | V (renders admin portal content) | V (renders pages) | c V |
| Classifieds | M (categories, approve listings) | O (classified vendor) | | O (classifieds, wanted ads) | | | | V (Open Souq landing) | O (browse, inquire, contract) | c O, p V |
| Travel | M (agencies, packages, bookings, geo, change requests) | | O | O (classifieds/travel tabs on store) | | | | O (agency sign-up) | O (book) | c O, t V (skeleton) |
| Users & access | M (admins, roles, customers, vendors, marketers, store staff) | O (team, roles) | O (team, roles; owner only) | | O (supervisors, agents) | | | O (registration) | O (profile, security) | k O |
| Contracts & legal | M (templates, signatures) | O (sign, history) | | O (sign, exclusive) | | | | V (seller agreement) | O (customer contracts) | c V |
| Support & help | M (tickets, help centre, knowledge hub) | O | O | O | | | | V (help centre, adsupport) | O (tickets, chats) | c O, d O |
| Analytics & reports | M (dashboard, analytics, AI, financial, POS, carrier scorecard) | V (performance, sales) | V (3 reports, performance) | V (reports) | V (6 reports) | V (earnings) | V (manager reports) | | | p V, k V |
| In-store & loyalty | M | | | | | | O | | V (Nawy card, QR) | c V (loyalty card not built) |
| Chat | | | | O (conversations) | | | | | O | c O |
| Notifications | O (send push) | V | V | V | V | V (bell "view all" 404s) | | | V | all V |

The panel-by-panel module tables are in [A §3](audit/A-admin.md), [B §1.3, §3.3](audit/B-vendor-travel.md), [C §1.3, §2.3, §3.3](audit/C-marketer-carrier-delivery.md), [D §1.2–5.2](audit/D-mobile-apps.md) and [F §2](audit/F-storefront-design-system.md).

---

## 4. Navigation inventory summary

| Panel | Nav type | Size | Depth | Badges | Orphaned / unreachable | Duplicated destinations | Active-state method | Mobile nav |
|---|---|---|---|---|---|---|---|---|
| Admin | Sidebar accordion (first group flat) + topbar | 17 groups / ~150 items | Group → item → in-page sub-pages | 17 counters, all styled as red to-dos | ≥8 orphan pages ([A §2.4](audit/A-admin.md)); 5 Docs views not in the menu | Product-link commission ×2 (both groups highlight); Shipping Zones ×2; Profile and Logout in both sidebar and topbar | `rtrim($route,'.index')` character-set bug | Off-canvas works, but the collapsed rail shows "cube" icons |
| Vendor | Sidebar, collapsible groups | 11 groups / 49 items | Group → item (~28 in-page-only pages) | 2 (exceptional zones, unpaid ad bookings; uncached queries) | `vendor/promotion_requests/*` views; city-surcharges and AI credits are hidden but live | `marketer-campaigns` in 2 groups (mutually exclusive); Disputes redirects to Support; Documents redirects to Profile; change requests reachable from 3 places | Exact `routeIs`, so detail pages lose the highlight | **None** (the hamburger is a placeholder) |
| Portal | Fixed top nav + 3 sub-site headers | 6 items + anchors | Page → anchor | — | — | Home and Join Us both go to `/join` | — | Alpine drawer |
| Travel agency | Flat sidebar | 19 links | 1 | 3 (pending documents, new inquiries, open tickets) | Change requests (its only link is hidden); notifications only through the bell | Revenue under both Reports and Finance; Sales vs Bookings report | Prefix | Off-canvas with no backdrop |
| Marketer | Flat sidebar | 27 links | 1 (+ in-page pill tabs) | 5 (3 from inline layout queries) | Inventory ×3, `promote.bookings.index`; JS files `dashboard.js` and `qr-generator.js` never built | Offers market and "Classifieds to promote" use one controller with two entries | `routeIs` patterns | **None** (orphaned drawer CSS in `app.css`) |
| Carrier | Top nav + copy-pasted report tab strip | 6 + 6 tabs | 2 | 0 (no unassigned count) | Agent search, filter and export exist only in the backend | Report tab strip pasted 6 times | Route patterns | Burger on `<lg` |
| Delivery | Bottom tab bar | 7 tabs | 1 | 0 (only a COD banner) | `delivery.notifications.index` does not exist, so the bell's "view all" 404s | Dashboard quick actions repeat the tabs; logout appears twice | `str_starts_with` prefix; the Map tab can never be active | Is the mobile nav |
| POS | Top bar | 3 items | 1 | — | — | — | Prefix | Does not collapse on phones |
| Storefront | Header, hover mega menu, mobile bottom nav, account sidebar | 5 bottom items; 20 account links | Up to 3 | Cart | `/celebrities` and `/classifieds` are soft-404s; orphan components | Header dropdown shows 7 of the 20 account links; `/tickets` and `/chats` are missing from the sidebar | Exact pathname | 9 px labels; the whole account sidebar renders above every account page |
| Apps | Bottom tabs (5 each) | — | 2 | Cart / bell | `travel_app` `/reports`; `customer_app` `/vendors/:id` is a placeholder | Wallet and COD reachable from both Earnings and Profile (`delivery_app`) | `go_router` | Native |

Full per-item tables (route, permission, badge): [A §2.2](audit/A-admin.md), [B §1.2, §2.2, §3.2, §4.2](audit/B-vendor-travel.md), [C §1.2, §2.2, §3.2](audit/C-marketer-carrier-delivery.md), [D §1.1–5.1](audit/D-mobile-apps.md), [F §3](audit/F-storefront-design-system.md).

---

## 5. UI component inventory

### 5.1 Shared Blade components (`backend/resources/views/components/`) and where they are used

| Component | Admin | Vendor | Travel | Marketer / Carrier / Delivery | Hand-built duplicates |
|---|---|---|---|---|---|
| `<x-card>` | 125 files | 2 | 3 | 0 | Admin: ~314 hand-written `bg-white rounded-xl border` blocks plus 4 other variants. Vendor: `rounded-2xl` ×245, `rounded-xl` ×366, `rounded-lg` ×414 |
| `<x-stat-card>` | 40 (not on the dashboard) | 0, uses its twin `<x-partner-stat-card>` (19) | 0 (hand-built tiles) | 0 (hand-built in 4+ views) | 3 implementations plus ad-hoc tiles |
| `<x-table.datatable>` | 24 | 0 (own `createPartnerTable` factory) | 0 | 0 (one page uses admin's factory) | Admin alone has 4 table patterns; there are 2 DataTable factories; carrier and marketer use plain tables |
| `<x-modal>` | 53 | 3 | 0 | 0 | Hand-rolled `fixed inset-0` overlays: admin 26 + 16 Alpine, vendor 28, carrier 4 (two pairs duplicated verbatim), delivery 1 |
| Confirmation | SweetAlert2 `confirmDialog` + native `confirm()` in **64** files | `confirm()` ×7 + Swal ×3 | `confirm()` ×4 | `confirm()`; POS uses `window.prompt()` for the PIN | `<x-confirm-modal>` exists, 0 uses |
| `<x-status-badge>` / `<x-badge>` | 0 / 29 | 2 / 2 | 0 (inline maps) | 0 (interpolated `bg-{{$c}}-100`) | Status → colour maps redefined per view and per panel; delivery `.chip-*` and `.chip-cod-*` |
| `<x-empty-state>` | 5 | 0 | 0 | 0 | 116 admin lists show bare text; marketer and delivery use emoji |
| `<x-flash-message>` | layout | inline in layout | inline (different colours) | inline (marketer), full-width bars (carrier) | 32 admin pages and some marketer pages render the flash twice |
| `<x-filter.bar>` / `<x-date-range-filter>` | 8 / 1 | 0 | 0 | 0 | Filter tab pills, slide-down panels, segmented buttons, GET grids |
| `<x-form.*>` | 57 (mixed with raw inputs) | 1 | 0 | 0 | Products `_form` uses 15 `x-form` vs 43 raw inputs; coupons `_form` uses 0 vs 39 |
| `<x-heroicon>` | everywhere (72 icons; unknown names fall back to cube) | 24 | 0 (inline SVG) | 0 (inline SVG per item) | Emoji used as icons and logos (🚚 ✈ 📦 ⭐ ⚠) |
| `<x-lang-toggle>` | 0 | 0 | 0 | 0 | 3 UI patterns (pill, dropdown, single button) over 7 locale routes |
| `<x-notification-bell>` | yes | yes | yes | yes (light styling on the dark delivery header) | — |

CSS component classes live in `components.css`: `.btn-*`, `.form-*`, `.table-base`, `.nav-*`, `.modal-*` and `.badge`. Only 16 vendor views use `.btn-*`. `.nav-item` collides with the delivery bottom-nav class. Details: [A §5](audit/A-admin.md), [B §1.6, §3.5, §4.4](audit/B-vendor-travel.md), [C §1.6, §2.6, §3.6](audit/C-marketer-carrier-delivery.md).

### 5.2 Storefront (`frontend/src/components`)

shadcn `base-nova` primitives on Base UI (20 primitives; no `dialog`, `card`, `radio-group`, `empty-state` or `segmented`). Duplicates found: **6+ product-card treatments, 4 classified cards, 2 travel package cards, 5 address cards, 2 paginations, 2 custom-attribute renderers, 3+ countdowns, 6 badge variants, 7 hand-rolled modals without dialog semantics, and 155 raw `<button>` vs 161 `<Button>`**. ([F §4](audit/F-storefront-design-system.md))

### 5.3 Flutter

`customer_app` has `NawyColors`, `NawyText`, the spacing, radius and size tokens, `EmptyState`, `ErrorState`, `Skeleton` and `NawyToast`. The operator apps each re-declare `PCard`/`DCard`/`TCard`, `EmptyView`/`EmptyState`, `StatusChip` (4 different status maps covering ~60 statuses) and a private `_MenuTile` (×3). ([D §6–7](audit/D-mobile-apps.md))

---

## 6. Design problems

### 6.1 Brand and token conflicts

| Dimension | Storefront | Blade panels | customer_app | partner_app | delivery_app | carrier_app | travel_app |
|---|---|---|---|---|---|---|---|
| Primary | teal `#06807F` (but CTAs use noon blues `#0057FF`, `#3E72F7`, `#2B4CD7`) | **sky `#0284C7`**, plus raw blue and indigo; portal `#0F807E`; POS `#11535F` | teal `#06807F` | **amber `#FBBF24`** | **blue `#0F62FE`** | **indigo `#6366F1`** | **sky `#0EA5E9`** |
| Accent | yellow `#F8B200` | yellow-400 (vendor), `#facc15` (delivery), `#F8B200` (POS) | `#F8B200` / logo `#FAB82F` | — | — | — | teal `#14B8A6` |
| Panel chrome | teal header | admin gray-900 + sky; vendor and marketer gray-800 + yellow; travel slate + blue; carrier white + indigo; delivery dark slate + yellow | light | dark | light | dark | dark |
| Success / danger | `#38AE04` / `#E12413` | `#16A34A` / `#DC2626` | `#006300` / `#D92D20` | `#22C55E` / `#F87171` | `#16A34A` / `#DC2626` | `#22C55E` / `#F87171` | `#22C55E` / `#F87171` |
| Base radius | 10 (named `lg`) | 8 (`rounded-lg`) | 8 / 12 tokens | 12 | 12 | 12 | 10 |
| Dark mode | disabled (`ThemeToggle` unused) | none | prepared | dark only | light only | dark only | dark only |
| Token source | `globals.css`, with collisions (`blue-2` vs `blue-3`, `green-2` declared twice, self-referencing `--font-sans`) | `app.css` `@theme` (sky scale); `tailwind.config.js` is dead | `nawy_*.dart` (most mature) | `app_theme.dart` | `app_theme.dart` (34× `Colors.grey`) | `app_theme.dart` | `app_theme.dart` |

Raw palette use bypasses tokens everywhere: Blade `text-blue-600` ×186, `text-indigo-600` ×132, `#0F807E` ×213 arbitrary values; storefront `blue` ×115 and 96 hard-coded hex values; POS 176 hex utilities; portal 411. ([F §7](audit/F-storefront-design-system.md))

### 6.2 Typography
- The admin loads Inter + Cairo but declares Figtree on `body`, which is never loaded. Three declarations compete. Vendor, marketer, travel, carrier and POS load Cairo only, from bunny.net, using **six different Cairo weight sets**. Delivery loads only Figtree, so Arabic falls back to a system font.
- The storefront puts 3 next/font classes on `<html>` (Geist, Geist Mono, Cairo), so the effective family depends on stylesheet order. It also uses 11 arbitrary font sizes, down to 8–9 px on the mobile nav and badges.
- There is no type scale anywhere on the web. Admin page titles use 15+ class combinations, and 25 admin index pages have no `<h1>`.
- The Flutter operator apps use Roboto or the system font, with no Cairo.

### 6.3 Iconography
- Admin: 21 navigation icon names are missing, so about 50 rows show a cube; the collapsed rail cannot be read. Vendor: `megaphone` ×5, `shield-check` ×3, `credit-card` ×3. Marketer: a lightning bolt for 3 different items, a star for 2, and Conversations has no icon. Page Builder cards ignore the registry icon and always draw a cube.
- Logos: admin shows a letter "M" tile and marketer an "M" monogram. Carrier uses 🚚, travel ✈ and vendor a yellow "Nawy" chip. Language switches use flag emoji (🇸🇦 for Arabic in a UAE market).
- Storefront: lucide icons mixed with static PNG and SVG menu icons. The home quick-entry tiles disagree with the Figma spec (gradients and a Star icon instead of the spec's crown, globe and megaphone).

### 6.4 Density, surfaces and hierarchy
- At least 5 card variants in admin. Radius soup in vendor, travel and storefront (7 radius values; Tailwind `lg`/`md` names are offset from Figma's sm 6 / md 10 / lg 16). 8 shadow levels with no tokens.
- Dashboards are rows of equal-weight white tiles. Half the KPI tiles are not clickable, and most have no primary/secondary hierarchy.
- Carrier tables combine wide `px-6` padding with `text-xs` cells. The delivery bottom bar has 10 px labels and 68 px tabs.

---

## 7. UX problems by theme

**Navigation and IA**
- Admin has 17 groups that mix audiences and object types. The accordion opens only the active group. Group badges add up unrelated counts, and informational counters use the same red pill as to-dos. Labels collide: "Categories" ×5 CRUDs, Countries/Cities ×2, and the Arabic word "الطلبات" for both Applications and Orders. ([A §6.1–6.3](audit/A-admin.md))
- Vendor has 11 groups with 10 promotion entries spread across 3 groups, 5 Finance entries with no overview, redirect items (Disputes, Documents) that show the "wrong" active item, and only 2 badges. ([B §1.8](audit/B-vendor-travel.md))
- Marketer, travel and delivery use flat lists or bars (27, 19 and 7 items) with related items far apart. The marketer panel is not type-aware: affiliates see influencer-only items. ([C §1.8](audit/C-marketer-carrier-delivery.md))
- Dashboards are not actionable. The admin "Pending approvals" rows are not links, and the dashboard is the same for every role. Travel and carrier counters are not linked. Carrier shows no count of unassigned shipments, which is the most urgent queue.

**Tables and filters**
- Admin has 4 table patterns and 5 filter patterns with no standard placement and no saved filters. Carrier header cells are `text-right` even in LTR. The carrier agents page has no search, filter or export UI although the backend supports all three. The delivery list shows today only, with no history.

**Forms**
- Very long single pages: products `_form` (1,547 lines), coupons `_form` (807), orders `show` (1,371), vendors `show` (1,193) and vendor `listings/show` (1,054). None has a sticky action bar or section navigation. Raw inputs are mixed with `x-form`. The Page Builder autosaves with no explicit Save button and no unsaved-changes guard.

**Confirmations and feedback**
- Three confirmation mechanisms (SweetAlert2, native `confirm()` in more than 75 files, modals). POS collects the supervisor PIN in an unmasked `window.prompt()`. Double flash banners appear on 32+ pages. Toasts are hard-coded to a physical side (vendor `left`, storefront `bottom-right`).

**Empty, loading and error states**
- The web panels have almost no empty states: admin uses `<x-empty-state>` 5 times against 116 bare lists, and marketer and delivery use emoji. Delivery shows a permanent "Loading map…" placeholder. The storefront runs a top loader, a navigation overlay and skeletons at the same time. Flutter `customer_app` is the reference pattern; `travel_app` has no state widgets.

**Mobile and responsive**
- There is no mobile navigation in vendor or marketer. Delivery has 7 tabs; POS has a non-collapsing header. On the storefront the mobile header is not sticky, three floating pills collide with the sticky PDP bar (there is no z-index scale), and the chrome takes about 25 % of the viewport. Carrier report tables scroll horizontally on phones.

**RTL and i18n**
- Physical direction utilities in every panel ([A §6.7](audit/A-admin.md), [B §5.1](audit/B-vendor-travel.md)). Arrow and chevron glyphs do not mirror. Some logins are hard-coded Arabic (vendor forgot/reset, travel login); carrier and delivery logins have no language switch. There are three mechanisms for the `dir` source and for locale switching (portal uses GET and loses the URL fragment). Navigation labels are hard-coded in mixed languages ("حاسبة الوزن / Weight Calculator", "Exceptional Zones"). 64 views display `name_ar`. Money is formatted three different ways in marketer. All four operator Flutter apps are English-only.

**Accessibility**
- Hand-rolled modals have no focus trap, no Escape handling and no `aria-modal`; the storefront has only 4 `role="dialog"`. The mega menu works on hover only. There are nested interactive elements (`<Link><Button>`). The storefront sets `html { user-select: none }`, so customers cannot copy order numbers or coupon codes. Delivery and POS disable pinch zoom. Status is shown by colour only, and icon-only buttons have no `aria-label`.

---

## 8. Duplicated and overlapping functionality (cross-panel)

All rows are **SHARE** or **REORGANIZE** candidates for Phase 2 ([03-module-consolidation-matrix.md](03-module-consolidation-matrix.md)). None is a candidate for removal.

| Capability | Locations | Note |
|---|---|---|
| COD settlements | admin `delivery.cod-settlements.index` (Finance menu) **and** `wallets.cod-settlements` (orphan, can run and settle); carrier `reports/cod-settlements`; delivery `cod-settlements`; `delivery_app`, `carrier_app` | The two admin screens may sit on different models; analyse before grouping them |
| Payouts, wallets, earnings | admin payouts, delivery payouts, wallets + withdrawal queue (orphan), acquisition and marketer revenue; vendor payouts, transactions, sales report, wallet; travel revenue ×2, payouts, wallet; marketer commissions and wallet; carrier earnings and payouts; delivery earnings and wallet | One "Money" information pattern with per-role views |
| Product listings and inventory | admin products, platform listings, vendor listings, marketer listings (deep link only); vendor listings and inventory; marketer listings and inventory (orphan); `partner_app` | The marketer panel reuses `Partner\ListingPromotionController` |
| Product requests | admin, vendor and marketer all use `shared/product-requests` | Already a shared partial, which is a good precedent |
| Flash sales and coupon participation | admin flash sales + submissions; vendor submissions and participation; marketer flash-sale and coupon invites | Same entity, three roles |
| Ad slots and bookings | admin ad slots, paid ad bookings, ad campaigns, marketer ad packages; vendor ad slots, ad bookings, sponsored ads; marketer promote and ad packages; portal advertise form | 4 panels |
| Marketer campaigns and offers market | admin approve and revenue; vendor wizard and offers market; travel trip campaigns; marketer invitations, active, finished and offers | `<x-marketer-campaign-wizard>` is already shared by vendor and travel |
| Classifieds | admin categories and listings; vendor (classified type); marketer classifieds and wanted ads; storefront; `customer_app`; `partner_app` | |
| Team and roles | admin admins and roles; vendor team and roles; travel team and roles (`roles/_form` and `roles.js` copy-pasted from vendor); carrier supervisors | Keep the permission models separate |
| Support tickets | admin; vendor (with disputes tab); travel; marketer; storefront (tickets and disputes share components); `customer_app`; `delivery_app` | |
| Change requests | admin vendor change requests and travel change requests (orphan); vendor change requests (3 entry points); travel change requests (unreachable) | |
| Delivery agents and assignments | admin agents, assignments and live map; carrier agents, assignments and reassign; delivery panel; `carrier_app`; `delivery_app` | Status colours differ per panel for the same enum |
| Contracts | admin templates and signatures (gated by `vendors.view`); vendor pending and history; marketer contracts and exclusive contracts; storefront customer contracts; portal seller agreement | |
| Analytics and KPIs | admin dashboard vs Analytics (duplicate KPIs), AI dashboard, financial, POS, carrier scorecard; vendor performance; travel reports vs finance; marketer reports, commissions and wallet | |
| Registration wizards | portal vendor wizard (5 visual steps, 3 server steps) vs travel-agency wizard; marketer register (portal layout) | Unify visually; keep the flows separate |
| Locale switching | 7 routes, 3 UI patterns, GET vs POST | `<x-lang-toggle>` exists and is unused |
| Warranty | admin plans (Catalog), claims (Orders), purchases (Finance); vendor claims and purchases; storefront; `customer_app` | Split three ways in the admin navigation |
| Categories | catalog, classifieds, travel, blog, help centre, knowledge-hub collections | Keep separate; give them clearer labels |

Details: [A §7](audit/A-admin.md), [B §1.9, §2.7, §3.8, §4.5](audit/B-vendor-travel.md), [C §1.9, §2.9, §3.9](audit/C-marketer-carrier-delivery.md).

---

## 9. Technical observations and re-skin risks

| Area | Observation | Preserve / caution | Detail |
|---|---|---|---|
| Shared CSS | `app.css` (Tailwind 4 `@theme`, sky primary) + `components.css` style **all** Blade panels; `tailwind.config.js` is dead | Re-point tokens (e.g. `--color-primary-*` → teal), never rename classes; approve the change per panel | [A §8.1](audit/A-admin.md), [F §8.4](audit/F-storefront-design-system.md) |
| Admin JS contracts | Layout ids (`#sidebar`, `#sidebar-search`, …), `.nav-*`, the modal `hidden`↔`flex` contract, DataTable `#{id}-*` hooks, form `data-*`, dashboard ids, 63 page JS files | Add classes only; never rename ids, classes or `data-*` attributes | [A §8.4](audit/A-admin.md) |
| Admin navigation | `NavigationService` builds the menu twice per request; badge closures are cached; the group key is `icon\|first-route`; `isActive` has an `rtrim` bug | Regroup by moving item arrays (decision D2); reuse `cachedBadge()` | [A §8.5](audit/A-admin.md) |
| Vendor | Group auto-expand depends on the class string `bg-yellow-400/10`; ~450 JS-referenced ids; `window.*` config objects; `?tab=` keys produced by controllers | Change the active colour and the open-detection **together** | [B §1.11, §5.3](audit/B-vendor-travel.md) |
| Travel / carrier | Both load the **portal** JS bundle (`portal/app.js`); travel `#ta-*` ids and `toggleMobileSidebar()`; carrier global modal functions | A carrier-only change must not break the portal | [B §3.10](audit/B-vendor-travel.md), [C §2.11](audit/C-marketer-carrier-delivery.md) |
| Marketer | Chat hooks (`#chat-unread-badge`, Echo `marketer-chat.*`), `promoteWizard()`, data and test ids; possible double Alpine boot | Verify in the browser before re-skinning | [C §1.11](audit/C-marketer-carrier-delivery.md) |
| Delivery | `#app-shell`/`deliveryApp()`, `assignmentActions()` state, `.otp-digit`, `.chip-{status}` built dynamically, GPS globals | Keep class names or map them 1:1; scope `.nav-item` without renaming it | [C §3.11](audit/C-marketer-carrier-delivery.md) |
| POS | `data-testid` attributes used by e2e tests; `posSale` Alpine data; `.no-print` | Keep the payload keys `reason` and `supervisor_pin` | [B §4.6](audit/B-vendor-travel.md) |
| Portal | `data-portal-section` (869 uses) maps to the admin content editor and analytics | Must be kept | [B §2.8](audit/B-vendor-travel.md) |
| Page Builder | Form `name`s **are** the schema (each save replaces the whole config); autosave publishes live; the init order in `openConfigPanel()` is load-bearing; 2 renderers × 2 clients | Freeze every id, class, `data-*`, name and JS function in [E §8](audit/E-page-builder.md); fire no `change` events on load | [E §6, §8](audit/E-page-builder.md) |
| Tailwind 4 scanning | Interpolated classes (`bg-{{$c}}-100`) are invisible to the scanner and render only by luck | Use static class maps | [C §4](audit/C-marketer-carrier-delivery.md) |
| Inline code | Admin: 144 views with `<script>`, 41 with `onclick`. Vendor: 45. Marketer: 13. Delivery: ~200 lines of inline CSS | Moving it is safe only if selectors are kept | — |
| CDN | Chart.js `@4` from jsdelivr (unpinned) in marketer and carrier, although it is an npm dependency | Move to the npm import | [C §1.11](audit/C-marketer-carrier-delivery.md) |
| Storefront | Next 16 / Tailwind 4 / Base UI; shadcn semantic layer unbranded; `components.json` has `rtl:false`; no z-index scale | Add a `brand` Button variant; keep `default` | [F §1, §8](audit/F-storefront-design-system.md) |
| Flutter | Customer app uses Riverpod 3 / go_router 18; operator apps use Riverpod 2 / go_router 14 | A shared `nawy_ui` package must contain only widgets and theme (no dependency upgrades) | [D §7](audit/D-mobile-apps.md) |

---

## 10. Pre-existing defects found during the audit

Documented only. **None of these is fixed as part of this redesign.** Every fix needs owner approval. Items marked [verify] are code inferences that need browser confirmation first.

| # | Defect | Location | Impact | Recommended fix | Needs owner approval |
|---|---|---|---|---|---|
| 1 | `text_block` HTML rendered unsanitised (stored XSS) | `Shared\PageBuilderService` → Next.js `sections/html-content.tsx` | Security: anyone with `pages.manage` or a compromised admin account can inject script | Sanitise with the existing `App\Support\HtmlSanitizer` on render, or on save | yes |
| 2 | Block audience `logged_in`/`vip` never matches (callers pass `authenticated`) | `Shared\PageBuilderService::resolve()` callers | Audience-targeted blocks never show on home, browse or product pages | Map `authenticated` → `logged_in` (and VIP) | yes |
| 3 | Mobile-only blocks may never reach the web [verify] | `detectDevice()` UA sniff; Next.js does not forward the browser UA | `device_target=mobile` is ineffective on web | Forward the UA or pass a device parameter | yes |
| 4 | Page restore is lossy (slides, ad images, picks, `background_image_type`) | `PageBuilderService::restoreRevision()` | Restoring breaks rich blocks | Snapshot child rows | yes |
| 5 | Preview button links to `/preview/page/{id}`, which has no route [verify] | `#preview-btn`, `page-builder.js` | 404 | Add an admin-authenticated preview route | yes |
| 6 | `duplicatePage` skips category, seller and brand picks; block delete ignores 409 `requires_confirmation` | `PageBuilderService`, `page-builder.js` | Incomplete copies; generic error on ad-booked blocks | Copy all child tables; handle the 409 | yes |
| 7 | 9 block types are not rendered on web; column sections render only block[0]; section padding and max-width ignored | `frontend/.../page-builder` | Saved content invisible on web | Add renderers | yes |
| 8 | Admin active-state `rtrim($route,'.index')` character-set bug | `NavigationService::isActive()` | Child pages of `ai`, `carrier-scorecard`, `product-link-commission`, … are not highlighted | Use `Str::beforeLast`/`str_ends_with` | yes |
| 9 | Seeded `finance_admin` cannot see the Finance menu | `RolesAndPermissionsSeeder` | Role is unusable for its purpose | Add `payouts.view`, `transactions.view`, `ledger.view`, `wallets.view` | yes |
| 10 | Settings bottom link shown without a permission check | `partials/sidebar.blade.php` | 403 for restricted admins | `@can('settings.view')` | yes |
| 11 | ≥8 orphaned admin pages (the withdrawal queue is referenced by the dashboard counter) | [A §2.4](audit/A-admin.md) | Working features are undiscoverable | Add navigation entries (additive) | yes |
| 12 | 21 missing heroicon paths → cube fallback | `components/heroicon.blade.php` | ~50 identical icons | Add the paths | yes |
| 13 | Undefined classes `btn-xs`, `btn-warning`, `btn-outline`, `badge-*` | `components.css` | Unstyled buttons and badges in 50+ files | Define the classes (additive CSS) | yes |
| 14 | Double flash messages | 32 admin pages, marketer `offers/claimed` | The same banner appears twice | Hide or remove the page-level duplicate | yes |
| 15 | Figtree declared but not loaded (admin); delivery loads only Figtree (no Arabic glyphs) | `app.css`, `layouts/delivery.blade.php` | Font fallback; Arabic rendered in a system font | Load Cairo; single font declaration | yes |
| 16 | Vendor topbar "My Profile" and "Settings" are `href="#"` | `partner/partials/topbar.blade.php` | Dead links | Point to `partner.profile.index` | yes |
| 17 | Vendor nav shows items the staff member cannot open; the denial flash is hard-coded English | `partner/partials/sidebar.blade.php`, `VendorPermissionMiddleware` | Click → redirect + untranslated error | Gate the Blade items with the same permissions; translate the flash | yes |
| 18 | No mobile navigation in vendor or marketer (the hamburger is a placeholder; drawer CSS is orphaned) | `layouts/partner`, `layouts/marketer` | Panels unusable on phones | Off-canvas drawer | yes |
| 19 | Hard-coded RTL auth pages | vendor forgot/reset, travel login | English users get Arabic layout | Use the locale `dir` | yes |
| 20 | Travel Bank Accounts link permanently `hidden` → Change Requests unreachable; Team/Roles owner-only while the routes are permission-based | `layouts/travel-agency.blade.php` | Features unreachable for permitted users | Owner decision on visibility | yes |
| 21 | Travel brand block shows the member's name instead of the agency's; bookable-units routes have no permission middleware | travel layout, `routes/travel.php` | Confusing identity; any member can edit units | Use `$taAgency`; add `travel_agency.can:*` | yes |
| 22 | POS supervisor PIN and void reason collected via `window.prompt()` | `resources/js/pos/app.js` | PIN is visible on screen, unstyled, not localised | Masked modal with the same payload | yes |
| 23 | Marketer onboarding renders the full sidebar, but every link bounces back to onboarding | `MarketerAuth.php:43-50` | Navigation trap | Minimal layout while onboarding | yes |
| 24 | Marketer orphans (Inventory ×3, `promote.bookings.index`); `qr-generator.js` and `dashboard.js` never built | `routes/marketer.php`, `vite.config.js` | Features unreachable | Add navigation entries | yes |
| 25 | Marketer invitation badge `w-5` truncates counts above 9; possible double Alpine boot on promote bookings [verify]; `onclick` clipboard with an unescaped Blade string | `layouts/marketer`, `promote-bookings.js`, `campaigns/active.blade.php:53` | Cosmetic, a runtime risk, and an injection risk | `min-w-5`; single boot; use `@js()` | yes |
| 26 | `name_ar` / `title_ar` shown regardless of locale (64 places); `'ناوي'` hard-coded | marketer, carrier and delivery views | Arabic text appears in the English UI | Use `localized()` | yes |
| 27 | Carrier table headers `text-right` in LTR (~80 places); interpolated Tailwind status classes | carrier views | Misalignment; fragile styling | `text-start`; static class maps | yes |
| 28 | Carrier reassign modal builds a hard-coded URL on index but uses `route()` on show; agent search, filter and export have no UI; the dashboard shows a UUID fragment as the "order number" | `carrier/assignments/index.blade.php:159`, `agents/index`, `dashboard` | Breaks under a URL prefix; hidden features; meaningless id | Use `route()`; expose the parameters; show the sub-order number | yes |
| 29 | Delivery "Map" tab points to a missing `#map` anchor; the route map placeholder never loads | `layouts/delivery`, `assignments/show.blade.php:43-48` | Dead tab; permanent "Loading map…" | Address card with "Open in Maps" | yes |
| 30 | Delivery bell "view all" → `/notifications` 404 | `notification-bell.blade.php` (no `delivery.notifications.index`) | 404 | Add a route or hide the link | yes |
| 31 | Delivery OTP boxes run right-to-left in Arabic; OTP handlers bound twice | `assignments/show`, `delivery/app.js` | Wrong entry order; double events | `dir="ltr"` on the group; keep one binding | yes |
| 32 | `.nav-item` collides between `components.css` and the delivery bottom nav; no `.chip-cancelled`; translations inside single-quoted JS | delivery layout | Style leaks; uncoloured cancelled status; breaks on apostrophes | Scope the selector; add the chip; use `@js()` | yes |
| 33 | `$expectedCodCents` displayed as a major unit; documentation says a 4-digit OTP while the code requires 6 | delivery `show`, `PROJECT_OVERVIEW.md:67` | Possible ×100 display error [verify]; stale docs | Backend lead to check; update the docs | yes |
| 34 | Guest **500** on `/tickets`, `/my-contracts`, `/nawy-card`; `/chats` renders for guests; duplicate entries in `PROTECTED_ROUTES` | `frontend/proxy.ts` | Server errors; auth gap | Add the routes to the list | yes |
| 35 | Soft-404: unknown paths render the PLP catch-all with 200 | `(noon)/[...categorySlug]` | SEO and UX | Return `notFound()` when the category is unknown | yes |
| 36 | Classified price select, "Filters" cell and sort do nothing | `classifiedList/top-filter-bar.tsx`, `index.tsx` | Controls look interactive but do nothing | Wire them up or visually disable them | yes |
| 37 | 12 hard-coded noon "customer photos" on every product's reviews; 23 `f.nooncdn.com` hot-links | `rating-and-reviews/reviews.tsx`, others | Fake content; third-party branding and dependency | Real review media; local assets | yes |
| 38 | `html { user-select: none }`; mega menu class typos (`h-[…]s`, `max-h-121s`) remove its height cap | `globals.css`, `categories-nav.tsx` | Customers cannot copy text; menu overflows | Remove the rule; fix the tokens | yes |
| 39 | `customer_app` `/vendors/:id` placeholder reached from a PDP tap; loyalty strip opens Profile | `product_screen.dart:820`, `account_screen.dart:246` | Dead end in a shopping flow | Build the seller page and loyalty card (APIs exist) | yes |
| 40 | `travel_app`: 12 of 13 routes are placeholders and logout is unreachable | `travel_app/lib` | The app is unusable beyond the dashboard | Build read-only screens; surface logout | yes |
| 41 | Hard-coded API base URLs (`delivery_app` → `api.example.com`) | `core/api/api_client.dart:50` and the others | Blocks QA against real data | Use `--dart-define` | yes |
| 42 | `RoleSeeder` not referenced (uses `tickets.*` while the nav uses `support.view`); orphan views `vendor/promotion_requests/*` | seeders, views | Confusion only | Document; decide later | yes |

---

## 11. Potential improvements (presentation-only)

Each item keeps every route, permission, field `name`, id and payload. Items that change what a user can **see** are marked **[approval]**.

**Cross-cutting**
- One token source (`design/tokens/nawy.tokens.json`, seeded from `customer_app` and DESIGN-SPECS: teal `#06807F`, yellow `#F8B200`, Cairo) generating Blade `@theme`, storefront CSS and Dart. Re-point existing utility names (`primary-*`, `blue*`) instead of renaming classes. Each panel keeps one `panel.accent`. ([F §8](audit/F-storefront-design-system.md))
- Standard components across all Blade panels: page header, stat card, status badge (one map per enum, static classes), empty state, modal shell (keeping the `hidden`/`flex` contract), confirm dialog skin, flash/toast (direction-aware), language toggle, table skin for both DataTable factories.
- An RTL pass on shared components (logical utilities, mirrored chevrons), replacing flags with language names.

**Admin** ([A §9](audit/A-admin.md))
- Regroup into about 10 domain groups plus a collapsed "Help & Docs", keeping all ~150 destinations and giving each orphan a home. Add a Settings hub. Promote the menu search to a command palette (the `#global-search-btn` hook exists).
- Two badge styles (red for to-dos, grey for informational). Make the dashboard actionable: linked Pending-approvals rows, a linked donut legend, and a role-aware "My queues" card built from the existing badge counts.
- Add `<h1>` and page headers to the 25 title-less index pages. Sticky action bars and section navigation on long forms and detail pages.

**Vendor** ([B §1.12](audit/B-vendor-travel.md))
- Off-canvas sidebar. Active state by route prefix with a data-attribute group-open check. About 7 groups (Home · Orders & After-sales · Catalog & Inventory · Fulfilment & Shipping · Marketing & Ads · Finance · Store & Account). Hide items the user cannot open **[approval]**. Translate the hard-coded labels. Every KPI tile linked, plus a "needs attention" strip.

**Seller portal** ([B §2.9](audit/B-vendor-travel.md))
- Move from noon yellow to the Nawy identity. Unify the 4 headers visually. A progress component that maps 5 visual steps to 3 server steps. Logical RTL utilities.

**Travel agency** ([B §3.11](audit/B-vendor-travel.md))
- Groups: Operations · Growth · Money · Insights · Agency (all 19 destinations kept). Agency name and logo in the brand block. A "today's queue" dashboard (pending documents → passport upload → confirm) with linked tiles. Shared travel status badges. A backdrop on the drawer. Localised login. Bank Accounts and Team/Roles visibility **[approval]**.

**POS** ([B §4.7](audit/B-vendor-travel.md))
- Its palette seeds the brand tokens. Masked PIN and reason modals with the same payload. Responsive header. Design-system type scale on receipts and shift reports.

**Marketer** ([C §1.12](audit/C-marketer-carrier-delivery.md))
- Grouped sidebar (Overview · Campaigns · Promotions & invites · My store · Classifieds & chat · Earnings · Account) including the orphans. Mobile drawer. Ordering by marketer type without hiding items. Adopt the shared components. `Money::format` in views. `localized()` names. Minimal onboarding layout. Chart.js from npm.

**Supervisor (carrier)** ([C §2.12](audit/C-marketer-carrier-delivery.md))
- Groups Operations / Team / Reports. A single partial for the report tabs and modals (same ids and function names). `text-start` headers. Expose the existing agent search, filter and export. Unassigned-count badge **[approval]**. Language switch on the login page.

**Delivery** ([C §3.12](audit/C-marketer-carrier-delivery.md))
- 4–5 tabs with a Money hub, keeping every route reachable (Map tab **[approval]**). OTP `dir="ltr"`. Cairo font. Tokenised palette. Scoped `.nav-item`. Dark variant of the notification bell. Larger labels. Earnings export button. An honest address card in place of the map **[approval]**.

**Page Builder** ([E §7A](audit/E-page-builder.md))
- Refresh the 3-pane layout (resizable panes, one toolbar). Searchable, categorised library with thumbnails and "not shown on web" badges. Real block icons. A richer outline canvas. Grouped properties panel without moving inputs out of `form[data-config-form]`. Explicit "Save now" plus a `beforeunload` guard and "changes are live" copy. Keyboard shortcuts. Session undo/redo through the same endpoint. Device-width outline preview. Searchable page switcher. Block revision drawer and a duplicate-page button (existing endpoints). SEO and schedule fields in the edit modal **[approval]**.

**Storefront** ([F §5–6, §8.5](audit/F-storefront-design-system.md))
- Brand CTAs (re-point the blues to teal after a per-use audit). A `brand` Button variant. Single font (Cairo). z-index scale. Sticky mobile header. Larger mobile-nav labels. Mobile account home instead of the stacked sidebar. Keyboard-accessible mega menu. Base UI `Dialog` wrapping the 7 overlays. Consolidated `ProductCard`, `ClassifiedCard`, `TravelPackageCard`, `AddressCard`, `EmptyState` and `CustomAttributeField` (same props and handlers).
- Owner reference areas: a grid-first celebrity index with search and A–Z (same query params); denser classified rows with a grid/list toggle; an attribute-driven "Size & fit" module (chips → guide sheet → measurement card) with no change to attribute storage, validation, pricing or the cart payload.

**Mobile apps** ([D §7](audit/D-mobile-apps.md))
- A widget- and theme-only `nawy_ui` package extracted from `customer_app`. Teal + Cairo in every app, with a dark variant for partner and carrier. A unified `StatusChip` tone map. Customer-app empty, error and skeleton states. Operator layout primitives (KpiTile, DetailRow, StickyActionBar, ResponsiveTable → cards). ARB scaffolding with English extracted 1:1, then Arabic. Branded launcher icons and labels. 44 px minimum tap targets. A visual regroup of the `customer_app` Account hub. Branded "coming soon" placeholders in `travel_app`.

---

*Next: Phase 2–6 inputs. This audit feeds [02-information-architecture.md](02-information-architecture.md) (sitemaps that keep every route listed above) and [03-module-consolidation-matrix.md](03-module-consolidation-matrix.md) (preservation mapping tables for every §8 row).*
