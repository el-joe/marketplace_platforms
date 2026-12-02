# Stream report: apps-delivery-carrier (Phase 2, P2-M2 + P2-M3)

Date: 2026-12-02 · Scope: `delivery_app` (delivery agent) and `carrier_app` (shipping-company supervisor). Screen-level redesign, layout and style only. `customer_app`, `partner_app` and `travel_app` were not touched.

## 1. Figma (designed first)
Page **"15b Apps — Delivery & Carrier"** (`22:2`) in `jxBNi8Fkc8AdRNRv3X0mjc`. Node ids are in `docs/design-refactor/figma/ledger-apps-delivery-carrier.json`. No existing page or node was edited.
- It reuses the file's `Color` / `Primitives` variables, the `EN/*` (Inter) and `AR/*` (Cairo) text styles, and the `Button`, `Status Badge` and `Icon/*` components from "01 Design System". Carrier frames use the Color collection's **Dark** mode.
- New local components: `Apps/Nav Tab` (Delivery/Carrier × Default/Active), `Delivery/Task Card` (LTR/RTL), `Carrier/List Row` (LTR/RTL, icon/initials toggles) and `Apps/KPI Tile` (LTR/RTL).
- 17 frames at 390×844:
  - **Delivery (9):** Login, Home/task queue, Deliveries (Active/Completed today + skeleton state), Delivery detail with sticky action bar, Proof/OTP sheet, Earnings summary, Notifications (+ empty state). Home and Delivery detail also have an **AR-RTL** frame.
  - **Carrier (8):** Login, Monitoring dashboard, Assignments, Agents list, Agent detail, Notifications. Dashboard and Agents list also have an **AR-RTL** frame.

## 2. Files changed (+ why)
### delivery_app
| File | Change |
|---|---|
| `lib/shared/widgets/d_card.dart` | Uses a 1px border instead of a shadow (rule: border or shadow, not both). The ripple is clipped to the card. New optional `color` param for tinted cards. The old constructor still works. |
| `lib/shared/widgets/status_chip.dart` | Now a dot + label pill. The status→colour map is **unchanged**, including violet for picked_up. |
| `lib/shared/widgets/empty_view.dart`, `error_view.dart` | Icon sits in an 80px tinted circle. Retry is a 48px outlined button with an icon and calls the same `onRetry`. Constructors unchanged. |
| `lib/shared/widgets/skeleton_list.dart` (new) | Static skeleton cards for first-load states. |
| `lib/shared/widgets/section_header.dart` (new) | Section title + count pill. |
| `lib/shared/widgets/sticky_action_bar.dart` (new) | Safe-area bottom bar with a top hairline. Also contains `IconChip`. |
| `features/dashboard/dashboard_screen.dart` | Shift card: 48px icon chip, status + zone, and a **56px availability row** that uses the same `Switch` and handler. Start/End shift buttons unchanged. 2×2 KPI tiles with tinted icon chips and tabular numbers. "Pending assignments" header shows a count. Bordered location-error banner. Skeleton while loading. Logout action unchanged. |
| `features/assignments/assignments_list_screen.dart` | Skeleton while loading, bolder tab labels. Both tabs, pull-to-refresh and navigation unchanged. |
| `features/assignments/widgets/assignment_card.dart` | New hierarchy: order no. + status, recipient, 2-line address, COD pill, clock + relative time. Same fields and same `onTap`. |
| `features/assignments/assignment_detail_screen.dart` | Cards: header with a dot timeline, Customer with a 48px call button, Address with **Open in maps**, tinted COD card, Items, failure card. **The state-driven actions moved into a sticky bottom bar (M-D1).** Accept, Picked up, Confirm delivery and Mark failed use the same handlers, `_busy` logic and status conditions. Dates and phone numbers stay LTR. All handlers (`_accept`, `_pickUp`, `_confirmDelivery`, `_markFailed`, `_call`) are unchanged. |
| `features/assignments/widgets/otp_entry_sheet.dart` | Theme sheet radius (24) + drag handle, shield icon chip, 46×56 PIN boxes (still forced LTR), centred error. Same return value and validation (6 digits). |
| `features/earnings/earnings_screen.dart` | Teal "Today" hero. Day cards with a teal total, divider and rows. Dates and times LTR. Wallet and COD-settlement app-bar actions unchanged. |
| `features/notifications/notifications_screen.dart` | Rows with a 40px bell avatar and an unread dot at the end. Tap-to-mark-read and "Mark all read" unchanged. |
| `features/auth/login_screen.dart` | 72px teal brand mark, inline error panel, 52px sign-in button. Fields, validation and submit unchanged. |
| `lib/core/i18n/arb/app_{en,ar}.arb` + `gen/*.dart` | **+1 string `openInMaps`** ("Open in maps" / "فتح في الخرائط"). Nothing else changed. The generated files match `flutter gen-l10n` output (checked with `diff -rB` on a scratch copy). |

### carrier_app
| File | Change |
|---|---|
| `lib/shared/widgets/d_card.dart` | Border, 16 radius, clipped ripple. Same API. |
| `lib/shared/widgets/status_chip.dart` | Dot + label. Colour map unchanged. |
| `lib/shared/widgets/empty_view.dart`, `error_view.dart` | Same treatment as delivery, on the dark surface. |
| `lib/shared/widgets/skeleton_list.dart`, `list_row.dart` (new) | Skeleton rows. `ListLeading` (initials or truck icon in a teal circle) and `SectionHeader`. |
| `features/dashboard/dashboard_screen.dart` | Company header. Agents and Today's-assignments stats are grouped into **two cards of three stats** (same six values). Quick actions are horizontal tiles with icon chips, still inside the same `PermissionGate`s. Recent assignments use leading icons, and tap is still gated by `view_orders`. Skeleton while loading. Language + logout actions unchanged. |
| `features/assignments/assignments_list_screen.dart` | Leading icon, chevron, 40px filter chips, skeleton. Filters, unassigned action (`assign_orders` gate) and navigation unchanged. |
| `features/agents/agents_list_screen.dart` | Initials avatar, chevron, LTR email/phone, teal FAB, bottom padding so the FAB doesn't cover the last row. Search (submit), status chips and add-agent route unchanged. |
| `features/agents/agent_detail_screen.dart` | 56px avatar header with status, divider, info rows. Zone card with the same "Change zone" sheet. Emergency card. Reset password / Suspend / Activate unchanged (same handlers, same dialog). |
| `features/notifications/notifications_screen.dart` | Same treatment as delivery. Bilingual payload lookup unchanged. |
| `features/auth/login_screen.dart` | Teal brand mark, error panel, 52px button. Language button and rate-limit/401 messaging unchanged. |

## 3. Nav mapping
No navigation change. Routes, bottom-bar tabs, tab order, permission-gated tabs, `_protectedPrefixes`, quick actions and app-bar actions are identical.

## 4. Preservation checklist
- [x] No change to `*_provider.dart`, `*_repository.dart`, `api_client`, models, routers/route paths, status transition logic, `pubspec.yaml` or `pubspec.lock`. Lock and pubspec md5s are identical before and after.
- [x] Every action, button, field, tab and destination is still there. Delivery detail keeps exactly the same buttons per status; they moved to a sticky bar.
- [x] Semantic status colours unchanged (both `status_chip.dart` maps are byte-identical in their switch).
- [x] RTL: `EdgeInsetsDirectional`/`AlignmentDirectional` in all new code. Numbers, dates, phones and email stay LTR where they were rendering wrong in AR.
- [x] customer_app, partner_app and travel_app untouched. No git state changes.
- [x] **Approved new affordance:** "Open in maps" (M-D2). `url_launcher ^6.3.0` was already a dependency. It is read-only: it opens Google Maps with the coordinates (`fullAddress.latitude/longitude`, then the assignment's), or else the formatted address. If the launch fails it shows the existing `errorGeneric` snackbar. It makes no API call and changes no state.

## 5. Verification
**`flutter analyze --no-pub`** (Flutter 3.47.9, run in the repo; both apps resolve now):

| App | Before | After | New issues |
|---|---|---|---|
| delivery_app | 18 (all info) | 15 | **0** (removed 3 `unnecessary_underscores`) |
| carrier_app | 23 (all info) | 18 | **0** (removed 5 `unnecessary_underscores`) |

The phase-1 delivery lockfile caveat did not apply this time: the repo package config resolves, so no scratch resolution was needed.

**Screenshots:** I built the real screen widgets as Flutter **web** on scratch copies only. Each copy had a scratch-only `lib/preview_main.dart` that swaps in fake repositories (overrides only). Nothing tracked was touched. I captured them with headless Chrome at 390×844 @2x, and the console showed no errors.
- Folder: `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/apps-delivery-carrier/shots/`
- delivery: `home-en/ar`, `list-en/ar`, `detail-en` (picked_up), `detail-ar` (accepted), `otp-en`, `earnings-en/ar`, `notifications-en`, `login-en/ar`, `error-state-ar`
- carrier: `home-en/ar`, `assignments-en`, `agents-en/ar`, `agent-en/ar`, `notifications-en`, `login-en/ar`

There is no device or emulator run. Native rendering, the GPS pick-up flow, the camera proof flow and the external maps launch still need a manual check on a phone.

## 6. Stopped for preservation
- The COD collection and fail-reason sheets keep their own hard-coded 20px radius and layout. I left them alone because they hold form logic; recommend the same handle/radius treatment later.
- Delivery profile, wallet, withdraw, COD settlements and support screens, and carrier reports, claims, unassigned/assign sheet, supervisors and agent form, are not redesigned (out of the essential list). They pick up the new `DCard`/`StatusChip`/`EmptyView`/`ErrorView` look automatically.
- Agent "Suspend" still has **no** confirm dialog (spec suggests one, but adding it changes behaviour).
- Logout icon kept in the dashboard app bars (spec: move to Profile, needs approval).

## 7. Needs owner approval
- Confirm dialog before Suspend agent (spec §5).
- Move logout from the app bar into Profile/"Me" (M-K1).
- Bundle Cairo (M-X2). The web preview falls back to Noto, and devices use system Arabic fonts.
- Bottom-bar labels: the AR "الملف الشخصي" truncates in a 5-item `BottomNavigationBar`. Fixing it needs a theme or label change (`core/theme`, outside this brief).

## 8. Known issues
- `picked_up` shows the Info badge in Figma because the DS Status Badge has no violet tone. Code keeps violet `#7C3AED` (M-X5).
- Carrier Figma frames use Figma's Nawy/Dark tokens (near-black). The code keeps its slate `#1E2433` canvas (M-X12).
- On Flutter web, Arabic labels inside `ChoiceChip` (carrier filter chips) appear clipped at the leading edge. This looks like a web font-fallback artefact of the existing chips; verify on a device.
- Both `Paginated.fromJson` and `EarningsSummary.fromJson` throw if the API omits `meta` (`?? {}` infers `Map<dynamic, dynamic>`). This is pre-existing model code and out of scope. Found while building the preview harness.
