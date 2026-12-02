# Stream report — mobile (Flutter apps)

Date: 2026-12-02 · Scope: `partner_app`, `delivery_app`, `carrier_app`, `travel_app` (theme only) + spec `08-mobile-ux-spec.md`. `customer_app` untouched (documented only).

## Files changed (+ why)

| File | Change |
|---|---|
| `docs/design-refactor/08-mobile-ux-spec.md` | **New.** Per-app mobile UX spec (user, minimum info, essential screens → existing routes, minimum actions, navigation, states, RTL), wireframes, `nawy_ui` shared-package proposal, prioritised backlog. |
| `partner_app/lib/core/theme/app_theme.dart` | Amber `#FBBF24` → Nawy teal. New constants `brand #06807F`, `brandDeep`, `onBrand`, `border`, `accent`, radius constants. `primary` = `#3FA5A2` (primary-400, the dark-surface step of brand teal, kept for contrast on navy). Seed = `#06807F`. Buttons: teal fill + white text (was amber + navy text). Added textButton, textSelection, dialog, bottomSheet (radius 24) themes. Dark canvas, text colours, semantic colours, `'Roboto'` fontFamily unchanged. |
| `partner_app/lib/shared/widgets/primary_button.dart` | Loading spinner `Color(0xFF1A1F2E)` (dark text on amber) → `AppTheme.onBrand` (white on teal) — same role (button foreground). Added theme import. |
| `delivery_app/lib/core/theme/app_theme.dart` | IBM blue `#0F62FE` → teal `#06807F` primary; identity green `#16A34A` as `accent`/secondary (active tab). New `brandDeep`, `onBrand`, `textPrimary`, `textSecondary`, `border`, radius constants. App-bar `black87` → Nawy neutral-900; bottom-bar inactive `Colors.grey` → neutral-500. Added textButton/divider/progress/selection/dialog/bottomSheet themes. Semantic success/danger/warning and surface unchanged. |
| `delivery_app/lib/features/auth/login_screen.dart` | Hard-coded login icon `Color(0xFF0F62FE)` → `AppTheme.primary`; error text `Colors.red` → `AppTheme.danger`. Same roles. Added theme import. |
| `delivery_app/lib/features/notifications/notifications_screen.dart` | Unread dot `Colors.blue` → `AppTheme.primary` (partner/carrier already use primary for this). Added theme import. |
| `carrier_app/lib/core/theme/app_theme.dart` | Indigo `#6366F1` → teal: `brand #06807F` (button fill), `primary #3FA5A2` (foreground on slate); identity amber `#D97706` as `accent`/secondary (active tab). New `border` + radius constants; bottom-sheet radius 20 → 24; added progress/selection themes; app-bar surface tint off. Canvas/semantic colours unchanged. |
| `travel_app/lib/core/theme/app_theme.dart` | Sky `#0EA5E9` primary → `#3FA5A2` (brand teal on dark), teal-ish accent `#14B8A6` → ocean dark-step `#38BDF8` (identity `#0369A1` kept as `AppColors.ocean`). New `brand`, `brandDeep`, `onBrand`; new `AppRadius` (12/16/24, was 10/14). Buttons teal fill; added focus border, textButton, progress, selection, bottomSheet themes. |

All existing constant names (`AppTheme.primary/success/warning/error/danger/card/surface/background/textPrimary/textSecondary`, `AppColors.*`, `AppTheme.dark()/light()/dark`) are kept with the same types, so every call site compiles unchanged.

## Nav mapping
No navigation changed (no routes, tabs, menus, order or visibility touched). N/A.

## Preservation checklist
- [x] No route, screen, tab, menu item, button, field, string or permission added/removed/changed.
- [x] No API client, repository, provider, router, `_protectedPrefixes`/`PermissionGate` change.
- [x] No pubspec.yaml change; no font assets added. `pubspec.lock` md5 of all five apps identical before/after (`flutter pub get --enforce-lockfile` only; carrier succeeded without changes; delivery/travel refused and changed nothing).
- [x] Widget edits limited to 4 hard-coded colour literals replaced by the theme constant of the same role.
- [x] customer_app not touched.
- [x] Did not touch other streams' uncommitted work (partner `campaign_proposals/`, `app_router.dart`, `home_screen.dart`, `pubspec.lock`, generated plugin files; customer `features/loyalty/`).

## Verification (`flutter analyze`, Flutter 3.47.9)
| App | Result | Notes |
|---|---|---|
| partner_app | 37 issues, 0 errors; 2 warnings (unused imports in `transfer_detail_screen.dart`, `test/widget_test.dart`) — none in changed files | run in repo, `--no-pub` |
| carrier_app | 23 issues, all info; none in changed files | `pub get --enforce-lockfile` succeeded, lock unchanged |
| delivery_app | In repo: package config unresolved (lock incomplete → `--enforce-lockfile` refuses). Verified on a scratch copy with full `pub get`: 25 issues, **3 errors, all pre-existing** (`dashboard_screen.dart:180` nullable `.name`, `profile_provider.dart:17` `update` override clash, `test/widget_test.dart` `MyApp`). Identical 25 issues with my 3 files reverted to HEAD → my changes add 0 issues. Caveat: scratch resolution may pick newer package versions than the intended lock, which may cause the `update` override error. | copy at `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/mobile/delivery_app` |
| travel_app | Same lock issue in repo. Scratch copy: 2 issues (1 unused import in test), 0 errors. | `…/scratchpad/mobile/travel_app` |

No builds, no emulator/screenshot run (no device in this environment) — visual check of the new colours on device is still pending.

## Screenshots
None (no Flutter build/device run allowed in this stream).

## Stopped for preservation
- Partner rating stars use `AppTheme.primary` (previously amber, now teal). Moving them to brand yellow needs widget edits on non-`Colors.*` references → backlog M-X10.
- Delivery 34× `Colors.grey*` text/icons left as-is (neutral, low value, many files) → M-X9.
- Travel `TCard` radius 14 and dashboard image radius 14 left (hard-coded radius in widgets) → M-X11.
- Partner `fontFamily: 'Roboto'` kept (removing it changes iOS rendering) → M-P4 with Cairo bundling.
- Purple `#7C3AED` "Picked Up/Approved" status colours in delivery/carrier `status_chip.dart` left (semantic status, not brand) → M-X5.

## Needs owner approval
See `08-mobile-ux-spec.md` §7 items marked A/B. Most important: Cairo bundling + `nawy_ui` package (pubspec changes), ARB/Arabic for operator apps, travel placeholder screens + reachable logout, delivery "open in maps", customer seller page, partner campaign-proposal writes (being built by another stream) vs Phase 4 "read-only", regenerating incomplete `pubspec.lock` in delivery/travel, delivery hard-coded `api.example.com` base URL.

## Known issues
- `delivery_app` and `travel_app` `pubspec.lock` files are incomplete; `flutter analyze` cannot resolve packages in the repo until a lock regeneration is approved.
- Pre-existing analyzer errors in delivery_app (listed above).
- On dark apps the brand fill `#06807F` and foreground `#3FA5A2` are two teal steps by design (contrast); designers should mirror this in Figma `Nawy/Dark`.
