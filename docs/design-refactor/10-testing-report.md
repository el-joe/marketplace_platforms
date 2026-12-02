# 10 — QA / QC testing report (UI/UX redesign)

Date: 2026-12-02. Tester: senior QA stream. **Read-only.** No application code, tests, routes or data were changed. Pest/PHPUnit were not run. Only normal GET page loads were made, plus non-destructive UI interactions. The one exception is the session-only locale switch (`POST /locale/switch`) and the portal `GET /country/*` and `/language/*` links, which change session state only.

Scratch artefacts are in `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/qa/` (abbreviated below as `QA/`):
- scripts: `common.mjs`, `crawl.mjs`, `visual.mjs`, `interact.mjs`, `mt.mjs`, `pinv.mjs`, `cd.mjs`, `pb.mjs`, `storefront.mjs`, `ovf.mjs`
- crawl results: `crawl/<panel>-<loc>.json`
- screenshots: `shots/<panel>/`, `shots/interact/`, `shots/page-builder/`, `shots/storefront/`
- contact sheets: `sheets/`
- fresh route list: `routes-now.json`

## 1. Scope
| Area | URL | Login used |
|---|---|---|
| Admin | http://admin.noon.localhost:8099 | `ADMIN_TEST_*` |
| Vendor | http://partner.noon.localhost:8099 | `VENDOR_TEST_*` |
| Seller portal | http://portal.noon.localhost:8099 | guest (public onboarding funnel) |
| POS | http://pos.noon.localhost:8099 | QA cashier from `QaInStoreLoyaltySeeder` |
| Marketer | http://marketer.noon.localhost:8099 | `MARKETER_TEST_*` (influencer) |
| Travel agency | http://travel-agency.noon.localhost:8099 | `TRAVEL_AGENCY_TEST_*` (owner) |
| Supervisor | http://carrier.noon.localhost:8099 | `CARRIER_TEST_*` |
| Delivery | http://delivery.noon.localhost:8099 | `DELIVERY_TEST_*` |
| Page builder | admin `/page-builder` | admin |
| Storefront | http://localhost:3000 (`/uae-en`, `/uae-ar`) | guest |

## 2. Environment
- Local Laravel (`:8099`) and Next.js dev (`:3000`), MySQL `marketplace_platform_live` (local).
- Headless Chrome via `playwright` from `backend/node_modules` with `channel: 'chrome'`.
- Viewports: 1440×900 and 390×844.
- **Known environment noise (ignored):**
  - Reverb WebSocket `ws://localhost:8080` refused.
  - Laravel Boost `/_boost/browser-logs`.
  - Google Maps API key error on the storefront.
  - Transient "Vite manifest not found" 500s while other streams ran `npm run build`. One of these broke the first marketer login attempt; the rerun was clean.

## 3. Method
1. **Navigation crawl** (`crawl.mjs`):
   - Logged in, switched locale, and opened the panel home.
   - Collected every `<a href>` inside `aside`, `nav`, `header`, `#sidebar`, `#topbar`, `[role=menu]`, `#ta-sidebar`, `#ta-topbar` and `footer`. Collapsed groups, the account dropdown and the More sheet are in the DOM, so every link is included whether or not it is open.
   - Requested each link with the session cookies, following redirects, and recorded the final status.
   - Classified each failure as pre-existing or regression from `storage/logs/laravel.log`, `git diff` against HEAD, the stream "before" sweeps and the route diff.
2. **Visual sweep** (`visual.mjs`):
   - Pages: dashboard + 3 lists + 1 form per panel, in AR and EN, at 1440 and 390, as full-page screenshots.
   - Automated checks: `dir`, horizontal overflow (`scrollWidth − innerWidth`) with the offending elements, raw translation keys (`admin.` / `partner.` / `nav.` …), console errors and page errors.
   - Contact sheets were reviewed by eye.
3. **Interactions** (`interact.mjs`, `mt.mjs`, `pinv.mjs`, `cd.mjs`, `pb.mjs`): see §6.
4. **Storefront** (`storefront.mjs`): 10 pages × AR/EN × 1440/390, plus the size-guide sheet open/close.
5. **Route diff**: `baseline/routes-before.json` against a fresh `php artisan route:list --json`.

## 4. Navigation reachability results
"Links" = unique nav/topbar/account/footer hrefs on the panel home. Results were identical in AR and EN.

| Panel | Links | OK (<400) | Failing | Failing links, cause, classification |
|---|---|---|---|---|
| Admin | 161 | 137 | 24 | **23 × Documentation sub-pages** (`/docs/panels/*` and `/docs/features/*`): 404, or 500 for `travel` and `classifieds`. The URL never reaches `DocsController`. The request falls through to the domain-less storefront routes in `routes/web.php` (`{country}/classifieds`, `{country}/travel` …), which gives `Unknown column 'slug'` on `countries` / `Missing parameter: package`. `/docs` itself is 200. Route definitions are identical to the baseline and the items were already in HEAD `NavigationService` → **pre-existing**.<br>**1 × "Switch to Vendor"** (account menu) → `/api/vendor/v1/dashboard` 401. The href is `route('vendor.dashboard')`, an API route; the line is the same in HEAD `topbar.blade.php` → **pre-existing**. |
| Vendor (partner.) | 48 (47 requested + 1 `#` anchor) | 46 | 1 | `/warranty-claims` 500: `Unknown column 'name'` on `products` (controller query) → **pre-existing** (also in the partner stream report). |
| Seller portal | 15 | 15 | 0 | — |
| POS | 3 | 3 | 0 | — |
| Marketer | 29 | 29 | 0 | — |
| Travel agency | 20 | 18 | 2 | `/finance/wallet` 500: `balance on null` in `travel-agency/finance/wallet.blade.php`; the test agency has no wallet row → **pre-existing** (in the stream's before sweep).<br>`/bank-accounts` 404: feature flag `travel_agency_bank_accounts` is off; the link was visible before → **pre-existing** (owner decision pending). |
| Supervisor (carrier.) | 7 (+6 report tabs, checked separately) | 7 (+6) | 0 | — |
| Delivery | 8 (incl. More sheet) | 7 | 1 | `/notifications` 404 ("View all" in the shared `<x-notification-bell>`; delivery has no `notifications.index` route) → **pre-existing** (stream report §7.8). |

**No navigation regression.** Every failing link fails for a backend or routing reason that is independent of the redesign.

## 5. Visual sweep
Pages swept (AR + EN × 1440 + 390), all HTTP 200, `dir` correct, no raw translation keys, no console or page errors:
- Admin: `/`, `/orders`, `/products`, `/customers`, `/coupons/create` (`shots/admin/`)
- Vendor: `/dashboard`, `/orders`, `/listings`, `/inventory`, `/profile` (`shots/partner/`)
- Marketer: `/`, `/orders`, `/listings`, `/campaigns/active`, `/profile` (`shots/marketer/`)
- Travel: `/`, `/bookings`, `/inquiries`, `/packages`, `/packages/create` (`shots/travel/`)
- POS: `/`, `/sales`, `/shift/close` (`shots/pos/`)
- Portal: `/join`, `/how-it-works`, `/pages/about-us`, `/vendors/register` (`shots/portal/`)
- Supervisor: `/`, `/assignments`, `/agents`, `/reports/orders`, `/reports/performance`, `/agents/create` (`shots/carrier/`)
- Delivery: `/`, `/assignments`, `/earnings`, `/wallet`, `/cod-settlements`, `/profile` (`shots/delivery/`)

The contact sheets (`QA/sheets/*-1440.png`, `*-390.png`) show:
- consistent shells
- correct RTL mirroring: rails on the right in AR, chevrons and drawers mirrored
- Inter / Cairo fonts
- teal primaries
- no unstyled pages

### Issues found
| # | Page | Width / locale | Finding | Classification |
|---|---|---|---|---|
| V1 | Marketer `/profile` | 390, EN + AR | Horizontal page scroll of **177 px** (EN) / 169 px (AR). The "Public profile link" block (QR + URL `<code>` + Copy button) does not shrink: `div.flex-1.space-y-2` has no `min-w-0`, so the long URL pushes the Copy button off-card. Screenshot: `QA/shots/marketer/en-390-profile.png`. | **Regression (layout, minor).** The markup is old, but the stream's before/after sweeps both report no document overflow. The new `#mk-*` shell no longer contains it, and the page now scrolls sideways. |
| V2 | Supervisor `/reports/performance` | 390, EN | Horizontal page scroll of **57 px**. The header row `div.mb-6.flex.items-center.justify-between.gap-4` holds the title and the period switcher ("Week Month Quarter Year") and does not wrap. Screenshot: `QA/sheets/cperf.png`, `QA/shots/carrier/en-390-reports_performance.png`. | **Regression (layout, minor).** Header markup unchanged; stream before/after reported no overflow. Appears in the new sidebar shell. |
| V3 | Portal `/how-it-works` | 390, EN + AR | 19 px overflow from the `seller-hub` section (`portal/partials/seller-hub.blade.php`). | Pre-existing: only the colour tokens changed in that partial. Low. |
| V4 | Vendor `/orders` (DataTable) | EN | Status chips show Arabic text (`مكتمل`, `ملغى` …) in English. They are hard-coded in `resources/js/partner/orders.js:16-28`. | Pre-existing i18n bug (JS untouched by the redesign). |
| V5 | POS header | 390 | The nav row scrolls horizontally with a hidden scrollbar, so "Sign out" is cut at the edge ("Sign o…"). This is intentional per the partner report, but there is no affordance. | By design; P3 polish suggestion. |
| V6 | Vendor topbar title | 390, EN | Long titles truncate ("Manage Inv…"). | Acceptable (ellipsis). |
| V7 | Storefront | 390 | Floating "Nawy Options" / "On Air" pills overlap content (classified cards, empty states, the "Send a special request" button). | Pre-existing (same in `storefront/before/*-390.png`); the stream already lists `--z-*` re-stacking as the next step. |

## 6. Interaction results
| Panel | Check | EN | AR | Notes |
|---|---|---|---|---|
| Admin | Sidebar group expand / collapse (`.nav-group-header`, `aria-expanded`) | PASS | PASS | |
| Admin | Collapse rail (`#sidebar-toggle`) | PASS | PASS | 264 → 72 → 264 px |
| Admin | Ctrl+K menu search (focus `#sidebar-search`, filter, Esc clears) | PASS | PASS | EN: orders=6, wallet=4, voucher=1 hits. AR: الطلبات=7, المحافظ=3, القسائم=2 hits. (AR "المحفظة" gives 0 because the menu label is the plural "المحافظ"; label wording, not a bug.) |
| Admin | Language switch from the account dropdown | PASS | PASS | dir flips |
| Admin | Mobile drawer at 390 (hamburger, backdrop click, Esc) | PASS | PASS | No horizontal overflow |
| Admin | DataTables paging + search (`/activity-log`) | PASS | PASS | "1–50 of 64" → next "51–64" → search "0 of 0" |
| Admin | Modal open/close (`/classifieds/categories`, `[data-modal-open]` → Esc, then the close button) | PASS | PASS | |
| Admin | Console | clean | clean | |
| Vendor | Group toggle, collapse rail, Ctrl+K search, language pill, mobile drawer (backdrop + Esc) | PASS | PASS | Shared `layout.js` hooks |
| Vendor | Inventory table search (`#inventory-search`) | PASS | PASS | 11 rows → 1 "no results" row. Only 11 rows, so no paging. |
| Marketer | Rail at 1440 (start side), language switch, drawer at 390 (`#mk-drawer-toggle`, backdrop, Esc) | PASS | PASS | Rail on the right in AR (x = 1176) |
| Travel | Rail, language dropdown, drawer at 390 (`toggleMobileSidebar`, `#ta-backdrop`, Esc) | PASS | PASS | |
| POS | Language switch; nav row at 390 | PASS | PASS | No page overflow |
| Supervisor | Rail + active item (`aria-current`), language dropdown, drawer at 390 (burger, overlay, Esc) | PASS | PASS | |
| Delivery | Bottom bar has 4 tabs + More (each 78×64 px); the More sheet lists COD payments, Map and Profile; Esc closes it; overlay closes it; navigating to Profile from the sheet highlights More | PASS | PASS | All 7 destinations reachable. The login page `dir` and the phone input are LTR. |
| Delivery | OTP boxes LTR | static only | static only | The test agent has no assignment, so `assignments/show` could not be rendered. Markup check: `#otp-inputs` is wrapped `dir="ltr"` (`delivery/assignments/show.blade.php:218`). **Live check pending** a test assignment. |
| Page builder | See §9 | PASS | PASS | |

## 7. Storefront results (`QA/shots/storefront/`, `QA/sf.log`)
**Status and layout:**
- Pages: home, category `/electronics`, product, abaya product, `/marketers`, `/marketers?gender=female`, marketer profile `yasmin-style-profile`, `/classified`, classified listing, cart.
- 40 loads: all **200**, `dir` correct, **no horizontal overflow** at 390, no raw keys.

**Size-guide sheet** (abaya product):
- Opens in every combination: EN 1440 at the end side (x = 1056, 384 px wide), AR 1440 at x = 0, and as a full-width sheet at 390.
- Esc closes it.
- At 390 the measurement table scrolls horizontally inside the sheet (intended).

**Console errors (classified listing only, 4/4 runs):**
- 401 on `api/customer/v1/uae/wishlist/check` (guest wishlist check). Pre-existing API behaviour.
- Google Maps `ApiProjectMapError` (env key).

Together these produce the Next.js dev "1 Issue" badge. Neither comes from the redesign.

**Not testable with local data:**
- marketer store cards and A–Z: the only marketer has `gender = null`, so the list shows its empty state, as the stream reported
- tailored-measurements card

## 8. Route diff (`baseline/routes-before.json` 2,700 → current 2,713)
- **Removed: 0. Renamed: 0.**
- **Added: 13**, all from the concurrent non-redesign session:
  - `travel-agency.ai-assist.{improve,status,resolve,translate,write}` (5)
  - `admin.ai.assist.images.generate` (1)
  - `partner.api.campaign-proposals.*` (7)
- **Changed: 8**, all `admin.ai.assist.*` (`categorise`, `images/review`, `improve`, `pricing`, `status`, `suggestions/{id}/resolve`, `translate`, `write`). The only change is that `ThrottleRequests:300,60` was removed from the middleware. Same concurrent session (`ai/assist*`).
- **Redesign route impact: none.**

## 9. Supervisor, delivery and page builder (added on the lead's request)
### Supervisor (carrier.)
- Crawl: 7/7 nav links OK in AR and EN; 6/6 report tabs OK.
- Visual: 6 pages × 4 variants, all 200, no console errors.
- Interactions: all PASS (§6).
- Issue: **V2** (`/reports/performance` overflow at 390).

### Delivery
- Crawl: 7/8 OK; the failing link is `/notifications` 404 (pre-existing, bell "View all").
- Visual: 6 pages × 4 variants, all 200, no overflow, no console errors.
- Bottom bar and More sheet: all 7 destinations reachable (§6).
- OTP LTR: checked in the markup only (live check pending).
- Screens: `QA/shots/delivery/`, `QA/shots/interact/delivery-*-more-sheet.png`.

### Page builder (admin → Content & Storefront → Pages)
Run **read-only**: every non-GET request to the admin host was intercepted and aborted.
- The only request that was blocked was Laravel Boost's `/_boost/browser-logs`. **No page-builder write was attempted.**
- Opening a hero-slider block did not autosave.

| Check | EN | AR |
|---|---|---|
| `/page-builder` 200, correct `dir` | PASS | PASS |
| Existing page "Kuwait — Home" loads 22 block cards | PASS | PASS |
| Draft "ZZ PB redesign test" loads with the empty-canvas state (0 blocks) | PASS | PASS |
| Library: 21 items in 8 categories; `/` focuses `#pb-library-search`; "flash" → 3 items and "سريع" → 5 items; Esc restores 21 | PASS | PASS |
| Device toggle mobile → tablet → desktop (`.pb-shell[data-pb-device]`) | PASS | PASS |
| Properties: groups visibility, layout, media, content; group collapse toggles `aria-expanded`; Esc closes the panel | PASS | PASS |
| Shortcuts popover opens | PASS | PASS |
| 390: 3 pane tabs, library pane works, no horizontal overflow | PASS | PASS |

Screens: `QA/shots/page-builder/`. The stream's other known issues still stand: the Preview button 404s (`/preview/page/{id}`), and the stream's owner items #1–#12.

### Outdated E2E specs (expected; not edited)
These two specs predate the intentional redesign. QA did not edit or run them.
- `backend/tests/carrier/02-nav-navigation.spec.ts`: asserts that the active nav link has `text-indigo-600` (lines 8 and 45–46). It now has `.is-active` + `aria-current="page"`.
- `backend/tests/delivery/02-tab-navigation.spec.ts`: clicks Profile and Map directly in `#bottom-nav`. They now sit in the More sheet (`#delivery-more-sheet`, still inside `#bottom-nav`), which must be opened first.

## 10. Prioritised regressions (for the lead)
No functional, navigation, route or permission regressions were found. Two minor responsive layout regressions remain, both at 390 px.

1. **P2: Marketer `/profile` horizontal scroll at 390 (V1).**
   - File: `backend/resources/views/marketer/profile.blade.php:36`.
   - Fix: add `min-w-0` to `<div class="flex-1 space-y-2">`. Optionally add `flex-wrap` to the share-button row (line 46) and `min-w-0` to the `<code>` row.
   - Shell-level alternative: give the marketer content column (`#mk-content` / main) `min-w-0` + `overflow-x-clip` in `css/redesign/marketer.css`.
2. **P2: Supervisor `/reports/performance` horizontal scroll at 390 (V2).**
   - File: `backend/resources/views/carrier/reports/performance.blade.php:7`.
   - Fix: add `flex-wrap` (or `flex-col sm:flex-row`) to `div.mb-6.flex.items-center.justify-between.gap-4`.
   - Shell-level alternative: `min-w-0` / `overflow-x-clip` on the carrier main column in `css/redesign/carrier.css`.
3. **P3 (polish, optional): POS nav row at 390 (V5).** Add an end-side fade or chevron hint so the clipped "Sign out" is discoverable (`css/redesign/pos.css`, `.pos-header nav`).

### Pre-existing defects observed (not redesign; for the backlog)
- Admin docs sub-pages unreachable (23 links): routing falls through to the storefront `{country}/…` routes.
- Admin "Switch to Vendor" → API route 401.
- Vendor `/warranty-claims` 500 (SQL).
- Travel `/finance/wallet` 500 (null wallet) and `/bank-accounts` 404 (flag off, link visible).
- Delivery bell "View all" → `/notifications` 404.
- Vendor orders statuses hard-coded in Arabic (`js/partner/orders.js`).
- Portal how-it-works 19 px overflow.
- Storefront floating pills overlap content at 390.
- Storefront guest wishlist-check 401.

## 11. Regression fixes applied by the lead (after QA)
| # | Issue | Fix | Re-test |
|---|---|---|---|
| P2 | Marketer `/profile` overflowed 177 px at 390 | `min-w-0` on the flex child (`resources/views/marketer/profile.blade.php:36`) | AR + EN 390 px: overflow 0, HTTP 200 |
| P2 | Supervisor `/reports/performance` overflowed 57 px at 390 | `flex-wrap` on the header row (`resources/views/carrier/reports/performance.blade.php:7`) | AR + EN 390 px: overflow 0, HTTP 200 |
| P3 | POS phone nav row gave no hint it scrolls ("Sign out" cut off) | Trailing-edge fade mask, mirrored in RTL (`resources/css/redesign/pos.css`) | Visual polish only |

Result: **no open regressions.** Remaining failures in the crawl are pre-existing backend/data issues (listed in 11-final-report §4).
