# Stream: carrier-delivery (Supervisor + Delivery panels)

Date: 2026-12-02. Strict Preservation Mode. No controllers, routes, lang files, models, JS logic or migrations were touched. `resources/js/delivery/app.js` is unchanged.

## 1. Files changed (and why)

### Supervisor (carrier) panel
| File | Change |
|---|---|
| `resources/views/layouts/carrier.blade.php` | The white top nav is replaced by a **slate-800 sidebar rail** (264 px) with an amber `#D97706` identity: amber brand tile (an SVG truck instead of the 🚚 emoji), an amber active bar and an amber active icon. Below `lg` the rail becomes a drawer: the burger and close button use the existing Alpine `menu` flag (moved to `<body>`), the overlay closes it, and so does Esc. The white top bar holds the bell, the EN/AR dropdown (same two POST forms) and Logout (same form). The flash messages are now rounded alerts inside `<main>`. Fonts are Inter + Cairo from Google Fonts (they were Cairo only, from bunny). `theme-color` is slate. Permission conditions, active-route patterns and link targets are byte-identical. |
| `resources/css/redesign/carrier.css` | Rail/nav/drawer styles (logical, RTL-mirrored), underline report tabs, tabular numerals and header tracking for tables, KPI tile classes. |
| `resources/views/carrier/partials/_badge.blade.php` (new) | A status chip with a **literal class map** (amber, blue, indigo, purple, emerald, red, gray → `bg-*-100 text-*-700` + dot). This replaces every interpolated `bg-{{ $c }}-100 text-{{ $c }}-700`, which Tailwind 4 cannot see. **The colours are the same as before**: every view keeps its own status→colour map unchanged. |
| `resources/views/carrier/reports/_tabs.blade.php` (new) | The six report tabs, which were copy-pasted verbatim in six views (verified identical with `diff`). They are now one include with the same routes and the same `routeIs('…*')` active patterns. |
| `carrier/dashboard.blade.php` | Ops hierarchy. The header has shortcuts: **Unassigned** (teal primary, gated by `view_orders` exactly like the nav) and **Performance / SLA** (secondary, gated by `view_reports`). The 5 KPI tiles keep the same five values but are re-ordered by urgency: Pending (amber "attention" state when > 0), In progress, Delivered today, Active agents, Total agents. The tile colours use a literal class map (same hues). |
| `carrier/{agents,assignments,supervisors,reports}/**` | Mechanical, verified by script: **51 `text-right` → `text-start`**. **29 `text-left` → `text-start` on `<th>` / `text-end` on action `<td>`**: report headers were `text-left`, which misaligned them in AR. **128 indigo → brand-teal `primary-*`** for actions, focus rings and links. Table cells are denser: `px-6 py-3` / `px-4 py-3` → `px-4 py-2.5`. H1s are `font-bold` (not `font-black`). KPI numbers are `font-bold tabular-nums`. Back arrows mirror in RTL (`rtl:rotate-180`). The "Details ←" arrow mirrors in LTR. Both Excel export buttons are `btn-secondary` (same href). 10 interpolated badges → `_badge` include; 3 interpolated KPI/rating colours → literal maps. |
| `carrier/auth/login.blade.php` | Split layout: a slate identity panel on desktop and a teal primary button. Same form, fields and POST target. The email input has `dir="ltr"`. |

### Delivery panel
| File | Change |
|---|---|
| `resources/views/layouts/delivery.blade.php` | **Light theme** with the green `#16A34A` identity: a white header (which also fixes the light-styled bell sitting on a dark bar), a green brand tile and the `delivery.auth.brand_name` chip. **Inter + Cairo** are loaded (Figtree had no Arabic glyphs). **Pinch-zoom re-enabled**: `maximum-scale=1, user-scalable=no` removed and `viewport-fit=cover` kept. The ~200-line inline `<style>` moved to `delivery.css` with the same selectors. `<body class="delivery-app">` is the scoping wrapper. The COD banner is restyled as amber; its link, query and `dir` are unchanged. **Bottom bar:** see §2. |
| `resources/css/redesign/delivery.css` | Every panel style is scoped under `.delivery-app`. **The `.nav-item` collision is fixed by scoping** (`.delivery-app #bottom-nav .nav-item` resets the global padding, radius and hover from `components.css`); no classes were renamed. The light palette keeps every selector: `.d-card`, `.btn-action`, `.btn-yellow\|blue` (now brand teal, the state-machine primaries), `.btn-green\|red\|outline`, `.chip` + `.chip-{assigned…failed}` + new `.chip-cancelled`, `.chip-cod-*`, the `.toggle-*` thumb (RTL-aware), `--nav-height` and `--safe-bottom`. New presentational classes: `.d-more-*`, `.d-action-bar`, `.d-sheet-overlay`, `.d-input`, `.d-section-title`, `.d-map-placeholder` and `.pb-safe` (used by the fail sheet but never defined before). |
| `delivery/assignments/show.blade.php` | **Sticky bottom primary action**: the Accept, Mark picked up and Confirm delivery buttons are each wrapped in `.d-action-bar` (fixed above the tab bar, max 480 px). The `#deliver-form` id, `@click`, `:disabled` and `:class` are unchanged. **OTP row wrapped in `dir="ltr"`** (presentation only). The OTP inputs keep `.otp-digit` and are styled by CSS. **Map placeholder:** `#route-map` and `#map-placeholder` are kept, but the never-ending "📍 Loading map…" is restyled honestly as "Map · Unavailable" using existing keys (`delivery.nav.map` + `carrier.agents.unavailable`). Logical spacing (`ms-4 border-s ps-7`, `-ms-1`) is used, the back chevron mirrors in RTL, and tap targets are ≥ 48 px. The fail sheet uses `.d-sheet-overlay` instead of the inline `left:50%; transform` style. x-text translations that were inside single quotes now use `Js::from()`, which makes apostrophes safe and renders identically. Emoji in the labels are replaced by SVG icons. The inline `<script>` is untouched. |
| `delivery/dashboard.blade.php` | Light cards. The availability status uses a dot instead of the 🟢/⚫ emoji, and the toggle button is ≥ 48 px with `aria-pressed` (its Alpine `x-data`/`toggle()` is unchanged). The x-text strings use `Js::from()`. Empty states and quick tiles use SVG icons. The order number has `dir="ltr"`. |
| `delivery/{assignments/index,assignments/_card,earnings,wallet,cod-settlements,profile}` | Dark → light class mapping (scripted, then reviewed by hand): `text-white` is kept only on coloured buttons. Logical props: `ml-2`→`ms-2`, `text-right ml-3`→`text-end ms-3`. The double `mx-4` padding on wallet is removed. The wallet balance hero is solid green. Inputs → `.d-input` (16 px, so iOS does not zoom on focus). The submit buttons → `btn-action btn-yellow` (teal). Emoji → SVG. COD's inline `.chip-cod-*` colours moved to `delivery.css`; `.settlement-row` / `.delivery-rows` are left in place (dormant, documented). |
| `delivery/auth/login.blade.php` | Light, with green identity and a teal button. `dir` is added to `<html>` (it was missing, so AR rendered LTR). Pinch-zoom is enabled and Inter + Cairo are loaded. The phone input has `dir="ltr"`. Same form and fields. |

## 2. Nav mapping

### Supervisor (top nav → slate sidebar). The same users see the same items.
| Original item | Route name | Original position | New group (sidebar) | Condition (unchanged) | Same users? |
|---|---|---|---|---|---|
| Home | `carrier.dashboard` | top nav 1 | Operations | auth | yes |
| Unassigned | `carrier.assignments.unassigned` | top nav 3 | Operations | `hasPermission('view_orders')` | yes |
| Assignments | `carrier.assignments.index` (+`.show` active) | top nav 4 | Operations | `view_orders` | yes |
| Agents | `carrier.agents.index` (`agents.*` active) | top nav 2 | Team | none | yes |
| Supervisors | `carrier.supervisors.index` | top nav 5 | Team | `manage_agents` | yes |
| Reports | `carrier.reports.index` (`reports.*` active) | top nav 6 | Reports | `view_reports` | yes |
| Bell / EN-AR / Logout | `carrier.notifications.*`, `carrier.locale.switch`, `carrier.logout` | top nav | top bar | unchanged | yes |
| Report tabs ×6 | `carrier.reports.{orders,earnings,payouts,cod-settlements,performance,claims}` | pasted in 6 views | `_tabs` include | unchanged (`view_reports` via controller) | yes |

The groups are separated by dividers without text labels, because there are no `carrier.nav.group_*` lang keys and lang files are outside this stream.

### Delivery (7 bottom tabs → 4 tabs + "More" sheet). Every destination is one tap from the bar or one tap from the sheet.
| Original tab | Route | New place | Active rule |
|---|---|---|---|
| Home | `delivery.dashboard` | tab 1 | unchanged |
| My Deliveries | `delivery.assignments.index` | tab 2 | unchanged |
| Earnings | `delivery.earnings.index` | tab 3 | unchanged |
| Wallet | `delivery.wallet.index` | tab 4 | unchanged |
| My COD Payments | `delivery.cod-settlements.index` | More sheet | unchanged (+ "More" tab highlighted) |
| Map | `delivery.dashboard#map` (same href) | More sheet | unchanged (`delivery.map`, never matches; as before) |
| Profile | `delivery.profile.index` | More sheet | unchanged (+ "More" highlighted) |

"More" uses the existing `admin.more` key ("More" / "المزيد"). All 7 links stay inside `#bottom-nav`. The COD banner still links to COD payments directly. Labels are 11 px, wrap to 2 lines instead of truncating, and each tab is 78 × 64 px at 390 px.

## 3. Preservation checklist (results)
- Functional-hook diff (script `preserve.py`: ids, `name`, form `action`, `route()`, `hasPermission()`, `onclick`, `@click`, `x-data`, `x-model`, `data-*`, JS function names, `getElementById` / `querySelector` targets, JS-used classes), HEAD vs now, for every changed view:
  - **Nothing was lost.** The only additions are the presentational ones listed above:
    - `#carrier-sidebar`, `#delivery-more-sheet`
    - the `menu = false` / `more` toggles
    - the two dashboard shortcut links (same permission gates as the nav)
  - The `.nav-item` count went from 7 to 5 because 3 destinations are now `.d-more-link`, still inside `#bottom-nav`.
- The carrier JS globals and ids from the audit are kept. They were exercised in a browser: `openEditModal` / `.btn-edit-agent` / `#edit-agent-modal`, which opens prefilled and closes via `#edit-agent-cancel`; `.btn-reset-password` / `#reset-password-modal`; `#btn-edit-agent` on agent show. `openReassignModal` / `openAssignModal` markup is untouched (there is no assignment data to click through).
- Delivery: `#app-shell[x-data=deliveryApp()]`, `@availability-changed.window`, `#app-header`, `#page-content`, `#bottom-nav`, `--nav-height`, `window.DeliveryLocation`, `window.toggleAvailability`, `.otp-digit`, `#otp-inputs`, `#otp-combined`, `#deliver-form`, `#cod-amount-input`, `#route-map`, `#map-placeholder`, `assignmentActions()` and `.chip-{status}` are all kept.
  - The availability toggle round-trips (off→on→off; the test agent's state is restored).
  - Typing 123456 fills the boxes left-to-right in **both** EN and AR (x = 37…307). `#otp-combined` becomes `123456` and `#deliver-form` enables.
- Echo: the carrier bell (`carrier-supervisor.{id}`) and the delivery bell (`delivery-agent.{id}`) are still rendered. The carrier layout now renders **one** bell instead of two (the mobile + desktop duplicates; same component, same channel).
- HTTP: every sidebar, tab, More-sheet and report-tab link returns < 400 in EN and AR at 1440 and 390. The 80-page sweep shows no page errors and no horizontal overflow; the only console noise is the local Reverb `ws://localhost:8080` refusal.

## 4. Screenshots
Everything is in `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/carrier-delivery/`:
- `before/` and `after/`: `{carrier,delivery}{page}-{en,ar}-{1440,390}.png` for all 14 carrier pages, 6 delivery pages and both logins, plus `report.json`.
- `after/delivery-more-sheet-{en,ar}-390.png`
- `after/delivery-show-{assigned,accepted,delivered}-{en,ar}-390.png`
- `after/delivery-show-picked_up-{otp,viewport}-{en,ar}-390.png`
- `after/delivery-show-fail-sheet-{en,ar}-390.png`
- `after/carrier-drawer-{en,ar}-390.png`
- `after/carrier-agents-edit-modal-en-{1440,390}.png`
- `after/carrier-agent-show-en-{1440,390}.png`

The assignment-detail states were rendered by `render.php` with an **unsaved, in-memory** assignment (no DB writes) and served under the delivery origin. This was needed because the test agent has no assignments.

Scripts: `shoot.cjs` (sweep), `interact.cjs` (interactions), `modals.cjs`, `preserve.py`, `render.php`.

## 5. Test accounts (local DB only)
These were created through tinker with the existing models:
- the shipping company "Redesign QA Carrier" (active)
- supervisor `redesign-supervisor@example.test` with all 4 permissions
- delivery agent phone `+971500000903` (third_party, motorcycle, same company)

The credentials are appended to `backend/tests/admin/.auth/e2e-credentials.env` under `# Added by redesign carrier-delivery` as `CARRIER_TEST_EMAIL/PASSWORD` and `DELIVERY_TEST_PHONE/PASSWORD`.

## 6. Stopped for preservation
- **Duplicate OTP handler: kept.** It is **proven to double-bind.** Instrumenting `addEventListener` counts **12** `input` listeners on the 6 `.otp-digit` boxes: one set from `resources/js/delivery/app.js` (`DOMContentLoaded`, which dispatches an unused `otp-ready`) and one from the inline script in `assignments/show.blade.php:482-510`, which feeds Alpine. Both run on every keystroke. The result is idempotent today (same focus target, same value). Removing either path changes JS behaviour, so neither was removed; see Needs owner approval.
- Duplicate modals (edit agent / reset password in `agents/index` + `agents/show`; reassign in `assignments/index` + `show`) were **not** extracted into partials. Their inline JS differs: index builds `/assignments/${id}/reassign` by hand while show uses `route()`. A shared partial would invite "unifying" that JS. They are only restyled in place (teal primaries).
- The `.btn-yellow` / `.btn-blue` names were kept even though they now render brand teal. They are built dynamically on the dashboard (`$actionColor`).
- Wallet withdrawal and profile forms: only the classes changed; the fields, `name`s, `required`/`max` and actions are identical.

## 7. Needs owner approval
1. **Remove one OTP binding path.** Recommended: drop the `app.js` block, whose `otp-ready` event has no listener, and keep the inline Alpine bridge.
2. **Real map** for `#route-map` (there is no map library today). Alternatively, an "Open in Maps" deep link built from `shipping_address_snapshot`. The Map tab (`dashboard#map`, which has no `#map` anchor and never shows as active) could also become that link or be removed.
3. **Lang keys** (lang files are outside this stream):
   - carrier sidebar group labels (Operations / Team / Reports)
   - a proper `delivery.assignments.map_unavailable` (today it is `delivery.nav.map` + `carrier.agents.unavailable`)
   - `delivery.nav.more` (today `admin.more` is reused)
   - shorter AR label for "مدفوعاتي النقدية"
4. Carrier dashboard data:
   - an **unassigned-shipments count** (badge in the nav and a KPI)
   - **agents online** (`is_available`)
   - **late / SLA** today (on-time %)
   - failed today
   - COD outstanding

   Each needs an additive read-only query in `DashboardController` or a view composer. Today the dashboard links to Unassigned and Performance instead.
5. Show `sub_order_number` instead of `substr($a->id,0,8)` on the carrier dashboard and assignments tables (needs eager loading).
6. Expose the existing agents `?search=&status=&export=` and earnings `?export=` as UI.
7. The pending-count badge on the "My Deliveries" tab needs a layout query.
8. `<x-notification-bell>`: its "View all" link falls back to `/notifications`, which 404s on delivery (there is no `delivery.notifications.index`). This is a lead-owned component and route.
9. Language switch on both login pages (the routes exist, but a POST form on a guest page is new UI).
10. The COD expected amount is shown as `number_format($expectedCodCents, 2)` (name says cents, value is major units). This is display only; flag it to the backend.

## 8. Known issues
- **E2E specs assert the old styling.**
  - In `tests/carrier/02-nav-navigation.spec.ts`, the active nav link is expected to have `text-indigo-600`. It now has `.is-active` + `aria-current="page"`.
  - In `tests/delivery/02-tab-navigation.spec.ts`, Profile and Map are clicked directly in `#bottom-nav`. They are now in the More sheet: still inside `#bottom-nav`, but they need a tap on "More" first.
  - Both specs already used stale labels ("Orders") before this change. QA should update the selectors (not run in this stream).
- The carrier `/notifications` page (shared `NotificationController`) returned a 500 once in the *before* sweep (AR/390) and 200 everywhere after. It looks intermittent and is not caused by this stream.
- The `reports/performance` Chart.js line colour is still indigo `#6366f1` (inline JS config). It was left alone.
- Concurrent `npm run build`s by other streams rotate asset hashes. A page loaded during a rebuild can briefly 404 its CSS. Re-run the sweep if a screenshot looks unstyled.
