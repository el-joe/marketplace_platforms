# Audit C: Marketer, Supervisor (Carrier) and Delivery web panels

> Phase 1 discovery, read-only. Strict Preservation Mode (Owner Brief §4) applies to everything below.
> Every "opportunity" is presentation-only, unless it is marked **[needs approval]**.
> Scope: `backend/routes/{marketer,carrier,delivery}.php`, `backend/resources/views/layouts/{marketer,carrier,delivery}.blade.php`, `backend/resources/views/{marketer,carrier,delivery}/**`, the shared components and JS/CSS they use.
> Route baseline: `docs/design-refactor/baseline/routes-before.json`, with 153 web routes on `marketer.noon.loc`, 43 on `carrier.noon.loc` and 26 on `delivery.noon.loc`. Mobile APIs (`api_marketer`, `api_carrier`, `api_delivery`) are out of scope here.
> Audited 2026-12-02.

---

## 0. Cross-panel snapshot

| | Marketer | Supervisor (carrier) | Delivery |
|---|---|---|---|
| Subdomain / route group | `marketer.` via `Route::domain($marketerDomain)->name('marketer.')` in `routes/web.php:112` | `carrier.` via `routes/web.php:102`; names are prefixed inside the file (`Route::name('carrier.')`) | `delivery.`; the domain and name are declared inside `routes/delivery.php` itself |
| Guard / middleware | `marketer` / `auth.marketer` (`MarketerAuth`: active check, suspended/blacklisted logout, pending flag, onboarding redirect) | `shipping_supervisor` / `auth.carrier` (`ShippingCompanySupervisorAuth`: inactive supervisor, suspended or pending company logout) | `delivery` / `auth.delivery` (`DeliveryAuth`: auth only) |
| In-panel authorization | Marketer **type** (`isBroker()`), only for one menu item | Supervisor `permissions` JSON array: `manage_agents`, `view_orders`, `assign_orders`, `view_reports`. Checked with `hasPermission()` in the layout, the views and the controllers (`abort_unless`) | None (agent sees only their own data) |
| Layout | Fixed left/right sidebar (`w-60`, dark gray-800) plus white top bar, **414 lines** with all nav inline | White top nav bar with a burger on `<lg`, **169 lines** | Mobile app shell (`#app-shell`, max-width 480px, dark slate) with a bottom tab bar, **445 lines** including ~200 lines of inline `<style>` |
| JS entry | `resources/js/marketer/app.js` (Alpine, Toastify, Echo) | `resources/js/portal/app.js` (shared with portal: Alpine, Collapse, Echo, `locale` store) | `resources/js/delivery/app.js` (Alpine, Echo, `DeliveryLocation`, `toggleAvailability`, OTP wiring) |
| Font | Cairo (bunny.net) | Cairo | **Figtree** (no Arabic glyphs, so Arabic falls back to the system font) |
| Accent colour | Yellow-400/500 on gray-800 | Indigo-600 on white | Yellow-400 on slate-900 (dark only) |
| Views | 76 Blade files (59 extend `layouts.marketer`) | 17 files | 9 files |
| Shared `<x-*>` design components used | **None** of `x-card`, `x-stat-card`, `x-status-badge`, `x-empty-state`, `x-modal`, `x-confirm-modal`, `x-table.*`, `x-flash-message`. It uses only `x-notification-bell`, `x-ai.insights`, `x-ai.price-suggest` and `x-marketer-campaign-commission-preview` (3×) | Only `x-notification-bell` | Only `x-notification-bell` |
| Locale switch route | `marketer.locale.switch` | `carrier.locale.switch` | `delivery.locale.switch` |

All three panels are islands. None reuses the admin/partner component library in `resources/views/components`, and each hand-rolls its own cards, tables, badges, modals and flash messages with raw Tailwind utilities.

---

## 1. MARKETER panel (`marketer.`)

### 1.1 Target user and responsibilities
- **Users:** affiliates, influencers (celebrities) and brokers (real-estate/classified specialists). `Marketer::isInfluencer()` and `isBroker()` switch the sidebar type badge. One account can hold several "job keys" (`onboarding/job-type.blade.php`).
- **Responsibilities:**
  - accept or reject campaign invitations
  - claim open offers from the affiliate pool
  - share referral links, codes and QR codes
  - track conversions, orders and earnings
  - withdraw from the wallet
  - run their own product listings and stock (marketer as seller), classified ads and wanted ads
  - chat with customers
  - book paid ad slots and buy ad packages
  - accept flash-sale and coupon-participation invites
  - receive samples
  - sign contracts
  - open support tickets
  - brokers only: answer customer special requests

### 1.2 Navigation inventory (sidebar, `layouts/marketer.blade.php:75-288`)
The sidebar is a single **flat list of 27 links** with no groups or headings. The active state uses `request()->routeIs()` and gives the link `bg-yellow-500 text-gray-900`.

| # | Label (en) | Route name | Active pattern | Visibility / guard | Badge |
|---|---|---|---|---|---|
| 1 | Statistics | `marketer.dashboard` | `marketer.dashboard` | all | – |
| 2 | Customer Requests | `marketer.special-requests.index` | `special-requests.*` | `$marketer->isBroker()` | `$openSpecialRequests` (cached 60s, `CustomerSpecialRequest::matchingBroker`) |
| 3 | Campaign Invitations | `marketer.invitations.index` | `invitations.*` | all | `$pendingInvitations` (inline query in layout) |
| 4 | Active Campaigns | `marketer.campaigns.active` | `campaigns.active` | all | – |
| 5 | Offers market | `marketer.offers.index` | `offers.index/show/claimed` | all | – |
| 6 | Challenges | `marketer.challenges.index` | `challenges.*` | all | – |
| 7 | Classifieds to promote | `marketer.offers.classifieds` | `offers.classifieds` | all | – |
| 8 | Influencer products | `marketer.campaigns.peer-products` | exact | all | – |
| 9 | Promoted by others | `marketer.campaigns.promoted-by-others` | exact | all | – |
| 10 | Finished Campaigns | `marketer.campaigns.finished` | exact | all | – |
| 11 | Samples | `marketer.samples.index` | `samples.*` | all | – |
| 12 | Profile | `marketer.profile` | exact | all | – |
| 13 | Orders | `marketer.orders.index` | `orders.*` | all | – |
| 14 | Reports | `marketer.reports.index` | `reports.*` | all | – |
| 15 | Product Listings | `marketer.listings.index` | `listings.*` | all | – |
| 16 | Product Requests | `marketer.product-requests.index` | `product-requests.*` | all | – |
| 17 | Voucher Share Invitations | `marketer.coupon-participation.index` | `coupon-participation.*` | all | – |
| 18 | Classifieds | `marketer.classified-listings.index` | `classified-listings.*` | all | `$unreadInquiries` (View composer, `AppServiceProvider.php:306-318`) |
| 19 | Conversations | `marketer.conversations.index` | `conversations.*` | all | `#chat-unread-badge` (`$unreadMessages` plus live refresh). **This is the only item with no icon.** |
| 20 | My contracts | `marketer.contracts.index` | `contracts.*`, `contract.*` | all | – |
| 21 | Exclusive Contracts | `marketer.exclusive-contracts.index` | `exclusive-contracts.*` | all | – |
| 22 | Ad Packages | `marketer.ad-packages.index` | `ad-packages.*` | all | – |
| 23 | Flash Sales | `marketer.flash-sales.index` | `flash-sales.*` | all | `$pendingFlashSaleInvites` (inline query) |
| 24 | Commissions | `marketer.finance.commissions` | exact | all | – |
| 25 | Wallet | `marketer.finance.wallet` | exact | all | – |
| 26 | Paid Promotion | `marketer.promote.index` | `promote.*` | all | – |
| 27 | Technical Support | `marketer.support.index` | `support.*` | all | – |
| – | Log out (POST form) | `marketer.logout` | – | all | – |

**Top bar** (`layout:307-324`):
- page title from `@yield('page-title')`
- "account under review" pill when `global_status = pending`
- `<x-notification-bell guard="marketer">`
- a locale toggle button (single AR⇄EN button, a different control from carrier/delivery)
- the user name

**Reachable only through in-page links, not from the sidebar:**
- `classified-inquiries.*` and `wanted-listings.*`, via `classified-listings/_tabs.blade.php` pill tabs
- `contract.show`, via `contract/index`
- `product-requests.create`, via `listings/create` and `listings/index`
- `campaigns.show`, via active campaigns
- `offers.claimed`, after a claim

**Orphan routes (no UI link found anywhere):**
- `marketer.inventory.index`, `inventory.low-stock` and `inventory.out-of-stock`. The views link to each other but nothing links into them.
- `marketer.promote.bookings.index` (the "My bookings" DataTable page). Only `bookings.show` is reached, after the wizard.
- `marketer.notifications.index` is reached only through the bell's "view all".

Do **not** treat these as unused (Rule 16). Give them a nav slot during the redesign.

**Route quirk:** `Route::redirect('/', '/dashboard')->name('home')` (`routes/marketer.php:56`) is overridden by the later `GET /` → `dashboard`, and no `/dashboard` URI exists. Document it; don't touch it.

### 1.3 Module inventory (routes → views)
| Module | Routes (prefix `marketer.`) | Views | Notes |
|---|---|---|---|
| Auth | `login`, `register`, `auth.forgot*`, `auth.reset*`, `logout` | `auth/*` (standalone HTML, register extends `layouts.portal`) | Register uses a different layout and visual language |
| Onboarding | `onboarding.index/job-type/profile/profile.save` | `onboarding/job-type`, `onboarding/profile` | Renders **inside the full sidebar layout**, but `MarketerAuth` redirects every nav click back to onboarding (UX trap) |
| Contract gate | `contract.show/accept/download`, `contracts.index`, `contracts.collaboration(-file)` | `contract/*` | P-16 acceptance gate |
| Exclusive contracts | `exclusive-contracts.index/show/download` | `exclusive-contracts/*` | Read-only |
| Dashboard | `dashboard`, `campaign-popups.index/click` | `dashboard.blade.php` and `shared.promotions.campaign-popup` | |
| Invitations | `invitations.index/accept/reject`, signed `invitations.whatsapp.*` (no login) | `invitations/index`, `invitations/whatsapp` (standalone) | |
| Campaigns | `campaigns.active/finished/peer-products/promoted-by-others/show/request` | `campaigns/*` | |
| Offers market (affiliate pool) | `offers.index/classifieds/claimed/show/claim/materials.download` | `offers/*` | Claim is throttled 20/min |
| Challenges | `challenges.index` | `challenges/index` | Tiered rewards (M2-02) |
| Samples | `samples.index/address/received` | `samples/index` | |
| Orders (read-only) | `orders.index/show` | `orders/*` | Two tables: own sales and campaign-attributed orders |
| Reports | `reports.index`, `ai-assist.insights` | `reports/index` | Chart.js from CDN, `x-ai.insights` |
| Listings (marketer as seller) | `listings.*` (16 routes incl. `adjust-stock`, `promo-consent.update`, `quantity-offers.update`, `resubmit`, `toggle-status`, `update-price`, `promo-badges.*`, `search-products`) | `listings/*` (show is 500 lines) | Mirrors the vendor listing feature set |
| Inventory | `inventory.index/low-stock/out-of-stock` | `inventory/*` | **Orphan** |
| Product requests | `product-requests.*` | thin wrappers around `shared.product-requests.*` | Shared with vendor |
| AI assist | `ai-assist.*` (JSON) | used by `x-ai.price-suggest` | |
| Coupon participation | `coupon-participation.index/store` | `coupon-participation/index` | |
| Flash sales | `flash-sales.index/accept/decline` | `flash-sales/index` | |
| Classifieds | `classified-listings.*`, `classified-inquiries.*`, `wanted-listings.*` | 3 folders plus `_tabs` | |
| Conversations | `conversations.*` | `conversations/index` (split list/thread) | Echo `marketer-chat.{id}` |
| Special requests (broker) | `special-requests.index/start/show` | `special-requests/*` | |
| Ad packages | `ad-packages.index/success/contract/subscribe` | `ad-packages/*` | |
| Paid promotion (ad slots) | `promote.*` and `promote.bookings.*` (15 routes) | `promote/*` | Alpine wizard plus DataTables |
| Finance | `finance.commissions/wallet/wallet.withdraw` | `finance/*` and `_fixed_lines` | |
| Profile | `profile`, `profile.update`, `profile.ad-price.update` | `profile.blade.php` | |
| Support | `support.*` | `support/*` | |
| Notifications | `notifications.*` | shared `NotificationController` | |

**"Deals", "jobs", "links/QR/codes" and "conversions":**
- There is no standalone module for any of these in the web panel.
- Referral link and code appear on the active-campaigns cards (`campaigns/active.blade.php:48-57`) and on `offers/claimed` (link, code, QR image, WhatsApp share).
- Conversions appear as counts on campaign cards and in reports and orders.
- Influencer "deals" (fixed amounts) render through `finance/_fixed_lines`.
- "Jobs" exist only as onboarding job keys (`MarketerJob` is admin-managed under `admin.marketer-jobs.*`).
- `resources/js/marketer/qr-generator.js` (`[data-qr-generate-form]`) and `resources/js/marketer/dashboard.js` (`#revenue-chart`, `window.__dashboardChart`) are **not loaded anywhere** (they are not in `vite.config.js` inputs and no `@vite` references them). They look like remnants of a planned QR-codes/links page. Keep them.

### 1.4 Workflows
**Primary:**
1. Invitation → accept → active campaign → copy link/code → conversions → commission → wallet → withdrawal.
2. Offers market → filter → claim → claimed page (link, code, QR, WhatsApp) → optional sample.
3. Own listing: create (search catalog or request a product) → admin approval → stock adjust and price → orders → wallet "sales" block.

**Secondary:**
- challenges
- peer products (influencer-to-influencer)
- flash-sale and coupon invites
- classifieds and wanted ads with inquiries
- chat
- paid promotion (4-step wizard: slot → calendar → quote → creative → submit → pay)
- ad packages subscription with a contract
- support tickets
- profile and ad price
- broker special requests

### 1.5 Dashboard contents (`marketer/dashboard.blade.php`)
- Campaign popup partial, then a pending-account banner.
- 4 KPI cards: pending invitations, active campaigns, total conversions, and total earnings with pending earnings beneath.
- A monthly earnings Chart.js bar chart. Chart.js loads from `cdn.jsdelivr.net` (`chart.js@4`, unpinned), even though `chart.js` is an npm dependency used in admin.
- A pending invitations list with inline accept/reject.

What is missing from the dashboard:
- wallet balance
- the top campaign
- referral link shortcuts
- challenge progress
- unread chats and inquiries
- the type-specific (influencer/broker) focus

The data is cached for 300s (`DashboardController`).

### 1.6 UI component inventory and inconsistencies
- **Cards:** `bg-white rounded-xl border border-gray-200 p-5/6` everywhere, copy-pasted. `finance/wallet` uses `rounded-2xl` and a gradient hero (`from-gray-800 to-gray-900`), and `border` without a colour on other cards.
- **KPI tiles:** hand-written in `dashboard`, `reports/index`, `orders/index` (5-column) and `inventory/index`, each with slightly different typography (`text-3xl font-black` vs `text-2xl font-black`).
- **Money:** mixed formatting.
  - `number_format($x)` with no decimals and no currency: dashboard, reports, campaign cards.
  - `\App\Support\Money::format()` plus a currency code: wallet, active campaigns.
- **Status badges:** ad-hoc `px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded`, with no `x-status-badge`.
- **Empty states:** emoji (🚀 ⏳) plus centered text, hand-rolled per page (e.g. `campaigns/active.blade.php:8-13`). The `x-empty-state` component is not used.
- **Flash messages:**
  - The layout renders `success|warning|error|status` (`layout:327-338`).
  - Some pages render `session('success')` again, which prints it twice (`offers/claimed.blade.php:13`).
  - Wallet shows `$error` itself.
- **Tables:** plain `<table class="w-full text-sm">` in `overflow-x-auto`. `promote/bookings/index` alone uses DataTables (`datatables.net-dt`, `resources/js/components/datatable.js`) with custom pagination buttons coloured **`bg-primary-500` (sky)** inside a yellow-themed panel (`promote-bookings.js:33`).
- **Modals:**
  - `listings/show` has a hand-built `#adjust-stock-modal` (vanilla JS).
  - `promote` uses Alpine.
  - There is no shared modal component.
- **Filters:**
  - `offers/index` has a GET form grid (q, category_id, sort, has_samples).
  - `orders/index` uses status pills.
  - `listings/index` uses status pills.
  - `inventory` uses filter pills.
  - These are three different filter patterns.
- **Copy-to-clipboard:** done three ways.
  - Inline `onclick="navigator.clipboard.writeText('…')"` with an unescaped Blade string (`campaigns/active.blade.php:53`).
  - Alpine `copied` state (`offers/claimed`).
  - None uses shared feedback.
- **Icons:** inline Heroicons-v1 SVG paths are pasted per nav item, and some icons are reused for different meanings (the lightning bolt for Active Campaigns, Flash Sales *and* Paid Promotion; the star for Challenges *and* Ad Packages; the same document icon for both contract items).
- **Localisation leaks:** 64 occurrences of `name_ar`/`title_ar` in marketer/carrier/delivery views. Examples:
  - `$product?->name_ar` as the primary display name in `dashboard.blade.php:69`, `campaigns/active.blade.php:23`, `reports/index.blade.php:61` and `samples/index.blade.php:47`
  - `country->name_ar` shown in English mode
  - a hard-coded `'ناوي'` fallback (`campaigns/active.blade.php:25`)
  - `localized()` is used correctly on newer pages (`offers/claimed`)
- **Responsive classes:** about 40 of 76 marketer views have **no** `sm:/md:/lg:` classes at all.

### 1.7 Design problems
- A 27-item flat sidebar with no grouping, so similar items sit far apart: Commissions/Wallet are separated from Orders/Reports, and Campaign Invitations from Flash Sales and Voucher invitations.
- Icon reuse makes items indistinguishable, and Conversations has no icon.
- The sidebar is always 240px wide and the whole layout is `h-screen overflow-hidden`. With **no mobile drawer**, a phone gets about 135px of content width. `app.css:251-273` contains `#marketer-sidebar` / `#marketer-content` RTL drawer rules that no element uses, which looks like an abandoned mobile drawer.
- Visual language differs from the other panels: yellow on gray-800, an "M" monogram logo, no Nawy brand mark.
- Auth pages use a different look again: the register page uses the portal layout, the login page is standalone.
- Mixed corner radii and border styles, and many emoji used as icons.

### 1.8 UX problems
- Onboarding shows the full sidebar, but every link bounces back to onboarding (`MarketerAuth.php:43-50`).
- Badge counts come from **three inline queries in the layout** (`layout:32-47`) plus a view composer, all on every page load.
- The badge for invitations uses `w-5` while the others use `min-w-5`, so the invitation count truncates above 9.
- Features are not type-aware. Affiliates see influencer-only items (Promoted by others, Influencer products), and influencers see broker-adjacent classified items. Only "Customer Requests" is gated.
- Inventory and My bookings are unreachable.
- The dashboard has no shortcut to "copy my link". The core affiliate action is buried in Active Campaigns cards.
- Finance is split three ways: Commissions, Wallet, and the influencer fixed lines (shown in both Wallet and Reports).
- The pending status is shown twice, as a top-bar pill and a dashboard banner. That is fine, but they are not consistent.

### 1.9 Duplicated functionality
**Within the panel:**
- Active / Finished / Promoted-by-others / Influencer-products are four list views of campaign invitations.
- Offers market and "Classifieds to promote" are the same controller (`OffersMarketController`) with two entries.
- Invitations, Flash Sales and Voucher Share Invitations are all "invitation inbox" patterns with accept/decline.
- Contracts and Exclusive Contracts are two contract lists.
- Commissions, Wallet and Reports repeat earnings KPIs. `_fixed_lines` is included in both reports and wallet.

**Against vendor (partner):**
- Product listings, inventory (low/out-of-stock), promo badges and quantity offers (`Partner\ListingPromotionController` reused)
- product requests (`shared.product-requests.*`)
- paid promotion / ad bookings (`partner/ad-bookings`)
- flash-sale invitations (`partner/flash-sales`)
- coupon participation (`partner/coupon-participation`)
- offers market (`partner/offers-market`)
- classifieds (`partner/classifieds`)
- support, contracts, wallet/finance
- campaign popup (`Partner\CampaignPopupController::marketerIndex`)

These are **SHARE** candidates: one component set with per-panel wrappers. Do not merge the routes.

**Against admin:** `admin/marketers`, `marketer_campaigns`, `marketer-challenges`, `marketer-jobs`, `marketer-listings` and `marketer-ad-packages` are the management side of the same data.

### 1.10 Dependencies on other panels
- Admin approves campaigns, listings, product requests, withdrawals, ad bookings and contracts. It also manages challenges, jobs, ad packages and marketer tiers.
- Vendors create campaigns and invite marketers.
- The storefront hosts the referral and QR landing (`web.php:262` `QrScanController::marketer`) and the customer side of chats and inquiries.
- Delivery and auto-complete jobs approve conversions (PROJECT_OVERVIEW §68).
- The Flutter marketer app uses `api_marketer.php`, the same data.

### 1.11 Technical observations for a re-skin
**How the nav is built:** hard-coded `<a>` blocks in the layout, with the active class computed inline. Extract it into a nav config array or Blade component that keeps **identical route names and `routeIs` patterns**. The badge variables `$pendingInvitations`, `$pendingFlashSaleInvites`, `$openSpecialRequests`, `$unreadInquiries` and `$unreadMessages` must stay available.

**Hooks that must not be renamed:**
- **Layout and chat:**
  - `#chat-unread-badge` (with `data-count`), `window.refreshChatBadge`, `window.playChatPop`, `window.activeChatConversationId`
  - Echo `marketer-chat.{marketer_id}` with `.message.sent` (`layout:346-411`)
  - `conversations/index`: `#chat-messages`, `#chat-form`, `X-Socket-ID` header
- **Translations:** `window.trans` / `window.t()`. This is the marketer subset `js.marketer` and `js.shared`, unlike the others, which load all of `js`.
- **Listings:** `listings/show`: `#adjust-stock-modal`, `#adjust-form`, `#adjust-inv-id`, `#adjust-warehouse-name`, `#adjust-current-qty`, `#adjust-error`, `#adjust-modal-close`, `#adjust-cancel-btn`, `#avail-{id}`, `#onhand-{id}`, `data-inv-id/data-warehouse/data-on-hand`
- **Paid promotion:**
  - `promote/show`: `x-data="promoteWizard()"` (global `window.promoteWizard`) with URL templates using the `__ID__` placeholder
  - `promote/bookings/show`: `#btn-pay`, `#btn-cancel`, `#creative-form`, `#stats-chart`
  - `promote/bookings/index`: `.ad-booking-tab`, `#{tableId}-info`, `#{tableId}-pagination`
- **Data hooks:** `[data-claimed]`, `[data-referral-link]`, `[data-claim-code]`, `[data-wallet-statement]`, `[data-wallet-sales]`
- **Test IDs:** `campaign-details-link`, `no-commission-warning`, `flash-warning`, `marketer-campaign-earnings`, `applicable-contracts`, `signed-contracts`, `onboarding-contract`

**Inline scripts and styles:** 13 views have `<script>`. Charts are inline in `dashboard` and `reports`. There are inline `onclick` handlers.

**Double Alpine boot:** `promote-bookings.js:1` does `import './app.js'` while the layout already loads `marketer/app.js`, so Alpine can start twice on that page. Verify this in the browser before any re-skin. Do not "fix" it silently.

**CDN:** Chart.js loads from jsdelivr in `dashboard`, `reports` and `carrier/reports/performance` (unpinned `@4`).

**RTL and fonts:** `<html dir>` comes from `session('locale','ar')`, while the carrier and delivery panels use `app()->getLocale()`. Logical properties (`border-e`, `ms-auto`, `text-start`, `end-4`) are mostly used correctly in this panel.

### 1.12 Presentation-only opportunities
- **Grouped sidebar** with every one of the 27 destinations kept, plus the orphans:
  - Overview: Statistics, Reports
  - Campaigns: Invitations, Active, Finished, Offers market, Classifieds to promote, Influencer products, Promoted by others, Challenges, Samples
  - Promotions & invites: Flash Sales, Voucher Share Invitations, Paid Promotion (+ My bookings), Ad Packages
  - My store: Product Listings, Inventory, Product Requests, Orders
  - Classifieds & chat: Classifieds (tabs: inquiries, wanted), Conversations, Customer Requests (broker)
  - Earnings: Commissions, Wallet
  - Account: Profile, My contracts, Exclusive Contracts, Support
- **Mobile off-canvas drawer.** Re-use the dormant `#marketer-sidebar` / `#marketer-content` CSS hooks or replace them.
- **Type-aware ordering and emphasis** (an influencer, affiliate or broker sees their primary group first), with no hiding. **[needs approval]** if any item would be hidden per type.
- **Dashboard:** add wallet balance and quick "copy link" cards from data already on other pages. **[needs approval]** if this needs new controller queries.
- **Shared component adoption:** `x-stat-card`, `x-status-badge`, `x-empty-state`, `x-card`, `x-flash-message`, `x-modal`, a single copy-button partial.
- **Consistent money display:** `Money::format` plus currency in the view only. This is a presentation change, and the stored values are untouched.
- **Locale fixes:** switch `name_ar` to `localized()` in views (display-only).
- **Onboarding:** a minimal layout with no sidebar while `needsOnboarding()` is true. This is a view-only conditional.
- **Chart.js:** move from the CDN to the npm import already used in admin.

---

## 2. SUPERVISOR panel: shipping-company supervisor (`carrier.`)

### 2.1 Target user and responsibilities
- **Users:** staff of a third-party shipping company (carrier) linked to the marketplace. The company "owner" supervisor typically holds `manage_agents`.
- **Responsibilities:**
  - manage the company's delivery agents (create, edit, suspend/activate, reset password, assign zone)
  - assign unassigned shipments and reassign assignments
  - monitor assignment status
  - read reports: orders, earnings, payouts, COD settlements, performance scorecard (rating, on-time %, claims, compensation), claims
  - manage other supervisors and their permissions

### 2.2 Navigation inventory (top nav, `layouts/carrier.blade.php:54-146`)
| # | Label (en) | Route name | Active pattern | Permission (view-level) | Controller gate | Badge |
|---|---|---|---|---|---|---|
| – | Notification bell | `carrier.notifications.*` | – | auth | – | live unread (`carrier-supervisor.{id}`) |
| 1 | Home | `carrier.dashboard` | `carrier.dashboard` | auth | – | – |
| 2 | Agents | `carrier.agents.index` | `carrier.agents.*` | **none in nav**; create/edit buttons need `manage_agents` | `AgentController` `authorizePermission()` on mutations | – |
| 3 | Unassigned | `carrier.assignments.unassigned` | exact | `view_orders` | `abort_unless view_orders` | **none**: no count of waiting shipments |
| 4 | Assignments | `carrier.assignments.index` | `.index` or `.show` | `view_orders` | `abort_unless view_orders` | – |
| 5 | Supervisors | `carrier.supervisors.index` | `carrier.supervisors.*` | `manage_agents` | `abort_unless manage_agents` ("owner only") | – |
| 6 | Reports | `carrier.reports.index` → redirect to `reports.orders` | `carrier.reports.*` | `view_reports` | `abort_unless view_reports` on all 10 report actions | – |
| – | Language dropdown (EN/AR, two POST forms) | `carrier.locale.switch` | – | – | – | – |
| – | Logout (red text button) | `carrier.logout` | – | – | – | – |

**Second-level nav:** the reports tab strip is copy-pasted at the top of each of the 6 report views (`reports/orders.blade.php:6-26`, `performance.blade.php:6-26`, …). The tabs are Orders, Earnings, Payouts, COD settlements, Performance and Claims. `claims.show` is a detail page.

**JSON or unlinked routes:**
- `carrier.zones.index` is JSON and unused by views. Agents/show gets `$zones` server-side.
- `carrier.reports.performance.trend` is JSON, fetched by the performance chart.
- `carrier.notifications.index` is reached through the bell.
- `carrier.agents.index?export=…` and `?search=…&status=…`: the backend supports search, status filter and CSV export (`AgentController.php:23-75`), but `agents/index.blade.php` has **no search, filter or export UI**.

### 2.3 Module inventory
| Module | Routes | Views | Key actions |
|---|---|---|---|
| Auth | `login`, `login.post`, `logout` | `auth/login` (standalone, indigo gradient, **no locale switch**) | |
| Dashboard | `dashboard` | `dashboard.blade.php` (81 lines) | |
| Agents | `agents.index/create/store/show/update/suspend/activate/assign-zone/reset-password` | `agents/index` (511), `agents/show` (469), `agents/create` | Edit modal (AJAX `PUT`), reset-password modal (AJAX), suspend (`confirm()`), activate, zone assign (AJAX `PATCH`) |
| Supervisors | `supervisors.index/create/store/edit/update/destroy` (resource without show) | `supervisors/*` | Permission checkboxes (4 perms) |
| Assignments | `assignments.unassigned`, `assignments.assign`, `assignments.index`, `assignments.show`, `assignments.reassign` | `assignments/*` | Assign modal, reassign modal (in both index and show) |
| Reports | `reports.orders(+export)`, `earnings(+export)`, `payouts`, `cod-settlements`, `performance(+trend)`, `claims`, `claims.show` | `reports/*` | Excel export on orders and earnings; period pills on performance |
| Notifications | `notifications.index/recent/unread-count/mark-all-read/mark-read` | shared | |

The project overview mentions **SLA**. There is no dedicated SLA screen. SLA-like metrics (on-time %, average rating, claims, compensation) appear only on `reports/performance` as the "scorecard". The admin side has `admin/carrier-scorecard` and `admin/carrier-claims`.

### 2.4 Workflows
**Primary:** Unassigned → "Assign agent" modal (agent list) → assignment created → monitor in Assignments (status filter) → detail → Reassign if needed.

**Secondary:**
- Agent onboarding: create → set zone on the agent detail page → suspend/activate → reset password.
- Supervisor management with permissions.
- Reports with exports.
- Claim review (read-only).

### 2.5 Dashboard contents
- Greeting and company name with the last-update time.
- 5 KPI tiles: total agents, active agents, pending, in progress, delivered today. The colours use dynamic classes `text-{{ color }}-600`.
- A recent assignments table. The order number column shows `substr($a->id,0,8)…`, a UUID fragment rather than the sub-order number.

What is missing:
- an unassigned-shipments count and call to action (CTA)
- an agents-online map or list
- failed deliveries today
- COD outstanding
- the SLA/on-time trend

### 2.6 UI component inventory and inconsistencies
- **Tables:** `bg-gray-50 text-xs uppercase` headers with **hard-coded `text-right`** in `dashboard`, `assignments/*`, `reports/*`, `agents/index` and `supervisors/index` (≈80 occurrences). Headers are therefore right-aligned in **English (LTR)** too, while cells use the default `start` alignment.
- **Status chips:**
  - The colour map is redefined per view (`dashboard.blade.php:57-66`) with interpolated classes `bg-{{ $c }}-100 text-{{ $c }}-700`.
  - Tailwind 4 cannot see interpolated class names. They render only because the same classes appear literally elsewhere in the codebase, so this is fragile.
  - Delivery uses a different status palette for the same `DeliveryAssignmentStatus` enum.
- **Modals:** four hand-built modals (`#edit-agent-modal`, `#reset-password-modal`, `#reassign-modal`, `#assign-modal`). They toggle with `classList`/`style.display`, have no focus trap or Esc handling, and the confirm uses the native `confirm()`.
- **Duplicated markup:** the edit-agent and reset-password modals (≈190 lines) are duplicated verbatim in `agents/index` and `agents/show`. The reassign modal is duplicated in `assignments/index` and `assignments/show` with **different JS** (index builds `/assignments/${id}/reassign` as a **hard-coded URL**, `assignments/index.blade.php:159`; show uses `route()`).
- **Flash messages:** full-width coloured bars under the nav, a different pattern from the marketer panel.
- **Branding:** a 🚚 emoji as the logo (nav and login).
- **Charts:** Chart.js from the CDN in `reports/performance` (`#trendChart`).

### 2.7 Design problems
- The top-nav layout differs from every other panel. That works with 6 items, but there is no room for growth or grouping, and the active state is just bold indigo text.
- The tab strip for reports is copy-pasted six times.
- The table header alignment is broken in LTR.
- Mixed density: wide `px-6` tables and small `text-xs` cells.
- The emoji logo, and no company branding beyond the text name.

### 2.8 UX problems
- **Unassigned shipments get no badge.** The most time-critical queue is invisible until clicked.
- Agents list:
  - has no search, status filter or export UI, even though the backend supports all three
  - shows the "Agents" nav to supervisors without `manage_agents`, which is fine (view-only), but their action columns silently disappear
- Assignments index has only a status select (auto-submit). There is no date, agent or zone filter.
- Assignment show masks the customer name (`$maskedName`), which is correct for privacy. Keep it.
- There is no live map of agents, even though the admin has `zones.live-map` and `assignments.live-map`.
- The login page has no language switch.

### 2.9 Duplicated functionality
- **Within the panel:** the reassign flow appears twice, the agent edit/reset modals appear twice, and the report tabs appear six times.
- **Against admin:**
  - `admin/delivery/*`: `DeliveryAgentController`, `DeliveryAssignmentController` (incl. live map), `DeliveryPayoutController`
  - `admin/carrier-claims`, `admin/carrier-scorecard`, `admin/shipping-companies`
- **Against delivery:** COD settlements, carrier view `reports/cod-settlements` vs agent view `delivery/cod-settlements`.
- **Against vendor:** `partner/shipping-companies`, `partner/claims`.

These are **SHARE** candidates with distinct per-role permissions (Brief §2.2 example). **KEEP SEPARATE** the routes and guards.

### 2.10 Dependencies
- Admin approves the shipping company (a pending or suspended company blocks login) and defines zones (`max_active_agents`) and payouts.
- Vendors link carriers. The `noCarriersLinked` warning appears on the unassigned page.
- Shipments come from vendor fulfilment.
- Agents act in the delivery panel and app.
- Customers rate deliveries (`storefront.orders.rate-delivery`), which feeds the scorecard.
- The Flutter `carrier_app` uses `api_carrier.php`.

### 2.11 Technical observations for a re-skin
- **Nav:** inline in the layout. Alpine `x-data="{ menu:false }"` drives the burger, and links are wrapped in `@if(hasPermission(...))`. Keep the permission conditions **exactly as they are**.
- **Global functions and IDs (inline `<script>` in views) that must not be renamed:**
  - **Agents:** `openEditModal`, `#edit-agent-*` (form, id, name, phone, vehicle-type, national-id, vehicle-plate, emergency-name/phone, password, password-confirm, errors, submit, cancel, close), `#btn-edit-agent`, `#btn-reset-password`, `#reset-password-*`, `#reset-agent-id`, `#reset-agent-name`, `data-id`/`data-national-id` attributes on rows, `#zone-assign-form`, `#zone-select`, `#zone-submit-btn`, `#zone-result`
  - **Assignments:** `openReassignModal`, `closeReassignModal`, `submitReassign`, `#reassign-modal`, `#reassign-agents`, `#reassign-current-agent`; `openAssignModal`, `closeAssignModal`, `submitAssign`, `#assign-modal`, `#assign-modal-label`
  - **Reports:** `#trendChart`
- **Shared JS:** `portal/app.js` is shared with the public portal. A carrier-only change must not break the portal. It defines `Alpine.store('locale')`, which points to `/language/{x}`, a different mechanism from `carrier.locale.switch`.
- **Realtime:** the bell subscribes to Echo private `carrier-supervisor.{id}`. There is no other websocket code and no map code.

### 2.12 Presentation-only opportunities
- Optionally move to a sidebar (or keep the top nav) with groups:
  - Operations: Home, Unassigned, Assignments
  - Team: Agents, Supervisors
  - Reports: 6 sub-items
- A badge for the unassigned count. **[needs approval]** This needs a count query in the layout or a composer, which is additive and read-only.
- Fix the LTR header alignment (`text-right` → `text-start`). This is pure CSS.
- Extract the duplicated modals and report tabs into Blade partials **with identical IDs and function names**.
- Expose the existing agent search, status filter and export query parameters in the UI. This is additive, and the backend already supports it.
- Unify status chip colours for `DeliveryAssignmentStatus` across carrier, delivery and admin with a single `x-status-badge` map, using static class names.
- Show the sub-order number instead of the UUID fragment on the dashboard, if the relation is already loaded. Otherwise **[needs approval]**.
- Add a language switch to the login page (the route exists).

---

## 3. DELIVERY agent panel (`delivery.`)

### 3.1 Target user and responsibilities
- **Users:** delivery agents (the courier on a phone), either belonging to a shipping company or platform agents.
- **Responsibilities:**
  - go online or offline (availability)
  - share GPS while active
  - accept an assignment → mark picked up → deliver with a **6-digit OTP**, an optional proof photo and COD collection with a discrepancy reason, or mark it failed with a reason
  - view earnings and payouts
  - view the wallet and withdraw
  - view COD settlements to remit
  - view their profile and zone, and change their password

The OTP is 6 digits: `digits:6` in `DeliverRequest` and `AssignmentController.php:178`, with 6 inputs in the view. `PROJECT_OVERVIEW.md:67` says "4-digit OTP", so the documentation is out of date.

### 3.2 Navigation inventory (bottom tab bar, `layouts/delivery.blade.php:365-431`)
The active state uses `str_starts_with($currentRouteName, $prefix)` and gives the item the `.nav-item.active` class (yellow).

| # | Label (en) | Route name | Active prefix | Guard | Badge |
|---|---|---|---|---|---|
| 1 | Home | `delivery.dashboard` | `delivery.dashboard` | `auth:delivery` | – |
| 2 | My Deliveries | `delivery.assignments.index` | `delivery.assignments` | " | **none**: no pending count |
| 3 | Map | `delivery.dashboard#map` | `delivery.map` (**never matches**; no such route) | " | – |
| 4 | Earnings | `delivery.earnings.index` | `delivery.earnings` | " | – |
| 5 | My COD Payments | `delivery.cod-settlements.index` | `delivery.cod-settlements` | " | – |
| 6 | Wallet | `delivery.wallet.index` | `delivery.wallet` | " | – |
| 7 | Profile | `delivery.profile.index` | `delivery.profile` | " | – |

**Header:**
- the "Nawy delivery" wordmark, or a `@section('header-left')` back link on the detail page
- `<x-notification-bell guard="delivery">`
- an EN/AR dropdown
- `@yield('header-right')`, where the dashboard injects a Logout button. Logout is also at the bottom of Profile.

**Global banner:** a COD pending remittance alert. It runs an inline query of `DeliveryAgentCodSettlement` in the layout on every page and links to `cod-settlements.index`.

**Non-UI routes:**
- `location.update` (PUT, GPS)
- `availability.update` (PUT)
- `earnings.summary` (JSON)
- `me.zone` (JSON)
- `assignments.accept/picked-up/deliver/fail` (POST, AJAX)
- `profile.password`
- `wallet.withdraw`
- `notifications.recent/unread-count/mark-*`

There is **no `delivery.notifications.index`**, so the bell's "View all" falls back to the literal `/notifications`, which **404s** on the delivery domain (`notification-bell.blade.php:44-46,118`).

### 3.3 Module inventory
| Module | Routes | View | Notes |
|---|---|---|---|
| Auth | `login`, `login.submit`, `logout` | `auth/login` (standalone, inline `<style>`, **no locale switch**) | |
| Dashboard | `dashboard`, `availability.update`, `location.update` | `dashboard.blade.php` | Availability toggle; today stats (total, completed, earnings today); zone card (fees, covered cities); pending actions list; quick links; starts `DeliveryLocation` |
| Assignments | `assignments.index/show/accept/picked-up/deliver/fail` | `assignments/index`, `assignments/show` (511), `_card` | Index shows **today only**, in 3 buckets (needs action, delivered, failed). There is no history or search. |
| Earnings | `earnings.index`, `earnings.summary` | `earnings/index` | Earning history and payout history. The controller supports `?export=` but there is no UI. |
| Wallet | `wallet.index`, `wallet.withdraw` | `wallet/index` | |
| COD settlements | `cod-settlements.index` | `cod-settlements/index` | Expandable settlement rows; inline `<style>` with `.chip-cod-*` |
| Profile | `profile.index`, `profile.password`, `me.zone` | `profile/index` | |

### 3.4 Workflows
**Primary: the assignment state machine on `assignments/show`, driven by `x-data="assignmentActions()"`:**
- `assigned`: **Accept** (`btn-yellow`), AJAX POST `accept`, sends geolocation.
- `accepted`: **Mark picked up** (`btn-blue`), POST `picked-up`.
- `picked_up`:
  - If COD: a card showing the expected amount, a collected-amount input (`#cod-amount-input`) and a discrepancy reason, required when the difference is over 5 **and** over 5%.
  - Then the **OTP** 6 boxes (`.otp-digit`, `#otp-inputs`, hidden `#otp-combined`).
  - Then an optional proof photo (`capture="environment"`).
  - Then **Confirm delivery** (`#deliver-form` button, disabled until the OTP is 6 digits and the COD amount is filled), sent as multipart POST `deliver`.
- Any active state: **Report a problem** opens the bottom sheet with a reason select (`customer_not_home`, `wrong_address`, `customer_refused`, `damaged_package`, `other`) plus notes, then POST `fail`.

On success there is a toast, then a redirect to `assignments.index` after 1.2s. The customer phone `tel:` link shows only while the assignment is active.

**Secondary:** availability toggle, earnings, wallet withdrawal, COD remittance awareness, password change.

### 3.5 Dashboard contents
- Online/offline toggle (its own Alpine `x-data`; it does not use `window.toggleAvailability`).
- 3 stat tiles. Earnings use `number_format(...,2)` with no currency.
- Zone card. City names use `name_ar`/`name_en` switching.
- The pending assignments list with a status-coloured CTA pseudo-button.
- An empty state (📦).
- 2 quick-action tiles that duplicate the bottom nav.

### 3.6 UI component inventory and inconsistencies
- **A private mini design system in the layout's `<style>`:**
  - `.d-card`, `.btn-action`, `.btn-yellow|green|red|blue|outline`
  - `.chip` and `.chip-{assigned|accepted|picked_up|delivered|failed}`
  - `.toggle-track/.toggle-thumb`
  - `#app-shell`, `#app-header`, `#page-content`, `#bottom-nav`, `.nav-item`
  - CSS variables `--safe-bottom`, `--nav-height`
  - **Hex colours with no tokens.**
- **Class collision:** `.nav-item` is also defined globally in `resources/css/components.css:165` (an `@apply` with `rounded-lg`, `gap-3`, `px-3 py-2`, `text-gray-300`, `hover:bg-gray-800`). Both rules apply to the bottom tabs, so the global padding and hover styles leak into the bottom nav.
- **Status chips:** two systems.
  - The layout `.chip-*` covers the assignment statuses. There is no `.chip-cancelled`, so a cancelled status gets no colour.
  - `cod-settlements` defines its own `.chip-cod-*` inline.
  - The dashboard `$statusChipMap` for agent status is defined but unused.
- **Status labels:** `_card` and `show` use `$status->label()`, while the dashboard uses `__('delivery.assignments.status_'.value)`. These are two label sources.
- **Bell:** the shared `x-notification-bell` button uses `text-gray-600 hover:bg-gray-100`, which is light-theme styling on the dark header, so it has low contrast and a white hover flash.
- **Modal:** the fail sheet is centred with an inline `style="max-width:480px; left:50%; transform:translateX(-50%)"`.
- **Toasts:** a local `toast()` in `assignmentActions`. There is no shared toast, although Toastify exists in the marketer panel.
- **Physical (non-logical) spacing classes:** `ml-1` (header), `-ml-1` (back link), `ml-2` (`_card` chip), `ml-4 border-l pl-7` (the pickup→drop connector line). The toggle thumb uses `left:3px` and `translateX(26px)`. The back-arrow chevron points left in RTL as well.

### 3.7 Design problems
- **Seven bottom tabs in 480px.** Each tab is about 68px wide with 10px labels, and "My COD Payments" wraps or truncates in Arabic. Platform guidance is 3–5 tabs.
- **The "Map" tab is effectively dead.** It links to `dashboard#map`, but there is no `id="map"` on the dashboard, and it can never show as active.
- **The route map placeholder never resolves.** `assignments/show.blade.php:43-48` renders `#route-map` / `#map-placeholder` reading "Loading map…" with no map script anywhere, no Leaflet and no Google Maps. Agents see a permanent loading state.
- **Font:** Figtree is the only font loaded, so Arabic renders in a fallback system font, unlike Cairo in the other panels.
- **Dark-only theme.** No light mode for outdoor sunlight readability, and `theme-color #111827` is fixed.
- **Emoji icons and status text:** 📦 📭 📍 🟢 ⚫ ✓.

### 3.8 UX problems (phone-first)
- **OTP in RTL.** The `#otp-inputs` flex row inherits `dir="rtl"`, so box 1 sits on the right and focus advances right-to-left, while digits are read left-to-right. The container needs `dir="ltr"`, a presentation-only change.
- **OTP wiring runs twice.** Handlers are bound both in `delivery/app.js` (`.otp-digit` input/keydown/paste, dispatching `otp-ready` on `#deliver-form`) and in the inline script at `show.blade.php:482-510`, so every keystroke fires twice. It works today, but any refactor must keep exactly one working path. **[needs approval]** before removing either.
- **No history.** The assignments list shows today only. Past deliveries are visible only indirectly through earnings and COD.
- No pending count on the "My Deliveries" tab.
- Logout sits in two places, and one of them is the dashboard header, which is easy to tap by mistake.
- `user-scalable=no, maximum-scale=1` disables pinch-zoom, an accessibility issue for small text (10–11px labels).
- Translations inside single-quoted JS (`x-text="... '{{ __() }}'"`, e.g. `dashboard.blade.php:49`, `show.blade.php:107, 139`) break if a translation contains an apostrophe.
- The proof photo is labelled "optional". That is fine, but there is no retake or remove affordance after a preview.
- The COD amount is displayed with `number_format($expectedCodCents, 2)`. The variable name suggests cents while the value is shown as a major unit. This is a display-only concern; **do not change the calculation**, and flag it to the backend lead.
- The COD remittance banner forces `dir` and `text-right/left` itself, duplicating the document direction.

### 3.9 Duplicated functionality
- **Within the panel:**
  - Dashboard pending list vs the Assignments "needs action" bucket
  - Dashboard quick actions vs the bottom nav
  - Earnings (payout history) vs Wallet (withdrawal requests and transactions), two money pages
  - Two logout buttons
- **Against carrier and admin:** COD settlements (`carrier/reports/cod-settlements`, admin delivery payouts), the assignment status lifecycle, and the earnings/payout ledger.
- **Against the Flutter `delivery_app`:** the same workflow through `api_delivery.php`. Per Brief Phase 4, the app is the primary phone channel and this web panel mirrors it.

### 3.10 Dependencies
- The carrier supervisor or admin creates the agent and assigns zones and shipments.
- Vendor fulfilment produces shipments.
- The customer provides the OTP and rates the delivery.
- COD settlements and payouts are generated by admin and finance jobs.
- Delivery completion feeds sub-order completion, which in turn drives the vendor payout and marketer conversion approval.

### 3.11 Technical observations for a re-skin
**Must keep these IDs, classes and globals:**
- Layout and shell:
  - `#app-shell` with `x-data="deliveryApp()"` and `@availability-changed.window` (event fired by `window.toggleAvailability`)
  - `#app-header`, `#page-content`, `#bottom-nav`
  - `--nav-height` (bottom padding of the content)
- Delivery JS:
  - `window.DeliveryLocation.start(url)` / `.stop()`, started inline on the dashboard when `OnShift || is_available`
  - `window.toggleAvailability`
  - `window.csrfToken`
- Assignment detail:
  - `.otp-digit`, `#otp-inputs`, `#otp-combined`, `#deliver-form`, `#cod-amount-input`, `#route-map`, `#map-placeholder`
  - the Alpine component `assignmentActions()` with methods `accept`, `pickUp`, `deliver`, `fail`, `toast`, `getLocation`, `handleProofPhoto` and state `otp`, `isCod`, `codAmountCollected`, `showFail`, `failReason`, `failNotes`, `proofPreview`, `loading`, `toastMsg`
- COD settlements: `.settlement-row`, `.delivery-rows(.open)`, `.chip-cod-*`
- Status chips: `.chip-{status}`, built dynamically as `'chip-' . $status->value`. Any new palette must keep the class names or map them 1:1.

**Realtime and GPS:**
- The bell subscribes to Echo private `delivery-agent.{id}`.
- GPS uses `navigator.geolocation.watchPosition` (`enableHighAccuracy`, `maximumAge 15000`) and PUTs `location.update`. Accept, pick-up and deliver send one-shot `getCurrentPosition`.
- There is no map library.

**Inline CSS:** about 200 lines in the layout, plus `<style>` in `auth/login` and `cod-settlements`. Moving them into a `resources/css/delivery.css` partial with tokens is safe if the selectors are kept.

**Viewport meta:** `viewport-fit=cover` with safe-area insets is good practice, so keep it.

### 3.12 Presentation-only opportunities
- **Bottom nav:**
  - Reduce it to 4–5 primary tabs: Home, Deliveries, Earnings (with Wallet and COD as segmented sub-tabs or a "Money" hub), Profile.
  - Keep **every route reachable** and keep Map as an entry, at least as today's dashboard link.
  - **[needs approval]** for removing Map as a tab, since it currently does nothing.
- **Map placeholder:** replace the permanent "Loading map…" with an honest static address card plus "Open in Maps" deep links (`geo:` / Google Maps URL built from the snapshot address). This is presentation-only, but **[needs approval]** because it changes what is shown.
- **OTP:** `dir="ltr"` on the OTP group. Also logical properties (`ms-`, `ps-`, `border-s`), an RTL-aware toggle thumb, and a flipped back chevron in RTL.
- **Fonts:** load Cairo (or the chosen Arabic face) alongside Figtree.
- **Tokens:** turn the inline hex palette into tokens, and resolve the `.nav-item` collision by scoping, e.g. `#bottom-nav .nav-item`, without renaming the class.
- **Bell:** a dark variant via a prop or slot on `x-notification-bell`, with a default that keeps other panels unchanged.
- **Small polish:** a pending count badge on Deliveries (the count is already computed on the dashboard; elsewhere **[needs approval]**), larger tap targets and labels (11–12px), and allowing pinch-zoom **[needs approval]**.
- **Escaping:** move translations into `@js()` inside `x-text` to make apostrophes safe. This is a rendering fix with no behaviour change.
- **Export:** expose the existing earnings `?export=` as a button (additive).

---

## 4. Shared technical notes (all three panels)

1. **Translations bridge.** Every layout defines `window.trans` and `window.t()` inline. The marketer panel loads only `js.marketer` and `js.shared`; the carrier and delivery panels load all of `js`. JS files call `t('marketer.…')`, so keep the key paths.
2. **Echo and notifications.**
   - `resources/js/shared/echo-setup.js` defines `window.Echo` and `window.notificationBell(channel)`.
   - Channels are in `routes/channels.php`: `marketer.{marketerAdminId}`, `marketer-chat.{marketerId}`, `carrier-supervisor.{id}`, `delivery-agent.{id}`.
   - Each panel file registers `Broadcast::routes` with its own guard.
3. **Locale.** Three copy-pasted closure routes, `marketer.locale.switch`, `carrier.locale.switch` and `delivery.locale.switch`, set `locale`, `locale_override` and `dir` in the session.
   - Marketer UI: a single toggle button.
   - Carrier and delivery UI: a dropdown with two forms.
   - Carrier login and delivery login have no switch.
4. **Tailwind 4.** `app.css` scans `../**/*.blade.php`. Interpolated classes (`bg-{{ $c }}-100`, `text-{{ $stat['color'] }}-600`) are not detectable. A re-skin should use static class maps.
5. **Dead or dormant assets:**
   - `resources/js/marketer/dashboard.js` and `qr-generator.js` are not built.
   - The `#marketer-sidebar` and `#marketer-content` CSS has no element using it.
   - `.delivery-rows` and `.settlement-row` exist only in the COD view.
   - Document them; do not delete them (Rule 1).
6. **Accessibility.**
   - Icon-only buttons lack `aria-label`; the carrier burger is an exception.
   - Modals have no focus management.
   - Colour-only status cues.
   - `user-scalable=no` on delivery.
7. **No shared design system adoption.**
   - The component library in `resources/views/components` (stat-card, status-badge, empty-state, modal, confirm-modal, table/*, filter/*, flash-message, lang-toggle) is unused by all three panels.
   - This is the single biggest lever for a consistent re-skin with zero logic change.

## 5. Preservation checklist seeds (for the Phase 3 mapping tables)
- **Marketer:**
  - All 27 sidebar destinations and their 5 badges.
  - The 6 in-page-only destinations and the 4 orphans: inventory ×3, promote.bookings.index.
  - Signed WhatsApp invitation pages: standalone, no login, plus the 403 "expired link" view rendered from `bootstrap/app.php:176`.
  - The onboarding and contract gates in `MarketerAuth` and `ContractController`.
- **Carrier:**
  - The 6 top-nav items with exact permission conditions, and the 6 report tabs plus claim detail.
  - The 2 Excel exports, the agents CSV export (backend only), all 4 modals with their JS function names, and the customer-name masking on assignment detail.
- **Delivery:**
  - The 7 bottom-nav destinations.
  - All 4 AJAX state transitions with their payloads: `otp_code`, `cod_amount_collected`, discrepancy reason, proof photo, `failure_reason`, notes, lat/lng.
  - Availability and GPS endpoints, the COD banner, and the withdrawal form.
  - The 6-digit OTP length.

---

## Summary: top 10 findings
1. **Marketer sidebar:** 27 flat links with no grouping, reused icons and no mobile drawer. The fixed 240px sidebar leaves about 135px for content on phones, and the drawer CSS in `app.css` is orphaned.
2. **Marketer orphans:** Inventory (3 routes) and My Promote Bookings have no UI entry point, and `qr-generator.js` and `dashboard.js` are never built. Keep all of them and give them a home in the new IA.
3. **No shared design system in any of the three panels.** Every card, table, badge, modal, empty state and flash message is hand-rolled, which makes them the highest-leverage, zero-logic re-skin target.
4. **Delivery map is broken:**
   - The "Map" tab points to a non-existent `#map` anchor and can never be active.
   - The assignment "Loading map…" placeholder never loads; no map library exists.
5. **Delivery OTP and RTL:**
   - The 6-box row runs right-to-left in Arabic.
   - OTP handlers are bound twice (`delivery/app.js` and the inline script).
   - The docs say 4 digits; the code requires 6.
6. **Delivery bottom bar:** 7 tabs in 480px with 10px labels. `.nav-item` collides with the global `components.css` rule, Figtree has no Arabic glyphs, and the bell is light-styled on a dark header.
7. **Carrier tables:** hard-coded `text-right` headers, misaligned in English. Status colours are interpolated Tailwind classes, which are fragile under Tailwind 4 scanning.
8. **Carrier duplication:** the agent edit/reset modals and the reassign modal are copy-pasted across index and show, with one hard-coded URL. The report tabs are pasted six times. The backend's agent search, filter and export have no UI.
9. **Cross-panel overlap is a SHARE pattern, not a merge:**
   - The marketer seller features (listings, inventory, promote, flash, coupons, offers, classifieds, support) mirror the vendor panel.
   - Carrier, delivery and admin share the assignment, COD and payout data.
10. **Localisation and consistency gaps:**
    - 64 `name_ar`/`title_ar` displays bypass `localized()`, and money is shown with three different formatters.
    - The delivery bell's "view all" 404s, and the carrier and delivery logins lack a language switch.
    - Badge counts run as inline queries in the layouts on every page.
