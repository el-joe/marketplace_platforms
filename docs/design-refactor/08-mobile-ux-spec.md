# 08 — Mobile UX Specification (Flutter apps)

Date: 2026-12-02 · Owner: mobile UX/Flutter stream · Status: **spec for Figma page "8 Mobile Applications" + backlog**
Inputs: Owner Brief Phase 4 + §4 (Strict Preservation Mode), `04-design-direction.md`, audit `audit/D-mobile-apps.md`.
Implementation log for this stream: `impl/mobile.md`.

## 0. Principles (apply to every app)

1. **Minimal, purpose-driven, not a dashboard replica.** Each app answers "what do I need to know / do right now?" for one role. Anything deeper stays on the web panel.
2. **Read first.** Writes only where they already exist and are essential to the workflow (delivery state machine, carrier assignment, customer commerce). This spec adds **no** new write operation; every proposed new screen is read-only and flagged.
3. **Preservation.** Every route listed below stays reachable, including placeholders, duplicate entry points, the orphan travel `/reports` route and `customer_app` `/debug/widgets`. Permission gates (carrier `_protectedPrefixes`, `PermissionGate`, per-permission tabs) are unchanged. No API, payload, provider or test-id change.
4. **One brand, role accents.** Primary actions are always brand teal `#06807F`. Each operator app has one identity accent used only for the active tab, brand mark tint and role chip: partner teal, delivery green `#16A34A`, carrier amber `#D97706`, travel ocean `#0369A1`. Semantic colours (success/warning/danger/info) never change per app.
5. **Arabic-first ready.** Every screen is specified for RTL; numbers, codes, phone numbers, order numbers and money stay LTR inside RTL text.

---

## 1. Shared mobile patterns

### 1.1 Navigation model
| Element | Rule |
|---|---|
| Bottom bar | 4–5 destinations max, icon + label (label ≥ 12 px), active = identity accent, inactive = secondary text. Tapping the active tab pops to the tab root (customer already does this). |
| App bar | 56 px, title start-aligned (right in RTL), max two trailing actions: notifications bell (badge) + one contextual action. No logout icon in app bars (move to Profile, keep existing icon until approved — see backlog). |
| Secondary destinations | Reached from a "More"/menu list on Home or Profile (`MenuTile`: icon 24, label, optional count, chevron mirrored in RTL). Never a drawer. |
| Detail screens | Push on root navigator, back arrow mirrored in RTL, primary action in a **sticky bottom action bar** (safe-area aware) when the screen has one. |
| Deep links | Keep current go_router paths; no renames. |

### 1.2 State patterns (one family across apps; reference = `customer_app/lib/core/widgets/feedback_widgets.dart`)
| State | Pattern |
|---|---|
| Loading — first load of a list | Skeleton rows matching the final card (3–6 rows), not a centred spinner. |
| Loading — refresh | `RefreshIndicator` (pull) on every list and dashboard; keep existing content visible. |
| Loading — action | Button shows inline 22 px spinner in on-brand colour and is disabled; page stays interactive. |
| Empty | Icon/illustration 96–160, title (1 line), help (≤ 2 lines), optional single primary action that already exists (e.g. "New ticket"). No action is invented. |
| Error — screen | Icon, "Couldn't load …" title, server message as help, **Retry** (re-invokes the same provider). |
| Error — action | Snackbar (floating, 4 s) with the API message; destructive failures keep the sheet open. |
| Offline | Same as screen error with "You're offline" copy when the `ApiException` is a connectivity error. |
| Permission denied (carrier) | Existing redirect + SnackBar kept; future polish = inline empty state "You don't have access to …" (copy only). |

### 1.3 RTL / Arabic requirements (all apps)
- `MaterialApp` with `localizationsDelegates` + `supportedLocales [en, ar]`; locale from device or user pref; `Directionality` follows locale (customer pattern).
- Strings via ARB (`flutter gen-l10n`), English keys extracted 1:1 from current literals first (no copy change), then Arabic.
- Layout: `EdgeInsetsDirectional`, `AlignmentDirectional`, `PositionedDirectional`, `TextAlign.start/end`; directional icons (`Icons.chevron_right`, back, arrows, progress) mirrored; horizontal lists and carousels start at the right in RTL.
- Font: **Cairo** (400/600/700) bundled for Arabic; Latin may use Cairo too (customer does) — one family per app.
- Numbers: Western digits by default (matches web panels); money via `intl` `NumberFormat.currency(locale)` with the **same rounding as today per app** (travel stays 0 dp unless approved). Order/sub-order numbers, OTPs, phone numbers, IBANs wrapped in LTR (`Directionality(textDirection: TextDirection.ltr)` or `⁦…⁩`).
- Charts (partner revenue, carrier performance): time axis stays LTR; legend/labels follow locale.
- Wide tables (carrier reports, partner ledger) become stacked cards < 600 px wide (same columns as label/value rows), so no horizontal scroll fights RTL.
- No letter-spacing on Arabic; minimum body 14, captions 12 (no 11 px nav labels).

### 1.4 Shared design-system proposal — `nawy_ui` (local path package)
**Goal:** one source of theme + state widgets for all five apps without forcing dependency upgrades.

| Rule | Detail |
|---|---|
| Location | `packages/nawy_ui/` at repo root, consumed by `path: ../packages/nawy_ui` in each app's `pubspec.yaml`. |
| Dependencies | **`flutter` SDK only** (optionally `intl`, already in all apps — pin with a wide constraint). **No** `flutter_riverpod`, `go_router`, `dio`, `cached_network_image`, firebase. customer_app is on Riverpod 3.5 / go_router 18, operators on Riverpod 2.5–2.6 / go_router 14 — the package must compile against both by not importing either. |
| SDK constraint | `sdk: ^3.11.0` (lowest of the five apps). |
| Contents — tokens | `NawyPalette` (teal/yellow/neutral/semantic primitives), `NawyColors` ThemeExtension with `light` + new `dark` (for partner/carrier/travel), `NawyText` ramp, `NawySpace`, `NawyRadius`, `NawySize`, `NawyShadows` — moved from `customer_app/lib/core/theme/*` (customer keeps re-exporting the same names, so no call-site change). |
| Contents — theme builder | `NawyTheme.build({Brightness, Color identityAccent})` returning `ThemeData` (buttons, inputs, cards, sheets, dialogs, bottom bar, snackbar, switch/checkbox). |
| Contents — widgets (stateless, callback-based) | `NawyEmptyState`, `NawyErrorState(onRetry)`, `NawySkeleton`/`NawySkeletonList`, `NawyStatusBadge(tone, label)`, `NawyKpiTile`, `NawySectionHeader(onSeeAll)`, `NawyMenuTile`, `NawyDetailRow`, `NawyStickyActionBar`, `NawyToast`. Navigation is passed in as callbacks (`VoidCallback onTap`), never `context.go`. |
| Status tones | `enum NawyTone { success, warning, danger, info, neutral, brand }` + one map per app from its status strings to a tone (labels unchanged). Removes per-app re-declared colours so "pending"/"delivered" look the same everywhere. |
| Adoption order | (1) create package + move tokens (customer re-exports) → (2) operator apps import tokens in their `app_theme.dart` only → (3) swap `EmptyView/ErrorView/LoadingView/StatusChip` internals to wrap `nawy_ui` widgets, keeping their constructors (adapters) → (4) Cairo font declared once in the package (`fonts:` in package pubspec, referenced as `packages/nawy_ui/Cairo`). |
| Risk | Pubspec + new package = build-config change in every app; do it on a branch with `flutter analyze` + a manual smoke run per app. Not done in this stream (needs lead approval). |

### 1.5 Colour roles (implemented today in each operator `app_theme.dart`)
| Role | Light app (delivery) | Dark apps (partner, carrier, travel) |
|---|---|---|
| Button fill / brand mark | `#06807F` | `#06807F` (`brand`) with white text |
| Brand foreground (icons, focus ring, links, charts) | `#06807F` | `#3FA5A2` (primary-400 — `#06807F` is only ~3.4:1 on navy) |
| Identity accent (active tab) | green `#16A34A` | partner teal `#3FA5A2` · carrier amber `#D97706` · travel ocean dark-step `#38BDF8` (identity `#0369A1` kept as `AppColors.ocean`) |
| Radius | controls 12 · cards 16 · sheets 24 (customer `NawyRadius.lg/xl/xxl`) | same |

---

## 2. customer_app (reference app — documentation only, no code change in this stream)

**Intended user:** retail shopper (UAE test market), noon-style UX, Nawy brand.
**Minimum information:** what's on offer (home/deals), what I'm buying (cart/checkout), where my order is (orders/tracking), my money (wallet, gift cards, loyalty).
**Essential screens (existing routes):** `/home`, `/categories`, `/deals`, `/cart`, `/search`, `/products`, `/p/:urlParam`, `/checkout/*`, `/order-success/:n`, `/account`, `/account/orders/:n(/tracking)`. Full inventory: audit §1.2 — all kept.
**Minimum actions:** existing commerce writes only (auth, cart, checkout, wishlist, post-order cancel/return/review/dispute, tickets, chats, profile, addresses). Nothing added.
**Navigation:** 5-tab `NawyTabBar` (Home · Categories · Deals [raised yellow] · Account · Cart) — keep.
**States / RTL:** already compliant (feedback widgets, 944 ARB keys en/ar, `EdgeInsetsDirectional`).

**Account hub regroup (presentation only; every row and route kept):**
```
[Header: avatar · name · email]   [Loyalty strip → (today) /account/profile]
[Quick tiles: Orders | Returns | Wishlist | Credits]
Orders & returns : Orders · Returns · Disputes · Warranties
Money            : Wallet · Gift cards · Payments · Nawy card* · QR code
Support          : Tickets · Chats · Help center
Verticals        : Bookings · Contracts · My ads · Inquiries
Settings         : Profile · Addresses · Notifications · Security · Language · Country
```
\* `/account/nawy-card` (loyalty card) is being added by another stream (uncommitted `features/loyalty/`, routes `nawyCard`, `storePurchase`). Do not merge with `QrCodeScreen`.

**Open UX items:** `/vendors/:id` placeholder reached from PDP "Sold by" (backlog M-C1), `/browse/:type/:id` unknown-type placeholder (M-C2).

---

## 3. partner_app — "Nawy Partner" (vendor monitoring)

**Intended user:** vendor owner/admin checking the store on the go.
**Minimum information:** today's orders and their status, revenue trend (7 d), stock alerts/low stock, pending returns, next payout and balance, notifications.
**Essential screens (existing):** `/home`, `/orders`, `/orders/:subOrderNumber`, `/inventory`, `/finance`, `/notifications`, `/profile`. Secondary (kept): `/inventory/:id/movements`, `/inventory/transfers(/:number)`, `/warehouses`, `/listings(/:id)`, `/returns(/:n)`, `/warranty(/:id)`, `/classifieds(/:id, /:id/inquiries)`, `/performance(/reviews)`, `/finance/payouts(/:id)`, `/finance/transactions`, `/finance/ledger`, `/finance/commission-rates`, `/finance/sales-report`, `/finance/bank-accounts`, `/profile/documents`, `/login`. In progress by another stream (uncommitted): `/campaign-proposals`, `/new`, `/:id`, `/:id/edit` over `partner.api.campaign-proposals.*`.
**Minimum actions:** login/logout, device-token register/remove, notification read/read-all. Partner API writes (confirm/ship/cancel, return approve/reject, listing price/stock) are **not** added. Note: the campaign-proposal form adds create/edit writes — needs owner confirmation against Phase 4 (see backlog M-P5).
**Navigation:** bottom bar Home · Orders · Inventory · Finance · Profile (kept). Home "Quick links" grid kept; Profile gains (approval) a "More" list duplicating the same destinations for discoverability.

**Wireframes**
```
HOME (partner)                              ORDER DETAIL
┌───────────────────────────────┐           ┌───────────────────────────────┐
│ Nawy Partner · Store name  🔔3│           │ ←  SO-10234          [Shipped]│
├───────────────────────────────┤           ├───────────────────────────────┤
│ Today                         │           │ Customer · city · date        │
│ ┌──────┐┌──────┐┌──────┐      │           │ Timeline ● placed ● confirmed │
│ │Orders││Revenue││Pending│     │  KPI row  │          ● shipped ○ delivered│
│ │  12  ││ 3,420 ││   4   │     │  (3 tiles)├───────────────────────────────┤
│ └──────┘└──────┘└──────┘      │           │ Items (thumb · name · qty · ¤) │
│ Revenue · last 7 days   ▁▃▅▂▇ │ bar chart │ Totals (subtotal/fees/net)    │
│ Alerts: 2 returns · payout due│ chips     │ Shipping address / method     │
│ Recent orders        See all →│           └───────────────────────────────┘
│  SO-… · 2 items · [Pending]   │  ×5
│ Quick links (3×2 grid, 12px+) │  Listings Returns Warranty
│                               │  Classifieds Performance Warehouses
├───────────────────────────────┤
│ Home  Orders  Inventory  Finance  Profile │ (active = teal)
└───────────────────────────────┘
FINANCE: summary card (pending payout · on hold · next/last payout) + MenuTile list (Payouts, Transactions, Ledger, Commission rates, Sales report, Bank accounts).
INVENTORY: search + filter chips (All · Low · Out) → stock cards (name, SKU, qty badge) → tap = movements. App-bar action: Transfers.
```
**States:** skeleton KPI tiles + list rows; "No recent orders" / "No revenue data yet" become `EmptyState` cards (copy unchanged).
**RTL:** chart axis LTR; money and SO numbers LTR; quick-link grid flows right-to-left.

---

## 4. delivery_app — "Nawy Delivery" (field agent)

**Intended user:** delivery agent, one-handed, outdoors, often gloves/sun.
**Minimum information:** am I on shift/available, my next delivery (address, landmark, customer phone, COD amount), today's count and earnings, alerts.
**Essential screens (existing):** `/dashboard`, `/assignments`, `/assignments/:id`, `/earnings`, `/notifications`, `/profile`. Secondary (kept): `/wallet`, `/wallet/withdraw`, `/cod-settlements`, `/support(/new, /:n)`, `/profile/documents`, `/profile/change-password`, `/login`.
**Minimum actions (all existing, all essential, all kept):** shift start/end, availability toggle, location updates, Accept → Picked up (GPS) → OTP verify → Deliver (photo proof + COD) / Fail (reason), withdraw (disabled when frozen), tickets/messages/rating, profile/doc re-upload, password change.
**Navigation:** bottom bar Home · Deliveries · Earnings · Alerts · Profile (active = green). Wallet + COD from both Earnings and Profile (keep both).

**Wireframes**
```
HOME (delivery)                             ASSIGNMENT DETAIL
┌───────────────────────────────┐           ┌───────────────────────────────┐
│ Hi, Ahmed            🔔  ⎋    │           │ ←  #A-5521          [Accepted]│
├───────────────────────────────┤           ├───────────────────────────────┤
│ ┌───────────────────────────┐ │ big status│ CUSTOMER  Name      [📞 Call] │
│ │ ● ON SHIFT · Available [⏻]│ │ card, 56px│ ADDRESS   street, bldg, flat  │
│ │ Started 08:10   End shift │ │ toggle    │           landmark            │
│ └───────────────────────────┘ │           │           [Open in maps]*     │
│ Today: Delivered 7 · Earned ¤ │ 2 KPI     │ COD       ¤ 245.00 (LTR)      │
│ Active (3)                    │           │ ITEMS     3 items ▸           │
│ ┌ #A-5521 · 2.1 km · COD ¤245┐│ cards     │ TIMELINE  accepted 09:12 …    │
│ │ Street, area     [Accepted]││ 72px+     │                               │
│ └────────────────────────────┘│           ├───────────────────────────────┤
├───────────────────────────────┤           │ [ Fail ]   [  Picked up  ▶ ]  │ sticky bar
│ Home Deliveries Earnings Alerts Profile │ │ (state-driven; same handlers) │
└───────────────────────────────┘           └───────────────────────────────┘
OTP SHEET: 4–6 boxes (LTR), remaining attempts caption, Verify.  COD SHEET: amount (LTR), collected toggle, photo capture tile.
* "Open in maps" = new affordance → approval (M-D2).
```
**States:** assignment list skeletons; empty "No active deliveries — you're all caught up"; action errors as floating snackbars; location permission denied = inline banner on Home (copy only, same permission flow).
**RTL:** addresses right-aligned, phone/OTP/COD LTR, sticky bar order mirrors (primary action on the start-end side per platform convention: primary at the trailing edge).

---

## 5. carrier_app — "Nawy Carrier" (shipping-company supervisor)

**Intended user:** supervisor managing agents and shipments of one carrier. The only operator app that is "management", not "monitoring" — its existing writes stay, none are added.
**Minimum information:** unassigned shipments count, active assignments, agents online/suspended, today's performance, claims.
**Essential screens (existing):** `/dashboard`, `/agents`, `/assignments`, `/reports`, `/notifications`. Secondary (kept): `/agents/new`, `/agents/:id`, `/agents/:id/edit`, `/assignments/unassigned`, `/assignments/:id`, `/reports/claims/:id`, `/supervisors`, `/login`.
**Minimum actions (existing, kept):** agent create/edit/zone/suspend/activate/reset password, assign/reassign, supervisor create/edit/delete (confirm dialog kept).
**Permissions (unchanged):** tabs gated `manage_agents` / `view_orders` / `view_reports`; `_protectedPrefixes` `/agents`,`/supervisors` → `manage_agents`, `/assignments` → `view_orders`, `/reports` → `view_reports`.
**Navigation:** bottom bar Home · Agents · Orders · Reports · Alerts (active = amber). Tabs hidden by permission collapse without gaps.

**Wireframes**
```
HOME (carrier)                              UNASSIGNED → ASSIGN SHEET
┌───────────────────────────────┐           ┌───────────────────────────────┐
│ Nawy Carrier · Co. name  🔔 ⎋ │           │ ←  Unassigned (8)             │
├───────────────────────────────┤           ├───────────────────────────────┤
│ ┌ 8 unassigned shipments  ▶ ┐ │ amber     │ SO-… · zone · COD ¤  [Assign] │
│ └───────────────────────────┘ │ callout   │ …                             │
│ KPIs: Active 23 · Agents 14/18│           ├── bottom sheet (radius 24) ───┤
│       Delivered today 61      │           │ Choose agent (search)         │
│ Quick actions (gated):        │           │ ○ Agent A · zone · 3 active   │
│  Unassigned · Agents ·        │           │ ○ Agent B · zone · 1 active   │
│  Reports · Supervisors        │           │ [   Assign   ] (teal)         │
│ Active assignments  See all → │           └───────────────────────────────┘
├───────────────────────────────┤
│ Home Agents Orders Reports Alerts │
└───────────────────────────────┘
REPORTS: segmented tabs (Orders · Earnings · Payouts · COD · Performance · Claims) scrollable; < 600 px each table row → card with label/value rows (same columns); Performance keeps trend chart.
AGENT DETAIL: header (name, status badge, zone) · contact rows · stats · actions list (Edit, Change zone, Suspend/Activate, Reset password) — destructive in red with confirm.
```
**States:** skeleton KPI + list; empty "No unassigned shipments"; permission-denied redirect + snackbar kept.
**RTL:** report cards avoid horizontal scroll; amounts LTR.

---

## 6. travel_app — "Nawy Travel" (travel agency)

**Intended user:** travel-agency staff checking bookings, packages, inquiries and revenue.
**Minimum information:** today's/pending bookings, new inquiries, active packages, revenue by currency, payouts.
**Essential screens (existing routes):** `/dashboard` (built), `/packages(/:id)`, `/bookings(/:id)`, `/finance`, `/profile(/bank-accounts)`, `/inquiries`, `/campaigns(/:id)`, `/performance`, `/notifications`, `/reports` (orphan), `/login`. **12 of 13 are `PlaceholderScreen` today** — all kept.
**Minimum actions:** login/logout only (no writes added). Logout is currently unreachable (Profile is a placeholder) → backlog M-T2.
**Navigation:** bottom bar Dashboard · Packages · Bookings · Finance · Profile (active = ocean). Dashboard chips: All bookings · Inquiries · Performance · Campaigns.

**Wireframes (target read-only screens — building them needs approval, M-T1)**
```
DASHBOARD (exists)                          BOOKING DETAIL (target)
┌───────────────────────────────┐           ┌───────────────────────────────┐
│ Nawy Travel · Agency     🔔   │           │ ←  BK-2291        [Confirmed] │
├───────────────────────────────┤           ├───────────────────────────────┤
│ Stat grid 2×3: Bookings,      │           │ Package · dates · travellers  │
│  Pending, Confirmed, New inq.,│           │ Lead traveller · phone (LTR)  │
│  Revenue (¤, 0 dp)            │           │ Documents status (per pax)    │
│ Chips: All bookings · Inquiries│          │ Payment: total · paid · due   │
│        Performance · Campaigns│           │ Timeline                      │
│ Recent bookings      See all →│           └───────────────────────────────┘
│ Recent packages (h-scroll)    │
│ Recent inquiries              │
├───────────────────────────────┤
│ Dashboard Packages Bookings Finance Profile │
└───────────────────────────────┘
PLACEHOLDER (today, restyle only): centred illustration, "<Title> is coming to the app", help "Use the travel agency web panel meanwhile", no new action.
PROFILE (target): agency card · bank accounts row · notifications row · language · Log out (existing authProvider.logout).
```
**States:** dashboard already has refresh; add skeleton + `ErrorState` (there is no shared error/loading widget today).
**RTL:** package carousel starts right; money per currency, 0 dp kept.

---

## 7. Prioritised backlog

Legend: **P** = presentation-only (safe) · **A** = needs owner/lead approval (new affordance, new screen, config or dependency change) · **B** = needs a backend route.

| # | App | Item | Type | Priority |
|---|---|---|---|---|
| M-X1 | all operators | Brand colour roles + radius aligned (done this stream, see `impl/mobile.md`) | P | done |
| M-X2 | all operators | Bundle Cairo (pubspec `fonts:` + assets) — not done, pubspec change | A | P1 |
| M-X3 | all | Create `packages/nawy_ui` (tokens + state widgets, flutter-only deps) and adopt via adapters | A (pubspec/path dep) | P1 |
| M-X4 | all operators | `flutter_localizations` + ARB extraction (en 1:1) then Arabic; `EdgeInsetsDirectional` sweep | A (pubspec) | P1 |
| M-X5 | all operators | Unified status → tone map (`NawyStatusBadge`), labels unchanged | P | P2 |
| M-X6 | all operators | Skeleton lists instead of spinners; `EmptyState` cards for plain-text empties | P | P2 |
| M-X7 | all operators | Branded launcher icons, splash, Android labels "Nawy Partner/Delivery/Carrier/Travel" | A (config/assets) | P2 |
| M-X8 | delivery, travel | `pubspec.lock` is incomplete (packages missing) — `pub get --enforce-lockfile` fails; regenerate lock deliberately | A (dependency) | P1 |
| M-X9 | delivery | Replace 34× `Colors.grey*` with `AppTheme.textSecondary`/`border` (same role) | P | P3 |
| M-X10 | partner | Rating stars use `AppTheme.primary` (now teal); move to brand yellow `#F8B200` (`rating` token) | P (widget edit) | P3 |
| M-X11 | travel | `TCard` radius 14 → 16 (`AppRadius.card`) and dashboard image top radius | P (widget edit) | P3 |
| M-X12 | partner, carrier, travel | `NawyColors.dark` palette (Figma `Nawy/Dark`) replacing per-app navy/slate surfaces | P | P3 |
| M-D1 | delivery | Sticky bottom action bar on assignment detail (same handlers) | P (layout) | P1 |
| M-D2 | delivery | "Open in maps" on address (url_launcher geo/maps link) | A | P2 |
| M-D3 | delivery | Larger shift/availability control (56 px card toggle) | P | P2 |
| M-D4 | delivery | API base `https://api.example.com` hard-coded → `--dart-define` (blocks QA) | A (config) | P1 |
| M-P1 | partner | Profile "More" list duplicating Home quick links (additive) | A | P3 |
| M-P2 | partner | Quick-link labels 11 → 12–13 px, 44 px targets | P | P2 |
| M-P3 | partner | De-emphasise (not hide) quick links irrelevant to `vendor_type`; hiding = approval | A | P3 |
| M-P4 | partner | Remove hard-coded `'Roboto'` fontFamily once Cairo is bundled | A (with M-X2) | P2 |
| M-P5 | partner | Campaign proposals (another stream, uncommitted) include create/edit writes — confirm with owner vs Phase 4 "read-only" | A | P1 |
| M-C1 | customer | `/vendors/:id` seller page (read-only over existing vendor endpoints) or branded "coming soon" state | A (new screen) / P (state) | P1 |
| M-C2 | customer | Account hub visual regroup (§2) | P | P2 |
| M-C3 | customer | Loyalty strip tap → `/account/nawy-card` once that screen lands | A (retarget) | P2 |
| M-K1 | carrier | Profile/"Me" screen showing own account + permissions; logout with confirm | A (new screen) | P2 |
| M-K2 | carrier | Report tables → stacked cards < 600 px (same columns) | P | P2 |
| M-T1 | travel | Build 12 placeholder screens read-only over existing `api/travel-agency/v1` endpoints (`core/api/endpoints.dart`) | A (new screens) | P1 |
| M-T2 | travel | Reachable logout (Profile) using existing `authProvider.logout` | A | P1 |
| M-T3 | travel | Branded placeholder "coming soon" state (copy + illustration) | P | P1 |
| M-T4 | travel | Shared `LoadingView/ErrorView` for travel (none exist) | P | P2 |

Nothing in this backlog needs a new backend route except possibly M-C1 (if existing customer vendor endpoints are insufficient — verify `api_customer_v1.php` first).
