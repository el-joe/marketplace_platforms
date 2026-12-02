# 07 — Page Builder: editor redesign spec (Phase 8)

Date: 2026-12-02 · Stream: page-builder · Scope: brief Phase 8 + §4 item 5 (preserve the existing engine).
Source audit: `docs/design-refactor/audit/E-page-builder.md` (architecture, data model, block catalogue, risks, §8 preservation contract).
Implementation report: `docs/design-refactor/impl/page-builder.md`.

## 1. Current capabilities (unchanged by this work)

- **Engine**: relational, server-hydrated blocks. `pages → page_sections → page_blocks` + child tables (slides, ad images, product/category/seller/brand picks). `page_blocks.config` is a JSON object rebuilt **in full** from the config form on every save (`collectFormData()`), so form field `name`s are the data schema.
- **Editor**: Blade page + one jQuery/SortableJS module (`resources/js/admin/page-builder.js`). Server-rendered per-type config forms (`config-forms/{code}.blade.php`), 700 ms debounced autosave (config + visibility endpoints), sections with stack/column layouts, drag-and-drop reorder, page create/edit/copy-to-country/delete, publish (snapshot + version), version history restore, per-block analytics tab, cache clear.
- **20 addable block types** in 5 registry groups (hero, products, ads_banners, discovery, engagement) + 3 legacy types. Next.js renders 13, Flutter 15 (matrix in the library chips, see §3.2).
- **Edits are live**: block and section changes write the live rows; "Draft/Publish" exist only at page level.

## 2. What changed (presentation layer only)

| Area | Before | After |
|---|---|---|
| Layout | 3 columns; toolbar crammed into 2 rows above the canvas only; layout padding left the editor floating inside `#content` | Full-bleed editor: **top toolbar** across all panes (page picker + edit/copy/delete, status pill, context, save state, device toggle, Add section, New page, History, Preview, Clear cache, **Publish** as the one teal primary, shortcuts help) above a **3-pane workspace** (library 280 · canvas · properties 360) |
| Library | Flat list grouped by registry `group`, icon + label, ⓘ popover | **Search** (`/` to focus, Esc clears, AR diacritics ignored) + **8 display categories**: Layout, Hero & banners, Products, Categories & brands, Promotions & offers, Content & media, Marketing, Advanced (fallback for unmapped codes). Each item: **SVG wireframe thumbnail**, label, 2-line description (registry `description_*`), **render-support chip** ("Web only", "App only", "Not on storefront yet"), `≤ max_per_page` chip, original ⓘ popover. A "Section (container)" card opens the existing section drawer. Live slider preview moved into a collapsible footer. Empty "no match" and "no block types" states. |
| Canvas | Grey list of white cards, generic cube icon for every block, English-only empty strings | Page-like **frame** (browser bar with `country / slug` and current device), section frames with header drag handle + hover toolbar, cards with the **real registry icon**, category-tinted icon tile, selected accent bar, hover action toolbar, striped background for hidden blocks, dashed drop zones for empty sections/columns, translated placeholders. Loading **skeleton**, **error state with Retry** (re-triggers the same `#page-select` change → `loadPage`), "No page selected" / "This page is empty" states. |
| Device toggle | — | Desktop / Tablet / Mobile widths (1200 / 768 / 390) for the outline; blocks whose `device_target` excludes the chosen width are dimmed; columns stack on mobile. Purely visual, remembered in localStorage. |
| Properties | One long form, styling + visibility sections at the bottom | Header with block icon + title + save status; fields grouped under collapsible **Content / Media / Layout & display / Visibility & schedule / Advanced** headings (collapse state remembered). Done with CSS `order` + inserted heading buttons only — **no input is moved, renamed, re-created or re-valued**. |
| Save state | `#save-indicator` text that is only set for load/reorder | Pill: "Unsaved changes… / Saving… / Saved · hh:mm / Save failed / All changes saved", driven by the existing input events and the existing AJAX calls. Tooltip says block edits on a **published** page go live immediately (true today). |
| Keyboard | — | `Ctrl/⌘+S` flushes the pending debounced autosave through the same `saveConfig()` (no request when nothing is pending); `Esc` closes info popover → shortcuts → modal → (drawers close themselves) → clears search → closes properties (flushing a pending save first); `/` focuses library search; `↑/↓` select previous/next block (flushing first). |
| Below 1024 px | Fixed 3-column grid overflowed, canvas unreachable on phones | Pane switcher (Library / Canvas / Properties); selecting a block opens Properties, adding a block returns to Canvas; no horizontal overflow at 390. |
| RTL | Drawers slid in from the right in Arabic too | Drawers anchor to the inline end and slide from the correct side; all new CSS uses logical properties; uppercase/letter-spacing disabled for Arabic headings. |

**Undo/Redo: not implemented (deliberately).** The brief allowed it only if it re-submits the previous config through the existing save path with the same fields. That cannot be guaranteed client-side: restoring a snapshot requires writing values back into widgets that keep their own state (Summernote, Select2 async selects with labels, flatpickr, media fields with previews, Alpine `x-model`, repeaters such as `tiles[i][…]`/`items[i][…]` that `applyConfigToForm()` cannot map). A partially restored form would be re-saved over the real data by the next autosave. Safe future path: a block-revision drawer using the existing `GET blocks/{id}/revisions` + `POST revisions/{id}/restore` (server-side, already stores `config_snapshot`) — needs owner approval because restore is a data write.

## 3. Capability matrix vs brief Phase 8

Legend: **S** Supported · **P** Partial · **M** Missing (additive, not done) · **NA** Needs new architecture (approval).

### 3.1 Editor layout (item 1)
| Ask | Before | Now | Note |
|---|---|---|---|
| Left library | S | **S+** | search, categories, thumbnails, descriptions, render chips |
| Centre canvas | P | **P+** | page-like outline; still not a rendered WYSIWYG preview |
| Right properties | S | **S+** | grouped, collapsible |
| Top toolbar | P | **S** | single toolbar; Publish primary |
| Save | P (autosave only) | **S** | autosave + Ctrl/⌘+S flush + visible save state |
| Preview | P/broken | P/broken | `/preview/page/{id}` has no route (pre-existing, owner approval) |
| Undo / Redo | M | M | see above; NA for persistent undo |
| Device preview | M | **P** | outline widths + device_target dimming; a real rendered preview needs a preview route (NA) |
| Publish | S | S | unchanged |

### 3.2 Library categories (item 2)
| Category asked | Status | Block types |
|---|---|---|
| Layout | P | sections/columns (drawer), `divider` |
| Headers | NA | no header block type |
| Hero sections / banners | S | `hero_slider`, `full_banner`, `ad_images_2col/4col`, `image_slider` |
| Product sections / grids / featured | S | `product_row`, `mega_deals` (+ manual picks) |
| Categories | S | `category_pills`, `quick_entries`, `brand_strip` (app only) |
| Offers | S | `flash_sale`, `deal_of_day` (app only), `countdown_*` (not rendered), `promo_tiles` |
| Testimonials / statistics / footer | NA | no block types |
| Content | S | `text_block` (web only) |
| Image galleries | S | `image_slider`, ad images, promo tiles |
| Videos | P | `video_banner` saved but **not rendered** by web or app |
| Forms | P | `newsletter_signup` saved but **not rendered** |
| Custom HTML | NA (do not add without sanitiser) | — |

### 3.3 Visual editing (item 3)
| Ask | Status |
|---|---|
| Drag & drop / section reordering | S (unchanged; palette drag source unchanged) |
| Nested elements | P (section → columns → blocks) / NA deeper |
| Live preview / inline editing | NA |
| Responsive configuration | P (`device_target`, desktop/mobile images & ratios) + outline device toggle |
| Device-specific visibility | S |
| Duplication / copy-paste | P (page duplicate API without UI) / M block duplicate (needs endpoint → approval) |
| Undo/redo | M |
| Autosave | S (+ save-state indicator, Ctrl/⌘+S) |
| Reusable sections & templates | NA (see §4) |

### 3.4 Properties panel (item 4)
| Ask | Status |
|---|---|
| Content, images, links & actions, visibility | S (grouped) |
| Colours / backgrounds | P (block & section background, a few text colours) |
| Spacing | P (divider margins; section padding exists in DB, no UI, not rendered by Next.js) |
| Alignment | P (`text_block`) |
| Typography / borders | NA (no config keys; renderers would ignore them) |
| Responsive | P |

### 3.5 Templates (item 5) — NA today. See §4.
### 3.6 Investigate list (item 6)
| Topic | Status |
|---|---|
| Global styles / tokens / theme presets | NA |
| Reusable blocks | NA |
| Version history | P (page snapshots; restore loses child rows; block revisions without UI) |
| Page duplication | P (API, no button; categories/sellers/brands not copied) |
| Draft / publish | P (status + version; edits are live) |
| SEO settings / metadata | P (columns + API exist, no editor UI; storefront does not read them) |
| Custom CSS | not supported (keep it that way) |
| Multi-language editing | S (en/ar pairs + tabs) |
| RTL/LTR preview | M (editor RTL is correct; no rendered preview) |

### 3.7 Performance & reliability (item 7)
Preserve content: **S** — verified field-for-field for all 20 block types (see impl report). Sanitize user content: **P** (`text_block` HTML unsanitised on the Shared render path — owner approval). No new requests on load; icon sprites and thumbnails are inline SVG (no image assets).

## 4. Templates & reusable sections — proposal (future, needs approval)

Goal: start pages from a template and reuse a configured section, **without** a second engine.

1. **Phase A — "Start from page" (smallest, additive)**: a `pages.is_template` boolean (migration) and a "Templates" tab in the New-page modal listing template pages per type (homepage, landing, campaign, category, promotional, content). Creating from a template calls the existing `duplicatePage()` path (fix first: copy categories/sellers/brands picks; new slug strategy that ignores soft-deleted rows — see impl report). Templates are just draft pages, so the storefront never resolves them.
2. **Phase B — Saved sections**: `section_templates` (id, name_en/ar, page_type scope, `sections_snapshot` + `blocks_snapshot` in the **same shape** as `page_revisions`, plus child rows serialised). "Insert saved section" in the library = server endpoint that re-creates the section + blocks + children on the target page (new ids), reusing `PageBuilderService` create methods. Library shows them under a "Saved sections" category with an auto thumbnail (block-type wireframes in order).
3. **Phase C — Linked (global) blocks**: a block row that references a shared block (`page_blocks.shared_block_id`), resolved at render time by both renderers. This is a real render-path change → only after Phase B proves useful.
4. **Seed templates** (owner to choose): Homepage (hero, quick entries, flash sale, product rows, banners), Campaign landing (hero, countdown, mega deals, promo tiles), Category (category pills, product rows by category), Content page (text blocks, images).

Rules for all phases: never change `config` shapes; store snapshots in the existing revision format; templates are copied, never live-linked, until Phase C; every template insert writes block revisions like a normal add.

## 5. Risks

1. **Form names are the schema** — the grouping layer deliberately never moves inputs (CSS `order`); any future refactor that physically regroups markup must re-run the field-for-field payload comparison (`scratchpad/page-builder/forms.mjs`).
2. **Tab order vs visual order** — with CSS `order`, keyboard focus order follows the original DOM; where a form interleaves groups (e.g. product row's "View all URL" sits after layout toggles in DOM), focus jumps between groups. Fix later by reordering Blade markup **per form** (safe only if the payload diff stays identical — key order in JSON changes, values do not).
3. **Autosave = live** on published pages; the save pill now says so, but the behaviour remains.
4. **`/` shortcut** is captured on this screen so it focuses the library instead of the sidebar search (Ctrl/⌘+K still opens the sidebar search).
5. **Render-support chips** are a static client map from Next.js `blocks-catalog.ts` and Flutter `page_builder.dart` (2026-12-02); update `index.blade.php` `$renderSupport` when renderers gain blocks.
6. Device dimming relies on `device_target` loaded with the page; after changing a block's device in Properties the card badge/dim updates on next page load (pre-existing card-refresh behaviour).
