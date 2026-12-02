# 11 — Final Report: Nawy UI/UX Redesign (2 Dec 2026)

**Status:** done, uncommitted (no commits, pushes or deploys). Strict Preservation Mode was applied throughout: we changed how the platform looks and how users navigate it, not what it does.

- **Figma (new file):** https://www.figma.com/design/jxBNi8Fkc8AdRNRv3X0mjc — the existing "Nawy — Client Notes Dec 2026" file was not modified.
- **Docs:** `docs/design-refactor/` — [MASTER-PLAN](MASTER-PLAN.md) (decision log D1–D15), [PROGRESS](PROGRESS.md), 01–11, `audit/`, `impl/`, `evidence/`, `baseline/`.

## 1. Deliverables checklist (brief "FINAL DELIVERABLES")
| # | Deliverable | Where |
|---|---|---|
| 1 | Current-state audit | [01-current-state-audit.md](01-current-state-audit.md) + `audit/A–F` |
| 2 | Module inventory | 01 §3, `audit/A §3`, `B/C` per panel |
| 3 | Duplicate functionality analysis | [03-module-consolidation-matrix.md](03-module-consolidation-matrix.md) §1 (18 areas, classified) |
| 4 | Proposed information architecture | [02-information-architecture.md](02-information-architecture.md) |
| 5 | Consolidated navigation structure | 02 §3–9 (admin implemented; other panels in `impl/*`) |
| 6 | Panel-specific UX specs | 02 §4–9, [04-design-direction.md](04-design-direction.md) §3, Figma pages 02–07 |
| 7 | Mobile UX specs | [08-mobile-ux-spec.md](08-mobile-ux-spec.md) |
| 8 | Complete Figma design system | Figma page "01 Design System" · [05-design-system.md](05-design-system.md) |
| 9 | Hi-fi Figma designs for all panels | Figma pages 02–11 (admin AR+EN, vendor, travel, marketer, supervisor, delivery, mobile, page builder, flows, storefront) |
| 10 | ComfyUI assets | 33 finals → 134 AVIF/WebP · [06-visual-assets.md](06-visual-assets.md) · Figma illustration library |
| 11 | Page Builder design + implementation | [07-page-builder.md](07-page-builder.md), `impl/page-builder.md`, Figma page 09 |
| 12 | Reusable frontend components | Token layer + `resources/css/redesign/*`, Figma components ↔ code map (05 §2) |
| 13 | Implemented UI improvements | §2 below |
| 14 | Testing report | [10-testing-report.md](10-testing-report.md) |
| 15 | Technical implementation docs | [09-implementation-notes.md](09-implementation-notes.md) |
| 16 | Remaining issues & recommendations | §4–5 below |

## 2. What changed, per panel
| Panel | Changes (visual / navigation only) | Detail |
|---|---|---|
| **All web panels** | Brand teal replaces sky blue as `primary`; brand-tinted neutral gray; softer radius/shadows; Cairo (AR) / Inter (EN); classes used in 50+ views but never defined (`btn-xs`, `btn-warning`, `badge-*`…) now styled; 22 missing menu icons added | 09 §1 |
| **Admin** | Deep-teal rail with yellow active marker; 17 historical groups → 16 role-ordered groups; 9 orphaned working pages now in the menu (same permission as their route); language labels instead of flag emoji; teal charts; sign-in page with brand panel + ComfyUI art | 02 §3, `evidence/` |
| **Vendor (partner)** | New white rail + working mobile drawer + sticky top bar; 50 items regrouped (same routes, same conditions); detail pages keep their parent highlighted; dashboard on shared table/empty-state styles; ~20 views' off-brand buttons → teal; RTL header alignment | `impl/partner.md` |
| **Seller portal** | Sign-up wizard as a calm centred funnel with teal stepper; noon-yellow removed | `impl/partner.md` |
| **POS** | Tokens; phone-friendly header; masked modal replaces `window.prompt()` for void reason + supervisor PIN (identical request bodies) | `impl/partner.md` |
| **Marketer** | White rail, violet identity; 27 flat links → 7 creator groups; mobile drawer; dashboard tiles link to their pages; 2 URL-only pages got entries (same guard) | `impl/marketer-travel.md` |
| **Travel agency** | White rail, ocean identity; nav around the agency day; inline CSS moved to stylesheet; tiles link only when the viewer has access | `impl/marketer-travel.md` |
| **Supervisor (carrier)** | Slate rail, amber identity, grouped Operations/Team/Reports; dashboard ordered by urgency; RTL-safe table alignment (80 cells); Tailwind-4-safe status colours; report tabs as one include | `impl/carrier-delivery.md` |
| **Delivery** | Light green phone-first UI, Cairo loaded, pinch-zoom re-enabled; 4 tabs + "More" sheet (all 7 destinations one tap away); sticky primary action; OTP digits LTR in Arabic | `impl/carrier-delivery.md` |
| **Page builder editor** | 3-pane workspace: toolbar with status/save state/device widths/Publish, searchable 8-category library with thumbnails, page-like canvas with empty/loading/error states, grouped properties; keyboard shortcuts. Saved payloads byte-identical for all 20 block types | `impl/page-builder.md`, 07 |
| **Storefront** | Teal single primary (old blue names aliased); celebrity stores with search + A–Z + store cards (boutiqaat pattern); dense classifieds with attribute chips and category tree (OpenSooq pattern); "Size & fit" with highlighted row + SVG how-to-measure (boksha pattern); keyboard mega menu; sticky mobile header; 11 px nav labels; competitor name removed from classifieds copy | `impl/storefront.md` |
| **Mobile apps** | Operator apps' themes aligned to teal + identity accent, radii unified; rating stars brand yellow; spec + wireframes + backlog | `impl/mobile.md`, 08 |

## 3. Preservation evidence
1. **Routes:** `baseline/routes-before.json` (captured before any change) vs `routes-after.json` — **0 routes removed or renamed by the redesign**. Route additions/middleware changes present in the diff (`ai/assist/*`, travel `ai-assist`, `api/partner/v1/campaign-proposals*`) were made by another concurrent session (AI writing + partner app), not by the redesign; no redesign stream edited a routes file.
2. **Admin menu:** `evidence/admin-nav-preservation.txt` — every admin account (super admin, operations, marketing, combined, no-role), AR and EN: **0 original entries missing**; super admins +9 entry points; limited roles identical sets. Post-login landing unchanged (D9).
3. **Vendor / marketer / travel / supervisor / delivery menus:** item-by-item mapping tables (route, condition, old group → new group, same users) in each `impl/*.md`; before/after route sets identical.
4. **Forms and JS contracts:** streams kept every `name`, `id`, `data-*`, form action and JS hook listed in the audits (carrier/delivery verified by script; page builder by capturing autosave payloads before/after — identical incl. key order; POS by intercepted request bodies).
5. **Browser verification:** headless Chrome, AR + EN, 1440 + 390 px, per stream and by an independent QA crawl — every menu link of every panel requested: admin 137/161, vendor 46/47, portal 15/15, POS 3/3, marketer 29/29, travel 18/20, supervisor 7/7 (+6 report tabs), delivery 7/8 open; **every failure is a pre-existing backend/data issue that also fails without the redesign** (R11, R17–R19). Storefront 40/40 page loads 200. Interactions (rails, collapse, Ctrl+K, drawers, language switch, DataTables, modals, delivery More sheet, page-builder library/device toggle/properties/shortcuts) pass. Two 390 px overflow regressions found by QA were fixed and re-tested (0 open). See [10-testing-report.md](10-testing-report.md).
6. **Not run:** Pest/PHPUnit (owner rule). Two existing Playwright specs assert the old look (see §5).

## 4. Remaining issues (pre-existing; documented, not fixed — need owner approval)
Security / data first:
| # | Issue | Where | Recommendation |
|---|---|---|---|
| R1 | Page-builder `text_block` HTML rendered unsanitised → stored XSS by any `pages.manage` user | `Shared\PageBuilderService`, Next.js renderer | Sanitize with existing `HtmlSanitizer` on render |
| R2 | Page slug collides with soft-deleted pages → 500 on create | `PageBuilderService::generatePageSlug()` | Check `withTrashed()` |
| R3 | Opening some block forms autosaves (live on published pages) | page-builder JS init | Don't emit change events during init |
| R4 | Closing the properties panel with X inside the 700 ms debounce drops the edit | page-builder JS | Flush on close (Esc already does) |
| R5 | Preview button → 404 | `/preview/page/{id}` | Admin preview route |
| R6 | "Logged-in only" blocks never show (audience mismatch) | resolver | Map `authenticated → logged_in` |
| R7 | Guest 500s: `/tickets`, `/my-contracts`, `/nawy-card`; `/chats` renders for guests | `frontend/proxy.ts` | Add to `PROTECTED_ROUTES` |
| R8 | `/size-guide/[id]` always 404 (wrong API base) | `get-size-guide.ts` | Use customer API |
| R9 | Delivery OTP inputs double-bound (12 listeners) | `delivery/app.js` + inline | Remove the `app.js` path |
| R10 | Delivery map placeholder never loads; Map tab links to a missing anchor | delivery views | Real map or "Open in Maps" link |
| R11 | Warranty claims (vendor) 500 — unknown column `name` on `products`; travel wallet 500 without wallet row; travel team data 500 (`TeamController:128`); travel Bank Accounts 404 (feature flag off) | controllers | Fix queries / guards |
| R12 | Fake noon review photos on every product; hard-coded "Verified user" on classified cards; dead classified call/chat/sort/price/filters | storefront | Remove or wire |
| R13 | Soft-404s (`/celebrities`, `/classifieds` render the catch-all with 200) | storefront | `notFound()` |
| R14 | `finance_admin` role cannot see any Finance menu item (permission names differ) | seeders vs NavigationService | Align role permissions |
| R15 | Hot-linked noon CDN assets (mobile nav EID image, app badges, some empty states) | storefront | Replace with local assets (ComfyUI empty states exist) |
| R17 | 23 admin Documentation sub-pages resolve to storefront `{country}` routes instead of the docs | `routes/web.php` vs `admin.docs.*` | Route ordering/host constraint |
| R18 | Admin topbar "Switch to vendor" hits an API route → 401 | topbar link target | Point to the web vendor panel |
| R19 | Delivery bell "View all" → `/notifications` 404 on the delivery domain | notification bell component | Delivery notifications route |
| R16 | `html { user-select:none }` blocks copying order numbers/codes | storefront `globals.css` | Remove |

Full lists with all smaller items: `audit/*`, 01 §10 (42 defects), and the "Needs owner approval" section of every `impl/*.md`.

## 5. Decisions you need to make / things to do
1. **Approve or reject the visibility changes we did NOT make** (all would change what users see): hide menu items a user can't open (vendor staff, admin Settings link), un-hide/hide travel Bank Accounts, show travel Team/Roles to permitted members, remove exact-duplicate admin menu entries, add "Celebrity stores" to the storefront header.
2. **Approve the R1–R16 fixes** above (R1 is a security priority).
3. **Update two Playwright specs** that assert the old look: `backend/tests/carrier/02-nav-navigation.spec.ts` (expects `text-indigo-600`), `backend/tests/delivery/02-tab-navigation.spec.ts` (Profile/Map now inside "More").
4. **Mobile:** approve bundling Cairo + a small shared `nawy_ui` Flutter package (pubspec changes) and Arabic strings for the operator apps (08 §7).
5. **Future consolidation options** (new pages): Finance hub, People directory, Reports hub, COD screens data audit (03 §3).
6. **Dark mode:** designed in Figma; shipping it needs per-view adoption of semantic surface tokens.
7. **Deploy:** no migrations, no new `.env`; run `npm run build` in `backend/` and `frontend/`, then `php artisan view:clear`.
8. **Local test data created by the redesign team** (local DB only): one travel-agency account, one shipping company + supervisor, one delivery agent (credentials in the git-ignored `backend/tests/admin/.auth/e2e-credentials.env`), and an empty unpublished draft page "ZZ PB redesign test" (Bahrain home); one soft-deleted test page's slug was renamed to free the slug. Safe to delete locally.

9. **Before committing:** `docs/design-refactor/assets/source/` holds ~22 MB of source PNGs (ComfyUI masters + 512 px reject previews). Decide whether to commit them, move them to storage, or keep only the optimised AVIF/WebP files in `backend/public/images/redesign/` and `frontend/public/images/redesign/` (~0.8 MB).

## 6. How to review quickly
- Figma: open the cover page, then 02 Admin (AR + EN side by side).
- Local: `http://admin.noon.localhost:8099` (switch language from the top bar), `partner.`, `marketer.`, `travel-agency.`, `carrier.`, `delivery.` (phone width), storefront `http://localhost:3000/{country}-{lang}/marketers`, `/classified`.
- Before/after screenshots: each stream's scratch folder listed in its `impl/*.md` (local, not in the repo).
