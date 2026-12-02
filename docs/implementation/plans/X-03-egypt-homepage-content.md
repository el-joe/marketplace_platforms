# X-03 — Egypt homepage content (`/egy-en` showed "Under Construction")

| | |
|---|---|
| Finding | X-03 (tester) · Task T-0105 (code COMPLETED, content pending) |
| Size | S |
| Estimate | BE 0.5 · FE 0.5 · QA 0.5 · Design 0.5 (banner sizes) · Content entry 1 (admin/marketing) = **3 dev-days** |
| Depends on | M1-07 is optional (Quick entries block) |

## 1. Goal and finding
> «https://nawyweb.com/egy-en تعرض «This Page is Under Construction» بدون بانرات أو أقسام، بينما /egy-ar تعمل»

Both `/egy-ar` and `/egy-en` must show a complete, bilingual Egypt home page.

## 2. Decisions already made
- The owner permits publishing the Egypt home page locally (CLIENT-DECISIONS-2026-12-01). Production publishing is done by the client's admin, or by us once authorized.

## 3. Current state (verified)
- **Code fix done (T-0105):** `frontend/src/components/shared/page-builder/helpers/to-renderable-sections.ts` now renders blocks that have no section (`section_id` NULL). Before the fix, a page built without sections rendered as empty, and the home component `features/noon/home/index.tsx` shows the "Under Construction" image whenever `sections.length === 0`.
- **How the home is resolved:**
  - Pages are **per country**, not per language (`pages.country_id`).
  - The home is assigned per app context and country in `app_context_countries.home_page_id`.
  - So AR and EN read the **same** page. A locale-only difference comes from block configs where only the `_ar` text or image is filled (the EN render is empty), or from a stale per-locale page cache.
- Local data: the Egypt home is empty (a project note says UAE has the full page-builder home).
- Tooling exists: `POST admin/page-builder/pages/{page}/copy-to-countries` (`PageBuilderService` copy, ~line 733) copies a page to other countries.

## 4. Plan
1. **Diagnose production (30 min):**
   - Open admin → page builder → Egypt → the main home page: check its status (published), `app_context_countries.home_page_id` for Egypt, and whether its blocks sit outside sections (the fix covers that).
   - Check each block for empty EN fields.
2. **Build the content.** Start from the UAE home with copy-to-countries → Egypt, then localize:
   - hero slider and banners: EGP pricing and Egypt campaigns, with **both AR and EN images**
   - product rows pointing to Egypt listings (admin/vendor listings with `country_id=EGY`)
   - category pills for categories available in Egypt (`country_categories`)
   - mega deals / flash sale only if Egypt has live ones, otherwise remove
   - the Quick entries block from M1-07, once available.
3. **Guardrail (small code change, BE 0.5 + FE 0.5):**
   - Admin: in the page-builder editor, add a "Missing English/Arabic content" badge per block, and a pre-publish check listing blocks whose `_en` or `_ar` title/image is empty.
   - Storefront: when one locale field is empty, fall back to the other (image and title), instead of rendering nothing.
4. **Publish** locally (permitted), then hand over a checklist so the client's admin can publish in production.
5. **Cache:** after publishing, flush the page cache (`PageCacheService`) and verify both locales.

## 5. User stories
- **Customer (Egypt):** I see a complete home page in Arabic and English, with EGP prices and Egypt offers.
- **Admin:** before publishing, I am warned about blocks that lack one language.

## 6. Data model
None.

## 7. Backend / APIs
- `PageBuilderService`: `missingLocaleFields(PageBlock)` helper, used by the editor badge and by a publish warning (non-blocking).
- No API change.

## 8. UI
- **Admin page builder:** per-block badge "EN missing" / "AR missing", and a modal before publish.
- **Storefront:** locale fallback in `sections/banner.tsx`, `hero-slider.tsx`, `images-grid.tsx` and `section-title.tsx`.
- **Figma:** not needed beyond the banner asset sizes (desktop 1440×400, mobile 750×500, per existing block specs). The designer supplies Egypt banners in the "Nawy — Client Notes Dec 2026" file, page *Egypt home assets*.

## 9. Edge cases
- An Egypt product row whose listings are all out of stock → the block hides itself (existing behaviour); check that the row has enough Egypt listings.
- A flash-sale block with no Egypt sale → remove it.
- An app context other than main (Nawy Now home for Egypt) → repeat the same steps if Nawy Now is enabled in Egypt.

## 10. Acceptance criteria
1. `/egy-ar` and `/egy-en` both render the same set of blocks, with no "Under Construction" image, on mobile and desktop.
2. Every block shows content in both languages (or a fallback), with EGP prices.
3. The page-builder editor flags blocks with a missing language.

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | `/egy-en` desktop | Hero, banners, product rows render |
| 2 | `/egy-ar` mobile 375 px | Same blocks, RTL |
| 3 | Admin: clear the EN title of one banner | Editor shows "EN missing"; storefront EN falls back to the AR image/title |
| 4 | Prices in product rows | EGP |
| 5 | Product links from the home | Open Egypt product pages (`/egy-…/products/…`) |

## 12. Dependencies
- M1-07 (optional block).
- Egypt listings must exist to populate the product rows.

## 13. Risks
- Content readiness (images, offers) depends on the client's marketing team.

## 14. Open questions for the client
1. Please send the Egypt banner images and campaign texts in **both Arabic and English**, or approve us reusing the UAE layout with generic Nawy banners until Egypt assets are ready.
