# A — Admin Panel: Current-State UX/UI Audit

> Phase 1 discovery deliverable (read-only). Strict Preservation Mode applies: everything below is
> documentation. Nothing listed as "duplicated", "orphaned" or "noise" may be removed. Proposals are
> presentation-only unless explicitly flagged as needing approval.
>
> Scope: `backend/` admin panel, served on the `admin.` subdomain (`admin.noon.loc` in the route baseline),
> guard `admin`. Audited on 2026-12-02 against the working tree at commit `34e5ebd3` (with uncommitted changes).

**Sources inspected:** `app/Services/NavigationService.php` (1546 lines), `routes/admin.php` (2291 lines),
`docs/design-refactor/baseline/routes-before.json` (1227 `admin.*` route names, 144 `*.index`),
`resources/views/layouts/admin.blade.php`, `layouts/partials/{sidebar,topbar}.blade.php`,
`resources/views/admin/**` (418 Blade files in 109 directories, 289 full pages using `@extends('layouts.admin')`),
`resources/views/components/**`, `resources/css/{app,components}.css`, `resources/js/{app.js,components/*,admin/*}`,
`database/seeders/{PermissionSeeder,RoleSeeder,RolesAndPermissionsSeeder,PermissionRoleSeeder,AdminRoleAssignmentSeeder}.php`,
`app/Http/Middleware/ScopeAdminToAssignedVendor.php`, `app/Http/Controllers/Admin/DashboardController.php`, `PROJECT_OVERVIEW.md`.

---

## 1. Target users, roles and responsibilities

### 1.1 Who uses the admin panel
Platform staff of Nawy (per `PROJECT_OVERVIEW.md` §2): "Everything: catalog, vendors, orders, finance, campaigns,
content, settings". It is also the place where staff configure the other panels (partner/vendor, marketer, delivery,
carrier, travel-agency, portal) and the storefront (page builder, banners, app contexts, footer).

### 1.2 Roles (Spatie, guard `admin`)
About 257 admin permission strings are seeded in `database/seeders/PermissionSeeder.php` (pattern `<module>.<verb>`, e.g.
`orders.view`, `payouts.approve`, `fbn_min_price.view`). There are **two overlapping role seeders**:

| Seeder (called by DatabaseSeeder?) | Roles | Notes |
|---|---|---|
| `RolesAndPermissionsSeeder` (yes) | `super_admin`, `operations_admin`, `finance_admin`, `marketing_admin`, `vendor_relations_admin` (+ vendor-guard `vendor_owner/manager/staff`) | Explicit, small permission lists |
| `PermissionRoleSeeder` (yes) | `super_admin` = all admin permissions | Assigns to `admin@admin.com` only |
| `AdminRoleAssignmentSeeder` (yes) | maps seed accounts → `super_admin`, `operations_admin`, `marketing_admin`, `finance_admin` | Never overwrites existing roles |
| `RoleSeeder` (**not** referenced from DatabaseSeeder) | `super_admin`, `admin`, `operations`, `finance`, `marketing`, `support`, `catalog`, `readonly` | Prefix-based; uses `tickets.*` while the nav uses `support.view`. Possibly legacy, or run by hand. Do not remove it. |

Effective responsibilities, inferred from the role definitions in `RolesAndPermissionsSeeder.php`:

| Role | Responsibilities | Sidebar actually visible (permission filter) |
|---|---|---|
| super_admin | Everything, including admins/roles, launches, impersonation | All 17 groups, ~150 items |
| operations_admin | Orders (view/edit/cancel), vendors (view), delivery, warehouses, packaging, returns, platform listings | Dashboard, Orders, Returns, Vendors (+ vendor listings/applications/contract signatures), Delivery group except carrier claims/scorecard/shipping companies, Warehouses ×3, Packaging ×2, Platform Listings, COD settlements & Delivery payouts (they sit in Finance but are gated by `delivery.view`), Docs |
| finance_admin | `dashboard.view`, `orders.view`, `orders.refund`, `settings.payment_gateways` **only** | Dashboard, Orders, Docs. **Finance group is invisible.** It has no `payouts.view`, `transactions.view`, `ledger.view` or `wallets.view`, which is a role/nav mismatch to raise with the owner, not to fix silently |
| marketing_admin | Flash sales (+review submissions), vouchers, marketer campaigns approve/reject, marketers | Dashboard, Flash Sales (listed under *Inventory & Fulfillment*), Vouchers, Marketers, Marketer Campaigns (+ Revenue), Marketer Jobs, Ad Packages, Docs. No coupons, banners or ad campaigns |
| vendor_relations_admin | Vendors (view/approve/suspend/edit), products (view/edit) | Vendors cluster + Products + Docs; data is **scoped** to the vendors they manage by `ScopeAdminToAssignedVendor` (also via the `vendors.assigned_only` permission and active acquisition commissions) |

Special cases:
- **Scoped "account manager" admins**: `ScopeAdminToAssignedVendor` narrows vendor data for vendor-relations admins and
  holders of `vendors.assigned_only`. These users are the closest thing to a "supervisor" inside the admin panel. The
  external "supervisor" users are shipping-company supervisors in the separate `carrier.` panel.
- **Acquisition agents**: admins with active `VendorAcquisitionCommission` rows get a conditional, permission-less menu
  item, *My Acquisition Commissions* (`NavigationService.php:371-378`).
- Users without `dashboard.view` land on `admin/dashboard/welcome.blade.php` (an empty "Welcome back" card).
  `firstAccessibleAdminUrl()` exists to redirect them to their first allowed page.

---

## 2. Navigation inventory

### 2.1 How the sidebar is built
- Data: `NavigationService::adminNavigation()` (lines 72–1110) returns 17 groups. Each item has
  `label` (translation key), `route`, optional `route_params`, `icon` (heroicon name), `permission` and `badge`.
- `filterByPermissions()` hides items the admin cannot `can()`, and hides groups left empty. An item with
  `permission => null` is always shown.
- `adminNavigationWithSearchTerms()` builds the navigation **twice** (current locale and the other locale) so the sidebar
  search matches labels in both languages plus the route name. Every badge closure is evaluated for each build;
  badges are cached for 60–300 s through `cachedBadge()`.
- Rendering: `layouts/partials/sidebar.blade.php`. The first group (`flat => true`) renders as top-level links. All
  other groups are accordions (`.nav-group`). Only the group containing the active route opens on load. The group header
  shows the **sum of its item badges**.
- Active state: `NavigationService::isActive()` uses `rtrim($routeName, '.index')`. That is a *character-set* trim, so
  routes whose segment ends in one of `.index` (e.g. `admin.ai.index` becomes `admin.a`,
  `admin.carrier-scorecard.index` becomes `admin.carrier-scorecar`, `admin.product-link-commission.index` becomes
  `…commissio`) never highlight their child pages. This is a presentation bug, documented only.
- Totals: **150 item entries** (149 unconditional + 1 conditional). 148 distinct routes, plus 3 bottom links.

### 2.2 Sidebar groups and items (in render order)

Badge column: the name of the cached counter (TTL in seconds; default 60). "—" means no badge.

| # | Group (EN / AR) | Item (EN label) | Route name | Permission | Badge |
|---|---|---|---|---|---|
| 1 | **Overview** / نظرة عامة *(flat)* | Dashboard | `admin.dashboard` | dashboard.view | — |
| | | Analytics | `admin.analytics.index` | analytics.view | — |
| | | AI Dashboard | `admin.ai.index` | ai.view | — |
| 2 | **Catalog** / الكتالوج | Products | `admin.products.index` | products.view | — |
| | | Product Requests | `admin.product-requests.index` | product_requests.view | pending_product_requests |
| | | Platform Listings | `admin.admin-listings.index` | admin_listings.view | out_of_stock_admin_listings |
| | | Categories | `admin.categories.index` | categories.view | — |
| | | Custom Pages | `admin.custom-pages.index` | **categories.view** | — |
| | | Brands | `admin.brands.index` | brands.view | — |
| | | Attributes | `admin.attributes.index` | attributes.view | — |
| | | Warranty Plans | `admin.warranty-plans.index` | warranty_plans.view | active_warranty_plans (300) — a count of *active* items, not a to-do |
| 3 | **Inventory & Fulfillment** / المخزون والتنفيذ | Flash Sales | `admin.flash-sales.index` | flash_sales.view | — |
| | | Vendor campaign proposals | `admin.campaign-proposals.index` | campaign_proposals.view | — |
| | | Warehouses | `admin.warehouses.index` | warehouses.view | — |
| | | Inventory Transfers | `admin.warehouses.transfers.index` | warehouses.view | — |
| | | Shipping Surcharges | `admin.warehouses.shipping-surcharges.index` | warehouses.view | — |
| | | FBN Inbound | `admin.fbn.inbound.index` | fbn.view | — |
| | | FBN Marketplace | `admin.fbn.marketplace.index` | fbn.view | — |
| | | FBN Storage Fees | `admin.fbn.storage-fees.index` | fbn_storage_fees.view | — |
| | | FBN Inbound Processing Fees | `admin.fbn.inbound-fees.index` | fbn_inbound_fees.view | — |
| | | FBN Minimum Prices | `admin.fbn.minimum-prices.index` | fbn_min_price.view | — |
| | | Packaging Catalog | `admin.packaging.catalog` | packaging.manage | — |
| | | Packaging Orders | `admin.packaging.requests` | packaging.manage | packaging_pending_count |
| 4 | **Orders & Disputes** / الطلبات والنزاعات | Orders | `admin.orders.index` | orders.view | pending_orders |
| | | Disputes | `admin.disputes.index` | disputes.view | open_disputes |
| | | Returns | `admin.returns.index` | returns.view | pending_returns |
| | | Warranty Claims | `admin.warranty-claims.index` | warranty_claims.view | unresolved_warranty_claims |
| 5 | **Users & Vendors** / المستخدمون والتجار | Customers | `admin.customers.index` | customers.view | — |
| | | Wishlists | `admin.wishlist.index` | wishlists.view | public_wishlist_groups — informational |
| | | Notifications | `admin.notification-management.index` | notifications.view | — |
| | | Vendors | `admin.vendors.index` | vendors.view | — |
| | | Vendor Listings | `admin.vendor-listings.index` | vendors.view | — |
| | | Applications (AR: الطلبات, the same word as "orders/requests") | `admin.vendor-applications.index` | vendors.view | pending_vendors |
| | | Vendor Change Requests | `admin.vendor-change-requests.index` | vendor_change_requests.view | pending_vendor_change_requests |
| | | Product Certifications | `admin.vendor-product-certifications.index` | vendor_product_certifications.view | pending_product_certifications |
| | | Acquisition Commissions | `admin.acquisition-commissions.index` | acquisition_commissions.view | — |
| | | Product link / QR commission | `admin.product-link-commission.index` | product_link_commission.view | — (**also in Finance**) |
| | | Nawy promotion links | `admin.platform-promo-links.index` | platform_promo_links.view | — |
| | | *My Acquisition Commissions* (conditional) | `admin.my-acquisition-commissions.index` | none | — |
| | | Admins | `admin.admins.index` | admins.view | — |
| | | Roles | `admin.roles.index` | roles.view | — |
| 6 | **In-store & Loyalty** | Stores | `admin.stores.index` | stores.view | — |
| | | Store staff | `admin.store-staff.index` | store_staff.manage | — |
| | | Loyalty program | `admin.loyalty.index` | loyalty.view | — |
| | | In-store reports | `admin.pos-reports.index` | pos_reports.view | — |
| 7 | **Marketers & Campaigns** / المسوّقون والحملات | Marketers | `admin.marketers.index` | marketers.view | pending_marketers |
| | | Marketer Campaigns | `admin.marketer-campaigns.index` | marketer_campaigns.view | pending_marketer_campaigns |
| | | Marketer Campaigns Revenue (AR: الإيرادات المالية, which loses the "marketer" context) | `admin.marketer-campaigns.financials` | marketer_campaigns.view | — |
| | | Marketer Settings | `admin.marketer-settings.index` | marketer_commission_settings.view | — |
| | | Marketer Jobs | `admin.marketer-jobs.index` | marketers.view | — |
| | | Marketer challenges | `admin.marketer-challenges.index` | marketer_challenges.view | — |
| | | Ad Packages | `admin.marketer-ad-packages.index` | marketers.view | — |
| 8 | **Marketing & Ads** / التسويق والإعلانات | Marketing Fees | `admin.marketing-fees.index` | marketer_commission_settings.view | — |
| | | Banners | `admin.banners.index` | banners.view | — |
| | | Cart Card Offers | `admin.cart-card-offers.index` | cart_card_offers.view | active_cart_card_offers — informational |
| | | Cart upsell (Nawy Options) | `admin.cart-upsell.index` | cart_upsell.view | — |
| | | Ad Campaigns | `admin.ad-campaigns.index` | ad_campaigns.view | — |
| | | Nawy Ads | `admin.ad-slots.index` | ad_slots.view | — |
| | | Paid Ad Bookings | `admin.paid-ad-bookings.index` | ad_bookings.view | — |
| | | Coupons | `admin.coupons.index` | coupons.view | — |
| | | Coupon Participation Invitations | `admin.coupon-participation-invitations.index` | coupons.view | — |
| | | Vouchers | `admin.vouchers.index` | vouchers.view | — |
| | | Gift Cards | `admin.gift-cards.index` | gift_cards.view | — |
| | | Newsletter | `admin.newsletter.index` | newsletter.view | — |
| 9 | **Classifieds** / الإعلانات المبوبة | Categories | `admin.classifieds.categories.index` | classifieds.view | — |
| | | Listings | `admin.classifieds.listings.index` | classifieds.view | pending_classifieds |
| 10 | **Contracts** / العقود | Contract Templates | `admin.contracts.templates.index` | contracts.view | — |
| | | Customer Contracts | `admin.contracts.customer.index` | contracts.view | — |
| | | Contract Signatures | `admin.contracts.signatures.index` | **vendors.view** | per-admin "unseen signatures" counter |
| 11 | **Travel** / السفر | Agencies | `admin.travel.agencies.index` | travel.view | — |
| | | Packages | `admin.travel.packages.index` | travel.view | pending_travel_packages |
| | | Bookings | `admin.travel.bookings.index` | travel.view | — |
| | | Countries | `admin.travel.countries.index` | travel.view | — |
| | | Cities | `admin.travel.cities.index` | travel.view | — |
| | | Inclusions | `admin.travel.inclusions.index` | travel.view | — |
| | | Travel Categories | `admin.travel.categories.index` | travel.view | — |
| | | Travel Inquiries | `admin.travel.inquiries.index` | travel.view | — |
| | | Bookable Units | `admin.travel.bookable-units.index` | travel.view | draft_bookable_units |
| 12 | **Delivery & Logistics** / التوصيل والخدمات اللوجستية | Delivery Agents | `admin.delivery.agents.index` | delivery.view | — |
| | | Delivery Zones | `admin.delivery.zones.index` | delivery.view | — |
| | | Delivery Assignments | `admin.delivery.assignments.index` | delivery.view | — |
| | | Carrier Claims | `admin.carrier-claims.index` | carrier-claims.view (hyphen, unlike the other underscore permissions) | — |
| | | Carrier Scorecard | `admin.carrier-scorecard.index` | **payouts.view** | — |
| | | Shipping Companies | `admin.shipping-companies.index` | shipping_companies.view | — |
| 13 | **Finance & Payouts** / المالية والمدفوعات | Payouts | `admin.payouts.index` | payouts.view | — |
| | | Delivery Payouts | `admin.delivery.payouts.index` | delivery.view | — |
| | | Transactions | `admin.transactions.index` | transactions.view | — |
| | | Ledger | `admin.ledger.index` | ledger.view | — |
| | | COD Settlements | `admin.delivery.cod-settlements.index` | delivery.view | — |
| | | Financial Reports | `admin.reports.financial.index` | analytics.view | — |
| | | Warranty Purchases | `admin.warranty-purchases.index` | warranty_plans.view | pending_warranty_purchases (300) |
| | | Wallets | `admin.wallets.index` | wallets.view | — |
| | | Product link / QR commission | `admin.product-link-commission.index` | product_link_commission.view | — (duplicate of group 5) |
| | | Subscriptions | `admin.subscriptions.index` | subscriptions.view | — |
| | | Subscription Plans | `admin.subscriptions.plans.index` | subscriptions.view | — |
| | | Subscription Invoices | `admin.subscriptions.invoices.index` | subscriptions.view | — |
| 14 | **Content** / المحتوى | Pages (Page Builder) | `admin.page-builder.index` | pages.view | — |
| | | App Contexts | `admin.app-contexts.index` | app_contexts.view | — |
| | | Reviews | `admin.reviews.index` | reviews.view | — |
| | | Blog Categories | `admin.blog.categories.index` | blog.view | — |
| | | Blog | `admin.blog.posts.index` | blog.view | — |
| | | Knowledge Hub Collections | `admin.adsupport.collections.index` | adsupport.view | — |
| | | Knowledge Hub Articles | `admin.adsupport.articles.index` | adsupport.view | — |
| | | FAQs | `admin.faqs.index` | faqs.view | — |
| | | Static Pages | `admin.static-pages.index` | static_pages.view | — |
| | | Portal Content | `admin.portal-content.index` | portal_content.view | — |
| | | Portal Analytics | `admin.portal-analytics.index` | portal_analytics.view | — |
| | | Footer Settings | `admin.footer-settings.index` | footer_settings.manage | — |
| | | Live Streams | `admin.live-streams.index` | live_streams.view | — |
| 15 | **Platform Settings** / إعدادات المنصة | Countries | `admin.countries.index` | countries.view | — |
| | | Cities | `admin.cities.index` | cities.view | — |
| | | Currencies | `admin.currencies.index` | currencies.view | — |
| | | Shipping Zones | `admin.shipping-zones.index` | settings.view | — |
| | | Distance-based pricing | `admin.shipping-zones.index` + `?tab=distance` | settings.view | — (same route as the item above) |
| | | Shipping Methods | `admin.shipping-methods.index` | settings.view | — |
| | | Shipping Settings | `admin.shipping-settings.index` | settings.view | — |
| | | Document Types | `admin.vendor-document-types.index` | settings.view | — |
| | | Payment Gateways | `admin.payment-gateways.index` | settings.view (seeded roles use `settings.payment_gateways`) | — |
| | | Weight Slabs | `admin.shipping.weight-slabs.index` | settings.view | — |
| | | Shipping Subsidies | `admin.shipping-subsidies.index` | settings.view | — |
| | | Vendor Zone Alerts | `admin.shipping-subsidies.alerts.index` | settings.view | pending_zone_alerts (uncached-key query inline) |
| | | *(commented out)* Settings | `admin.settings.index` | settings.view | — moved to the bottom link |
| | | Activity Log | `admin.activity-log.index` | activity-log.view | — |
| | | Trash | `admin.trash.index` | trash.view | trash_open_entries — informational |
| 16 | **Support & Help Center** / الدعم ومركز المساعدة | Support Tickets | `admin.support-tickets.index` | support.view | open_tickets |
| | | Help Center Categories | `admin.helpcenter.categories.index` | help_center.view | — |
| | | Help Center Articles | `admin.helpcenter.articles.index` | help_center.view | — |
| 17 | **Documentation** / التوثيق | 24 items: Overview; 5 panel guides (Admin, Partner, Travel, Delivery, Carrier); 18 feature guides (Order Lifecycle, Shipping, Warehouses, Payments, Finance, Subsidy, Page Builder, Banners, Ad Campaigns, Vendor Campaigns, Flash Sales, Packaging, Warranties, Classifieds, Travel, Roles, Content Pages, System Pages) | `admin.docs.*` | none (always visible) | — |

Docs gap: views exist for `docs/panels/marketer`, `docs/features/{affiliate-codes,influencer-deals,marketer-campaigns,secret-promotions}`
(29 `admin.docs.*` routes), but only 24 are in the menu.

### 2.3 Non-sidebar entry points

| Location | Entry | Route / behaviour | Notes |
|---|---|---|---|
| Sidebar top | Logo "M" + app name | `admin.dashboard` | Generic letter tile in `bg-primary-600`, not the Nawy logo |
| Sidebar top | Hamburger toggle `#sidebar-toggle` | Collapses to a 4 rem icon rail (state in `localStorage.sidebar_collapsed`) | |
| Sidebar top | Menu search `#sidebar-search` | Ctrl/⌘+K or `/` focuses it. Bilingual and diacritic-insensitive; Enter opens the first match; arrow keys navigate | Good feature; the only "global search" |
| Sidebar bottom | Settings | `admin.settings.index` (tabs: appearance, business, customers, general, integrations, orders, vendors, promotion, marketer) | **No permission check in the view.** The route needs `settings.view`, so restricted admins see a link that returns 403 |
| Sidebar bottom | Profile | `admin.profile.edit` | Duplicated in the topbar user menu |
| Sidebar bottom | Logout (POST) | `admin.logout` | Duplicated in the topbar user menu |
| Topbar | Breadcrumbs | `$breadcrumbs` passed by controllers (48 of 148 admin controllers pass them) | Hidden below `sm`; most pages show only the home icon |
| Topbar | Clock chip | Shows the admin timezone (Oman) and its hint text | Hidden below `md` |
| Topbar | Notification bell | `<x-notification-bell guard="admin">` (Alpine + Echo) | |
| Topbar | Language switcher | POST `/locale/switch` with 🇺🇸 / 🇸🇦 flag emoji | Flags used for languages; a UAE market with a Saudi flag for Arabic |
| Topbar | User menu | Profile, **"Switch to vendor"** (`vendor.dashboard`), Logout | Cross-panel jump |
| Topbar (commented out) | Global search button (`#global-search-btn`), Country selector (`.country-switch`) | JS handlers still exist in `layout.js` | Dormant features. Keep, do not delete |
| Settings page | 9 tabs via `?tab=` + "Clear cache" button (`#btn-clear-cache`) | `admin/settings/index.blade.php` | Tabs are rendered from DB `settings` categories (project rule: configurable values are Settings rows) |
| Shipping Zones | `?tab=distance` | Distance pricing is a tab and also a separate sidebar entry | |

### 2.4 Pages reachable only from inside other pages (not in the sidebar)
Derived from GET routes without parameters that are not in `NavigationService` (filtered for JSON/data endpoints):

| Route | Reached from | Status |
|---|---|---|
| `admin.analytics.{overview,products,customers,sla,…}` (13) | AJAX endpoints of the Analytics page | OK (data) |
| `admin.ai.insights` | Analytics page | OK |
| `admin.ad-campaigns.fraud` | Ad Campaigns index | Deep link only |
| `admin.delivery.assignments.live-map`, `admin.delivery.zones.live-map` | Assignments / Zones pages | Deep link only |
| `admin.transactions.refunds.index` | Transactions index | Refunds queue hidden one level down |
| `admin.gift-cards.batches.index` | Gift Cards index | |
| `admin.packaging.types.index` | Packaging Catalog | |
| `admin.shipping-companies.fallback-rules.index` | Shipping Companies | |
| `admin.fbn.storage-fees.free-period-rules.index`, `admin.fbn.inbound-fees.settings`, `admin.fbn.minimum-prices.report` | FBN pages | |
| `admin.warranty-purchases.summary` | Warranty Purchases | |
| `admin.notification-management.send` | Notifications | |
| `admin.marketer-listings.index` | Marketers show page | |
| `admin.product-highlights.index` | Product highlight form | |
| `admin.media.library` | `<x-form.media-field>` modal | |
| `admin.flash-sales.price-history` | Flash sale edit | |
| `admin.international-shipping-rates.index` | Only its own `_form` | **Effectively orphaned** |
| `admin.bestsellers.index` (`products/bestsellers.blade.php`) | no inbound link found | **Orphaned** (permission products.view) |
| `admin.fbt.index` (frequently-bought-together) | no inbound link found | **Orphaned** |
| `admin.currency-exchange-rates.index` | no inbound link found | **Orphaned** (settings.view) |
| `admin.wallets.withdrawals` (withdrawal queue: approve/reject/processed) | only self-links | **Orphaned**, yet the dashboard "Pending withdrawals" counter refers to it |
| `admin.wallets.cod-settlements` (run/settle) | only self-links | **Orphaned.** A second COD settlements screen besides `admin.delivery.cod-settlements.index` |
| `admin.travel.change-requests.index` | only the Docs page text | **Orphaned** (permission `travel_agency_change_requests.view`) |
| `admin.banners.placements` | Docs text only | Orphaned |
| `admin.shipping-settings.country-settings.index` | JS of Shipping Settings | OK (sub-resource) |

The orphaned pages are working, permission-gated features with no navigation path. Any IA proposal **must** give them a
visible home, which is additive and allowed.

---

## 3. Module inventory by business domain

Screen counts are Blade files under `resources/views/admin/<dir>` (index/create/edit/show plus partials). Key actions
come from route names in `routes-before.json`.

| Domain | Modules (view dirs, file count) | Key actions |
|---|---|---|
| **Overview & Analytics** | dashboard (2), analytics (1, 496 lines, 12 charts), ai-dashboard (2), reports/financial (1), portal-analytics (1), pos-reports (2), products/bestsellers (orphan), carrier-scorecard (2) | Period/country filters, exports, AI credit allocation |
| **Catalog** | products (9; `_form` is 1547 lines), product-requests (2), admin-listings (8), categories (11), custom-pages (4), brands (4), attributes (4), warranty-plans (4), product-highlights, fbt (1) | CRUD, bulk publish/archive/feature/delete, duplicate/GTIN check, highlight placements, category commission tiers & shipping methods |
| **Vendors / Sellers** | vendors (6; show is 1193 lines), vendor-applications (2), vendor-listings (5), vendor-change-requests (2), vendor_product_certifications (2), vendor-document-types (1), vendor-acquisition (2), product-link-commission (1), platform-promo-links (2), contracts (11), subscriptions (4) | Approve/reject/suspend/reactivate (+bulk), certification review, contract templates/signatures, plan & invoice management |
| **Inventory & Fulfillment (FBN)** | warehouses (9), fbn (8), packaging (4), fbt | Transfers, surcharges, inbound, storage-fee generation/revert, minimum prices, packaging requests |
| **Orders & After-sales** | orders (3; show is 1371 lines with 11 cards), returns (2), disputes (2), warranty-claims (2), reviews (2), sub-orders (route only) | Status transitions, shipping assignment, refunds, risk assessment, dispute resolution |
| **Delivery & Logistics** | delivery (8: agents, zones, assignments, payouts, cod-settlements), shipping-companies (4), carrier-claims (2), shipping-zones (2), shipping-methods (4), shipping-settings (1), shipping (weight slabs, 1), shipping_subsidies (2), international-shipping-rates (4) | Auto-assign, manual assign, live map, zone drawing (Leaflet), fallback rules, subsidy alerts |
| **Finance** | payouts (2), transactions (2 + refunds), ledger (1), wallets (5 incl. orphan withdrawal & COD queues), finance (1), currency-exchange-rates (1, orphan), currencies (2), warranty-purchases (3), marketing_fees (1) | Approve/process payouts, refunds, withdrawals, COD settlement runs, exports |
| **Users & Access** | customers (3 + loyalty), admins (4), roles (4; `_form` 248 lines), profile (1), activity-log (2), wishlist (2), notifications (3) | Suspend/ban customers, impersonate, role-permission matrix, send push notifications |
| **Marketers / Affiliates** | marketers (7), marketer_campaigns (5), marketer_settings (1), marketer-jobs (2), marketer-challenges (3), marketer-ad-packages (2), marketer-listings (2, deep-link only) | Approve marketers and campaigns, commission tiers, financials, contract acceptances |
| **Marketing & Promotions** | flash-sales (6), campaign-proposals (2), coupons (5), coupon-participation-invitations (3), vouchers (5), gift-cards (6), cart-card-offers (4), cart-upsell (1), banners (4), ad-campaigns (3), ad-slots (5), paid-ad-bookings (2), newsletter (1), live-streams (4) | Submission review, price history, code generation, batch gift cards, fraud view, slot booking |
| **Content / CMS** | page-builder (41, its own sub-app), app-contexts (5), static-pages (5), blog (4), faqs (1), helpcenter (4), adsupport (4), portal-content (3), footer-settings (1) | Page building, publishing, translations (lang tabs) |
| **Classifieds** | classified-categories (3), classified-listings (2) | Approve listings, contract templates (`classifieds/contract-templates` redirects to contracts) |
| **Travel** | travel (5), travel-agencies (2), travel-packages (2), travel-bookings (2), travel-change-requests (2, orphan), bookable-units (2) | Approve/return packages, bookings, inquiries, agency change requests |
| **In-store & Loyalty (POS)** | stores (2), store-staff (2), loyalty (1), pos-reports (2) | Store staff management, loyalty rules |
| **Support** | support-tickets (2), helpcenter (4) | Ticket replies and status |
| **Platform / Settings** | settings (13: 9 tab partials + promotion), countries (4), cities (4), currencies (2), payment-gateways (1), trash (2), activity-log (2), system-tools (2 POST routes: buybox rebuild, inventory reconcile) | Clear cache, test email, FX refresh, country launch |
| **AI** | ai-dashboard (2), components/ai/* (assist, category-suggest, price-suggest, insights) | Credit pools, inline AI assist in forms |
| **Documentation** | docs (30) | Static help |

Totals: 109 view directories, 418 Blade files, 289 full pages, 1227 named admin routes, 148 sidebar destinations.

---

## 4. Dashboard (`admin/dashboard/index.blade.php` + `resources/js/admin/dashboard.js`)

| Widget | Data source (AJAX) | Actionable? | Verdict |
|---|---|---|---|
| Header: title, "Welcome back", **country select** `#dashboard-country-filter`, **period toggle** `.stat-period-btn` (today/week/month) | — | Filter | Useful. The period toggle affects only the KPI cards, not the chart (which has its own 7/30/90 d toggle), so the two time controls are confusing |
| 4 KPI cards: GMV, Orders, Revenue (commission), Sellers, with change vs previous period (`#stat-*`, `.stat-change`) | `/dashboard/stats` | No: cards are not links | Partly noise. "Sellers" is a vanity count; nothing drills down |
| Revenue chart (Chart.js, `#revenue-chart`, `.chart-range-btn`) | `/dashboard/revenue-chart` | No | Informational; colours hard-coded `#0284c7` / `#16a34a` in JS |
| Orders-by-status donut (`#orders-donut`, `#donut-legend`) | `/dashboard/orders-by-status` | No (legend is not clickable to filter Orders) | Potentially actionable if linked |
| Recent orders table (`#recent-orders-tbody`) + "View all orders →" | `/dashboard/recent-orders` | Yes (link) | OK. The "→" glyph does not flip in RTL |
| **Pending approvals** list: products, vendors, disputes, withdrawals, returns (`#pending-*`) | `/dashboard/pending-items` | **No: list rows are not links** | Most important widget, yet not actionable. Counts do not match the sidebar badges (e.g. products = `status=pending_review`, while the sidebar badges Product Requests). "Withdrawals" points to an orphaned page |
| Top sellers (`#top-sellers-tbody`) + link to vendors | `/dashboard/top-sellers` | Link to list only | Informational |
| Low-stock alerts (`#low-stock-tbody`) + link to products | `/dashboard/low-stock` | Link to the full list only, unfiltered | Should deep-link per product |

Observations:
- The dashboard is **one-size-fits-all**: it is gated only by `dashboard.view` (`DashboardController@index`), so a
  marketing or operations admin sees GMV, commission revenue and top sellers, but not their own queues.
- The 17 sidebar badges are the real to-do list (pending orders, disputes, returns, warranty claims, vendors, change
  requests, certifications, product requests, marketers, marketer campaigns, classifieds, travel packages, bookable
  units, packaging, zone alerts, tickets, contract signatures). The dashboard does not surface them. A role-aware "My
  queues" widget built from the existing `NavigationService` badge data would be purely presentational.
- Skeleton rows (`animate-pulse`) exist for the tables, a good pattern to standardise.
- `analytics/index.blade.php` duplicates the dashboard KPIs (GMV, revenue, orders) and adds 8 stat cards and 12 charts.

---

## 5. UI component inventory (what is actually used)

### 5.1 Shared Blade components (`resources/views/components/`)
| Component | Admin files using it | Notes |
|---|---|---|
| `<x-card>` (`card.blade.php`: `bg-white rounded-xl shadow-sm border border-gray-200`, optional title/subtitle/actions, padding sm/md/lg/none) | 125 | The main surface. Still, ~314 occurrences of hand-written `bg-white rounded-xl border border-gray-200` (no shadow), 30 of `rounded-2xl border-gray-100`, 17 of `shadow-sm`, 12 of `shadow` without a border. At least 5 card variants |
| `<x-table.datatable>` (toolbar, search, filter panel, bulk bar; IDs derived from `id`) | 24 | Canonical server-side table |
| `<x-export-dropdown>` | 28 | Alpine dropdown, `btn btn-secondary btn-sm` |
| `<x-modal>` (`.modal-backdrop hidden` + `.modal-panel`, sizes sm/md/lg/xl, `persistent`) | 53 | Plus **26 files** with hand-rolled `fixed inset-0` overlays and 16 Alpine `x-show` modals |
| `<x-form.*>` (input, select, textarea, toggle, checkbox-group, radio-group, date-picker, price-input, async-select, file-upload, media-field, rich-editor, slug-input, lang-tabs) | 57 | Large forms mix them with raw inputs (products `_form`: 15 `x-form` vs 43 raw; coupons `_form`: 0 vs 39; brands `_form`: 0 vs 20) |
| `<x-stat-card>` (title, value, change, icon, iconBg, loading, href) | 40 | The dashboard does **not** use it: its 4 KPI cards are hand-built markup |
| `<x-badge color=gray|primary|success|warning|danger>` | 29 | |
| `<x-status-badge>` (order status → colour map with blue/indigo/purple/cyan/yellow/orange/pink) | **0 in admin** | Orders status pills are rendered by JS `column-renderers.js` instead |
| `<x-empty-state>` | **5** (shipping-methods, international-shipping-rates, cart-upsell, currency-exchange-rates, shipping-settings) | 116 files use `@forelse/@empty` with ad-hoc text; DataTables empty text comes from `datatable.js` `dtLanguage` |
| `<x-filter.bar>` (GET search + status select + Apply/Clear) | 8 | `filter/search` and `filter/select` exist but are unused directly |
| `<x-flash-message>` | layout | **32 pages also render `session('success')` themselves**, giving a double success banner (e.g. `wallets/withdrawal-requests.blade.php:14`) |
| `<x-info-callout>` (3), `<x-date-range-filter>` (1), `<x-table.client-search>` (3), `<x-shipping-method-badge>` (2), `<x-ai.*>` (3), `<x-heroicon>` (everywhere) | | `x-filter-card`, `x-confirm-modal`, `x-table.filter-field` exist with 0 direct admin uses |
| `<x-heroicon name>` | all | Inline SVG map of **72 icons**. Unknown names silently fall back to `cube` (`heroicon.blade.php:83`). See §6.4 |

### 5.2 CSS component classes (`resources/css/components.css`)
`.btn` + `.btn-primary|secondary|danger|success|ghost`, `.btn-sm|lg`; `.form-label|input|select|textarea|error|hint`,
`.is-invalid`; `.table-base`, `.table-responsive`; `.nav-*` sidebar classes; `.modal-backdrop|panel|box|sm|md|lg|xl`;
`.badge` (base only); Select2, Summernote and FilePond skins; `.docs-*`.

**Used but undefined** (they render unstyled or half-styled):
- `btn-xs`: 64 uses in 30 files (e.g. `travel-change-requests/index.blade.php:70`)
- `btn-warning`: 19 uses; `btn-outline`: 6 uses
- `badge-primary|success|warning|danger|gray|info|secondary`: 32 uses in 22 files (including the datatable filter-count chip in `components/table/datatable.blade.php`)

### 5.3 Tables: four coexisting patterns
1. `<x-table.datatable>` + `window.initDataTable` (24 pages: products, orders, payouts, wallets, coupons, …).
2. Hand-written `<table id="…-table">` + page JS calling DataTables directly (vendors, customers, transactions,
   delivery assignments, travel packages, …), with their own toolbars and modals.
3. Server-rendered tables + Laravel `->links()` pagination (46 files: trash, product-requests, admin-listings,
   classified-listings, marketers, carrier-claims, live-streams, …), with filter tabs as coloured `<a>` pills
   (`bg-blue-600` active state, not primary).
4. Client-side filtered lists `<x-table.client-search>` (3).
Only 18 files use `.table-base`. Header cells vary: `text-left uppercase tracking-wide` (table-base),
`text-start font-medium text-gray-600` (wallets), and others.

### 5.4 Filters
DataTable slide-down filter panel (`#{id}-filters`, filter count chip); `<x-filter.bar>` GET form; status "tab pills"
of `<a>` links; dashboard-style segmented buttons (`.stat-period-btn`, `.status-tab`, `.ops-tab-btn`,
`.config-tab-btn`); a single `<x-date-range-filter>`. There is no standard placement and no saved filters.

### 5.5 Confirmations and feedback
- `window.confirmDialog/confirmDelete/confirmBulkAction` (SweetAlert2, `app.js:138-190`).
- Native `confirm()` in **64 files** (e.g. `shipping-companies/show.blade.php:39,671`).
- `<x-modal>` confirmation forms (vendors index has 7 modals).
- Toasts: `window.Toast` (Toastify). Flash banners: `<x-flash-message>`, auto-dismissed after 5 s.
- Two validation-error injectors: `app.js injectValidationErrors` (adds `.form-error`) and
  `components/form.js` (adds `.form-error-message`). Both add `.is-invalid`.

### 5.6 Page headers
- 120 pages use `h1.text-2xl.font-bold`, 33 `text-xl font-semibold`, 32 `text-xl font-bold`, plus about 12 other variants.
- **25 index pages have no `<h1>` at all** (products, orders, payouts, coupons, categories, brands, attributes,
  flash-sales, admins, roles, marketers, …). Their only title is the browser tab, and the export button floats alone on the right
  (`products/index.blade.php:113-115`).
- Subtitle, primary action placement and breadcrumbs are inconsistent (breadcrumbs are wired in 48/148 controllers).

---

## 6. Design and UX problems

### 6.1 Navigation depth, length and grouping
- **17 groups / ~150 links** for a super admin. Documentation alone takes 24 rows, more than any business group.
- The groups mix *audiences* (Users & Vendors holds customers, vendors, marketing commissions, admins and roles) with *object
  types* (Contracts, Classifieds have 2–3 items). Several items sit in surprising groups:
  - Flash Sales and Vendor campaign proposals are under **Inventory & Fulfillment**, not Marketing.
  - **Custom Pages** is under Catalog (gated by `categories.view`), while the Page Builder is under Content.
  - Notifications and Wishlists are under **Users & Vendors**.
  - Marketing Fees (gated by `marketer_commission_settings.view`) is under Marketing & Ads, while Marketer Settings is under Marketers.
  - Shipping Zones, Methods, Weight Slabs and Subsidies are under **Platform Settings**, while Delivery Zones and Shipping Companies are under Delivery.
  - Warranty is split three ways: Plans (Catalog), Claims (Orders), Purchases (Finance).
  - Carrier Scorecard is gated by `payouts.view`; Contract Signatures by `vendors.view`.
  - Settings, the most important configuration entry, is not in the searchable menu (commented out at `NavigationService.php:1018-1024`, moved to the bottom).
- The accordion opens only the active group, so finding an item in another group takes 2 clicks plus scanning. The menu
  search mitigates this but is undiscoverable beyond the placeholder and `Ctrl K` hint.
- Group badges sum unrelated counts (e.g. Users & Vendors = pending vendors + change requests + certifications +
  public wishlist groups). Informational counters (active warranty plans, active cart card offers, public wishlists,
  open trash entries) use the same **red danger** pill as real to-dos (`.sidebar-badge` → `bg-danger-600`).

### 6.2 Naming problems
- Same label, different destinations: "Categories" ×2 (Catalog, Classifieds), "Countries"/"Cities" ×2 (Travel,
  Platform Settings), "Listings" (Classifieds) vs "Vendor Listings" vs "Platform Listings". There are also 4 different
  "categories" CRUDs (catalog, classifieds, travel, blog, help-center = 5).
- Arabic collisions: "Applications" → **الطلبات** (also means "orders/requests"); "Payouts" → المدفوعات ("payments");
  "Listings" → الإعلانات (also "ads", see "Nawy Ads"); "Marketer Campaigns Revenue" → الإيرادات المالية ("financial revenues", no subject).
- Mixed casing in EN: "Cart upsell (Nawy Options)", "Distance-based pricing", "Store staff", "Product link / QR commission",
  "Nawy promotion links", "Vendor campaign proposals" versus Title Case elsewhere. Labels come from 7 translation files
  (`admin`, `loyalty`, `promotions`, `product_link`, `platform_promo`, `marketer_challenges`, `ad_packages`).
- Brand words differ: "Nawy Ads", "Platform Listings" (formerly *Nawy listings*), "Cart upsell (Nawy Options)".

### 6.3 Duplicated menu destinations (exact same route twice)
- `admin.product-link-commission.index` appears in **Users & Vendors** and in **Finance & Payouts** (`NavigationService.php:357, 802`).
  Because `isGroupActive()` matches on route, both groups open and both items highlight.
- `admin.shipping-zones.index` appears twice (Shipping Zones; Distance-based pricing with `?tab=distance`), handled by `isItemActive()` sibling logic.
- Profile and Logout appear in both the sidebar bottom and the topbar menu.

### 6.4 Iconography
21 icon names used by the navigation are **not defined** in `components/heroicon.blade.php` (`truck`, `credit-card`,
`map-pin`, `currency-dollar`, `briefcase`, `building-office(-2)`, `home-modern`, `chat-bubble-left-right`, `list-bullet`,
`flag`, `video-camera`, `document-check`, `document-duplicate`, `inbox-arrow-down`, `inbox-stack`, `rectangle-group`,
`arrows-right-left`, `chart-bar-square`, `check-badge`, `user-plus`). They silently render the **cube** fallback, so about 50
sidebar rows (including the Delivery and Classifieds group headers, Payment Gateways, Shipping Zones, Agencies) share one
glyph. In collapsed (icon-rail) mode these items cannot be told apart. 16 of 56 icon names used in admin views are also
missing. *Verify visually in Chrome before acting.*

### 6.5 Colours and brand
- Brand teal `#06807F` (storefront `frontend/app/[locale]/globals.css:28`) is **absent** from the admin. Admin
  `--color-primary-*` is Tailwind **sky** (`app.css` `@theme`, 600 = `#0284c7`), and `<meta name="theme-color" content="#0284c7">`.
- The sidebar is `bg-gray-900` with a sky-600 active pill; the marketer layout uses `bg-gray-800`; the delivery layout uses theme-color `#111827`.
- Raw palette colours bypass the tokens: `bg-blue-600`/`text-blue-600` (54 files), `bg-green-600`/`bg-red-600` (19 files),
  56 files hand-code `bg-green-100 text-green…` status pills, `status-badge.blade.php` uses blue/indigo/purple/cyan/yellow/orange/pink,
  the analytics stat-card icon backgrounds use 8 different hues (`analytics/index.blade.php:92-113`), and chart colours are
  hard-coded in JS.
- Semantic tokens exist (success/warning/danger 50–900) but there is no `info` token, no neutral/surface tokens and no dark mode.

### 6.6 Typography
- Google Fonts loads **Inter + Cairo** (`layouts/admin.blade.php:23`), but `body` has class `font-figtree` and `app.css` sets
  `body { font-family: 'Figtree' }`. **Figtree is never loaded** (it is only listed in the dead `tailwind.config.js`). The
  `[dir=ltr]` and `[dir=rtl]` rules then override with Inter or Cairo. The result works, but there are three competing declarations.
- Other panels load different fonts: partner, marketer, travel, carrier and pos load Cairo only; delivery loads Figtree.
- Arabic letter-spacing is correctly neutralised (`[class*="tracking-"]:lang(ar)`).
- No type scale: page titles use 15+ class combinations (see §5.6).

### 6.7 RTL issues (concrete)
- `.nav-group-items-inner` uses `pl-2 border-l` (physical) together with `ms-[1.15rem]` (logical), so in RTL the tree guide line
  is on the wrong side (`components.css:223`).
- `.sidebar-badge` uses `ml-auto`, `.table-base thead th` uses `text-left`, and the Select2 chips use `mr-1` (`components.css:98,182,344`).
- The datatable toolbar search icon is `absolute left-3` with `pl-9` on the input (`components/table/datatable.blade.php`), so the icon overlaps the text in RTL.
- The topbar uses `{{ ar ? 'mr' : 'ml' }}-auto` instead of `ms-auto`. 32 admin views branch on `getLocale() === 'ar'` for layout.
- Physical utilities in admin views and components: `text-left` 58, `text-right` 15, `ml-*` 91, `mr-*` 50,
  `pr-4` 616 (mostly table-cell padding), `left-*` 11, `right-*` 20, `border-l/r` 24, `rounded-l/r` 17, versus about 1264 logical (`ms/me/ps/pe/start/end`).
- Arrow glyphs "→" and the chevron `M9 5l7 7-7 7` (breadcrumbs, group chevron) do not mirror.
- DataTables RTL is handled with float overrides in `app.css` (`[dir=rtl] .dataTables_wrapper …`).
- The sidebar slide-in for RTL is handled (`html[dir=rtl] #sidebar`).

### 6.8 Other UX problems
- **Forms**: very long single pages (products `_form` 1547 lines with 34 tab references, coupons `_form` 807 lines).
  Sticky save bars and section anchors are not used consistently.
- **Detail pages**: orders `show` (1371 lines, 11 cards, actions card at the bottom-right) and vendors `show` (1193 lines) are
  long scrolls without in-page navigation. Primary actions are not pinned.
- **Empty and loading states**: only DataTables and the dashboard have them; 116 server-rendered lists use bare text.
- **Status filters** as pill links use blue instead of primary, and behave differently from DataTable filters.
- **Mobile**: breadcrumbs hidden below `sm`, the clock hidden below `md`; wide DataTables scroll horizontally (`responsive:false`
  by default). The 4 rem collapsed rail plus cube fallback icons is not usable for navigation.
- **Topbar**: the clock chip repeats the hint sentence next to the time; the language control uses flags; global search and country switch are commented out.
- **Double flash messages** on 32 pages (§5.1).
- **Settings link visible to everyone**, giving a 403 for admins without `settings.view` (§2.3).

---

## 7. Duplicated or overlapping functionality

Classification hints are for Phase 2 (*MERGE* means present together; it never means remove).

| Area | Overlap (admin-internal) | Also in other panels | Hint |
|---|---|---|---|
| **Finance** | Payouts (vendor) / Delivery Payouts / Wallets / **Wallet withdrawals queue (orphan)** / Acquisition Commissions / My Acquisition Commissions / Marketer Campaigns Revenue / Product-link commission (×2 in nav) / Marketing Fees / Subscriptions & Invoices / Warranty Purchases / Transactions + Refunds (hidden sub-page) / Ledger / Financial Reports | Partner (vendor payouts, balances), marketer (earnings, payouts), delivery (earnings), carrier (agent settlement) | REORGANIZE into a Finance hub: Money in, Money out, Ledger & Reports, Pricing/Fees |
| **COD** | `admin.delivery.cod-settlements.index` (Finance menu) **and** `admin.wallets.cod-settlements` (orphan, with "run settlement" + "settle") | Delivery and carrier panels remit COD | SHARE / investigate. Two screens over possibly different models. Must not merge without analysis |
| **Delivery & Shipping** | Delivery Zones (Delivery) vs Shipping Zones + Distance pricing + Weight Slabs + Methods + Settings + Subsidies + Zone Alerts (Platform Settings) vs International Shipping Rates (orphan) vs Warehouse Shipping Surcharges (Inventory) vs Shipping Companies / Carrier Claims / Scorecard (Delivery) | Carrier panel (agents, shipments, SLA), delivery panel | REORGANIZE: "Logistics → Operations" vs "Logistics → Pricing & Rules" |
| **Orders & after-sales** | Orders, Returns, Disputes, Warranty Claims, Refunds (under Transactions), Reviews (Content), Support Tickets (Support) | Partner sub-orders/returns | REORGANIZE: Reviews and Refunds sit away from Orders |
| **Users & Access** | Customers, Vendors, Marketers (separate group), Delivery Agents (Delivery), Shipping-company supervisors (inside Shipping Companies show page), Travel Agencies (Travel), Store staff (Loyalty), Admins + Roles | Each panel has its own team/member management (vendor roles, travel-agency members) | REORGANIZE (unified "People" IA with per-type pages); KEEP SEPARATE permissions |
| **Vendor onboarding** | Applications, Vendors, Change Requests, Certifications, Document Types (Settings), Contracts (own group), Contract Signatures (`vendors.view`), Subscriptions (Finance) | Portal (sign-up, contract signing) | REORGANIZE into a Vendor lifecycle section |
| **Marketing & Promotions** | Coupons + Coupon Participation + Vouchers + Gift Cards + Cart Card Offers + Cart Upsell + Flash Sales (Inventory group) + Campaign Proposals (Inventory group) + Ad Campaigns + Nawy Ads + Paid Ad Bookings + Marketer Ad Packages (Marketers group) + Banners + Newsletter + Notifications (Users group) + Live Streams (Content) | Partner (coupons, ads, flash-sale submissions), marketer (campaigns) | REORGANIZE: Promotions / Advertising / Communication |
| **Catalog** | Products, Platform Listings, Vendor Listings (Users group), Marketer Listings (deep-link), Product Requests, Highlights (hidden), Bestsellers (orphan), FBT (orphan), Custom Pages (category landing pages) | Partner listings, inventory | REORGANIZE; surface orphans |
| **Content** | Page Builder, Custom Pages (Catalog), Static Pages, App Contexts, Footer, Portal Content, Blog, FAQs, Help Center (Support group), Knowledge Hub/adsupport (Content), Documentation (admin docs) | Portal, helpcenter and adsupport layouts | REORGANIZE: Site & Pages / Articles & Help / Internal Docs |
| **Analytics** | Dashboard, Analytics (duplicates the KPIs), AI Dashboard, Financial Reports, Portal Analytics, POS Reports, Carrier Scorecard, Bestsellers, Warranty summary, FBN min-price report, Marketer financials | Partner and marketer analytics | REORGANIZE into a Reports hub, keeping each page |
| **Geography** | Countries / Cities (Platform) vs Travel Countries / Cities vs Delivery Zones vs Shipping Zones; Currencies vs Currency Exchange Rates (orphan) vs the FX table in Settings (`settings/partials/_rates_table.blade.php`) | — | KEEP SEPARATE data; group visually |
| **Categories** | Catalog categories, Classifieds categories, Travel categories, Blog categories, Help-center categories, Knowledge-hub collections | — | KEEP SEPARATE; disambiguate labels |
| **Cross-panel jump** | Topbar "Switch to vendor" → `vendor.dashboard` | Partner panel | Document; consider a panel switcher |

---

## 8. Technical observations for a re-skin

### 8.1 Where styles live
- `resources/css/app.css`: Tailwind v4 entry (`@import 'tailwindcss'`, `@plugin forms/typography`, `@source` globs), the
  `@theme` tokens (fonts; primary=sky, success, warning, danger scales; 3 animations), the layout chrome (`#app-layout`,
  `#sidebar`, `#topbar`, `#content`, collapse and mobile rules, RTL rules), the DataTables RTL patch, the **marketer sidebar RTL rules**
  (`#marketer-sidebar`, `#marketer-content`, shared by all panels), the scrollbar, and the Arabic tracking reset.
- `resources/css/components.css`: `@apply` component classes (§5.2), the Select2, Summernote and FilePond skins, and the docs styles.
- **This one CSS bundle is shared by every Blade panel** (partner, marketer, delivery, carrier, travel, portal, pos), so
  token changes ripple to all panels. That is good for consistency and risky for isolation.
- `tailwind.config.js` is **dead** (Tailwind v4, no `@config` directive). It still declares sky primary, Figtree and a custom yellow.
  Do not rely on it, and do not delete it (preservation).
- Per-page `<script>` blocks are in 144 views, `onclick=` attributes in 41, and `<style>` in 1.
- The DataTables base CSS is imported from `datatables.net-*-dt` inside `components/datatable.js`.

### 8.2 How pages use the layout
- All 289 admin pages use `@extends('layouts.admin')` with `@section('title')`, `@section('content')` and `@push('styles'|'scripts'|'modals')`.
  The layout also supports `{{ $slot }}` (component style), but no admin page uses it.
- Page JS is loaded with `@vite([...])` inside `@push('styles')` (166 views), e.g. `dashboard/index.blade.php:5-7`.
- Breadcrumbs come only from the controller variable `$breadcrumbs` (array of `{label,url}`; labels may be keys in `admin.breadcrumb_labels`).
- `window.trans` and `window.t()` are injected by the layout from `lang/*/js.php`. Many pages also push `window.TRANSLATIONS`.

### 8.3 Build pipeline
Vite 8 + `laravel-vite-plugin` 3 + `@tailwindcss/vite` 4. `vite.config.js` declares ~119 inputs. Libraries: jQuery 3.7,
Alpine 3.14, DataTables 2.3 (+ responsive/select/buttons), Chart.js 4, SweetAlert2 11, Toastify, Select2 4.1, Flatpickr,
Summernote-lite, FilePond, Leaflet. The layout entries are `resources/css/app.css`, `resources/js/app.js` and `resources/js/components/layout.js`.

### 8.4 Selectors and hooks that must NOT be renamed (JS/CSS contracts)
**Layout (`resources/js/components/layout.js`, `app.css`):**
`#app-layout`, `#sidebar`, `#sidebar-toggle`, `#sidebar-logo-icon`, `#sidebar-logo-full`, `#sidebar-nav`,
`#sidebar-search`, `#sidebar-search-wrap`, `#sidebar-search-empty`, `#sidebar-backdrop`, `#main-wrapper`, `#topbar`,
`#content`, `#mobile-menu-btn`, `#global-search-btn`, `#global-search-modal`; classes `.nav-item`, `.nav-subitem`,
`.nav-group`, `.nav-group-header`, `.nav-group-items(-inner)`, `.nav-group-chevron`, `.sidebar-label`, `.sidebar-badge`,
`.is-open`, `.is-active`; body state classes `sidebar-collapsed`, `sidebar-open`, `overflow-hidden`; attributes
`data-nav-search`, `data-group-id`, `data-initial-open`, `aria-expanded`; `localStorage` key `sidebar_collapsed`;
`.locale-switch`, `.country-switch`, `data-locale`, `data-country`.

**Modals (`app.js` `$.fn.modal`, `layout.js`):** `.modal-backdrop` with open/closed state expressed **only** through
the `hidden` and `flex` classes; `[data-modal-open]`, `[data-modal-close]`, `[data-modal-panel]`, `data-persistent`; events
`modal:opened` and `modal:closed`. The Escape handler finds `.modal-backdrop.flex`.

**Flash and toasts:** `[data-flash-message]`, `[data-flash-dismiss]`; `window.Toast`, `window.confirmDialog`,
`window.confirmDelete`, `window.confirmBulkAction`, `window.injectValidationErrors`, `window.copyToClipboard`.

**DataTables (`components/datatable.js`, `components/table/datatable.blade.php`):** for each table id:
`#{id}`, `#{id}-search`, `#{id}-filter-toggle`, `#{id}-filter-count`, `#{id}-filters`, `#{id}-filter-form`,
`#{id}-clear-filters`, `#{id}-bulk-bar`, `#{id}-selected-count`, `#{id}-deselect-all`, `#{id}-select-all`;
`[data-datatable-id]`, `[data-datatable-options]`, `[data-bulk-action]`, `[data-action]`, `[data-row]`,
`data-confirm`, `data-confirm-message`, `tbody input[type=checkbox]`; DataTables' own `.dataTables_wrapper`,
`.dataTables_filter|info|paginate` (RTL CSS). Column renderers emit `btn btn-*` classes from PHP column configs
(e.g. `class: "btn-primary btn-sm"` in `orders/index.blade.php:100`).

**Forms:** `.is-invalid`, `.form-error`, `.form-error-message`, `[data-flatpickr]`, `[data-select2="true"]`,
`[data-async-select]`, `[data-select]`, `[data-filepond]`, `[data-rich-editor]`, `[data-auto-resize]`,
`[data-slug-source]`, `[data-slug-source-field]`, `[data-slug-target]`, `[data-lang-tab]`, `[data-lang-panel]`,
`[data-tabs-id]`, `[data-price-cents]`, `[data-price-display]`, the whole `[data-media-*]` and `[data-lib-*]` family (media field and
library), `[data-client-search]`, `[data-client-search-empty]`, `[data-client-search-ignore]`; `meta[name=csrf-token]`,
`meta[name=display-timezone]`. Note that `.form-select` hard-codes `pr-9` for the native arrow.

**Dashboard (`resources/js/admin/dashboard.js`):** `#dashboard-country-filter`, `.stat-period-btn[data-period]` + `.active`,
`.chart-range-btn[data-range]` + `.active`, `#stat-gmv|orders|revenue|sellers`, `#stat-*-change`, `.stat-value`,
`.stat-change`, `#revenue-chart`, `#orders-donut`, `#donut-legend`, `#recent-orders-tbody`, `#top-sellers-tbody`,
`#low-stock-tbody`, `#pending-products|vendors|disputes|withdrawals|returns`, `.pending-badge`.

**Page-level JS (`resources/js/admin/*.js`, 63 files):** relies heavily on page IDs and classes, e.g. `#config-form-body`,
`#block-canvas`, `#sections-container`, `#canvas-empty`, `#page-select`, `#create-page-modal`, `#edit-page-modal`
(page builder); `#reject-modal`, `#approve-modal`, `#review-form`, `#submissions-table` (approvals);
`#rate-*`, `#slab-*`, `#dp-form` (shipping); `#variants-tbody` (products); `.row-check`, `.status-tab`, `.ops-tab-btn`,
`.config-tab-btn`, `.period-btn`, `.rev-range-btn`, `.carrier-card`, `.block-card`, `.sub-order-header`,
`.js-*` hooks. Rule for the re-skin: **add classes, never rename or remove existing ids, classes or `data-*` attributes**,
and verify each page's JS file before touching its markup.

### 8.5 Other risk points
- `NavigationService` builds the menu twice per request, and every badge closure runs DB queries on cache miss. A redesign that
  adds more badges or counts should reuse `cachedBadge()`.
- Group identity in search uses `icon|first-item-route` as a key (`adminNavigationWithSearchTerms`). Reordering items or
  changing a group icon changes that key, though it stays consistent within a single request.
- `isActive()` `rtrim` quirk (§2.1). `isGroupActive()` ignores `route_params`.
- Alpine (`x-data` in 78 views) and jQuery coexist. Alpine's `x-cloak`, `@click.outside` and `$dispatch('dropdown-opened')` patterns
  are used in the topbar.
- Shared CSS means any change to `.btn`, `.form-*`, `.nav-*` or `#sidebar` also affects the partner and other Blade panels. Check
  `layouts/{partner,marketer,…}.blade.php` before changing global rules.

---

## 9. Improvement opportunities (presentation-only, preservation-safe)

1. **Tokens first**: introduce semantic tokens (`--color-brand-*` teal around `#06807F`, `--color-surface`, `--color-border`,
   `--color-text-*`, `info`) in `@theme`. Then remap `primary-*` to brand teal (one-line, global, and also affects other
   panels, so approve per panel) and align `<meta name=theme-color>`. Map raw `blue/green/red` utilities to
   semantic tokens progressively.
2. **Fix silent fallbacks**: add the 21 or more missing heroicon paths (additive), and define the missing `.btn-xs`, `.btn-warning`,
   `.btn-outline` and `.badge-*` classes (additive CSS). This visibly fixes dozens of screens without touching markup.
3. **Typography**: load one LTR family (Inter) and Cairo, and remove the conflicting `font-figtree` declarations by overriding them in CSS
   rather than deleting classes. Define a type scale (page title, section title, card title, label, meta).
4. **Page header component** (`<x-page-header title subtitle :actions>` with breadcrumbs slot): adopt it gradually, and add `<h1>` to the
   25 title-less index pages. Purely additive.
5. **Sidebar IA (Phase 2 input)**: regroup into about 9 domain groups (Overview, Orders & After-sales, Catalog, Sellers,
   Marketing & Ads, Marketers, Logistics, Finance, Content, Platform) plus a collapsed "Help & Docs". Keep **every** current
   destination, including the orphans in §2.4. Consider a Settings hub page that links all `settings.view` screens. Keep the
   bilingual menu search and promote it to a topbar command palette (the commented `#global-search-btn` hook already exists).
6. **Badge semantics**: two styles. Red means a to-do (pending/open). Neutral grey means informational (active plans, public
   wishlists, trash). Group headers should show a dot, or a sum of to-dos only.
7. **Dashboard**: make the Pending-approvals rows links to the filtered list pages, make the donut legend link to Orders filtered by status, and make low-stock rows link
   to their products. Add a role-aware "My queues" card built from the existing badge counts. Unify the period controls visually. All of this uses existing endpoints.
8. **Tables**: one visual skin for all four table patterns: shared header-cell class, status pill component (wire `<x-status-badge>`
   / `<x-badge>`), empty state (`<x-empty-state>` inside `@empty`), and consistent filter placement (tabs above, filter drawer right).
   Do not convert server-rendered tables to DataTables (that is a behaviour change).
9. **Confirmations**: route all *visual* confirm dialogs through `window.confirmDialog` (SweetAlert2) skin. Replacing
   `confirm()` inside `onsubmit` is a JS change and must be verified per form.
10. **Cards and surfaces**: consolidate the 5 card variants onto `<x-card>` styling (CSS-level alias classes first).
11. **RTL pass**: convert physical utilities in shared components (`components.css`, `table/datatable.blade.php`, topbar)
    to logical ones (`ms/me/ps/pe/start/end`), mirror arrow and chevron glyphs with `rtl:rotate-180`, and replace flag emoji with
    language names or codes.
12. **Long forms and detail pages**: sticky action bar, section nav (anchors/tabs) for products `_form`, coupons `_form`,
    orders `show` and vendors `show`, with no field changes.
13. **Flash duplication**: hide page-level duplicates of layout flashes via CSS, or remove the duplicate markup only after confirming identical
    content (needs approval).
14. **Settings link permission**: show the bottom Settings link only with `@can('settings.view')`. This is presentational, but
    it changes visibility, so confirm with the owner.

---

## Summary (10 lines)
1. The admin is one Blade panel (289 pages, 1227 routes). Its sidebar is data-driven: 17 groups and about 150 links for a super admin, including a 24-item Docs group.
2. At least 8 working pages are orphaned (no nav path): wallet withdrawals queue, wallet COD settlements, bestsellers, FBT, currency exchange rates, travel change requests, international shipping rates, banner placements.
3. Duplicated nav routes: Product-link commission appears in 2 groups (both highlight), and Shipping Zones appears twice. COD settlements exists as 2 separate screens (delivery vs wallets).
4. Grouping is inconsistent: Flash Sales and Campaign Proposals sit in Inventory, Custom Pages in Catalog, shipping config is split between Platform Settings and Delivery, and Warranty is split three ways.
5. Role/nav mismatch: the seeded `finance_admin` cannot see any Finance menu item. The dashboard is identical for every role, and its "Pending approvals" rows are not links.
6. 21 nav icon names are missing from the inline heroicon map and fall back to "cube" (about 50 rows, including Delivery). `btn-xs`, `btn-warning` and `badge-*` are used in 50+ files but never defined.
7. Brand mismatch: admin primary is Tailwind sky `#0284c7` (theme-color too) on a `gray-900` sidebar, while the brand teal `#06807F` appears only in the storefront. Raw blue/green/red utilities are used in 70+ files.
8. Fonts conflict: Inter and Cairo are loaded, but body declares Figtree, which is never loaded. Page titles use 15+ class variants, and 25 index pages have no h1.
9. Four table patterns, three confirm mechanisms (Swal, native `confirm()` in 64 files, modals) and five card variants. 32 pages render double flash messages, and shared RTL CSS uses physical `pl/ml/left/text-left`.
10. A re-skin is feasible through CSS tokens and components, but `app.css`/`components.css` are shared by all Blade panels. Many ids, classes and data-attributes (§8.4) are JS contracts that must not be renamed.
