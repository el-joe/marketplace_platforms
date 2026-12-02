# D — Mobile Apps UX Audit (Flutter)

Date: 2026-12-02 · Auditor: mobile UX (read-only discovery) · Scope: `customer_app/`, `partner_app/`, `delivery_app/`, `carrier_app/`, `travel_app/`
Governing rules: Owner Brief Phase 4 (apps stay intentionally minimal, mostly read-only, never dashboard replicas) and Section 4 (Strict Preservation Mode: no screen, route, action, field or permission removed; no business-logic or API change).

Method: read `lib/` (router, screens, widgets, theme, i18n, API repositories) and `pubspec.yaml` of each app. No build was run, so visual findings come from code, not from screenshots. Line references are to the files as they are on 2026-12-02.

---

## 0. Executive view

| App | Intended user | Size (`lib/*.dart`) | Theme | Brand match (teal #06807F + Cairo) | i18n / RTL | Writes from the app | Maturity |
|---|---|---|---|---|---|---|---|
| `customer_app` | Shopper (UAE test market, noon-style UX) | 138 files | Light, full token system (`nawy_colors/text/tokens.dart`) | **Yes**: teal500 `#06807F`, yellow500 `#F8B200`, Cairo 400–800 bundled | EN + AR, 944 keys each (parity 100%), RTL via `Directionality` | Many (commerce flows) | Production-grade, Figma-backed |
| `partner_app` | Vendor owner/admin (monitoring) | 78 | Dark navy `#1A1F2E` + amber `#FBBF24` | **No**: amber primary, `fontFamily: 'Roboto'` (not bundled) | English only, hardcoded strings (~99 `Text('…')`) | None beyond login/logout/push/notification read | Complete read-only monitor |
| `delivery_app` | Delivery agent (field) | 65 | Light `#F7F8FA` + IBM blue `#0F62FE` | **No**: blue primary, system font | English only (~48 literals) | Shift, availability, GPS, accept/pick-up/OTP/deliver/fail, withdraw, tickets, profile, docs | Complete, task-oriented |
| `carrier_app` | Shipping-company supervisor | 60 | Dark slate `#1E2433` + indigo `#6366F1` | **No**: indigo primary, system font | English only (~95 literals) | Agents CRUD/suspend/zone/reset-pw, supervisors CRUD/delete, assign/reassign | Complete, permission-gated |
| `travel_app` | Travel agency | 18 | Dark `#0F1724` + sky `#0EA5E9` / teal accent `#14B8A6` | **No** (accent is a different teal) | English only | Login/logout only | **Skeleton**: 1 real screen, 12 placeholders |

Headline: the customer app already *is* the shared design system in practice (tokens, components, Cairo, RTL, empty/error/skeleton states). The four operator apps share a common scaffold (same folder layout, `ApiClient`, `StatusChip`, `PrimaryButton`, `*Card`, `EmptyView/ErrorView/LoadingView`, `BottomNavScaffold`) but each was themed independently, so there are four different brand colours, no Arabic, no Cairo, and duplicated widgets. All improvement opportunities below are presentation-only.

---

## 1. customer_app

**Intended user:** retail shopper. Noon app structure, Nawy branding (logo, teal `#06807F`, yellow `#F8B200`), UAE (`uae`, AED) test market, API `api/customer/v1/{site_code}`. Plan and phase history: `customer_app/docs/PLAN.md`, Figma: `customer_app/docs/DESIGN.md` (file `gFUb7BmuOFNiHNwzoMJRQj`).

### 1.1 Navigation
- `StatefulShellRoute.indexedStack` with 5 branches; custom `NawyTabBar` (`core/widgets/nawy_tab_bar.dart`): **Home · Categories · Deals (raised 52px yellow centre button) · Account · Cart** (cart badge count). Tapping the active tab pops to root.
- Full-screen routes on the root navigator for auth, search, PDP, listing, checkout, verticals.
- Route constants centralised in `core/router/routes.dart` (deep-link ready); `core/router/app_links.dart` maps web links to in-app routes. Redirect rules: splash → welcome (country pick) → target.
- Account hub (`features/account/ui/account_screen.dart`) is the "drawer equivalent": header + loyalty strip, 4 quick tiles (Orders, Returns, Wishlist, Credits), then grouped lists My account / Activity / Settings.

### 1.2 Screen inventory (R = read-only, W = has write actions)

| Route | Screen (file) | Purpose | R/W |
|---|---|---|---|
| `/splash` | `SplashScreen` (splash/ui/splash_screen.dart) | Boot, session restore | R |
| `/welcome` | `FirstRunScreen` (onboarding/ui/first_run_screen.dart) | Country + language first run | W (prefs) |
| `/home` | `HomeScreen` (home/ui/home_screen.dart, blocks.dart, page_builder.dart) | Page-builder home renderer | R (+ad tracking) |
| `/categories` | `CategoriesScreen` | Category tree | R |
| `/deals` | `DealsScreen` | Flash/deals | R (+add to cart) |
| `/cart` | `CartTabScreen` (+cart_sheets, deliver_to) | Cart, coupon, wallet, warranty add-on | W |
| `/auth/login`, `/auth/signup` | `AuthScreen` | Email/phone auth | W |
| `/auth/verify`, `/auth/forgot`, `/auth/reset` | `OtpVerifyScreen`, `ForgotPasswordScreen`, `ResetPasswordScreen` | OTP, password reset | W |
| `/search` | `SearchScreen` | Search + suggestions | R |
| `/products?category&q&brand&sort&title`, `/brands/:id`, `/browse/:type/:id` | `ListingScreen` (+listing_sheets) | PLP with filter/sort sheets; browse dispatches to product/classified/travel | R |
| `/p/:urlParam` | `ProductScreen` (+pdp_sheets, product_actions) | PDP, variants, abaya size/measurements, add to cart/wishlist | W |
| `/p/:urlParam/reviews` | `ReviewsScreen` | Reviews list | R |
| `/vendors/:id` | **`PlaceholderPage` ("Seller", P5)** | Seller store page — **not built**, but linked from PDP (`product_screen.dart:820`) and `app_links.dart:119` | — |
| `/checkout` | `CheckoutAddressScreen` | Address step | W |
| `/checkout/shipping` · `/payment` · `/review` · `/pay` | `CheckoutShippingScreen`, `CheckoutPaymentScreen`, `CheckoutReviewScreen`, `PaymentScreen` (webview hand-off) | Checkout steps | W |
| `/checkout/address/new`, `/:id/edit` | `AddressFormScreen` | Address form | W |
| `/order-success/:n` | `OrderSuccessScreen` | Confirmation | R |
| `/account` | `AccountScreen` | Hub | R |
| `/account/orders`, `/:n` | `OrdersScreen`, `OrderDetailScreen` | Orders | R |
| `/account/orders/:n/tracking` · `/invoice` | `OrderTrackingScreen`, `InvoiceScreen` (+invoice_pdf) | Timeline, PDF invoice | R |
| `/account/orders/:n/cancel` · `/return` · `/review` · `/dispute` | `CancelOrderScreen`, `ReturnRequestScreen`, `WriteReviewScreen`, `OpenDisputeScreen` | Post-order actions | W |
| `/account/returns`, `/:n` | `ReturnsScreen`, `ReturnDetailScreen` | Returns | R |
| `/account/disputes`, `/:n` | `DisputesScreen`, `DisputeScreen` | Disputes + messages | W |
| `/account/wishlist` | `WishlistScreen` | Wishlist + groups | W |
| `/account/profile` | `ProfileScreen` | Profile edit, delete account | W |
| `/account/addresses`, `/new`, `/:id/edit` | `AddressesScreen`, `AddressFormScreen` | Address book, set default | W |
| `/account/payments` | `PaymentsScreen` | Payment methods | R |
| `/account/wallet` | `WalletScreen` | Balance, transactions | R (+withdrawal API exists) |
| `/account/gift-cards` | `GiftCardsScreen` | Balance check, redeem | W |
| `/account/warranties`, `/:id`, `/claims/:n`, `/claim/new` | `WarrantiesScreen`, `WarrantyDetailScreen`, `ClaimDetailScreen`, `NewClaimScreen` | Warranty + claims | W |
| `/account/tickets`, `/new`, `/:n` | `TicketsScreen`, `NewTicketScreen`, `TicketScreen` | Support | W |
| `/account/chats`, `/:id` | `ChatsScreen`, `ChatThreadScreen` | Seller chat | W |
| `/account/contracts`, `/:id` | `ContractsScreen`, `ContractDetailScreen` | Contracts | R |
| `/account/bookings`, `/:id` | `BookingsScreen`, `BookingDetailScreen` | Travel bookings, cancel | W |
| `/account/my-ads`, `/new`, `/:n`, `/:n/edit`; `/account/inquiries` | `MyAdsScreen` (tab 0/1), `MyAdDetailScreen`, `AdFormScreen` | Customer classified ads + inquiries | W |
| `/account/qr-code` | `QrCodeScreen` | Customer QR + regenerate | W |
| `/account/notifications`, `/settings` | `NotificationsScreen`, `NotificationPrefsScreen` | Inbox, prefs | W |
| `/account/security` | `SecurityScreen` | Verify email/phone, sessions | W |
| `/account/language`, `/account/country` | `LanguageScreen`, `FirstRunScreen(changeMode)` | Locale/site | W (prefs + `syncLocale`) |
| `/help`, `/help/:cat/:article`, `/pages/:slug` | `HelpCenterScreen`, `HelpArticleScreen`, `StaticPageScreen` | Content | R |
| `/classifieds`, `/section/:id`, `/map`, `/ad/:n`, `/ad/:n/inquiry`, `/ad/:n/contract` | `ClassifiedsScreen`, `ClassifiedListScreen`, `ClassifiedsMapScreen`, `ClassifiedDetailScreen`, `ClassifiedContractScreen` | Classifieds vertical | R + W (inquiry, contract) |
| `/travel`, `/:slug`, `/:slug/book` | `TravelScreen`, `TravelPackageScreen`, `TravelBookScreen` | Travel vertical, booking + passport upload | W |
| `/marketers`, `/:slug` | `MarketersScreen`, `MarketerProfileScreen` | Influencer stores | R |
| `/live`, `/:id` | `LiveScreen`, `LivePlayerScreen` | Live shopping | R |
| `/gift-cards`, `/:batchId`, `/purchases` | `GiftCardStoreScreen`, `GiftCardBatchScreen`, `GiftCardPurchasesScreen` | Buy gift cards, resend | W |
| `/debug/widgets` | `WidgetGalleryScreen` (404 in release) | Component gallery | R |
| error | `PlaceholderPage('Not found')` | 404 | R |

### 1.3 Theme tokens actually used
- Colours (`core/theme/nawy_colors.dart`): teal50–900 with **teal500 = #06807F** (brand exact), yellow500 `#F8B200`, `logoYellow #FAB82F`, neutral0–900, semantic blue/green/red/orange 50+500/600. Exposed as a `NawyColors` ThemeExtension with semantic roles (`textBrand`, `bgHeaderDeep`, `textOnAccent`, …). Only **one** palette (`NawyColors.light`); no dark theme.
- Typography (`nawy_text.dart`): family **Cairo** (bundled 400/500/600/700/800), ramp display 28/800 → micro 10/700, price styles with tabular figures, `dealTitle`.
- Spacing 0–64 (4-pt with 2/6 extras), gutter 16, gridGap 8, sectionGap 24. Radius xs4 sm6 md8 lg12 xl16 xxl24 full999. Sizes: touch 44, button 32/44/52, input 48, appBar 56, tabBar 64. Elevation e1–e4.
- Icons: `lucide_icons_flutter` + some Material.
- Hardcoded colour leakage in `features/`: low (13× `Colors.white`, 6× `black54`, a few others — overlays on imagery).

### 1.4 Localisation / RTL
- `flutter gen-l10n` from `lib/core/i18n/arb/app_{en,ar}.arb`; **944 keys each, no missing Arabic key**. `localeProvider` + `Directionality` in `app.dart`; `X-Locale` sent to the API; locale synced to the profile.
- RTL hygiene good: 19 `EdgeInsetsDirectional`, 0 `EdgeInsets.only(left/right)`, 1 hard `Alignment.centerLeft/Right|Positioned(left/right)` occurrence to review.
- Only 2 hardcoded English `Text('…')` literals (gallery sample text and "Nawy").

### 1.5 Loading / empty / error
- Shared `feedback_widgets.dart`: `EmptyState` (with illustrations from `assets/images/illustrations`), `ErrorState` (retry), `Shimmer`/`Skeleton`/`SkeletonBox`, `NawyToast`. Used in 20 / 25 / 15 feature files; `RefreshIndicator` in 19. This is the reference pattern for every other app.

### 1.6 UX problems
1. `/vendors/:id` is a **placeholder** reached from a real PDP tap ("sold by" row) and from deep links — a dead end in a shopping flow.
2. `/browse/:type/:id` falls back to a placeholder for unknown types.
3. Loyalty strip on the Account header taps through to `ProfileScreen` (`account_screen.dart:246`), not to a loyalty view — see 1.8.
4. Account hub is long (≈25 rows across 3 groups). It is grouped, but Activity mixes support (tickets, chats) with verticals (contracts, bookings, my ads, QR). Regroup visually only, keep every row.
5. No dark theme (fine for v1; note only).
6. `/account/inquiries` reuses `MyAdsScreen(initialTab: 1)`; there are two entry points to the same screen (intentional, keep both).
7. Known backend gaps (`docs/handoff/P6–P8.md`, G27–G55) leak into UX: whole-order cancel only (G33), "code required/verified" instead of delivery OTP (G32), product-page delivery options instead of shipping-method API (G30). Document; do not change.
8. Pending business decision (PLAN §13): remove typed-signature step in travel booking — scheduled for P10, not a redesign item.

### 1.7 Improvement opportunities (presentation only)
- Make the `/vendors/:id` placeholder a proper "coming soon" state using `EmptyState` + illustration, or (needs approval, it is a new screen) build the seller page from existing `/vendors` read endpoints.
- Promote `core/theme/*` + `core/widgets/*` into a shared package (see §6) so the operator apps consume the same tokens.
- Account hub: visual regrouping into "Orders & returns", "Money" (wallet, gift cards, payments, loyalty), "Support" (tickets, chats, disputes, help), "Verticals" (bookings, contracts, my ads), "Settings" — every existing row and route stays.

### 1.8 Listed as missing
- **Customer loyalty card** ("Nawy card": points, tier, scannable card token for in-store cashier) — not built (`docs/implementation/FINAL-SUMMARY.md` §3). APIs exist: `GET loyalty/summary`, `loyalty/transactions`, `loyalty/card-token` (throttle 30/min), `store-purchases`, `store-purchases/{saleNumber}` (`backend/routes/api_customer_v1.php:505-512`). Figma frame: "Customer loyalty card" node 9-238 (`docs/implementation/DESIGN-SPECS.md:108`). This is an *additive read-only* screen; natural home = the existing loyalty strip tap target + a "Money" group row. Note the separate existing `QrCodeScreen` (customer QR + regenerate) must remain; do not merge it with the loyalty card without approval.

---

## 2. partner_app

**Intended user:** vendor admin monitoring their store on the go. `AppTheme` comment: "Fixed dark theme for the Partner monitoring app". API `api/partner/v1` (base URL hardcoded to `https://api.noon.codefanz.com/...`).

### 2.1 Navigation
- `ShellRoute` + `BottomNavScaffold`: **Home · Orders · Inventory · Finance · Profile**. Notification bell in app bars → `/notifications`.
- Secondary destinations reached by: Home quick-link grid (Listings, Returns, Warranty, Classifieds, Performance, Warehouses — `home_screen.dart:164-169`), Finance menu (Payouts, Transactions, Ledger, Commission rates, Sales report, Bank accounts), Inventory app-bar button (Transfers), Profile (Documents).

### 2.2 Screen inventory (all read-only)

| Route | Screen | Purpose |
|---|---|---|
| `/login` | `LoginScreen` | Email + password (W: auth) |
| `/home` | `HomeScreen` | KPIs, revenue 7-day chart (`fl_chart`), recent orders, alerts (returns/payout), quick links, 30-day performance |
| `/orders`, `/orders/:subOrderNumber` | `OrdersListScreen`, `OrderDetailScreen` | Sub-orders |
| `/inventory`, `/inventory/:id/movements` | `InventoryListScreen`, `InventoryMovementsScreen` | Stock + movement log |
| `/inventory/transfers`, `/:number` | `TransfersListScreen`, `TransferDetailScreen` | Stock transfers |
| `/warehouses` | `WarehousesScreen` | Warehouses |
| `/listings`, `/listings/:id` | `ListingsListScreen`, `ListingDetailScreen` | Product listings |
| `/returns`, `/returns/:n` | `ReturnsListScreen`, `ReturnDetailScreen` | Returns |
| `/warranty`, `/warranty/:id` | `WarrantyListScreen`, `WarrantyDetailScreen` | Warranty claims |
| `/classifieds`, `/:id`, `/:id/inquiries` | `ClassifiedsListScreen`, `ClassifiedDetailScreen`, `ClassifiedInquiriesScreen` | Classified ads + inquiries |
| `/performance`, `/performance/reviews` | `PerformanceScreen`, `ReviewsScreen` | Scores, reviews |
| `/finance` | `FinanceScreen` | Summary (pending payout, hold, next/last payout) + menu |
| `/finance/payouts`, `/:id` · `/transactions` · `/ledger` · `/commission-rates` · `/sales-report` · `/bank-accounts` | 7 finance screens | Finance detail |
| `/profile`, `/profile/documents` | `ProfileScreen`, `DocumentsScreen` | Store info, business, store QR + copy link, logout |
| `/notifications` | `NotificationsScreen` | Inbox (W: mark read / read all) |

Writes in the app: login, logout, device token register/remove, notification read. The partner API *does* expose writes (`backend/routes/api_partner.php`: order confirm/ship/out-for-delivery/deliver/cancel, return approve/reject, listing toggle/price/stock, coupons) that the app intentionally does not call. **Do not add them in the redesign** (Phase 4: write ops only when essential; that is a product decision).

### 2.3 Theme
Dark only (`ThemeMode.dark`): bg `#1A1F2E`, card `#222840`, primary amber `#FBBF24`, success `#22C55E`, warning `#F59E0B`, error `#F87171`, text `#E2E8F0/#94A3B8`, border `#333A55`. `fontFamily: 'Roboto'` (not bundled → platform fallback; no Arabic shaping consideration). Radius: card 16, button/input 12. Buttons full-width 50px. Hardcoded inline sizes in screens (`fontSize: 11/12`, `FontWeight.bold`).

### 2.4 i18n / RTL
None. No `flutter_localizations`, no ARB, ~99 English literals, `MoneyFormatter` forces `en_US` with currency code prefix, 2 decimals.

### 2.5 States
Good coverage: `LoadingView`/`ErrorView` in 31 files, `EmptyState` in 20, `RefreshIndicator` in 31, uniform `.when(...)`. Home "No recent orders." / "No revenue data yet." are plain text cards.

### 2.6 UX problems
1. Brand mismatch: amber-on-navy looks like a different product from the teal customer app and the partner web panel.
2. Quick links are not filtered by `vendor_type` (model has `vendorType`, `vendor_admin.dart:31`): a product vendor sees "Classifieds", a classified vendor sees "Inventory/Warehouses". Hiding would change access — **only** visual de-emphasis or an empty state is allowed without approval.
3. Quick-link grid labels at `fontSize: 11` — small for tap targets and Arabic later.
4. Several destinations (Warehouses, Classifieds, Performance, Warranty) are only reachable from the Home grid — fine, but discoverability is low; a "More" section in Profile could duplicate them (additive).
5. No Arabic for a GCC vendor base.
6. Android label `partner_app`, default launcher icon.

### 2.7 Listed as missing
- **Campaign-proposal screens** (M2-18 vendor campaign proposals) not built (`FINAL-SUMMARY.md` §3 says "APIs are ready"). Caution: the proposal routes found are **web panel routes** (`backend/routes/partner.php:265-270`, middleware `vendor.type:product_vendor` + `vendor.can:campaigns.manage`); no `campaign-proposals` route exists in `api_partner.php`. A mobile screen would need an API route first (backend change → needs approval). If built, keep it read-only (list + status) and respect both middleware gates.

---

## 3. delivery_app

**Intended user:** delivery agent in the field, one hand, outdoors. API `api/delivery/v1`, **base URL is `https://api.example.com/...`** (`core/api/api_client.dart:50`) — environment config issue, not UX, but blocks any visual QA against real data.

### 3.1 Navigation
`ShellRoute` + bottom nav: **Home · Deliveries · Earnings · Alerts · Profile**. Earnings app bar → Wallet, COD settlements. Profile menu → Documents, Change password, Wallet, COD settlements, Support. Logout on Dashboard and Profile.

### 3.2 Screen inventory

| Route | Screen | Purpose | R/W |
|---|---|---|---|
| `/login` | `LoginScreen` | Auth | W |
| `/dashboard` | `DashboardScreen` | Shift start/end, availability `Switch`, background location (`location_tracking_provider`), today stats, active assignments | **W** (shift, availability, `PUT /location`) |
| `/assignments` | `AssignmentsListScreen` | Two lists (active/history) of `AssignmentCard` | R |
| `/assignments/:id` | `AssignmentDetailScreen` (+`otp_entry_sheet`, `cod_collection_sheet`, `fail_reason_sheet`) | Customer, address+landmark, items, call (tel:), state machine: Accept → Picked up (GPS) → OTP verify → Deliver (camera proof photo + COD) / Fail (reason) | **W** |
| `/earnings` | `EarningsScreen` | Earnings | R |
| `/wallet`, `/wallet/withdraw` | `WalletScreen`, `WithdrawScreen` | Balance, transactions, withdraw (disabled when frozen) | W |
| `/cod-settlements` | `CodSettlementsScreen` | COD current + history | R |
| `/notifications` | `NotificationsScreen` | Inbox | W (read) |
| `/support`, `/support/new`, `/support/:n` | `SupportTicketsScreen`, `NewTicketScreen`, `SupportTicketDetailScreen` | Tickets, messages, rating | W |
| `/profile`, `/profile/documents`, `/profile/change-password` | `ProfileScreen`, `DocumentsScreen`, `ChangePasswordScreen` | Profile edit, doc re-upload (gallery), password | W |

All writes are essential to the delivery workflow; keep every one.

### 3.3 Theme
Only light app: bg `#F7F8FA`, primary `#0F62FE`, success `#16A34A`, danger `#DC2626`, warning `#D97706`, border `#E2E5EA`. System font. Radius card 16 / control 12. **34× `Colors.grey`** plus `Colors.amber/red/blue` and a hardcoded `Color(0xFF0F62FE)` on the login icon — weakest token discipline of the five.

### 3.4 i18n / RTL
None (~48 literals). Failure reasons via `failureReasonLabel()` English map.

### 3.5 States
`LoadingView`/`ErrorView` 12 files, `EmptyView` 7, `RefreshIndicator` 8. Snackbars for action errors ("A delivery proof photo is required.", "Failed to update availability.").

### 3.6 UX problems
1. Address card has no "open in maps / navigate" action; agents must copy the address. (Adding a maps deep-link is an additive non-write affordance → needs approval, but low risk.)
2. Primary action button sits at the end of a scrolling detail page; for field use it should be a sticky bottom bar (pure layout change).
3. Shift/availability `Switch` is small for gloved/outdoor use; status not colour-coded strongly.
4. Wallet and COD are reachable from both Earnings and Profile (duplicate entry points — keep both).
5. Blue brand differs from every other app.

---

## 4. carrier_app

**Intended user:** supervisor at a shipping company managing its agents and shipments. API `api/carrier/v1`.

### 4.1 Navigation & permissions
`ShellRoute` + bottom nav with per-tab permission: **Home (all) · Agents (`manage_agents`) · Orders (`view_orders`) · Reports (`view_reports`) · Alerts (all)**. Router redirect `_protectedPrefixes` (`app_router.dart:25-30`) bounces unauthorised paths to `/dashboard` with a SnackBar; `PermissionGate` widget hides UI. Dashboard quick actions: Unassigned shipments, Manage agents, Reports, Supervisors (each gated). Logout = app-bar icon on Dashboard (no confirm). **These gates must be preserved exactly.**

### 4.2 Screen inventory

| Route | Screen | Purpose | R/W |
|---|---|---|---|
| `/login` | `LoginScreen` | Auth | W |
| `/dashboard` | `DashboardScreen` | KPIs, active assignments, quick actions | R |
| `/agents`, `/agents/new`, `/agents/:id`, `/agents/:id/edit` | `AgentsListScreen`, `AgentFormScreen`, `AgentDetailScreen` | Agent create/edit, zone change, suspend/activate, reset password | **W** |
| `/assignments`, `/assignments/:id` | `AssignmentsListScreen`, `AssignmentDetailScreen` | Shipments, reassign agent | **W** (reassign) |
| `/assignments/unassigned` | `UnassignedScreen` | Assign agent to shipment | **W** |
| `/reports` | `ReportsScreen` (6 tabs: Orders, Earnings, Payouts, COD Settlements, Performance (+trend chart), Claims) | Reports with `horizontal_data_table` | R |
| `/reports/claims/:id` | `ClaimDetailScreen` | Claim | R |
| `/supervisors` | `SupervisorsListScreen` (+`supervisor_form_sheet`) | Supervisor create/edit/**delete** | **W** |
| `/notifications` | `NotificationsScreen` | Inbox | W (read) |

Note: carrier is the one operator app that is "management", not "monitoring". Its writes exist today and must stay; do not extend them.

### 4.3 Theme
Dark: bg `#1E2433`, surface `#232B3C`, primary indigo `#6366F1`, success `#22C55E`, warning `#FBBF24`, danger `#F87171`, border `#394153`, plus a stray `#7C3AED` (purple) used twice. System font. Radius 16/12, bottom sheet 20, dialog 16. Defines dialog/bottomSheet/dataTable/snackBar themes (most complete of the operator themes).

### 4.4 i18n / RTL
None (~95 literals). Reports use horizontally scrolling data tables — will need mirroring care in RTL.

### 4.5 States
`LoadingView`/`ErrorView` 17, `EmptyView` 12, `RefreshIndicator` 14.

### 4.6 UX problems
1. Six-tab report screen with wide horizontal tables is the most "dashboard-like" surface on mobile; acceptable (read-only), but tables should become stacked cards on phones (presentation only, same columns).
2. No profile screen: supervisor cannot see their own account/permissions; logout is a bare icon without confirmation.
3. Supervisor delete is a destructive list action; it is already behind an `AlertDialog` confirm (`_confirmDelete`, supervisors_list_screen.dart) — keep it.
4. Bottom-nav tabs disappear per permission → nav shape differs between users; fine, but empty slots must not shift icons confusingly.

---

## 5. travel_app

**Intended user:** travel agency staff (packages, bookings, inquiries, campaigns, finance). API `api/travel-agency/v1`; `core/api/endpoints.dart` already lists 25 endpoints (packages, bookings, inquiries, campaigns, finance revenue/payouts/wallet/sales-report, reports, performance, bank accounts, profile, notifications).

### 5.1 Navigation
`StatefulShellRoute.indexedStack`: **Dashboard · Packages · Bookings · Finance · Profile**. Dashboard "See all" links and quick chips (All bookings, Inquiries, Performance, Campaigns).

### 5.2 Screen inventory

| Route | Screen | Status |
|---|---|---|
| `/login` | `LoginScreen` | Built (W: auth) |
| `/dashboard` | `DashboardScreen` | **Built**: stats, revenue by currency, recent bookings/packages/inquiries, quick chips |
| `/packages`, `/packages/:id` | `PlaceholderScreen` | "— coming soon" |
| `/bookings`, `/bookings/:id` | `PlaceholderScreen` | placeholder |
| `/finance` | `PlaceholderScreen` | placeholder |
| `/profile`, `/profile/bank-accounts` | `PlaceholderScreen` | placeholder |
| `/inquiries` | `PlaceholderScreen` | placeholder |
| `/campaigns`, `/campaigns/:id` | `PlaceholderScreen` | placeholder |
| `/reports` | `PlaceholderScreen` | placeholder, **not linked from any UI** (orphan) |
| `/performance` | `PlaceholderScreen` | placeholder |
| `/notifications` | `PlaceholderScreen` | placeholder |

### 5.3 Theme / i18n / states
Dark: bg `#0F1724`, card `#1A2535`, primary sky `#0EA5E9`, accent teal `#14B8A6` (≠ brand `#06807F`). Radius 14 card / 10 controls. `MoneyFormatter` takes `int` and drops decimals (others use 2 dp). No i18n. Only the dashboard has loading/refresh; no shared `ErrorView`/`LoadingView` widgets exist.

### 5.4 UX problems
1. 12 of 13 routes are placeholders; tapping any bottom tab except Dashboard shows "coming soon".
2. **No reachable logout**: logout exists in `auth_provider.dart` but Profile is a placeholder, so a user cannot sign out from the UI.
3. Notification bell → placeholder.
4. Writes deliberately absent (only login/logout) — consistent with Phase 4 "read-only".

Building the placeholders is new functionality (read-only screens over existing endpoints). Recommend as a separate, approval-gated workstream; in this redesign only restyle the existing placeholder into a branded "coming soon" state and surface logout (approval needed: it adds an affordance, though it reuses existing logic).

---

## 6. Cross-app inconsistencies

| Aspect | customer | partner | delivery | carrier | travel |
|---|---|---|---|---|---|
| Primary colour | teal `#06807F` | amber `#FBBF24` | blue `#0F62FE` | indigo `#6366F1` | sky `#0EA5E9` |
| Mode | light | dark | light | dark | dark |
| Font | Cairo (bundled) | "Roboto" (not bundled) | system | system | system |
| Card radius | 8–16 tokens | 16 | 16 | 16 | 14 |
| Control radius | 8/12 | 12 | 12 | 12 | 10 |
| Locales | en, ar + RTL | en | en | en | en |
| Shell | `StatefulShellRoute` | `ShellRoute` | `ShellRoute` | `ShellRoute` | `StatefulShellRoute` |
| Riverpod / go_router | 3.5 / 18.1 | 2.5 / 14.2 | 2.6 / 14.6 | 2.6 / 14.6 | 2.5 / 14.2 |
| Empty widget | `EmptyState` (illustrated) | `EmptyState` | `EmptyView` | `EmptyView` | `EmptyState` |
| Card widget | `NawyCard`-style in layout_widgets | `PCard` | `DCard` | `DCard` | `TCard` |
| Money format | `money.dart` + currency registry, locale aware | `en_US`, 2 dp | `en_US`, 2 dp | `en_US`, 2 dp | int, 0 dp |
| Status chip map | n/a (badges) | 33 statuses | 12 | 18 | 20 |
| Android label / icon | "Nawy" / branded | `partner_app` / default | `delivery_app` / default | `carrier_app` / default | `travel_app` / default |
| API base | `--dart-define=API_BASE` | hardcoded codefanz | hardcoded `api.example.com` | hardcoded codefanz | hardcoded codefanz |

Other: notification bell present in partner (shared widget), tab in delivery/carrier ("Alerts"), placeholder in travel. Logout placement differs (Profile / Dashboard+Profile / Dashboard icon / unreachable). `StatusChip` colour semantics are re-declared per app, so "pending" or "delivered" colours differ between apps.

---

## 7. Shared design-system opportunities (presentation only)

1. **`nawy_ui` local package** (path dependency) extracted from `customer_app/lib/core/theme` + `core/widgets` (`NawyColors`, `NawyText`, spacing/radius/size tokens, `NawyButton`, `NawyTextField`, `EmptyState`, `ErrorState`, `Skeleton`, `NawyToast`, `badges`, `chips`). Constraint: customer uses Riverpod 3 / go_router 18 while the operator apps are on Riverpod 2 / go_router 14 — the package must be widget/theme-only (no Riverpod or router imports) so no dependency upgrade (a functional risk) is forced.
2. **One brand, role accents.** All apps use teal `#06807F` primary + Cairo. If the owner wants role distinction, keep it as a small accent (e.g. header tint or badge), not a full re-brand. Offer a dark variant of `NawyColors` for partner/carrier (both chose dark deliberately for monitoring) — preserve dark mode as an option, do not silently switch them to light.
3. **Unified `StatusChip`** with one status → semantic-tone map (success/warning/danger/info/neutral) covering the union of all ~60 statuses; label text unchanged.
4. **Unified state widgets**: replace `EmptyView`/`EmptyState`/`ErrorView`/`LoadingView` visuals with the customer-app versions (same constructor contract via thin adapters), skeletons instead of spinners for lists.
5. **Operator-app layout primitives**: `KpiTile`, `SectionHeader` + "See all", `MenuTile` (exists in 3 apps as private `_MenuTile`), `DetailRow` (label/value), `StickyActionBar` (delivery detail, carrier assign), `ResponsiveTable` → card list on narrow screens.
6. **Localization scaffolding** for operator apps: add `flutter_localizations` + ARB with English strings extracted 1:1 (no behaviour change), then Arabic; switch `EdgeInsets` to `EdgeInsetsDirectional`. Money/date formatters made locale-aware while keeping the same numeric rounding per app (travel stays 0 dp unless approved).
7. **App identity**: branded launcher icons, splash and Android labels ("Nawy Partner", "Nawy Delivery", "Nawy Carrier", "Nawy Travel") — asset/config only.
8. **Tap targets and type sizes**: min 44px (customer `NawySize.touch`), body 14, no 11px labels on primary nav.

---

## 8. Preservation checklist for the mobile redesign

- Keep every route listed in §1.2, §2.2, §3.2, §4.2, §5.2 (including placeholders, `/debug/widgets`, orphan `/reports` in travel, duplicate entry points like `/account/inquiries`, Wallet/COD from Earnings and Profile).
- Keep carrier `_protectedPrefixes`, `PermissionGate` usage and per-permission tab visibility exactly.
- Keep delivery state machine (accept → picked-up with GPS → OTP → deliver with photo/COD, or fail with reason), shift/availability/location calls, frozen-wallet disabling of withdraw.
- Do not add the partner API write endpoints to partner_app; do not add writes to travel_app.
- Do not change repository/request code, payload keys, test ids (`TestId`/`tab.*` used by Playwright), or ARB key names.
- Every visual change verified per screen against current behaviour (Owner Brief §4.7).

## 9. Items needing owner approval (not presentation-only)
1. Build `/vendors/:id` seller page (customer).
2. Build customer loyalty card screen (APIs ready) and retarget the loyalty strip tap from Profile to it.
3. Partner campaign-proposal screens — requires a new `api_partner` route first (backend).
4. Travel app: replace 12 placeholders with read-only screens; surface logout.
5. Delivery: "open in maps" action on address.
6. Hiding partner quick links by `vendor_type` (changes visibility).
7. Fix hardcoded API base URLs (delivery points to `api.example.com`) — config, outside UI scope but blocks QA.
