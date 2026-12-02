# Phase 2 — stream `backend-fixes` (R1–R6, R9–R11, R17, R19)

Owner approval: 12-phase-2-gap-plan §5 Q3 (2 Dec 2026). Each fix is minimal and additive. No migrations, no `.env`, no git state changes, no Pest/PHPUnit.
Scratchpad (scripts, outputs, screenshots): `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/backend-fixes/` (called `$S` below).

## Files changed
| File | Item | Why |
|---|---|---|
| `backend/app/Services/Shared/PageBuilderService.php` | R1, R6, R5 | sanitise `text_block` HTML in `hydrateBlock()`; map audience `authenticated → logged_in` in `buildSkeleton()`; new `previewSkeleton()` for the admin preview |
| `backend/app/Services/PageBuilderService.php` | R1, R2 | sanitise `text_block` HTML in `updateBlockConfig()` (on save); `withTrashed()` in `generatePageSlug()` |
| `backend/resources/js/admin/page-builder.js` | R3, R4 | flush the pending debounced save on panel close and before another block's form opens; never save a form into a different block |
| `backend/app/Http/Controllers/Admin/PageBuilderPreviewController.php` (new) | R5 | admin preview page |
| `backend/resources/views/admin/page-builder/preview.blade.php`, `partials/preview-block.blade.php` (new) | R5 | preview UI (device / audience / language switches) |
| `backend/routes/web.php` | R5 | `GET /preview/page/{page}` on the admin host (`admin.page-builder.preview`; `auth.admin`, `admin.vendor.scope`, `admin.timezone`, `admin.permission:pages.view`) |
| `backend/public/index.php` | R17 | built-in dev server path fix (see R17) |
| `backend/resources/js/delivery/app.js` | R9 | removed the duplicate OTP binding |
| `backend/resources/views/delivery/assignments/show.blade.php` | R10 | `#route-map` is now an "Open in Maps" link (ids kept) |
| `backend/resources/views/delivery/dashboard.blade.php` | R10 | `id="map"` target for the More-sheet "Map" link |
| `backend/routes/delivery.php` | R19 | `GET /notifications` → `delivery.notifications.index` |
| `backend/app/Http/Controllers/Partner/WarrantyClaimController.php` | R11 | eager-load `product:id,name_en,name_ar` (no `name` column) |
| `backend/resources/views/partner/warranty-claims/{index,show}.blade.php` | R11 | show `localized_name` (`name` was always empty) |
| `backend/resources/views/travel-agency/finance/wallet.blade.php` | R11 | empty state when the agency has no wallet yet |
| `backend/app/Http/Controllers/TravelAgencyPortal/TeamController.php` | R11 | ignore DataTables' `search[]` array in the export/text filter |
| `backend/app/Http/Controllers/TravelAgencyPortal/BankAccountController.php` + new `travel-agency/bank-accounts/unavailable.blade.php` | R11 | "not available yet" page instead of a 404 when the flag is off |
| `backend/lang/{en,ar}/delivery.php`, `backend/lang/{en,ar}/travel.php` | R10, R11 | new keys only: `delivery.assignments.open_in_maps(_hint)`, `travel.finance.wallet_not_started`, `travel.bank_accounts.unavailable_title/body` |

Not edited: NavigationService, any sidebar/topbar partial, `frontend/**`, Flutter apps, `routes/admin.php`.

## Approved behaviour changes

### R1 — stored XSS in page-builder `text_block` (security)
- **Before:** `Shared\PageBuilderService::hydrateBlock()` returned `config.content_html_*` raw. A probe block with `<img onerror>`, `<script>` and a `javascript:` link came back unchanged from `resolve()` (`$S/r1_r6_before.txt`).
- **After:** the HTML is cleaned with the project's existing `App\Support\HtmlSanitizer::clean()` on the storefront render path and on save (`updateBlockConfig`, the same pattern static pages use). Empty strings stay empty. The probe now returns `<h2 style="text-align: center">…<b>/<i>/<u>/<a target=_blank rel=noopener>/<ul><li>…<img src="x"><a>bad</a>` (handlers, script, `javascript:` removed; `$S/r1_r6_after.txt`). The on-save probe stores `<p>Hi <strong>x</strong></p><img src="x">` (`$S/r1save_r2.php`, rolled back).
- **Existing pages:** all 8 live `text_block`s (`<h2>`+`<p>`) are byte-identical after sanitising. The live `GET /api/customer/v1/kwt/home` still returns `<h2>Shop Smarter in Kuwait</h2><p>…</p>`.
- **Browser:** the admin preview of the test draft page (payload stored directly in the DB, bypassing on-save): 0 dialogs, `window.__xss` undefined after clicking the stripped link (`$S/xss.mjs`, `r1-after-preview-xss.png`).
- Note: the storefront dev server uses `frontend/.env.local` → `api.nawyweb.com`, so the local storefront doesn't read this backend. The fix is server-side, so no frontend change is needed.
- Cache: skeletons cached before the fix expire within their TTL (≤120 s).

### R2 — page slug collides with soft-deleted pages → 500
- **Before:** `generatePageSlug()` ignored trashed rows, but the `(country_id, slug)` unique index includes them. Shown with a rolled-back probe: the slug "looks free", then the insert fails with `1062 Duplicate entry`.
- **After:** `Page::withTrashed()` (the same as the existing `uniqueSlugForCountry()`). Create → soft-delete → create again gives `home-2`, then `home-3`, with no error.

### R3 / R4 — editor autosave on open / lost edit on close
- **Before** (`$S/r4_before.txt`, test draft page only):
  - A: edit a field, then click X within 700 ms → **0 requests** (edit lost).
  - B: edit the divider, then open another block within 700 ms → the divider edit is lost **and the text block gets an unrequested save** (its form fired the pending timer). This is the "opening a form autosaves" symptom; it also wrote an extra `files: null` key from Summernote's file input into that block.
  - Opening each of the 20 block forms by itself caused no saves in this build (`$S/r3_before.txt`, events logged with `r3ev.mjs` in EN/AR). So the spurious save came from the pending timer firing into the newly opened form.
- **After** (`$S/r4_after.txt`, `r3_after.txt`): A → 2 requests (config + visibility) for the divider. B → 2 requests for the **divider** and none for the text block. Opening and closing with no edit → 0. Esc → 2 (unchanged). Opening all 20 forms → 0 saves. No page errors.
- Payload shape is unchanged: same endpoints, same JSON body and key order (`{"config":{"style","color","margin_top","margin_bottom","background_color"},"change_type":"config_updated"}` before and after), same visibility form body.

### R5 — Preview button 404
- **Before:** `#preview-btn` → `/preview/page/{id}`, which had no route (404, per 10-testing-report).
- **After:** the same link (no JS change) opens an admin-only preview. It uses the storefront resolver's filtering and hydration on any page status (`previewSkeleton()`; not cached, no paid ads). It shows sections and blocks in order with title, images, item names and the (sanitised) text HTML, plus switches for device (desktop/mobile/app), audience (guest/logged_in) and AR/EN.
- **Verified:** button href → 200. The test draft page (20 blocks) and the live Kuwait home (22 blocks) render in AR/EN at 1440/390 with no overflow. A guest gets a 302 to `/login` (`$S/r5.mjs`, `r5-after-*.png`). On local data, slider/product blocks show "—" because there are no slides or products locally.

### R6 — "Logged-in only" blocks never show
- **Before:** callers pass `'authenticated'` but blocks store `logged_in`. Probe page with one `all` and one `logged_in` block: authenticated → 1 block.
- **After:** `buildSkeleton()` filters `['all','logged_in']` when the audience is `authenticated`. The cache key is unchanged (still `authenticated`), so `PageCacheService` busting still matches. Probe: guest → 1, authenticated → 2 (`$S/r1_r6_after.txt`). `vip` is still not detected (no VIP signal exists).

### R9 — delivery OTP inputs double-bound
- **Before:** each `.otp-digit` had 2 `input`, 2 `keydown` and 2 `paste` listeners (CDP `getEventListeners`; `$S/dlv_before.txt`).
- **After:** 1/1/1. The inline handler in `show.blade.php` (the one that feeds Alpine `otp`) is kept. The `app.js` copy only dispatched `otp-ready`, which nothing listens to; the removed code is kept at `$S/removed_otp_block.js`. Typing 6 digits → boxes `123456`, `#otp-combined` = Alpine `otp` = `123456` in EN/AR × 390/1440 (`$S/dlv_after.txt`).

### R10 — delivery map placeholder / Map tab
- **Before:** `#route-map` showed "Map · unavailable" (Phase 1; originally "Loading map…" forever). The More-sheet "Map" link pointed to `dashboard#map`, which had no target.
- **After:** `#route-map` (ids `#route-map` and `#map-placeholder` kept) is an "Open in Maps" card linking to `https://www.google.com/maps/search/?api=1&query=<lat,lng>` from the address snapshot (text address if there are no coordinates; "Address not available" if neither exists). The dashboard's pending-deliveries block (or its empty state) has `id="map"`. Verified in AR/EN × 390/1440 (`dlv-after-*.png`).

### R19 — delivery bell "View all" 404
- **Before:** `/notifications` → 404 (no `delivery.notifications.index`).
- **After:** the route is added in `routes/delivery.php`, using the shared `NotificationController@index`, which already supports `layouts.delivery`. The bell now resolves `route('delivery.notifications.index')` → 200 in all 4 combinations.

### R11 — vendor / travel 500s and 404
| Page | Before | After |
|---|---|---|
| Vendor `/warranty-claims` (test vendor has 2 claims) | 500 `Unknown column 'name'` (`product:id,name`) | 200. The product name now shows ("Bosch S5 Car Battery 74Ah"); before, it would have been empty because `Product` has no `name` attribute. The detail page also returns 200. |
| Travel `/finance/wallet` (agency has no packages, so no wallet) | 500 `balance on null` | 200 with a zero balance and an "opens with your first package" note. The withdraw form is hidden (the POST would refuse anyway). |
| Travel `/team/datatable` | 500 `Array to string conversion` (TeamController:128: DataTables sends `search[]`) | 200 JSON; the Team page renders its row. The export's string `search` still filters. |
| Travel `/bank-accounts` (flag `travel_agency_bank_accounts` off) | 404 | 200 "Bank accounts are not available yet" page. POST endpoints still 404 while the flag is off. Menu visibility not touched. |
Verified in AR/EN × 1440/390 (`$S/r11.mjs`, `r11_after.txt`, `r11-after-*.png`). "Before" evidence: 10-testing-report and the stack traces in `storage/logs/laravel.log`.

### R17 — 23 admin Documentation sub-pages hit storefront routes
- **Root cause (not route ordering):** `backend/public/docs/` is a real static folder with `index.html`. PHP's built-in server (`php artisan serve`) then treats `/docs/<x>` as `SCRIPT_NAME=/docs/index.html`, `PATH_INFO=/<x>`. Laravel therefore routes `/panels/admin` (404) or `features/travel` → `{country}/travel` (500). Proven with a probe router (`$S/router.php`). `Route::getRoutes()->match()` resolves every docs URL correctly, and `routes/web.php` order is fine.
- **Fix:** in `public/index.php`, only under `PHP_SAPI === 'cli-server'`, reset `SCRIPT_NAME`/`PHP_SELF` to `/index.php`, which is what nginx/Apache already do. Production behaviour is unchanged.
- **Verified:** all 28 `admin.docs.*` sub-URLs → 200 with the docs layout (before: 25×404 + 3×500; `$S/docs_before.txt`, `docs_after.txt`).
- **Routes:** current `route:list` vs `baseline/routes-after.json` (`$S/routes-compare.txt`):
  - No URI or name outside `api/vendor/v1/*` disappeared.
  - The 147 `api/vendor/v1/*` routes (48 names `vendor.*`) are gone because another session merged them into `api/partner/v1` (`routes/api_partner.php`, "merged here 2026-12-02"), not this stream.
  - This stream added only `admin.page-builder.preview` and `delivery.notifications.index`.

## Preservation checklist
- No menu item, permission, form field name, id or `data-*` changed. `#route-map`/`#map-placeholder`/`.otp-digit`/`#otp-combined` are kept. Page-builder request payloads are identical.
- No nav visibility changes (travel Bank Accounts link untouched; only the page behind it changed).
- `pint`: passes on my new/edited files where the file was clean at HEAD. `Shared/PageBuilderService.php`, `BankAccountController.php`, `routes/web.php` and `routes/delivery.php` already failed pint at HEAD (checked against `git show HEAD:`). I did not reformat them, so as not to rewrite other people's code. My added lines follow pint style.
- Assets rebuilt with `flock … npm run build` (manifest contains the new JS).

## Local test data (local DB only)
- 20 blocks (one per type, configs copied from live blocks) added to the existing draft test page "ZZ PB redesign test" (`01a23446-…`, never published). Its `text_block` holds an XSS payload to demo R1/R5. Soft-delete when done.
- One delivery assignment `01a23786-252a-7052-ba92-ca7c7a459546` (status `picked_up`) for the existing redesign test delivery agent, on the QA sub-order `01a23313-3445-…`, used to check the OTP/map screen. Delete when done.
- All probes that created pages or blocks for R1/R2/R6 ran inside rolled-back transactions.

## Stopped for preservation / not done
- `Admin\WarrantyClaimController:178` has the same `product:id,name` bug, but R11 names only the vendor page, so it is untouched.
- Summernote's hidden `<input type=file name="files">` is still collected into `text_block` config (`files: null`); it is harmless, and changing it would change the payload.

## Needs owner approval
1. **Static developer docs shadow the admin docs index on every server.** `public/docs/index.html` (internal "Developer Docs": database, routes, controllers) is served at `/docs` on *every* host. So the admin "Documentation" entry (`admin.docs.index`) shows those static pages instead of the docs index, and that internal material is publicly readable. Recommendation: move `public/docs` out of `public/` (or behind admin auth).
2. HtmlSanitizer drops `font-size`/`font-family` styles and non-`hc-*` classes from Summernote output on save. None of the current pages use them; widen `ALLOWED_STYLES` if editors need font sizes.
3. Travel Team page has horizontal overflow at 390 px (pre-existing table layout).

## Screenshots
`$S/r5-after-{test,live-home}-{en,ar}-{1440,390}.png`, `r1-after-preview-xss.png`, `dlv-{before,after}-{show,dash}-{en,ar}-{390,1440}.png`, `r11-after-*.png`, `r11-after-warranty-show-en-1440.png`.
