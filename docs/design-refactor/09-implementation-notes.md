# 09 — Technical Implementation Notes

How the redesign is wired, so developers can extend it without breaking preservation guarantees.

## 1. Backend panels (Laravel Blade + Tailwind 4 + jQuery)

### 1.1 Token layer — `backend/resources/css/app.css`
- `@theme` now defines `--color-primary-50…950` as the Nawy teal ramp (600 = `#06807F`, 800 = `#11535F`) and overrides Tailwind's `--color-gray-50…950` with a brand-tinted neutral. Every existing `bg-primary-*`, `text-gray-*`, `border-gray-*` utility in the 857 Blade views followed automatically — no markup change needed.
- Added `--color-brand-yellow/-soft`, `--color-brand-coral`, `--color-brand-purple`, softer `--shadow-*`, `--radius-lg 10px / -xl 14px / -2xl 16px`.
- Semantic `success/warning/danger` ramps unchanged (status colours stay recognisable).

### 1.2 Presentation layer — `backend/resources/css/redesign/*.css`
Imported at the end of `app.css` (after `components.css`), one file per owner:

| File | Owner | Scope |
|---|---|---|
| `shell.css` | lead | Admin shell under `body.nawy-admin` (rail, top bar, content width), shared refinements of `.btn-*`, `.form-*`, `.table-base`, DataTables, `.modal-*`, SweetAlert2; **defines classes that views used but were never defined**: `.btn-xs`, `.btn-warning`, `.btn-outline`, `.btn-danger-outline`, `.badge-success/-warning/-danger/-info/-primary/-gray/-secondary` |
| `partner.css`, `portal.css`, `pos.css` | partner stream | vendor shell, onboarding funnel, POS |
| `marketer.css`, `travel-agency.css` | marketer-travel stream | rails, drawers |
| `carrier.css`, `delivery.css` | carrier-delivery stream | supervisor rail, phone-first delivery |
| `page-builder.css` | page-builder stream | editor workspace |

Rules: never `display:none` an element that was visible; never rename selectors JS uses (lists in `audit/A–E §8`); prefer logical properties.

### 1.3 Admin navigation IA — `app/Services/NavigationService.php`
- `buildAdminNavigationGroups()` = the original menu definition (renamed from the body of `adminNavigation()`; items untouched).
- `applyAdminInformationArchitecture()` re-buckets the **same item arrays** into 16 groups via a route→group map; unmapped items stay in a group with their original label (safety net); 9 orphaned pages get entries whose `permission` equals their route middleware permission.
- `adminNavigation()` = `filterByPermissions(applyAdminInformationArchitecture(build…))`.
- `firstAccessibleAdminUrl()` deliberately uses the **original** order.
- Labels: `lang/{en,ar}/admin.php` → `nav.ia_*`.
- Proof script: `docs/design-refactor/evidence/navcheck.php` (`php artisan tinker --execute "require '<path>';"`), output in `evidence/admin-nav-preservation.txt`.
- To move an item: edit only the `routes` arrays in `applyAdminInformationArchitecture()`; rerun the proof script.

### 1.4 Icons — `resources/views/components/heroicon.blade.php`
22 names used by menus but missing (all rendered as `cube`) were added with Lucide outline glyphs (ISC licence) on the same 24 grid.

### 1.5 JS (presentation only)
- `resources/js/admin/dashboard.js`, `admin/vendors.js`: revenue chart colour sky → teal.
- Drawer toggles added by streams reuse existing hooks (see each `impl/*.md`).

### 1.6 Views touched by the lead
`layouts/admin.blade.php` (theme-color, `nawy-admin` body class), `layouts/partials/topbar.blade.php` (logical `ms-auto`, language labels instead of flag emoji), `admin/auth/login.blade.php` (brand panel + ComfyUI art; form unchanged), `partner/partials/sidebar.blade.php` (two group-label keys, `lang/{en,ar}/partner.php` `nav.group_*`).

### 1.7 Build
`cd backend && npm run build` (assets are not committed). During the project builds ran under a `flock` to avoid concurrent Vite runs.

## 2. Storefront (Next.js 16)
- `app/[locale]/globals.css`: brand teal is the single primary; legacy `blue*` variable names kept as aliases → teal, so classes didn't need renaming. Fonts: Inter (EN) / Cairo (AR).
- Feature changes are presentation-only (see `impl/storefront.md`): `features/noon/marketers-list`, `marketer-profile`, `features/classified/*`, `features/noon/size-guide`, header/mega menu/bottom nav, shared product-card style class.
- Copy: classifieds strings `sellAnything`, `openSooqWatermark*` in `locale/{en,ar}.json` rebranded to Nawy (keys unchanged).
- Checks: `npx tsc --noEmit`, eslint on changed files.

## 3. Flutter
Operator apps (`partner_app`, `delivery_app`, `carrier_app`, `travel_app`): only `lib/core/theme/app_theme.dart` + a few colour literals replaced by theme constants of the same role; `partner_app` `AppTheme.rating` (brand yellow) for stars. No navigation/API/state/pubspec changes. See `impl/mobile.md`.

## 4. Assets
`backend/public/images/redesign/{empty-states,signin}/`, `frontend/public/images/redesign/{empty-states,templates,storefront}/` (AVIF + WebP). Sources, prompts, workflow JSON and regeneration steps: [06-visual-assets.md](06-visual-assets.md).

## 5. Deploy notes
No migrations, no new `.env` variables, no new dependencies. Run `npm run build` in `backend/` and `frontend/`. Clear view cache (`php artisan view:clear`) after deploying Blade changes.
