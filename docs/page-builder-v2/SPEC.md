# Page Builder v2 — predefined section templates (shared contract)

Date: 2026-12-02. This file is the single contract for backend, admin UI, storefront, design and QA.
If something here is wrong or impossible, change this file first, then the code.

## 0. Ground rules (apply to everyone)

- Live project. **Only add migrations.** Never edit/delete/rollback an existing migration, never `migrate:fresh`, `db:wipe`, `schema:dump --prune`. The local DB is a copy of live data: no destructive data changes outside the documented conversion.
- `customer_app/` (Flutter) is frozen. Do not touch it. It reads `GET {country}/home`, so **every field the API returns today must still be returned with the same meaning** (section `layout`, `columns`, `blocks`, `columns_config`, block shapes). v2 only adds fields.
- Configurable values go in Admin → Settings rows, never new `.env` variables.
- No new composer/npm dependencies. No new base folders.
- Do not commit, do not push. Leave changes in the working tree.
- Backend: follow `backend/CLAUDE.md` (pint, typed PHP, PHPUnit feature tests for behaviour). Frontend: follow `frontend/CLAUDE.md` + `frontend/AGENTS.md` (read `node_modules/next/dist/docs/` before using Next APIs; kebab-case files; every visible string in `locale/en.json` + `locale/ar.json`; `use client` only on leaves; use `@/src/hooks/use-locale`).
- Every UI is bilingual (EN ltr / AR rtl) and responsive (≥1280 desktop, 768–1279 tablet, <768 mobile).

## 1. Concept

| Layer | What | Where |
|---|---|---|
| A. Section Template Registry | Developer-defined templates: layout, slots, block kinds, fields, defaults | Code only: `backend/app/Services/PageBuilder/Templates/*`, mirrored by one React component per template in `frontend/src/components/shared/page-builder/templates/*` |
| B. Section instance | One row per section an admin added to a page | `page_sections` (+ new columns `template_key`, `template_version`, `settings`, `device_target`, `visible_from`, `visible_until`) |
| C. Block content | Content of each predefined slot | `page_blocks` (+ new column `slot_key`) and its existing child tables (`slider_slides`, `ad_image_items`, `page_block_products`, `page_block_categories`, `page_block_brands`) |
| D. Page composition | Ordered section instances of a page | `page_sections.position` |

Admins can: add a section from the library, edit the content of its predefined blocks, reorder / duplicate / remove / enable-disable sections, preview, publish, reset a home page to the default.
Admins cannot: create section types, add/remove/move blocks inside a section, change a section's layout. The server enforces this (the old `addBlock`, `removeBlock`, `assignBlockColumn`, free `addSection` endpoints are removed from the v2 UI and reject template-managed sections).

Structure is never saved: a section row stores only `template_key` + content. Layout, slot list, sizes and responsive rules live in code.

### Terms
- **Slot**: a named position in a template (`slider`, `banner`, `tiles`…). Each slot is backed by exactly one `page_blocks` row (`slot_key` = slot name) of a fixed **kind** (`block_type`).
- **Kind**: a block type with a declared field schema and a data resolver (existing `hydrateBlock` logic in `App\Services\Shared\PageBuilderService`). Existing `block_type` codes are kept so ads (`paid_ad_slots.page_block_id`), analytics, revisions and the Flutter app keep working.
- **Fixed items**: some kinds hold N tiles in one block (`ad_image_items`, `config.tiles`). A template fixes N. The admin UI shows each item as its own "Block 1…N" card; items cannot be added or removed. Sliders (`hero_slider`, `image_slider`) are the exception: slides are content, the admin manages the slide list (min 1, max from the template).

## 2. Template catalogue (v1)

`key` is the contract between backend registry, admin library and storefront component (`templates/<key with _ → ->.tsx`). Widths are desktop; `T` tablet, `M` mobile behaviour.

### Hero
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `hero_full` | `slider` (hero_slider, 1–8 slides) | 1 block, full container width, rounded; M: peek carousel | noon |
| `hero_side_banner` | `slider` (hero_slider) · `banner` (full_banner) | 2/3 + 1/3 same height; T: 2/3+1/3; M: stacked, banner below | noon |
| `hero_side_stack` | `slider` (hero_slider) · `tiles` (ad_images_2col, 2 items) | 2/3 slider + 1/3 column of two stacked tiles; M: slider, then 2 tiles side by side | Section D |
| `hero_cards_overlay` | `slider` (hero_slider) · `card_1..card_4` (promo_tiles, 4 tiles each, 2×2) | Tall hero with gradient fade, 4 white cards overlap its bottom edge; T: 2×2 cards below; M: horizontal scroll cards | Amazon |

### Banners & tiles
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `banner_full` | `banner` (full_banner) | 1 full-width banner (picked from Banners module) | noon |
| `banner_split` | `tiles` (ad_images_2col, 2) | 60% + 40%; M: stacked | Section B |
| `banner_duo` | `tiles` (ad_images_2col, 2) | 50/50; M: stacked | noon |
| `banner_trio` | `tiles` (ad_images_3col, 3) | 3 equal; T: 3; M: horizontal snap scroll | Section C / noon top trio |
| `banner_quad` | `tiles` (ad_images_4col, 4) | 4 equal; T: 2×2; M: 2×2 | noon "More reasons to shop" |
| `featured_mosaic` | `tiles` (ad_images_3col, 3) | item 1 = 2/3 width full height, items 2–3 stacked in 1/3; M: big then two side by side | Section D |
| `image_carousel` | `images` (image_slider, 4–24 items) | Titled horizontal carousel of image tiles | noon |

### Products & deals
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `product_carousel` | `products` (product_row) | Header (title, view all) + product rail; optional ribbon header style | noon |
| `product_grid` | `products` (product_row) | Header + 2-row grid (6 cols desktop, 4 T, 2 M) | Amazon |
| `product_spotlight` | `banner` (ad_images_2col, 1 item) · `products` (product_row) | 1/4 portrait banner + 3/4 rail; M: banner on top (landscape crop) | noon/Amazon |
| `flash_sale` | `sale` (flash_sale) | Brand panel with countdown, sale title, product rail; hidden when no live sale | noon |
| `deals_cluster` | `left` (promo_tiles, 4, 2×2) · `center` (mega_deals) · `right` (promo_tiles, 2, stacked) | 3 equal panels; T: center full then left+right; M: stacked | noon "Mega deals / In focus" |
| `mega_deals` | `deals` (mega_deals) | Countdown header + deal card grid (4 desktop, 2 M) | noon |
| `deal_of_day` | `deal` (deal_of_day) · `tiles` (ad_images_2col, 2) | Large deal card 1/2 + two stacked tiles 1/2; M: stacked | Amazon |

### Discovery
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `category_circles` | `categories` (category_pills) | Tinted band, circles rail (2 rows on M) | noon |
| `category_quad_cards` | `card_1..card_4` (promo_tiles, 4 tiles each) | 4 white cards, each title + 2×2 images + "See more"; T: 2×2; M: scroll | Amazon |
| `brand_strip` | `brands` (brand_strip) | Logo rail | noon |
| `quick_entries` | `entries` (quick_entries) | 3–4 large entry tiles (celebrity stores, global, classifieds…) | existing |
| `search_trends` | `trends` (search_trends) | Chip cloud | noon |

### Engagement & content
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `countdown_banner` | `countdown` (countdown_timer) | Full-width brand band, title + big timer + CTA | noon |
| `video_spotlight` | `video` (video_banner) | 16:9 video with title/CTA overlay | Amazon |
| `rich_text` | `content` (text_block) | Centered prose, max-width | existing |
| `newsletter` | `form` (newsletter_signup) | Band with title, subtitle, email field | existing |
| `value_props` | `props` (value_props, 4 items) | 4 icon + title + text tiles; M: 2×2 | Amazon/noon trust strip |
| `app_download` | `app` (app_download_banner) | Band: copy + store badges + phone mockup | noon |
| `divider` | `line` (divider) | Spacer / line | existing |

### Marketplace
| key | Slots (kind) | Layout | Origin |
|---|---|---|---|
| `featured_marketers` | `marketers` (featured_marketers) | Titled rail of celebrity-store avatars (data: `HomepageFeaturedMarketer::live`) | existing home widget |
| `classifieds_showcase` | `classifieds` (classified_showcase) | Classified sections (data: `ClassifiedSectionService::sections(placement home)`) | existing home widget |
| `placement_banner` | `placement` (placement_banner; config `placement`: `homepage_hero` \| `homepage_secondary_left` \| `homepage_secondary_right` \| `homepage_midpage` — the real banner placement codes; short names `hero`/`secondary`/`midpage` are accepted as aliases) | Paid placement banner slot (data: `PlacementAdService`) | existing home widget |

### Legacy (never shown in the library)
| key | Use |
|---|---|
| `legacy_stack` | A converted section whose block combination matches no template (stack). Slots `block_1..n`. |
| `legacy_columns` | Same for column sections; keeps `columns_config`. |

Legacy sections render through the old `DynamicLayout` path, can be reordered / hidden / removed and their blocks edited, but not duplicated or added.

New `block_types` rows (added by migration, `is_active = true`, group as fits): `ad_images_3col`, `app_download_banner` (both already hydrated but had no row), `value_props`, `featured_marketers`, `classified_showcase`, `placement_banner`. All `block_types` rows stay; the table is now only the kind catalogue (labels/icons), not an admin palette.

## 3. Registry (backend)

Namespace `App\Services\PageBuilder\Templates`.

- `SectionTemplate` (abstract): `key()`, `version()`, `category()` (hero|banners|products|discovery|engagement|marketplace|legacy), `name()`/`description()` (lang keys), `origin()`, `slots(): array<SlotDefinition>`, `settingsSchema(): array<Field>` (section-level), `layout(): array` (machine-readable grid for wireframes, see below), `legacyProjection(): array` (`['layout' => 'stack'|'columns', 'widths' => '2/3 1/3']`), `defaults(): array` (default settings + per-slot config + items), `allowedPageTypes()` (default all), `isLegacy()`.
- `SlotDefinition`: `key`, `kind` (block_type code), `label` lang key, `fixedItems` (int|null), `minItems`/`maxItems` (sliders), `required` (bool), `fieldOverrides`.
- `BlockKind` (one class per block type, `App\Services\PageBuilder\Kinds`, catalogue in `BlockKindRegistry`): `code()`, `role()`, `fields(): array<Field>` (block config fields), `itemFields(): array<Field>` (per tile/slide), `itemStore()` (`slides`|`ad_images`|`config:tiles`|`config:items`|null), `rules(?SlotDefinition $slot)`: validation rules for the content payload `{config, items, products, categories, brands}` (derived from the fields; item count from the slot), `defaultConfig()`, `requiredItemFields()` (drives the "incomplete" chip). *(As built: `rules()` takes the `SlotDefinition` object, not an array.)*
- `Field` value object: `name`, `type`, `label`, `help`, `rules`, `default`, `options`, `showWhen`. Types: `text_i18n`, `textarea_i18n`, `richtext_i18n`, `image_i18n` (en/ar, optional mobile variant), `link` (url | category | brand | product | flash_sale | page | none → stored as a storefront path), `color`, `select`, `toggle`, `number`, `datetime`, `flash_sale` (picker; empty = current live sale), `banner` (picker from Banners module), `category` / `categories` (picker, manual list or automatic featured), `brands`, `products` (manual list), `product_source` (best_sellers | new_arrivals | top_rated | trending | category | brand | flash_sale | manual). *As built, three more types:* `brand` (single brand picker), `text`, `textarea` (plain, not bilingual). Every field exposes its concrete request keys in `keys` (`title` → `title_en`,`title_ar`; images → `{en, ar, mobile_en, mobile_ar}` map) and, for images, `storage`: `file` (File ids: slides, ad images) or `url` (URLs inside the block config).
- `SectionTemplateRegistry` (singleton): `all()`, `library()` (non-legacy, grouped by category), `get(key)`, `has(key)`; registered from a plain array of class names in the registry class. **Adding a template = one PHP class + one line in the registry + one React component + one line in the frontend registry + lang keys.** No DB change.
- `layout()` format (used to draw the library thumbnails and canvas wireframes without per-template artwork):
  ```php
  ['desktop' => ['cols' => 12, 'rows' => 2, 'cells' => [['slot' => 'slider', 'x' => 0, 'y' => 0, 'w' => 8, 'h' => 2, 'role' => 'slider'], ['slot' => 'tiles', 'item' => 0, 'x' => 8, 'y' => 0, 'w' => 4, 'h' => 1, 'role' => 'image'], …]],
   'tablet' => […], 'mobile' => […]]
  ```
  `role`: slider | image | products | categories | brands | text | countdown | video | form | chips | avatars.
  *As built, two optional keys:* a grid may carry `"scroll": true` (horizontal snap rail: cells may run past `cols`), and a products/categories/card cell may carry `"inner": {"cols": 6, "rows": 2}` (cards per row × rows inside the cell).
- `legacyProjection()` for column layouts also lists the slot keys of each column: `['layout' => 'columns', 'widths' => '2/3 1/3', 'columns' => [['slider'], ['banner']]]`.
- **Section heading vs block title:** where a template shows the section heading (`settings.title`), the slot hides the block's own `title` field (`fieldOverrides: title.hidden`). The resolver then mirrors the section title into that block (`title` + `config.title_en/ar`) so pre-v2 clients keep showing it; a section `cta_url` likewise becomes the block's `view_all_url`.

## 4. Data model (additive migrations)

`page_sections`: add `template_key` varchar(60) null index, `template_version` smallint default 1, `settings` json null, `device_target` varchar(10) default 'all', `visible_from` / `visible_until` datetime null, `legacy_source` json null (pre-conversion snapshot of the row + its block ids, for audit/rollback).

`page_blocks`: add `slot_key` varchar(40) null, index (`section_id`, `slot_key`).

`ad_image_items`: add `cta_label_en`, `cta_label_ar` varchar(80) null, `mobile_file_id_en`, `mobile_file_id_ar` (bigint null, same FK style as existing file columns), `text_color` char(7) null, `text_position` varchar(20) null.

`page_revisions`: add `children_snapshot` json null (slides, ad images, products, categories, brands per block id) and `page_snapshot` json null. From now on publish snapshots include children, and restore rebuilds **in place keeping block ids** where the block still exists (no orphaned ad slots).

Section `settings` JSON (all optional): `title_en/ar`, `subtitle_en/ar`, `cta_label_en/ar`, `cta_url`, `heading_style` (plain | ribbon), `accent_color`, `spacing` (compact | normal | relaxed), `container` (boxed | full). Existing columns stay in use: `name*` (admin label), `background_color`, `background_image_url*`, `is_visible`, `position`.

## 5. Legacy → v2 conversion

Artisan command `page-builder:convert-legacy {--page=} {--dry-run}` (idempotent; also called once from a new data migration so deploy converts production). Per page, in a transaction, after writing a `page_revisions` snapshot (reason "Before v2 conversion"):

1. Section with `template_key` set: skip.
2. Stack section with one visible-or-hidden block: map by block type → template (`hero_slider`→`hero_full`, `full_banner`→`banner_full`, `image_slider`→`image_carousel`, `product_row`→`product_carousel`, `flash_sale`→`flash_sale`, `mega_deals`→`mega_deals`, `deal_of_day`→`legacy_stack`, `ad_images_2col`→`banner_duo`, `ad_images_3col`→`banner_trio`, `ad_images_4col`→`banner_quad`, `promo_tiles`→`legacy_stack` (always: no single-slot promo-tiles template exists), `app_download_banner`→`app_download`, any other/unknown type→`legacy_stack`, `category_pills`→`category_circles`, `brand_strip`→`brand_strip`, `quick_entries`→`quick_entries`, `search_trends`→`search_trends`, `countdown_timer`/`countdown_deal`→`countdown_banner`, `video_banner`→`video_spotlight`, `text_block`→`rich_text`, `newsletter_signup`→`newsletter`, `divider`→`divider`). Set `template_key`, block `slot_key`. Block ids, config, children are untouched. Where the template's slot hides the block title, the block's `title_en/ar` is **copied** into the section `settings` (the config keeps it). Item counts that differ from the template's fixed N are left as they are (renderer shows what exists; the admin sees the extra items read-only with a "remove extra" action) — never delete content.
3. Stack section with several blocks: split into one section per block (first keeps the original row/id, name, background; the rest are inserted right after, same `is_visible` and `background_color`), then rule 2.
4. Columns section: match (`widths`, block types by column) against known shapes: `2/3 1/3` [hero_slider, full_banner] → `hero_side_banner`; `1/3 1/3 1/3` [promo_tiles, mega_deals, promo_tiles] → `deals_cluster`; otherwise `legacy_columns` (kept exactly as is).
5. Empty section (no blocks): keep row, `template_key = legacy_stack`, unchanged visibility.
6. Loose blocks (`section_id` null): each becomes its own section appended after the real sections in block `position` order, mapped by rule 2. **If the page already had real sections, these new sections are created hidden (`is_visible = false`)** — before 2 Dec 2026 the storefront never rendered loose blocks, so this restores the previous look while keeping the content one click away. If the page had no sections at all, they keep the block's own visibility.
7. Bust page cache. Report per page: sections converted, split, legacy, hidden.

`sections[].name` for new rows: template name. Conversion never deletes a block, slide, image or section. Soft-deleted pages are converted too. Sections split off by rule 3 copy the original section's background colour (`background_color`) but not its background image (the first keeps both).

## 6. Default home preset

- `App\Services\PageBuilder\Presets\HomePagePreset`: ordered list of `[template_key, settings, slots => [config, items]]` in code, matching the Figma home design. Demo imagery from `backend/resources/page-builder/defaults/` (ComfyUI renders, no text/logos/faces) is registered through the normal media pipeline (File rows) the first time the preset is applied.
- `HomePresetInstaller::apply(Page $page, Admin $by)`: snapshot (reason "Before reset to default") → hide nothing, **replace**: existing sections are removed only after the snapshot includes children (so "Version history → restore" brings everything back); blocks with active paid-ad bookings block the reset with the existing 409 confirmation flow.
- Admin action "Reset to default" on home pages (permission `pages.manage`, confirm dialog).
- New home pages are created from the preset.
- **Default imagery manifest** — `backend/resources/page-builder/defaults/manifest.json` (written by design, read by `Presets\DefaultImageLibrary`):
  ```json
  {"files": [{"key": "hero-1", "variant": "desktop" | "mobile" | null, "locale": "en" | "ar" | null,
              "path": "hero-1-desktop-en.webp", "width": 1920, "height": 640, "alt_en": "…", "alt_ar": "…"}]}
  ```
  Lookup is by (`key`, locale, variant): exact locale → `locale: null` (no text side, both languages) → the other language; a `desktop` request also accepts `variant: null`; `mobile` only matches a real mobile file. A missing manifest, entry or file yields "no image" (never an error). On first use a file is copied to the public disk under `page-builder/defaults/` and gets a `files` row (`file_type = page_builder_default`). Keys the preset uses: `hero-1..3` (desktop 1920×640 + mobile 1080×1080, en/ar), `side-banner` (800×640, en/ar), `cluster-1..6` (600×600), `trio-1..3` (960×540, en/ar), `cat-{electronics,fashion,home,beauty}-1..4` (600×600), `spotlight` (720×1080, en/ar), `mosaic-1` (1280×960, en/ar), `mosaic-2..3` (960×480, en/ar), `quad-1..4` (800×800), `app-phone` (900×1100). (`carousel-1..8` exist in the folder but no preset section uses them.)
- The `hero_side_banner` side banner is a Banners-module banner: the installer creates one per country (`name = "Home side banner (default)"`, placement `page_builder`, active for 5 years, priority 0) and reuses it on later resets. `page_builder` (`Banner::PAGE_BUILDER_PLACEMENT`, "Page builder only (no placement)" in the Banners module) is a placement code no placement lookup reads — `PlacementAdService::resolve` returns null for it — so the demo art never shows in `placement_banners`; the banner renders only through the `full_banner` block that picks it by id. Mega-deals products (8 best sellers) and the brand strip (12 active brands) are picked at install time.
- Command `page-builder:apply-default-home {--country=*} {--only-empty} {--force}`. "Empty" (uncurated) = the page has no sections, or only sections the conversion made out of loose blocks (`legacy_source.origin = loose_block`). Without `--only-empty`, curated pages are replaced only with `--force` (which also confirms cancelling active ad bookings). The conversion migration calls it with `--only-empty` semantics: a home page gets the preset automatically **only if it had no real sections before conversion** (all local/demo homes). Home pages with curated sections (production UAE: 13 sections) are converted in place and left to the owner to reset.

Default home order (desktop): `hero_side_banner` → `quick_entries` → `category_circles` → `deals_cluster` → `flash_sale` → `banner_trio` → `product_carousel` (Best sellers) → `category_quad_cards` → `product_spotlight` (New arrivals) → `placement_banner` (midpage) → `featured_mosaic` → `product_carousel` (Top rated, ribbon) → `brand_strip` → `featured_marketers` → `classifieds_showcase` → `banner_quad` (More reasons to shop) → `product_grid` (Trending) → `value_props` → `app_download` → `newsletter`.

## 7. API contract (`GET {country}/home` and every other `PageBuilderService::resolve` caller)

Each `page_builder.sections[]` item keeps all existing keys and gains:

```jsonc
{
  "id": "uuid", "position": 0, "name": "…", "name_i18n": {"en": "…", "ar": "…"},
  "template": "hero_side_banner",          // null only for un-converted rows
  "template_version": 1,
  "device_target": "all",                  // all | desktop | mobile | app
  "settings": {
    "title": {"en": null, "ar": null}, "subtitle": {"en": null, "ar": null},
    "cta": {"label": {"en": null, "ar": null}, "url": null},
    "heading_style": "plain", "accent_color": null, "spacing": "normal", "container": "boxed"
  },
  "slots": { "slider": { /* hydrated block, same shape as today */ }, "banner": { … } },
  // legacy projection, unchanged meaning (Flutter + old renderer):
  "layout": "columns", "columns_config": {"columns": 2, "widths": "2/3 1/3"},
  "columns": [[{…}], [{…}]], "blocks": [],
  "background_color": null, "background_image_url": {"en": null, "ar": null}, "background_image_type": "section"
}
```

- A slot whose block is hidden / out of schedule / wrong device is omitted from `slots` (and from the legacy projection). A section with no renderable slot is omitted. `columns` / `blocks` hold the **same objects** as `slots` (each block therefore appears twice in the JSON; it is hydrated and cached once). Rows not converted yet have `template: null` and slots keyed by `slot_key` or `block_1..n`.
- Section-level `is_visible`, `visible_from/until`, `device_target` filter the section server side (`device_target = app` sections are returned only to app requests; web hides them). An app request is one whose `User-Agent` starts with `NawyApp/`; it also receives `mobile` sections/blocks (its UA carries `Mobile`). The skeleton cache has a separate entry for the app.
- Hydrated block additions: ad image items gain `cta_label {en,ar}`, `mobile_url {en,ar}`, `text_color`, `text_position`, `subtitle`, `badge` on every `ad_images_*` kind (today only `image_slider` exposes subtitle/badge). New kinds: `value_props` → `items: [{icon, title{en,ar}, text{en,ar}}]`; `featured_marketers` → `title`, `marketers: [...]` (same item shape as `GET featured-marketers`); `classified_showcase` → `title`, `sections: [...]` (same shape as `GET classified/sections?placement=home`); `placement_banner` → `placement`, `banners: [...]` (same shape as today's `placement_banners` entries). `flash_sale` blocks gain `sale: {id, title{en,ar}, ends_at, seconds_remaining}`; `product_row` gains resolved `view_all_url`.
- `page_builder.blocks` (loose) stays in the payload but is empty after conversion.
- `placement_banners` stays in the `/home` response for the app.
- Preview: `GET /api/public/v1/page-preview/{page}?expires=&signature=` (signed, 30 min, no cache, includes hidden sections when `&hidden=1`), same payload shape as `/home` (`data.page_builder`, `has_page_builder`, `placement_banners`, `meta`) plus `data.preview {page_id, page_name, page_type, status, device, hidden, expires_at}`. The signature is **relative** (path + query) and covers `expires` and `hidden`; `device` (`desktop|tablet|mobile`) and `lang` are free. Hidden sections carry `is_hidden: true`. Invalid/expired → 403. The admin gets the link from `GET page-builder/pages/{page}/preview-url?hidden=1&device=&lang=` → `{api_url, api_path, storefront_url, query{expires,signature,hidden}, expires_at}`; the storefront page forwards `query` unchanged to the API. Storefront route `/[locale]/page-preview/[pageId]` renders it with `noindex`. The storefront base URL comes from the existing frontend-URL config/setting.

## 8. Admin builder (replaces the old editor at `admin/page-builder`)

Three panes, EN/AR, usable at 390 px (panes become tabs):

1. **Top bar**: page picker (country, type), status pill, Save state, device switch (desktop / tablet / mobile), Preview (opens the signed storefront preview in a drawer iframe at the chosen device width, plus "open in new tab"), Version history, Reset to default (home pages), Publish.
2. **Left — Page structure**: ordered section cards (drag handle, template icon, admin label, wireframe mini-thumb, status chips: hidden / scheduled / device / incomplete), actions: enable/disable toggle, duplicate, delete, move up/down (keyboard accessible). "+ Add section" button between cards and at the end.
3. **Center — Canvas**: each section drawn from `layout()` at the selected device: real images where set, role-styled placeholders otherwise, product/category cells show the resolved count and first thumbnails (from the admin preview payload). Clicking a cell selects that block.
4. **Right — Properties**: tabs *Content* (fields of the selected block or block item, generated from the kind schema), *Section* (settings schema: heading, background, spacing, device, schedule, admin label). Explicit **Save** per form (no silent autosave) + dirty indicator + Ctrl/⌘+S.
5. **Section library modal**: categories on the left, search, cards with wireframe thumbnail + name + one-line description + "noon-style / Amazon-style" tag + block count. Selecting a card shows a large preview (desktop / mobile wireframes, block list with what each block needs) and **Add to page**. New sections are inserted at the chosen position **disabled on published pages** (banner: "Hidden until you enable it") and enabled on draft pages, with the template defaults filled in.

Publishing model (documented limitation): there is no draft copy of a page; saved edits to an **enabled** section of a **published** page are live immediately. The safe workflow the UI promotes: add/duplicate → section is hidden → edit → Preview (includes hidden sections) → enable. "Publish" keeps its meaning (draft page → live, version +1, snapshot).

Endpoints (all under the existing `admin/page-builder` group, `pages.view` to read, `pages.manage` to write): `GET templates` (library JSON incl. layouts + schemas), `GET pages/{page}/structure`, `POST pages/{page}/sections` `{template_key, position}`, `PUT sections/{section}` (settings), `POST sections/{section}/duplicate`, `DELETE sections/{section}`, `POST sections/{section}/toggle`, `POST pages/{page}/sections/reorder`, `GET sections/{section}/form` + `GET blocks/{block}/form` (server-rendered Blade form from the schema, reusing `x-form.*`, `media-field`, `async-select`, `lang-tabs`, `date-picker`), `POST blocks/{block}/content` (config + items, validated against the kind rules), `POST pages/{page}/reset-default`, `GET pages/{page}/preview-url`. *As built by backend:* also `GET sections/{section}` and `GET blocks/{block}/content` (one section / one block in the `structure` shape), `POST blocks/{block}/remove-extra-items`; `POST pages/{page}/sections/reorder` takes `{sections: [id, …]}` (every section id of the page, in order). *As built by the admin UI:* the two `…/form` Blade endpoints were dropped; the forms are generated in JS (`resources/js/admin/page-builder-v2/`) from the `fields` / `item_fields` / `settings_schema` in the structure payload. Added for the pickers: `GET search/banners` (Select2 shape, `country_id` filter, `image_url`), a `path` (storefront path) on every `search/*` result used by the `link` field (category `/{slug}`, brand `/browse/brand/{id}`, product `/products/{slug}`, flash sale `/deals`, custom page `/{slug}`), and `config_labels` per slot (names of the category / brand / flash sale picked in single-picker fields). The pre-v2 HTML endpoints `GET config-form` and `GET blocks/{block}/ad-images/panel` and their Blade views were removed with the old editor. Table-backed items (slides, ad images) are addressed by `id`; fixed-item slots accept partial item lists and never create beyond N or delete; slider-style slots take the whole list in order (missing ones are deleted, min/max enforced). Items stored in the block config (promo tiles, value props, quick entries) are positional: send the whole list. Existing slide / ad-image / product / category / brand child endpoints are reused where they fit, with the missing cache busts added. Every write busts the page cache and bumps nothing but `updated_at` (version only on publish).

Duplicate copies the section row, its blocks and **all** child rows (slides, ad images incl. new columns, products, categories, brands), clears `is_paid` items and ad bindings, inserts right below, hidden on published pages.

Delete uses the existing paid-ad 409 confirmation flow.

## 9. Storefront renderer

- `page-builder/section-renderer.tsx`: `template` → component from `templates/registry.ts`; no template or unknown key → legacy `DynamicLayout` (kept for legacy sections). One component per template; shared primitives in `page-builder/primitives/` (`section-shell` for spacing/background/heading, `section-heading`, `media-tile`, `product-rail`, `countdown`, `rail` scroll-snap wrapper). No mega-component switching on layout.
- Each template handles missing/optional content: no image → tile hidden (or the whole section when nothing remains); no products → section hidden; text optional.
- Responsive per §2, RTL via logical utilities, images through `next/image` with correct `sizes`, hero image `priority` only for the first section.
- Tracking preserved: `SponsoredLink` for every paid-capable tile/slide/banner, `trackBlockClick` on tile clicks.
- Home (`features/noon/home/index.tsx`): renders `sections` only (no synthetic loose-block section). The hard-coded `<ClassifiedSections />`, `<FeaturedMarketers />` and the placement-banner slot heuristics are used **only when the page has no v2 section of that kind** (so unconverted/legacy pages look as before).
- `/deals` and category/search pages keep working (they read the same payload).

## 10. Design

Figma file "Nawy — UI/UX Redesign 2026" (`jxBNi8Fkc8AdRNRv3X0mjc`), new pages only (never edit existing nodes; never touch the file "Nawy — Client Notes Dec 2026"): `13 Section Library` (every template, desktop 1440 + mobile 390, EN), `14 Home — Default` (composed home: desktop EN, mobile EN, desktop AR, mobile AR), `15 Page Builder v2 — Admin` (builder + library modal). Use the file's variables/text styles/components. Brand: teal `#06807F`, deep teal `#11535F`, yellow `#F8B200`, coral `#F36302`, neutrals; Inter (EN) / Cairo (AR). Imagery: local ComfyUI only (`docs/design-refactor/tools/comfy_gen_v2.py`), no text, logos or faces in images.
