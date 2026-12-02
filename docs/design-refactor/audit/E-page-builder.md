# E — Page Builder: technical & UX audit (read-only discovery)

Date: 2026-12-02 · Scope: brief Phase 8 + §4 item 5 (Strict Preservation — keep the existing engine).
Method: static reading of code only. Nothing was edited, migrated, tested or committed.
Items marked **[verify]** are inferences from code that must be confirmed in the browser (Claude in Chrome) before anyone acts on them.

---

## 0. TL;DR

- The engine is a **relational, server-hydrated block system** (pages → sections → blocks, plus child tables for slides / ad images / products / categories / sellers / brands). The only JSON in it is `page_blocks.config` (one flat or lightly nested object for each block) plus the revision snapshots.
- The admin editor is a Blade page (`admin/page-builder/index.blade.php`) driven by one jQuery + SortableJS module (`resources/js/admin/page-builder.js`, 1,695 lines). It **already has 3 panes**: palette, canvas of block cards, and a right panel with server-rendered config forms. The canvas is a **structural outline**, not a WYSIWYG preview.
- **Edits go live immediately.** Block and section changes are written straight to the live rows and the caches are busted. "Draft" and "Publish" exist only at page level. Publishing takes a snapshot, increments `version` and marks the page as the default. There is no separate draft copy of a published page.
- There are **2 storefront render paths**: `Shared\PageBuilderService::resolve()` (home, category, brand, vendor, search, product, custom pages; used by Next.js and Flutter) and `Customer\PageRendererService` (`pages/{type}` and the app-context home pages through `app-config`). They return different payload shapes, and both must stay byte-compatible.
- Next.js renders **13 of the 22 block types**. The other 9 (countdown ×2, video, deal of day, brand strip, search trends, divider, newsletter, sponsored grid / app banner) are saved and hydrated but silently not rendered on web.
- Main safety gap: `text_block` HTML reaches Next.js **unsanitized** (`dangerouslySetInnerHTML` on raw `config.content_html_*`). There is no custom CSS/JS feature anywhere, which is good.
- Phase 8 verdict: most of the asks can be met **presentation-only** (layout, library, properties grouping, device frame, shortcuts, session undo). WYSIWYG canvas, nested elements, real draft/publish, reusable sections/templates and global styles **need new architecture**, which needs approval.

---

## 1. Architecture

### 1.1 Files

| Layer | File | Role |
|---|---|---|
| Admin routes | `backend/routes/admin.php` L559–654 | `page-builder.*`, group middleware `admin.permission:pages.view`; mutations also call `authorizeManage()` → `pages.manage`; deleting a published page needs `pages.delete_published` |
| Admin controller | `backend/app/Http/Controllers/Admin/PageBuilderController.php` (1,618 lines) | ~60 JSON endpoints, config-form partial renderer, uploads, entity search |
| Admin service | `backend/app/Services/PageBuilderService.php` | create/update/reorder, publish, revisions, duplicate, copy-to-country, slides/ad-images/products/categories/sellers |
| Storefront resolver | `backend/app/Services/Shared/PageBuilderService.php` | `resolve(country, type, ref, device, audience)` → cached skeleton + ad injection |
| Alt renderer | `backend/app/Services/Customer/PageRendererService.php` | `render()` / `renderPage()` with per-block hydrators (A/B, audience, app context) |
| Cache | `backend/app/Services/Shared/PageCacheService.php` | block keys, skeleton bust, browse/app-config keys |
| Scheduler | `backend/app/Jobs/PageSchedulerJob.php` (scheduled every 5 min, `routes/console.php:49`) | auto-publish on `publish_at`, auto-archive on `unpublish_at` |
| Home | `backend/app/Services/Customer/HomeService.php` | `page_builder` = `resolve(country,'home',null,…)` + placement banners |
| Block helpers | `app/Services/PageBuilder/QuickEntriesBlock.php`, `BlockLocaleAudit.php` | quick-entries rules/resolve; missing-locale audit |
| Registry | table `block_types` (seed: `database/seeders/BlockTypeSeeder.php`, plus migration `2026_12_01_213130_add_quick_entries_block_type.php`) | |
| Editor view | `backend/resources/views/admin/page-builder/index.blade.php` + `partials/*` + `config-forms/*` | |
| Editor JS | `backend/resources/js/admin/page-builder.js` (+ `components/media-field.js`, `rich-editor.js`, `select2.js`, `flatpickr.js`, `file-upload.js`) | |
| Next.js | `frontend/src/components/shared/page-builder/` (`index.tsx` `DynamicLayout`, `helpers/blocks-catalog.ts`, `helpers/to-renderable-sections.ts`, `sections/*`) | used by `features/noon/home`, `features/noon/shop` (category/search), `features/noon/deals` |
| Flutter | `customer_app/lib/features/home/data/page_builder.dart`, `ui/blocks.dart` | consumes `/{site}/home` |

### 1.2 Data model (MySQL, `database/schema/mysql-schema.sql`)

**`pages`**: `id` uuid, `country_id` (required, FK), `page_type` ∈ `home|category|brand|vendor|custom_page`, `reference_id` (category/brand/vendor/custom_page id, NULL for home), `app_context_key` (main/nawy_now/classifieds/travel or NULL), `name`, `slug` (unique for each country), `status` ∈ `draft|published|scheduled|archived` (`App\Enums\PageStatus`), `publish_at`, `published_at`, `unpublish_at`, `published_by_admin_id`, `last_edited_by_admin_id`, `version` int, `is_default` bool, `seo_title`, `seo_description`, `og_image_url`, timestamps, `deleted_at` (soft delete).

**`page_sections`**: `id`, `page_id` (cascade), `name`, `name_en`, `name_ar`, `position`, `is_visible`, `background_color`, `background_image_url` (+`_en`, `_ar`), `background_image_type` ∈ `section|header`, `padding_top`, `padding_bottom`, `max_width`, `layout` ∈ `stack|columns`, `columns_config` (varchar holding JSON `{"columns":2,"widths":"1/3 2/3"}`).

**`page_blocks`**: `id`, `page_id`, `section_id` (nullable; NULL = "ungrouped"), `column_index` tinyint, `block_type` (= `block_types.code`), `app_context_key`, `position`, **`config` JSON**, `is_visible`, `visible_from`, `visible_until`, `device_target` ∈ `all|desktop|mobile|app`, `audience` ∈ `all|guest|logged_in|vip`, `country_override`, `ab_test_id`, `ab_variant` (a/b), `cache_ttl_seconds` (default 60; 300 when created from the editor), created/updated admin ids, soft delete.

**Child tables (ordered by `position`):**
- `slider_slides` (hero_slider): desktop/mobile file ids (base, `_en`, `_ar`), title/subtitle/cta_label `_en`/`_ar`, `cta_url`, `cta_open_new_tab`, `text_color`, `text_position`, `overlay_opacity`, `link_type`, `link_reference_id`, `is_active`, `is_paid`, `visible_from`/`until`.
- `ad_image_items` (ad_images_*, image_slider): `file_id` (+`_en`/`_ar`), title/subtitle/badge_label/alt_text `_en`/`_ar`, `link_url`, `link_open_new_tab`, `show_title_overlay`, `aspect_ratio`, `is_active`, `is_paid`.
- `page_block_products` (`tab_index`, `product_variant_id`), `page_block_categories`, `page_block_sellers` (→ vendors), `page_block_brands`.
- `page_revisions` (`version`, `blocks_snapshot` json, `sections_snapshot` json, `publish_reason`), `page_block_revisions` (`revision_number`, `config_snapshot`, `is_visible_snapshot`, `position_snapshot`, `change_type`).
- Analytics: `block_analytics` (daily aggregates), `block_click_events` (`POST /api/customer/v1/{country}/blocks/{id}/click`).

**`block_types` (registry)**: `code` (unique), `label_en`/`label_ar`, `group`, `icon` (heroicon name), `description_en`/`_ar`, `config_schema` (JSON **list of key names only**, not typed and not used for validation), `default_config` JSON, `is_active`, `requires_permission`, `max_per_page` (**not enforced** by backend or JS; JS only writes `data-max-per-page`), `sort_order`.

### 1.3 Exact saved shapes

Saved block row, as serialized into `page_revisions.blocks_snapshot` (`PageBuilderService::serializeBlock(..., forSnapshot: true)`):

```json
{
  "id": "uuid", "block_type": "product_row", "section_id": "uuid|null", "column_index": 0,
  "position": 3,
  "config": { "title_en": "Best sellers", "title_ar": "الأكثر مبيعاً", "source": "best_sellers",
              "category_id": "", "flash_sale_id": "", "items_per_row": "5", "rows_count": "1",
              "max_products": "10", "card_style": "normal", "scrollable_row": 1, "show_view_all": 1,
              "show_ratings": 1, "show_discount_badge": 1, "view_all_url": "",
              "background_color": "" },
  "is_visible": true, "visible_from": null, "visible_until": null,
  "device_target": "all", "audience": "all", "cache_ttl_seconds": 300
}
```

Notes on `config`:
- It is **built entirely by the form**. `collectFormData()` walks every named `:input` in `form[data-config-form]`. Checkboxes become `1/0`, numbers stay **strings**, and bracket names (`tiles[0][label_en]`) become nested arrays through `setNestedValue()`. `__vis_*` fields are split off to the visibility endpoint, and `__raw_json` (generic form) is merged in as-is.
- Each save **replaces the whole config** (`$block->config = $config`). Keys the form does not render are dropped. So **form field `name`s are the schema**. Renaming or removing any `name=` changes the saved data.
- Nested examples: `promo_tiles.config.tiles[] = {label_en,label_ar,badge_label_en,badge_label_ar,image_url_en,image_url_ar,link_url,is_paid}`; `quick_entries.config.items[] = {key,is_visible,title_en,title_ar,image_url_en,image_url_ar,link_override,link_url}` (max 8, validated by `QuickEntriesBlock::rules()`, the only block with server-side config validation).

Section snapshot (`serializeSection`): `{id,name,name_en,name_ar,position,is_visible,background_color,background_image_url(_en/_ar),padding_top,padding_bottom,max_width,layout,columns_config}`. Note that `background_image_type` is **not** in the snapshot, so a restore resets it to the default.

Storefront payload (`Shared\PageBuilderService::buildSkeleton`, shape used by Next.js and Flutter):

```json
{ "page_id": "…", "page_type": "home", "version": 7,
  "seo": { "title": null, "description": null, "og_image_url": null },
  "sections": [ { "id": "…", "name": "…", "name_i18n": {"ar":"…","en":"…"}, "position": 0,
                  "layout": "stack|columns", "columns_config": {"columns":2,"widths":"1/3 2/3"},
                  "background_color": "…", "background_image_url": {"ar":"…","en":"…"},
                  "background_image_type": "section|header",
                  "columns": [[block,…],…], "blocks": [block,…] } ],
  "blocks": [ /* section_id NULL */ ], "has_sections": true, "total_block_count": 12 }
```

Each block here is `{id, block_type, position, device_target, background_color, config (raw), …type-specific: slides|items|images|tiles|products|categories|brands|banner|terms|entries…}`.

`PageRendererService` payload (`pages/{type}`, app-context home): `{page:{type,slug,version}, sections:[{id,name,position,layout,columns_config,background_color,background_image_url{ar,en},padding_top,padding_bottom,max_width,blocks:[{id,type,column_index,position,device_target,audience,cache_ttl_seconds,background_color,padding_top,padding_bottom,data:{…}}]}]}`. Here the key is `type`, not `block_type`, and config is pre-hydrated into `data`.

### 1.4 Versioning, draft/publish, scheduling

| Concept | Actual behaviour |
|---|---|
| Draft | `pages.status='draft'`. Any block/section edit writes the **live rows** immediately. |
| Edits on a published page | Go **live at once** after cache bust (`bustBlock`/`bustPage`). The editor's "auto-save" means "auto-publish this block". The publish confirm text ("make the current draft live") is misleading. |
| Publish | `publishPage()`: rejects an empty page; sets `published`, `published_at`, increments `version`, marks `is_default=true` and **demotes the other default** with the same (country, type, reference_id); writes a `page_revisions` snapshot (blocks + sections; child rows such as slides and products are **not** snapshotted); busts caches. |
| Page restore | `restoreRevision()`: soft-deletes the current sections and blocks, then recreates them from the snapshot with **new ids**. Slides, ad images and product/category/seller/brand picks are **lost** because they are keyed by the old block id. Increments `version` and adds a "Restored from version N" revision. |
| Block revisions | Written on every create/config/visibility change (2 revisions per auto-save, because config and visibility save separately). Routes exist (`blocks/{id}/revisions`, `revisions/{id}/restore`), but **there is no UI**. |
| Scheduling (page) | `publish_at`/`unpublish_at` are accepted by `updatePage` and acted on by `PageSchedulerJob`, but **there is no editor UI** for them. |
| Scheduling (block) | `visible_from`/`visible_until` in the visibility partial: yes. |
| Duplicate | `duplicatePage()` copies sections, blocks, slides, ad images and block products, but **not** categories/sellers/brands. Route and `ROUTES.pageDuplicate` exist, but **there is no button**. |
| Copy to countries | UI exists (copy-page-modal). Draft copies; `vendor`/`custom_page` types are blocked; returns warnings. |

### 1.5 Caching

- Skeleton: `home_render:{page_id}:{version}:{country}:{device}:{audience}`. TTL = the minimum `cache_ttl_seconds` across visible blocks, or 60/120 s. It uses the `page:{id}` tag when the store supports tags. On the DB cache driver, `bustSkeleton` forgets the grid {all,desktop,mobile,app} × {guest,authenticated}.
- Block: `page_block:v{ListingCacheVersion}:{block}:{country}` (PageRendererService path).
- Also `app_config_v…`, `browse_page_blocks:v…`; "Clear cache" button → `bustPage`.
- `PageBuilderService::flushPageCache()` uses `Cache::tags` inside try/catch, so it is a no-op on the database driver. The controllers additionally call `PageCacheService` (the real bust).

### 1.6 Country / locale / context / device / audience

- **Country**: every page belongs to one country (`country_id` required). Content is per-country, and copy-to-country is a manual fan-out. `country_override` exists for each block (no UI).
- **Locale**: there is no per-locale page. Every text and image field is stored as `_en`/`_ar` pairs and returned as `{ar,en}`; the skeleton cache key deliberately excludes locale. The editor uses `[data-lang-tab]`/`[data-lang-panel]` tabs and `x-form.media-field … :locales="['en','ar']"`. `BlockLocaleAudit` flags blocks missing a locale, but only in the unused Blade `block-card` partial (the JS card does not show it).
- **App context**: `pages.app_context_key` (validated in `updatePage`, no edit UI) and `page_blocks.app_context_key` (no UI). App-context home pages come from `app_context_countries.home_page_id` → `AppConfigController` → `PageRendererService::renderPage`. The editor shows `#home-page-banner` for those.
- **Device**: `device_target` filtered server-side by `detectDevice()` (user-agent sniff: mobile/desktop), and on web again via CSS (`hidden lg:block`).
- **Audience**: blocks use `all|guest|logged_in|vip`, but `resolve()` callers pass `'authenticated'` for signed-in users, so `logged_in` blocks never match (see Risks).
- **A/B**: `ab_test_id`/`ab_variant` are honoured only by `PageRendererService`. There is no editor UI.

### 1.7 Customer API surface (`routes/api_customer_v1.php`)

`GET home` (L76, HomeController → HomeService → resolve), `GET pages/{type}?slug=` (L254, PageRendererService), `POST blocks/{id}/click` (L260), `GET vendors/{vendor_id}` (L283), `GET brands/{id}` (L287). Browse/category, search, product/custom-page and listing endpoints embed `page_builder` via `resolve()`. App context: `AppConfigController` (home by context).

---

## 2. Block catalogue

Registry groups (palette order): **hero**, **products**, **ads_banners**, **discovery**, **engagement**.

Columns: **Web** = Next.js `blocks-catalog.ts` component; **App** = Flutter `page_builder.dart`; **Max** = `max_per_page` (not enforced).

| # | code | Label (EN) | Group | Config fields saved (form `name`s) + child data | Web component | App | Max | Device notes |
|---|---|---|---|---|---|---|---|---|
| 1 | `hero_slider` | Hero Slider | hero | `height_desktop, autoplay_seconds, show_dots, show_arrows, loop, transition, is_announcement` + **slides** (`slider_slides`, slide modal) | `HeroSlider` | yes | — | separate desktop/mobile images per slide (+en/ar) |
| 2 | `countdown_deal` | Countdown Deal | hero | `title_en/ar, ends_at, text_color` | **none** | no | 2 | — |
| 3 | `video_banner` | Video Banner | hero | `video_url, poster_url_{en,ar}, title_en/ar, cta_label_en/ar, cta_url, aspect_ratio, autoplay, muted, loop` | **none** | no | 3 | — |
| 4 | `product_row` | Product Row | products | `title_en/ar, source (best_sellers/new_arrivals/top_rated/trending/category/flash_sale/manual/personalized), category_id, flash_sale_id, items_per_row, rows_count, max_products, card_style (normal/special), scrollable_row, show_view_all, show_ratings, show_discount_badge, view_all_url` + **manual products** when `source=manual` (switching away deletes picks) | `ProductsSlider` | yes | — | responsive slider |
| 5 | `flash_sale` | Flash Sale | products | `flash_sale_id, max_items_shown, items_per_row, show_countdown, show_stock_bar, badge_label_en/ar` | `FlashSale` | yes (as product row) | 3 | — |
| 6 | `deal_of_day` | Deal of the Day | products | `title_en/ar, _listing_type, vendor_listing_id / admin_listing_id, ends_at` | **none** | yes (product row) | 2 | — |
| 7 | `mega_deals` | Mega Deals | products | `title_en/ar, ends_at, show_countdown, show_view_all, view_all_url, columns` + manual products | `MegaDeals` | yes | 2 | — |
| 8 | `ad_images_2col` | Ad Images (2-col) | ads_banners | `title_en/ar, aspect_ratio` + **ad images** (manager panel + modal) | `ImagesGrid` | yes | — | — |
| 9 | `ad_images_4col` | Ad Images (4-col) | ads_banners | same as above | `ImagesGrid` | yes | — | — |
| 10 | `image_slider` | Image Slider / Grid | ads_banners | `title_en/ar, columns, rows, scrollable, show_label, show_badge, image_shape, size_preset, aspect_ratio` + ad images | `ImagesSlider` | yes | — | — |
| 11 | `full_banner` | Full Banner | ads_banners | `banner_id, aspect_ratio, mobile_aspect_ratio` (references a `banners` row; image is managed in Banners module) | `Banner` | yes | — | desktop/mobile ratio + banner device targeting |
| 12 | `promo_tiles` | Promo Tiles | ads_banners | `title_en/ar, grid_cols, grid_rows, tiles[i][label_en/ar, badge_label_en/ar, image_url_{en,ar}, link_url, is_paid]` | `ImagesGrid` | yes | — | — |
| 13 | `category_pills` | Category Pills | discovery | `title_en/ar, show_product_count, max_items` + **categories** picker (only way featured categories appear) | `CategoryPills` | yes | — | — |
| 14 | `quick_entries` | Quick entries | discovery | `title_en/ar, items[i][key, is_visible, title_en/ar, image_url_{en,ar}, link_override, link_url]` (validated, ≤8) | `QuickEntries` | no | 1 | — |
| 15 | `brand_strip` | Brand Strip | discovery | `title_en/ar, max_items, show_logo_only` + **brands** picker | **none** | yes | — | — |
| 16 | `search_trends` | Search Trends | discovery | `title_en/ar, source (auto/manual), manual_keywords, max_terms, show_icons, show_category_filter` | **none** | yes | — | — |
| 17 | `countdown_timer` | Countdown Timer | engagement | `title_en/ar, ends_at, text_color` | **none** | no | — | — |
| 18 | `text_block` | Text Block | engagement | `content_html_en/ar` (Summernote), `text_align, max_width` | `HtmlContent` (raw HTML) | no | 10 | — |
| 19 | `divider` | Divider / Spacer | engagement | `style, color, margin_top, margin_bottom` | **none** | no | 20 | — |
| 20 | `newsletter_signup` | Newsletter Signup | engagement | `title_en/ar, subtitle_en/ar` | **none** | no | 2 | — |
| L1 | `ad_images_3col` | (no registry row) | — | hydrated by both renderers | `ImagesGrid` | yes | — | legacy/unaddable |
| L2 | `sponsored_grid` | (no registry row) | — | `source, max_products, columns, show_sponsored_badge` | **none** | yes (product row) | — | legacy/unaddable |
| L3 | `app_download_banner` | (no registry row) | — | store URLs/badges/mockup | **none** | no | — | legacy/unaddable |

Shared by every form: `partials/block-styling` (`background_color`, which is the only styling saved; the docblock also mentions `padding_top/bottom`, but there is no input for them) and `partials/visibility` (`__vis_is_visible, __vis_visible_from, __vis_visible_until, __vis_device_target (all/desktop/mobile/app), __vis_audience (all/guest/logged_in/vip)`). Any unknown type falls back to `config-forms/generic.blade.php` (`__raw_json` textarea).

Section-level options (section drawer): name en/ar, visible, layout `stack|columns`, 5 column presets (`1/2 1/2`, `1/3 2/3`, `2/3 1/3`, `1/3 1/3 1/3`, `1/4 1/2 1/4`), background colour, background image en/ar + type (`section|header`), max width. The API also accepts `padding_top/bottom`, but there is no UI for them, and Next.js has `max_width`/padding commented out.

---

## 3. Current editor UX walkthrough

**Entry**: Admin → Page Builder (`/page-builder`, `admin.page-builder.index`). The page is full-height and the layout padding is removed (`#page-content{padding:0}`).

**Layout (`.pb-shell`, CSS grid `240px 1fr 340px`)**
1. **Left (`aside.pb-panel`), block palette.** Groups come from `block_types.group` (translated via `admin.page_builder.block_groups.*`). Each item is a `.palette-btn[data-block-type][data-max-per-page]` with a heroicon and label, plus an optional `ⓘ` (`[data-info-toggle]` → `.palette-info-popover[data-info-popover]`). Blocks needing a permission the admin lacks are hidden. Below the groups is a **"Slider Preview"** list of every visible hero_slider on every page with thumbnails. There is no search, no thumbnails of block appearance, and no favourites.
2. **Centre (`main.pb-canvas`)**
   - Toolbar row 1: `#page-select` (all pages, "name (type · site_code)"), `#edit-page-btn`, `#copy-page-btn`, `#delete-page-btn` (hidden until a page is picked), `#create-page-btn`, `#add-section-btn`, `#save-indicator`, `#page-context-badge` (exists but is never filled).
   - Toolbar row 2 (`#toolbar-actions-row`): `#version-history-btn`, `#preview-btn` (link to `/preview/page/{id}`; **no such route exists in backend or frontend** [verify], so it is probably a 404), `#clear-page-cache-btn`, `#publish-btn`.
   - `#home-page-banner`: amber notice when the page is an app-context home.
   - Canvas: `#canvas-empty`, `#sections-container` (`.section-wrapper` with header drag handle, name, "columns"/"Hidden" badges, Settings and Delete), `#ungrouped-title` + `#block-canvas` (blocks with no section). Blocks are `.block-card` rows (drag handle, generic cube icon because `heroiconSvg()` ignores the name, label, `data-preview` text, Hidden/Scheduled/device badges, edit and delete buttons visible on hover).
3. **Right (`aside.pb-panel`), block settings.** `#config-empty` hint; `#config-panel` with `#config-title`, `#config-save-status`, `#close-config-btn`, tabs `[data-config-tab=settings|analytics]` (`.config-tab-btn`), `#config-form-body` (server HTML) and the analytics panel (`#config-analytics-body`, `#analytics-*`).

**Adding blocks**: (a) click a palette button, which appends to **ungrouped** at the end (`position = count`), selects the block and opens settings; or (b) drag from the palette (Sortable clone, `data-palette-clone`) into any section, column or ungrouped list, which POSTs with `section_id`/`column_index` and then **reloads the whole page**.

**Reordering**: Sortable on `#sections-container` (sections, `.drag-handle`) and on every `.section-blocks`, `.section-column-blocks` and `#block-canvas` (group `pb-blocks`, cross-container moves). On drop it calls `persistSectionOrder()` + `persistOrder()`, which renumbers **all** blocks globally (`POST /reorder`) and then sends one `assign-column` request per block in a column.

**Configuring**: clicking a card runs `selectBlock()` → `openConfigPanel()`, which makes 2 parallel GETs (`config-form` HTML + `blocks/{id}/config`). It then initialises Alpine → Select2 → flatpickr → `applyConfigToForm()` → `MediaField.refresh` → Summernote, and lazily loads managers (slides, products, categories, sellers, brands, ad images). Child items (slides and ad images) are edited in modals (`#slide-modal`, `#ad-image-modal`), and picks through inline search lists that are sortable.

**Saving**: **autosave**, debounced 700 ms on any `input change` inside `form[data-config-form]`. Each save makes 2 requests (config + visibility) and creates 2 block revisions. The status shows "Saved (rev N)". There is no explicit Save button, no dirty-state guard and no `beforeunload`.

**Sections**: Alpine drawer (`#section-drawer`, events `open-section-drawer` / `close-section-drawer`), fields `#sd-*`. It has an explicit Save button. Deleting a section ungroups its blocks.

**Pages**: create modal (name, type, country, reference picker per type), edit modal (name, type, country, reference only; **no slug, SEO, OG image, publish_at/unpublish_at or app context**, even though the API accepts them), copy-to-countries modal, delete (with ad-booking 409 guard).

**Publish**: confirm dialog → `POST pages/{id}/publish`. **Version history**: Alpine drawer `#version-drawer` lists up to 50 page revisions with Restore.

**Not present**: undo/redo, keyboard shortcuts, device preview, live/visual preview, block duplicate, copy/paste, block revision UI, page duplicate button, template gallery, search in palette, multi-select, inline editing, per-locale preview/RTL toggle, empty-state guidance per section, A/B / country override / app-context / cache-TTL controls.

**Minor defects seen in code** (document only, do not fix as part of the visual work):
- `delete-block` ignores the 409 `requires_confirmation` (ad bookings) response and shows a generic error.
- Section delete dialog strings are hard-coded English.
- "No blocks in this section yet…" placeholders are hard-coded English.

---

## 4. Capability matrix vs brief Phase 8

Legend: **S** Supported · **P** Partial · **M** Missing (can be added additively) · **NA** Needs new architecture (approval required).

### 4.1 Editor layout (item 1)
| Ask | Status | Evidence / note |
|---|---|---|
| Left library | S | palette with groups |
| Centre live canvas | P | structural outline only, not a rendered preview |
| Right properties panel | S | server-rendered forms + analytics tab |
| Toolbar Save | P | autosave only; no explicit save |
| Preview | P / broken | `/preview/page/{id}` link with no route [verify] |
| Undo / Redo | M (session-level) / NA (persistent) | see §7 |
| Device preview | M | can be added via iframe of the storefront (needs a preview route; see §7) |
| Publish | S | |

### 4.2 Library categories (item 2)
Existing groups: hero, products, ads_banners, discovery, engagement (20 addable types).
- Supported: hero, banners, product sections/grids, categories, featured products (mega_deals/manual product_row), offers (flash_sale, deal_of_day, countdown), image galleries (image_slider/ad images/promo tiles), video (video_banner, **not rendered on web**), forms (newsletter, **not rendered on web**), content (text_block).
- Missing as block types: layout containers beyond sections, headers, testimonials, statistics, footer, custom HTML.
- Adding new block types is an **additive engine change** (a new `block_types` row via migration + form + hydrator + Next.js component), not presentation-only. Re-categorising the **palette display** (UI-side mapping of code → display category) is presentation-only.

### 4.3 Visual editing (item 3)
| Ask | Status |
|---|---|
| Drag & drop | S |
| Section reordering | S |
| Nested elements | P (section → columns → blocks; one level only; Next.js renders only the **first** block of each column) / NA for deeper nesting |
| Live preview | M/NA (needs a preview endpoint that renders draft = live rows) |
| Inline editing | NA |
| Responsive configuration | P (device_target per block; desktop/mobile images; mobile aspect ratio) |
| Device-specific visibility | S (`__vis_device_target`) |
| Duplication | P (page duplicate in backend, no UI; no block duplicate endpoint) |
| Copy/paste | M (block-level could reuse `addBlock` + `updateBlockConfig`; child rows need extra calls) |
| Undo/redo | M (client session) |
| Autosave | S |
| Reusable sections & templates | NA |

### 4.4 Properties panel (item 4)
| Ask | Status |
|---|---|
| Content | S (per-type fields, en/ar tabs) |
| Images | S (media-field, en/ar, desktop/mobile) |
| Typography | M/NA (no keys, renderer would ignore them) |
| Colours | P (block background, countdown text colour, section background, divider colour) |
| Spacing | P (section padding exists in DB but no UI and is not rendered; divider margins) |
| Backgrounds | P (section colour/image; block colour) |
| Borders | M/NA |
| Alignment | P (text_block `text_align`) |
| Responsive | P |
| Visibility | S (visible, schedule, device, audience) |
| Links & actions | S (slides/ad images/tiles/quick entries CTA/link) |

### 4.5 Templates (item 5)
Page types exist (home, category, brand, vendor, custom_page). There are **no templates**. Workarounds that exist: duplicate page (API only) and copy-to-country. Template gallery = **NA** (new `page_templates` storage) or **M** if implemented as "duplicate from a page flagged as template" (still a data change, so it needs approval).

### 4.6 Investigate list (item 6)
| Topic | Status |
|---|---|
| Global styles / design tokens / theme presets | NA (none exist in the engine; storefront styling is hard-coded in components) |
| Reusable blocks | NA |
| Version history | P (page snapshots + restore; block revisions without UI; restore loses child rows) |
| Page duplication | P (API, no UI; incomplete child copy) |
| Draft / publish | P (status + version, but edits are live; no true draft) |
| SEO settings / metadata | P: `seo_title`, `seo_description`, `og_image_url` columns + API + payload `seo`, **but no editor UI and Next.js does not consume them** (home/category metadata come from elsewhere). Per §4.5 "do not modify SEO behaviour", so any UI must only expose the existing columns. |
| Custom CSS | not supported (good) |
| Multi-language editing | S (en/ar pairs + tabs + `BlockLocaleAudit`) |
| RTL/LTR preview | M (editor fields set `dir`, but there is no rendered preview) |

### 4.7 Performance & reliability (item 7)
| Ask | Status |
|---|---|
| Preserve content / never break pages | S if forms keep their `name`s; restore is lossy (see Risks) |
| Validate output | P (only quick_entries validated; other configs accept any array) |
| Sanitize user content | P: `PageRendererService::sanitizeHtml` (strip_tags allowlist) on one path; **Shared path + Next.js render raw HTML**; `App\Support\HtmlSanitizer` exists but is not used for blocks |
| No unsafe scripts | P (no script/CSS feature, but stored-XSS vector through text_block) |
| Compatible with storefront | S |

---

## 5. Sanitization & safety of HTML/CSS

- **Custom CSS / custom JS / raw embed blocks: none exist.** Do not add them. If "custom HTML" is ever requested, it must go through `App\Support\HtmlSanitizer::clean()` on save **and** render, with no `<script>`, `<style>`, `<iframe>` or `on*` attributes.
- **`text_block`** (Summernote, `content_html_en/ar`):
  - Save: `updateBlockConfig` stores the HTML **verbatim** (no sanitizer).
  - `PageRendererService::hydrateTextBlock` → `sanitizeHtml()`: `strip_tags` allowlist `<p><br><b><strong><i><em><u><ul><ol><li><span><a><h1-4>` + regex stripping `on*=` and `javascript:`. This is weak (the comment admits `strip_tags` keeps attributes).
  - `Shared\PageBuilderService` passes `config` raw → Next.js `sections/html-content.tsx` uses `dangerouslySetInnerHTML={{__html: config.content_html_*}}`. **Stored XSS is possible for anyone with `pages.manage`**, or via a compromised admin account.
  - Recommendation (needs approval, because it changes render output for malicious or unusual markup only): sanitize on render in the Shared path with the existing `HtmlSanitizer`, keeping the allowlist a superset of what Summernote emits so legitimate pages render identically. Purely additive alternative: sanitize **on save** for new edits only.
- **URLs**: `cta_url`, `link_url`, `view_all_url` and `tiles[].link_url` are not validated except in quick_entries (relative or https). A `javascript:` URL in an `<a href>` is a risk depending on the component. [verify each Next.js section]
- **Colours**: `background_color` is free text (max 30 in the UI) and lands in a React `style` object, so it cannot inject CSS. Section `background_color` max 20.
- **`__raw_json`** (generic form) lets an admin write arbitrary config keys for types without a dedicated form (currently only legacy types).
- **Uploads**: image upload endpoints exist (`slides/upload-image`, `ad-images/upload-image`, `promo-tiles/upload-image`, `sections/upload-background-image`). Their validation was not audited in depth here [verify mime/size rules].
- **Auth**: every mutation calls `authorizeManage()` (`pages.manage`), and read routes need `pages.view`. Analytics never exposes user/session/ip.

---

## 6. Risks (preservation-relevant)

1. **Form `name`s are the data schema.** A redesign that renames, removes or reorders inputs, or drops a hidden input, silently rewrites `config` on the next autosave (full replace). Freeze every `name` listed in §2 and §8.
2. **Autosave = live.** Any UI that triggers spurious `input/change` events (e.g. re-initialising widgets, programmatic `.val()` + `change`) publishes changes and creates revisions. Visual refactors must not fire change events on load.
3. **Init order** in `openConfigPanel()` (Alpine → Select2 → flatpickr → `applyConfigToForm` → MediaField → Summernote) is load-bearing. Summernote must init after values are applied.
4. **Two renderers + two clients** (Next.js and Flutter, plus `pages/{type}`). Any backend change must be checked against all of them.
5. **Restore is lossy** (child rows, `background_image_type`, `column_index`, `visible_*` partially). Do not advertise restore as "full undo" in new UI copy.
6. **Audience mismatch**: `resolve()` callers pass `'authenticated'`, blocks store `logged_in`/`vip`, so those blocks never show through `/home`, browse, brand, vendor, search or product. A pre-existing bug; document, do not fix during the redesign without approval.
7. **Device filtering** [verify]: `detectDevice()` sniffs the user-agent of the *API caller*. The Next.js server-side `fetchInstance` does not forward the browser user-agent, so the backend probably sees a non-mobile user-agent → `desktop`, and **mobile-only blocks may never reach web** (CSS device classes then hide nothing useful). The Flutter app (Dart user-agent) has the same concern.
8. **Next.js gaps**: 9 block types are not rendered; column sections render only `block[0]` of each column; `device_target==='app'` is hidden in columns but shown in stack; section `max_width`/padding are ignored. A new **device preview** built on the storefront will expose these, so warn editors instead of "fixing" render output.
9. `max_per_page` is not enforced. A UI-only soft warning is safe; server enforcement would be a behaviour change.
10. `#preview-btn` probably 404s [verify]. Fixing the link needs a real preview target (see §7 B5).
11. `duplicatePage` skips categories/sellers/brands. If a "Duplicate" button is exposed, it must be labelled accordingly, or the service fixed with approval.
12. Ad-slot guard (409 + `confirm`) on page delete, block delete and block hide. Any new delete/hide UI must handle `requires_confirmation`. The current block delete path does not, which is a pre-existing gap.
13. `index()` loads **all pages** into `#page-select` and every live hero slider with images into the palette. This could slow down as the number of pages grows. A UI-side search/filter is safe.

---

## 7. Presentation-only / additive improvements (no change to saved data or render output)

**A. Safe now (pure HTML/CSS/JS in the admin editor; same endpoints, same payloads)**
1. **3-pane refresh**: resizable/collapsible left and right panes (CSS grid + a localStorage width), sticky toolbar, a single toolbar row with grouped buttons (Page ▾ / Insert ▾ / History / Preview / Publish). Keep every existing id on the same element type.
2. **Categorised library**: search box filtering `.palette-btn` by label/description; display categories mapped client-side (Hero & banners / Products & offers / Categories & brands / Content / Engagement) while keeping `.pb-group` containers as Sortable sources; static thumbnail illustrations for each block code (new assets under `public/`); a "Not shown on web/app" badge driven by a static client map of §2.
3. **Real block icons on cards**: render the registry heroicon (already sent as `block.icon`) instead of the generic cube in `heroiconSvg()`.
4. **Canvas as a page outline**: richer cards (type colour chip, preview_text, locale-missing badge using data already in `getPageWithBlocks`, schedule dates), collapsible sections, column visualisation using `columns_config.widths`, translated empty states.
5. **Properties panel grouping**: wrap the existing form markup in collapsible groups (Content / Media / Layout & style / Visibility & schedule / Advanced) using `<details>` or Alpine, **without moving inputs outside `form[data-config-form]` and without renaming them**. The block-styling and visibility partials become the "Style" and "Visibility" groups.
6. **Explicit "Save now"** button that calls the existing `saveConfig()` (flushes the debounce) + clearer status ("Live — saved rev N" / "Unsaved…"), a `beforeunload` guard while `state.autoSaveTimer` is pending, and copy that says "changes are live" on published pages.
7. **Keyboard shortcuts** (editor-scoped, ignored inside inputs/Summernote): `Ctrl/Cmd+S` = save now, `Esc` = close panel/drawer, `↑/↓` = select previous/next block, `Del` = existing delete flow (with confirm), `Ctrl+Z / Ctrl+Shift+Z` = session undo/redo (A8), `/` = focus library search.
8. **Client-side session undo/redo for config edits**: before each `saveConfig()`, push the previous `collectFormData()` result onto a per-block stack. Undo re-applies through `applyConfigToForm()` and the same `POST blocks/{id}/config`, so the data shape is identical and a new revision is recorded. Scope: config/visibility edits and reorders (re-POST previous order). Excluded: add/delete block and child-row edits (needs server support).
9. **Device preview frame (outline mode)**: a width toggle (desktop 1280 / tablet 768 / mobile 390) that narrows the canvas and dims blocks whose `device_target` excludes that device. Pure UI over existing data.
10. **Page switcher**: searchable select (Select2 is already loaded) with status/country chips; fill the unused `#page-context-badge` with type · country · status · v{version}.
11. **Expose existing-but-hidden fields** in the edit-page modal: `slug`, `seo_title`, `seo_description`, `og_image_url`, `publish_at`, `unpublish_at`, `app_context_key`. These go to the same `PUT pages/{id}` with the same validation, so no backend change and no storefront SEO change (the storefront still decides whether to use them). Treat it as a UX addition that needs owner sign-off because it makes scheduling editable.
12. **Block revision drawer**: UI for the existing `GET blocks/{id}/revisions` + `POST revisions/{id}/restore`.
13. **Duplicate page button** wired to the existing `POST pages/{id}/duplicate`, with a warning that category/brand/vendor picks are not copied.
14. **Max-per-page soft warning** in the palette using the existing `data-max-per-page`.
15. **RTL/LTR field preview**: the en/ar tab pairs side by side in a wide panel. Cosmetic only.
16. Translate the hard-coded English strings (section delete, empty columns, "Failed to load config form").

**B. Additive but touching the backend (needs approval, still backward-compatible)**
1. Block duplicate / copy-paste endpoint (clone row + child rows).
2. Sanitize text_block on save, or on render in the Shared path, with `HtmlSanitizer`.
3. Section padding UI (columns exist), but Next.js ignores padding, so it is pointless without a renderer change.
4. Persistent undo through block revisions (already stored); just UI + existing restore endpoint, so this is effectively A12.
5. **Preview route**: a Next.js route (or admin iframe) rendering `resolve()` for a page id regardless of status/default, admin-authenticated. Required for a true live/device preview of draft pages.

**C. Needs new architecture (explicit approval; out of scope for "preserve engine")**
True draft copy separate from live; WYSIWYG/inline editing; nested containers deeper than section → column; reusable sections/global blocks; template library; global styles/design tokens/theme presets; typography/border controls; non-lossy page restore of child rows; testimonials/statistics/footer/custom-HTML block types; A/B, country-override and cache-TTL UI.

---

## 8. Preservation contract: DOM hooks and JS the editor depends on

Keep every item below with the same id, class, attribute name and element semantics (button vs a, form wrapper, `select`). New wrappers are fine; renames are not.

### 8.1 IDs (index.blade.php)
`page-content` (padding override), `page-select`, `edit-page-btn`, `copy-page-btn`, `delete-page-btn`, `create-page-btn`, `add-section-btn`, `save-indicator` (+ classes `saving|saved|error`), `page-context-badge`, `toolbar-actions-row`, `version-history-btn`, `preview-btn` (href set by JS), `clear-page-cache-btn`, `publish-btn`, `home-page-banner`, `canvas-empty` (+ its inner `p`), `sections-container`, `ungrouped-title`, `block-canvas`, `config-panel` (toggles `hidden`/`flex`), `config-title`, `config-save-status`, `close-config-btn`, `config-form-body`, `config-empty`.

### 8.2 IDs (partials)
- Analytics: `config-analytics-body`, `analytics-loading`, `analytics-error`, `analytics-empty`, `analytics-content`, `analytics-stat-impressions`, `analytics-stat-clicks`, `analytics-stat-ctr`, `analytics-stat-add-to-cart`, `analytics-stat-orders`, `analytics-stat-revenue`, `analytics-sparkline`, `analytics-top-targets`.
- Modals: `create-page-modal`, `create-page-form`; `edit-page-modal`, `edit-page-form`, `edit_name`, `edit_page_type`, `edit_country_id`, `edit_reference_{category|brand|vendor|custom_page}_id`; `copy-page-modal`, `copy-page-form`, `copy-country-list`; `slide-modal`, `slide-form`, `slide-block-id`, `slide-id`, `slide-lang-tabs`, `slide-media-field`; `ad-image-modal`, `ad-image-form`, `ad-image-block-id`, `ad-image-id`, `ad-image-lang-tabs`, `ad-image-media-field`.
- Drawers: `version-drawer`, `version-list`; `section-drawer`, `sd-title`, `sd-section-id`, `sd-name-en`, `sd-name-ar`, `sd-layout`, `sd-columns-config`, `sd-columns-config-row`, `sd-is-visible`, `sd-background-color`, `sd-background-image-type`, `sd-bg-image-type-row`, `sd-background-media-field`, `sd-background-image-url-en`/`-ar` (media id-pattern), `sd-max-width`, `sd-lang-tabs`, `sd-save`, `sd-delete`, `sd-cancel`, `sd-close`.
- Block styling: `block-bg-color-picker`, `block-bg-color-text`, `block-bg-color-hidden` (inline `oninput` handlers).
- Media id-patterns: `slide-{device}-file-id-{locale}`, `ad-image-file-id-{locale}`.

### 8.3 Classes
`pb-shell`, `pb-panel`, `pb-canvas` (scroll listener closes popovers), `pb-group` (Sortable palette source), `pb-group-title`, `palette-btn`, `palette-info-btn`, `palette-info-popover` (+ `is-open`), `block-card` (+ `is-selected`, `group`, `sortable-ghost`), `drag-handle` (Sortable handle for sections **and** blocks), `block-icon`, `block-actions`, `section-wrapper`, `section-header`, `section-name`, `section-badge`, `section-actions`, `section-body` (+ `is-empty`), `section-blocks`, `section-columns-row`, `section-column`, `section-column-blocks`, `ungrouped-blocks-title`, `config-tab-btn`. JS also relies on `.text-sm.font-medium` inside the card for `#config-title` text (fragile; keep or update together).

### 8.4 Data attributes
`data-block-type`, `data-max-per-page`, `data-info-toggle`, `data-info-popover`, `data-palette-clone`, `data-block-id`, `data-preview`, `data-section-id`, `data-col-index`, `data-action` values (`edit-block`, `delete-block`, `edit-section`, `delete-section`, `add-slide`, `edit-slide`, `delete-slide`, `add-ad-image`, `edit-ad-image`, `delete-ad-image`, `restore-page-revision`, `search-block-products|categories|sellers|brands`), `data-config-tab`, `data-config-tab-panel`, `data-config-form` (on the `<form>` of every config form), `data-visibility-section`, `data-clear-date`, `data-selected-value`, `data-media-value`, `data-lang-tab`, `data-lang-tabs`, `data-lang-panel`, `data-tabs-id`, `data-slides-list`, `data-slide-id`, `data-ad-images-panel`, `data-ad-images-list`, `data-ad-image-id`, `data-image-id`, `data-block-products-list`, `data-block-product-search-results`, `data-block-categories-list`, `data-block-category-search-results`, `data-block-sellers-list`, `data-block-seller-search-results`, `data-block-brands-list`, `data-block-brand-search-results`, `data-reference-field`, `data-country-id`, `data-revision-id`, `data-modal-close`.

### 8.5 Form field names
All config `name`s in §2; the `__vis_*` five; `__raw_json`; `_listing_type`; nested `tiles[i][…]`, `items[i][…]`; media name-patterns `{device}_file_id_{locale}`, `file_id_{locale}`, `poster_url_{locale}`, `tiles[i][image_url_{locale}]`, `items[i][image_url_{locale}]`, `background_image_url_{locale}`; slide and ad-image modal field names (posted as-is); page modal names `name, page_type, country_id, reference_{type}_id`, `edit_*`.

### 8.6 Window events & globals
Custom events `open-section-drawer`, `close-section-drawer`, `open-version-drawer`, `load-revisions` (Alpine). Globals used: `window.TRANSLATIONS` (keys in the index `@push('scripts')` block), `window.t`, `window.Toast`, `window.confirmDialog`, `window.Alpine`, `window.initSelect2`, `window.initDatePickers`, `window.initRichEditors`, `window.Sortable`, jQuery `$.fn.modal('open'|'close')` (from `resources/js/app.js`), `MediaField.refresh`, flatpickr `_flatpickr` on inputs, meta `csrf-token`.

### 8.7 JS functions (page-builder.js)
`setSaveStatus`, `withLoading`, `ajax`, `renderBlockCard`, `heroiconSvg`, `escapeHtml`, `loadPage`, `renderHomeBanner`, `widthToStyle`, `renderSectionWrapper`, `renderCanvas`, `initSortable`, `initPaletteSortable`, `handlePaletteDrop`, `persistSectionOrder`, `persistOrder`, `selectBlock`, `switchConfigTab`, `resetAnalyticsTab`, `loadBlockAnalytics`, `renderBlockAnalytics`, `renderAnalyticsSparkline`, `formatCompactNumber`, `formatMoney`, `closeConfigPanel`, `openConfigPanel`, `loadPickerList` (+ `PICKER_CONFIG`), `getBlockTypeOf`, `inferBlockTypeFromAttrs`, `applyConfigToForm`, `saveConfig`, `collectFormData`, `setNestedValue`, `loadSlidesList`, `openSlideModal`, `setSectionBackgroundImages`, `loadAdImagesPanel`, `loadAdImagesList`, `openAdImageModal`, `resetSectionForm`, `openSectionDrawer`, `toggleReferenceField`; constants `state`, `ROUTES`, `COLUMN_WIDTH_CLASSES`, `analyticsState`. Sortable group name `pb-blocks`. The debounce is 700 ms on `#config-form-body form[data-config-form] :input`.

### 8.8 Backend contracts (unchanged by any editor work)
All routes in `routes/admin.php` L559–654 (names `admin.page-builder.*`); JSON shapes of `load`, `addBlock`, `getBlockConfig`, `updateBlockConfig` (`revision_number`, `preview_text`), 409 `requires_confirmation`; view resolution `config-forms/{code with _→-}` with fallback `generic`; storefront payloads in §1.3; Next.js `blocks-catalog.ts` keys; Flutter switch in `page_builder.dart`.

---

## 9. Recommended next steps (for the lead)
1. Browser-verify the [verify] items: preview 404, mobile-only blocks on web/app, and audience `logged_in`.
2. Approve the A-list (§7A) as the Phase 8 implementation scope, with item 11 (exposing SEO and schedule fields) flagged for the owner.
3. Raise text_block sanitization (B2) as a security item for separate approval.
4. Design the Figma "9 Page Builder" frames around the existing 3-pane layout + outline canvas + device-width toggle. Do not design a WYSIWYG canvas until C-list architecture is approved.
