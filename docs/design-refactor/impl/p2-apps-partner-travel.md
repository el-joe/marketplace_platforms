# Phase 2 stream report — apps-partner-travel (P2-M1 partner_app, P2-M4 travel_app)

Date: 2026-12-02 · Scope: screen-level redesign of `partner_app` (vendor) and `travel_app` (travel agency), Figma first, then Flutter code. Widget, layout and style only. `customer_app`, `carrier_app` and `delivery_app` were not touched.

Note on the baseline: since Phase 1 both apps gained full i18n (ARB en/ar, `flutter gen-l10n`), and travel_app's 12 placeholder screens were replaced by real read-only screens. Backlog items M-T1/M-T3/M-T4 from `08-mobile-ux-spec.md` §7 are therefore already done (not by this stream). Both `pubspec.lock` files are now identical and resolve, so the Phase 1 lockfile caveat no longer applies: `flutter analyze --no-pub` ran in the repo for both apps.

## 1. Figma (done first)

Page **"15a Apps — Partner & Travel"** (`20:2`) in file `jxBNi8Fkc8AdRNRv3X0mjc`. No existing page or node was edited. Node ids are in `docs/design-refactor/figma/ledger-apps-partner-travel.json`.

- All frames are 390×844, with the Color collection explicitly set to **Dark** mode (both apps are dark). Fills are bound to the file's Color variables. Text uses the `EN/*` (Inter) and `AR/*` (Cairo) text styles. Icons are instances of the Heroicons components on "01 Design System". Status pills are instances of **Status Badge** (`2:69`).
- New local components (each with Dir=LTR/RTL variants where direction matters): App Bar, Section Header, List Row (with an exposed status badge), Menu Tile, Detail Row, Nav Item (Active/Inactive), Skeleton Row.
- **partner_app (12 frames):**
  - EN: Login, Home, Orders, Order detail, Listings (products), Finance, Notifications
  - AR-RTL: Home, Order detail
  - States: loading (skeleton), empty, error
- **travel_app (8 frames):**
  - EN: Login, Dashboard, Bookings, Booking detail, Finance (wallet tab), Notifications
  - AR-RTL: Dashboard, Booking detail
- The Phase 1 frame on page 08 (`13:30`, light partner home) was used as a reference. The new frames follow the code, so they use the dark canvas.

## 2. Files changed (+ why)

### partner_app
| File | Change |
|---|---|
| `lib/shared/widgets/ui_kit.dart` | **New.** Presentational widgets, stateless and callback-based: `SectionHeader`, `IconTile`, `KpiTile`, `GroupedCard`, `MenuRow`, `DetailRow`, `TagPill`, `LtrText`, `SkeletonBox`, `SkeletonList`. They have no providers and no navigation of their own. |
| `lib/shared/widgets/status_chip.dart` | Pill is now a dot + label with a tinted border (04 "status badge = dot + label"). The status→colour map is unchanged. |
| `lib/shared/widgets/empty_state.dart`, `error_view.dart` | Icon sits in an 88 px tinted circle and the message is the title. Retry is an outlined button with an icon, 44 px high. Constructors are unchanged. |
| `features/home/home_screen.dart` | KPI grid uses `KpiTile`, with the same 6 tiles and the same 2 taps (`/returns`, `/finance`). Quick links became a 4-column grid with 12 px labels on 2 lines and bigger targets (M-P2); all 7 links are kept. Order is now: Recent orders (`SectionHeader` + "See all" → `/orders`), then the revenue chart (time axis forced LTR), then Performance (`DetailRow`). First load shows a skeleton. |
| `features/orders/orders_list_screen.dart` | Order card: icon tile, LTR order number, status chip, item/city line, SLA-breached `TagPill`, payout amount. The filter icon is tinted when a status filter is active, and the issues toggle gets a tinted background when on. Search, status menu and issues toggle are unchanged. First load shows a skeleton. |
| `features/orders/order_detail_screen.dart` | Header card has icon lines for placed and tracking, plus an SLA pill. Customer has icon rows (phone LTR). Items moved into one `GroupedCard`. Financials use `DetailRow` with an emphasised payout. Tracking is now a dot-and-line timeline. The same fields and the same refresh/retry are kept. App-bar title is LTR. |
| `features/listings/listings_list_screen.dart` | Thumbnail radius 12, tinted placeholder, price in primary text. First load shows a skeleton. |
| `features/inventory/inventory_list_screen.dart` | Leading icon tile (warning tint when low). The available count is a `TagPill` (red when low, green otherwise). First load shows a skeleton. Low-stock chip and Transfers button are unchanged. |
| `features/finance/finance_screen.dart` | Pending payout is a brand-teal hero card (on-hold pill, next/last payout). The 6 menu links (same routes) moved into one `GroupedCard` of `MenuRow`s. The private `_MenuTile` was removed because `MenuRow` replaces it. |
| `features/notifications/notifications_screen.dart` | Rows have a leading icon tile and a trailing unread dot. Tap = mark read, and Mark all read is kept. First load shows a skeleton. |
| `features/auth/login_screen.dart` | 72 px brand-mark tile. The error now shows in a tinted inline banner. Fields, validation and submit are unchanged. |

### travel_app
| File | Change |
|---|---|
| `lib/shared/widgets/ui_kit.dart` | **New.** `IconTile`, `LtrText`, `SkeletonBox`, `SkeletonList`. |
| `lib/shared/widgets/t_card.dart` | Ink radius 14 → `AppRadius.card` (16), padding 16, directional (M-X11). |
| `lib/shared/widgets/status_chip.dart` | Dot + label, font 11 → 12 px (spec: no 11 px). Colour maps are unchanged. |
| `lib/shared/widgets/empty_state.dart`, `error_view.dart` | Same pattern as partner. |
| `lib/shared/widgets/stat_card.dart` | Icon in a tinted tile; value is one line with ellipsis. |
| `lib/shared/widgets/paged_list_view.dart` | First-load spinner → `SkeletonList`. Same states otherwise. |
| `lib/shared/widgets/info_row.dart` | Optional `ltrValue` flag (phones, e-mails). `SectionTitle` is now 16/w600. |
| `features/dashboard/dashboard_screen.dart` | The quick-nav chips moved up, under the KPI grid (spec 08 §6 wireframe). Chips are stadium-shaped and borderless. Inquiry rows get an icon tile. Package image radius is 16. First load shows a skeleton. All 6 chips and all "See all" links are kept. |
| `features/bookings/bookings_list_screen.dart` | `BookingCard`: icon tile, LTR booking number, status chip, package title (semibold), customer · travellers, divider, date with icon, and the amount. |
| `features/bookings/booking_detail_screen.dart` | Header card: LTR booking number and a 26 px amount. Package row has an icon tile. Customer e-mail and phone are LTR. First load shows a skeleton. |
| `features/finance/finance_screen.dart` | Wallet tab: the two balance StatCards became one brand-teal hero card (balance + pending balance, same values). Transaction icons sit in tiles. Revenue tab first load shows a skeleton. All 4 tabs and the date-range action are unchanged. |
| `features/notifications/notifications_screen.dart` | Leading icon tile and a trailing unread dot. Mark read and Mark all read are unchanged. |
| `features/auth/login_screen.dart` | 72 px brand-mark tile. Email and password fields get prefix icons. The language toggle and Forgot password are unchanged. |

No new strings were added: everything uses existing ARB keys, so the ARB files and the generated l10n files were not touched.

## 3. Nav mapping
No navigation changed. Every `context.push/go` target, tab, chip, quick link and menu row is the same.

A mechanical check compared, for every changed file, the sorted set of `context.push/go(...)` calls and `ref.read/watch/invalidate/refresh` calls before (HEAD) and after: they are identical. The only differences are two internal `onTap:`/`onPressed:` parameters that moved into the shared `KpiTile`/`SectionHeader`/`MenuRow` widgets, with the same callbacks passed in.

## 4. Preservation checklist
- [x] No change to `*_provider.dart`, `*_repository.dart`, api clients, models, routers/route paths, permission gates, `main.dart`, ARB/l10n.
- [x] `pubspec.yaml` and `pubspec.lock` md5 identical before and after, in both apps.
- [x] Every action, button, field, tab, filter and navigation destination is kept. The only reorder is within screens (partner home sections, travel dashboard chips), which is a layout change.
- [x] RTL: new code uses `EdgeInsetsDirectional`/`AlignmentDirectional`. Order and booking numbers, SKUs, phones and e-mails are wrapped LTR. Chevrons use `Icons.chevron_right` (`matchTextDirection: true`). Charts keep an LTR time axis.
- [x] Semantic status colours unchanged; primary actions stay brand teal.
- [x] customer_app, carrier_app and delivery_app were not touched. No git state changes.

## 5. Verification

`flutter analyze --no-pub` (Flutter 3.47.9), run in the repo:

| App | Before | After | Result |
|---|---|---|---|
| partner_app | 36 | 35 | **0 new**. The diff of the normalised issue lists shows only one removed issue (`unnecessary_underscores` in home). |
| travel_app | 0 | 0 | 0 new |

**Screenshots: web build, done without touching tracked files.**
- Both apps were copied to the scratchpad. Each copy got a scratch-only `lib/preview_main.dart` that overrides the providers with fake data, and was built with `flutter build web --no-pub --no-web-resources-cdn -t lib/preview_main.dart`.
- The builds were served on localhost and captured in headless Chrome (Playwright, `channel: 'chrome'`) at 390×844 @2x. No console errors.
- Screenshot folder: `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/apps-partner-travel/shots/`
  - partner: login, home EN/AR, orders, order EN/AR, listings, finance, notifications, loading, empty
  - travel: login, dashboard EN/AR, bookings, booking EN/AR, finance, notifications, loading
- Contact sheets: `…/apps-partner-travel/contact-partner-1.png`, `contact-partner-2.png`, `contact-travel.png`.
- Tap interactions were not exercised on a device: no emulator in this environment.

## 6. Stopped for preservation
- Partner "Profile → More" list (M-P1) and de-emphasising quick links by `vendor_type` (M-P3) both change what is shown, so they were not done.
- Partner Finance hero shows no currency code when `authProvider.admin` is null. This is unchanged behaviour of `MoneyFormatter`; it is only visible in the scratch harness.
- Travel `InfoRow` keeps its `Expanded` label (values start mid-row). Changing the label/value flex would alter every detail screen's wrapping, so it was left.
- Partner and travel dark canvases (`#1A1F2E` / `#0F1724`) are kept. Figma uses the file's `Nawy/Dark` tokens; aligning code to them is M-X12.

## 7. Follow-ups / needs owner approval (out of this stream's scope)
- **M-X2 / M-P4:** bundle Cairo (pubspec `fonts:`) and drop partner's hard-coded `'Roboto'`. Today Arabic falls back to the platform font. The Figma frames show the target (Cairo/Inter).
- **M-X3:** `packages/nawy_ui` shared package. The two new `ui_kit.dart` files are written so they can move into it (no app imports beyond `app_theme.dart`).
- **M-X5:** a unified status → tone map across apps. Colour maps were deliberately left as they are (travel still uses `Colors.orange` for `sold_out`/`paused`).
- **M-X12:** `NawyColors.dark` palette replacing the per-app navy surfaces.
- Travel identity accent `#38BDF8` has no Figma variable (it is hard-coded on the active tab in the frames). A `bg/identity-travel` token could be added to "01 Design System" by the lead.

## 8. Known issues
- Pre-existing partner analyzer issues (35: infos plus 2 unused-import warnings in `transfer_detail_screen.dart` and `test/widget_test.dart`) are untouched.
- The skeleton's pulse animation runs only while the first page loads. It is not run in `flutter test` (no tests changed).
