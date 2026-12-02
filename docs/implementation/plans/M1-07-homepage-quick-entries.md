# M1-07 — Prominent homepage entries (celebrity stores, Global categories, classifieds)

| | |
|---|---|
| Requirement | M1-07 (message 1, note 7) · Task T-0902 |
| Size | M |
| Estimate | BE 1.5 · FE web 2 · FE mobile 1 · QA 1 · Design 1 = **6.5 dev-days** |
| Depends on | M1-11 for the "Global" tile's target (`scope=global`). The other two tiles can ship first. |

## 1. Goal and client wording
> «مدخل متاجر المشاهير يكون في مكان بارز في الصفحة الرئيسية وكذلك مدخل فئات (عالمي) والإعلانات المبوبة … مع امكانية إخفائها وإظهارها من قبل الأدمن»

Put three large, visible entry points on the homepage, above the fold on mobile: **Celebrity stores**, **Global categories** and **Classifieds**. Today they are reachable mainly from the side menu. The admin must be able to show or hide each one.

## 2. Decisions already made
- Category scopes are Global / Nawy Options / both, per CLIENT-DECISIONS-2026-12-01. The "Global" tile opens the Global-scope category listing from M1-11.
- "Celebrity stores" = the existing marketers/influencers directory (`/marketers`, `frontend/src/features/noon/marketers-list`). The storefront already labels it «المشاهير والمؤثرون» (`locale/ar.json`).

## 3. Current state (verified)
- The homepage `frontend/src/features/noon/home/index.tsx` renders page-builder sections, then a hard-coded `<ClassifiedSections />` (admin-configured classified blocks at the bottom of the page).
- The header nav `src/layout/noon/header/categories-nav.tsx` builds virtual nodes for Classifieds and Marketers. That is the side-menu entry the client calls "not prominent".
- The page builder has 17+ block types (`database/seeders/BlockTypeSeeder.php`; the frontend mapping is in `src/components/shared/page-builder/helpers/blocks-catalog.ts`). `page_blocks` already has `is_visible`, `visible_from/until`, `device_target`, `audience` and `country_override`, and pages are per country (`pages.country_id`, home assigned via `app_context_countries.home_page_id`).
- There is no Global scope on categories yet (M1-11).

## 4. Recommendation: page-builder block vs global setting
**Use a new page-builder block, `quick_entries`**, rather than a settings toggle:

| | Block (recommended) | Setting |
|---|---|---|
| Show/hide | Per tile and per block, per country home page | One switch per entry, global or per country with extra work |
| Position on home | The admin drags it anywhere (top recommended) | Fixed in code |
| Scheduling, device target, audience | Free (existing columns) | Must be rebuilt |
| Click analytics | Free (`BlockClickEvent`, `POST blocks/{id}/click`) | None |
| Reuse on other pages (Nawy Now home) | Yes | No |

## 5. User stories
- **Admin (marketing/content):** on a country's home page, I add a "Quick entries" block, choose which tiles appear (Celebrity stores, Global, Classifieds, plus optional custom tiles), set each tile's image and title AR/EN, reorder them, and hide or show any tile or the whole block.
- **Customer:** on the home page I see clear big tiles and tap one to reach celebrity stores, Global categories or classifieds.

## 6. Data model
No new table. A migration inserts a `block_types` row with code `quick_entries`, its `config_schema` and its `default_config`. This follows the pattern of `2026_11_24_120100_update_category_pills_block_description_for_featured.php`, because seeders are not run on live. Also update `BlockTypeSeeder` for fresh installs.

Config shape:
```json
{ "layout": "tiles|pills", "columns_mobile": 3, "columns_desktop": 3,
  "items": [
    {"key":"celebrity_stores","is_visible":true,"title_en":"Celebrity stores","title_ar":"متاجر المشاهير","image_media_id":null,"link_override":null},
    {"key":"global_categories","is_visible":true,"title_en":"Global","title_ar":"عالمي","image_media_id":null,"link_override":null},
    {"key":"classifieds","is_visible":true,"title_en":"Classifieds","title_ar":"الإعلانات المبوبة","image_media_id":null,"link_override":null},
    {"key":"custom","is_visible":true,"title_en":"…","title_ar":"…","image_media_id":"…","link_url":"https://…"}
  ] }
```

## 7. Backend
- `PageBuilderService`: validate the `quick_entries` config (known keys, max 8 items, `link_url` must be a relative path or https, the same rule as `promo_tiles`).
- Each item's resolved `href` is built server-side per country:
  - `celebrity_stores` → `/marketers`
  - `global_categories` → `/category?scope=global` (M1-11)
  - `classifieds` → `/classified`
- The block is skipped, without error, when the target is unavailable in that country, e.g. no Global categories yet or classifieds disabled for the country.
- Page cache: blocks already flow through `PageCacheService`, so no change is needed.
- Permission: the existing page-builder permissions apply.

## 8. APIs
`GET pages/{type}` (home) already returns blocks. The new block type returns `config.items[]` with the resolved `href` and `image_url`.

## 9. UI
- **Admin page builder** (`resources/views/admin/page-builder`): a block editor form for `quick_entries` with a repeater (toggle visible, title AR/EN, image picker, optional link override, drag handle), a live preview, and the help text "Use this to show/hide homepage entries".
- **Storefront:**
  - New `src/components/shared/page-builder/sections/quick-entries.tsx`, registered in `blocks-catalog.ts`.
  - Mobile: 3 tiles in one row (icon/image + label), at least 88px tall, with RTL order respected.
  - Desktop: wide cards with an image background.
  - Clicks are tracked via the existing `blocks/{id}/click`.
- **Data step (no code):** add the block at the top of each published home page (UAE, KSA, KWT, OMN, EGY) via the page builder's "copy to countries" (`POST admin/page-builder/pages/{page}/copy-to-countries`).
- **customer_app:** render the same block type in the home feed (`lib/features/home`).
- **Figma:** frames *Home / Quick entries (mobile 3-up, desktop cards, RTL)* and *Admin / Quick entries block editor*.

## 10. Edge cases
- All tiles hidden → nothing rendered, no empty gap.
- A country without classifieds or without Global categories → that tile is auto-hidden, and the editor shows a warning icon.
- An unknown or removed key in an old config → ignored.
- The existing `<ClassifiedSections />` at the bottom stays; this block is only the entry tile.

## 11. Acceptance criteria
1. The admin can add a Quick entries block to any country's home page, and toggle and reorder its three standard tiles.
2. Hiding a tile or the block removes it from the storefront home within the page cache TTL (≤60 s) or immediately after publish.
3. The tiles link to `/marketers`, `/category?scope=global` and `/classified` for the current country/locale.
4. The tiles render correctly at 375 px and 1440 px, in AR (RTL) and EN.

## 12. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin → page builder → UAE home → add "Quick entries" at position 1 → publish | `/uae-ar` shows 3 tiles above other blocks |
| 2 | Hide "Classifieds" → publish | Only 2 tiles |
| 3 | Hide the block (`is_visible` off) | No tiles |
| 4 | Click each tile (AR and EN) | Correct page opens with the same country prefix |
| 5 | Mobile 375 px, Arabic | Tiles are ordered right-to-left and not cut off |
| 6 | Copy the block to Egypt | `/egy-ar` and `/egy-en` show it |

## 13. Dependencies
- M1-11 (Global scope) for the Global target.
- X-03 for the Egypt home content.

## 14. Risks
- An admin might forget to add the block to every country. Mitigation: the copy-to-countries action, plus the QA checklist.

## 15. Open questions for the client
None. The behaviour is fully specified; tile images can be provided later or placeholders used.
