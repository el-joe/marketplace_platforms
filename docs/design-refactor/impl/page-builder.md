# Stream report — page-builder (admin Page Builder editor)

Date: 2026-12-02 · Spec: `docs/design-refactor/07-page-builder.md` · Audit: `docs/design-refactor/audit/E-page-builder.md`
Scratchpad: `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/page-builder/`

## Files changed

| File | Why |
|---|---|
| `backend/resources/views/admin/page-builder/index.blade.php` | New editor structure: top toolbar, pane switcher, library (search, 8 display categories, thumbnails, descriptions, render chips, section card), canvas frame + loading/error/empty states, properties header, icon sprite `<template>`, `window.PB_UI` strings. Every §8 id/class/data-attr kept on the same element type; inline `<style>` moved to the panel CSS. `#content` padding removed for this screen only via `#content:has(> .pb-editor)`. |
| `backend/resources/views/admin/page-builder/partials/block-thumb.blade.php` (new) | Inline SVG wireframe per block type (decorative, `aria-hidden`). |
| `backend/resources/views/admin/page-builder/partials/section-drawer.blade.php`, `version-drawer.blade.php` | RTL: panel anchored to `end-0`, slide direction mirrored; `max-w-full`; close on Esc (`x-on:keydown.escape.window`). No field/id changes. |
| `backend/resources/js/admin/page-builder-ui.js` (new) | All new behaviour, presentation only: search, device toggle, pane switcher, status/context/save pills, canvas states, properties grouping (CSS `order` + heading buttons), keyboard shortcuts. |
| `backend/resources/js/admin/page-builder.js` | Minimal hooks only: `import './page-builder-ui'`; `emitUi()` events (`pb:page-loading/loaded/load-failed/cleared`, `pb:config-form-inserted`, `pb:config-closed`); `pb:flush-save` listener → `clearTimeout(state.autoSaveTimer); saveConfig()`; `data-device-target` + `data-visible` on cards; `heroiconSvg()` uses the server-rendered registry icon; translated empty-section/“columns”/config-load-error strings. No endpoint, payload, ordering, validation or init-order change. |
| `backend/resources/css/redesign/page-builder.css` | All editor styles (in `@layer components` so `.hidden`/`.flex` toggles still win; one unlayered block for the < 1024 pane switcher). |

Not touched: controllers, routes, services, models, migrations, config forms (`config-forms/**`), modals, lang files, layout/sidebar, Next.js/Flutter renderers. `block-card.blade.php` has another session's uncommitted edit — left as is. No PHP changed (no pint needed). Build: `flock … npm run build` ✓.

## Nav mapping
No menu changes (page reached via Content & Storefront → Pages, unchanged).

## Preservation checklist

| Check | Result |
|---|---|
| Core flow payloads (add block by click ×2, edit field + autosave, drag reorder, add section, delete block) captured before/after on a throwaway draft page | **Identical**, request order and JSON key order included (`before/requests.json` vs `after/requests.json`) |
| Config payload of **every** block type (20) on autosave | **Byte-identical incl. key order** (`before/forms.json` vs `after/forms.json`) |
| Palette drag-to-canvas | Same result before and after (no request in headless Chrome — see "Needs owner approval" #8) |
| §8 ids / classes / data-* / form names / window events / JS functions | All present; `#toolbar-actions-row` still toggled by JS; `#canvas-empty` keeps exactly one `<p>` (JS writes into it); `.pb-group` still Sortable clone source with the same child structure |
| Ctrl/⌘+S | Sends the one pending `POST blocks/{id}/config` + visibility immediately; the debounced save does not fire twice; nothing sent when nothing is pending |
| Esc / ↑↓ / `/` / device toggle / group collapse / section card / retry / 390 panes | 44/44 automated checks pass in EN and AR (`interact.mjs`) |
| Console | No new errors (only pre-existing WebSocket refused + Boost "Failed to send logs") |
| AR (rtl) + EN (ltr) at 1440 and 390 | Screens below; no horizontal overflow at 390 |
| Real pages | Only opened read-only (hero slider form, which does not autosave on open); verified no block revisions were written to non-test pages during the session |

### Data touched during verification (local DB)
- Created one draft page **"ZZ PB redesign test"** (Bahrain, type home, slug `home-2`, never published, so never resolved by the storefront). Left in place, empty (0 blocks, 0 sections) — delete it when convenient; note #4 below before deleting.
- An earlier test page "ZZ PB test before" was soft-deleted by the first run; because of the slug bug (#4) it blocked new Bahrain home pages with a 500. I renamed that trashed row's slug to `zz-pb-redesign-test-trashed-01a23442` to restore the previous state. No other rows changed.

## Screenshots (scratchpad)
- Before: `before/pb-{ar,en}-{1440,390}-{empty,page,block}.png`, `before/0*-*.png`, `before/form-<type>.png`
- After: `after/pb-{ar,en}-{1440,390}-{empty,page,block}.png`, `after/0*-*.png`, `after/form-<type>.png`
- Interactions: `after/interact/{en,ar}-{error-state,empty-page,properties-grouped,properties-collapsed,search,device-mobile,device-tablet,section-drawer,shortcuts,390-library,390-properties}.png`
- Scripts: `flow.mjs`, `forms.mjs`, `shots.mjs`, `interact.mjs`

## Stopped for preservation
- **Session Undo/Redo** — cannot guarantee identical re-submission (widget state: Summernote, Select2 labels, flatpickr, media fields, repeaters). Skipped; alternative documented in 07 §2.
- **Closing with the X button while an autosave is pending** still drops the edit (pre-existing). Esc and ↑/↓ (new paths) flush first; the X button was left unchanged.
- **Physically regrouping config-form markup** (would change JSON key order) — used CSS `order` instead.
- Did not fix any bug below, did not add `beforeunload`, did not expose hidden page fields, did not add duplicate/revision UIs.

## Needs owner approval (pre-existing behaviour; recommendation in each)
1. **Preview button 404** — `/preview/page/{id}` has no route. Recommend an admin-authenticated preview route that renders `Shared\PageBuilderService::resolve()` for a page id regardless of status (also unlocks a real device preview).
2. **Audience mismatch** — blocks store `logged_in`/`vip`, `resolve()` callers pass `authenticated`, so those blocks never show. Recommend mapping `authenticated → logged_in` (and VIP lookup) in the resolver.
3. **`text_block` HTML unsanitised** on the Shared render path → stored XSS by any `pages.manage` user. Recommend `App\Support\HtmlSanitizer::clean()` on render (allowlist ⊇ Summernote output) — security priority.
4. **New: page slug collides with soft-deleted pages** — `PageBuilderService::generatePageSlug()` checks `Page::where(...)` without `withTrashed()`, but the unique index includes trashed rows → creating a page after one with the same base slug was deleted returns **HTTP 500**. Recommend `withTrashed()` (as `uniqueSlugForCountry()` already does).
5. **Spurious autosave on opening some forms** (e.g. divider fires `change` on load → writes config + 2 revisions, live on published pages, just by clicking the block). Recommend not emitting change events during init.
6. **X-button data loss** within the 700 ms debounce (see above). Recommend flushing on close, as Esc now does.
7. **Block delete ignores 409 `requires_confirmation`** (ad bookings) — shows a generic error. Recommend the same confirm-and-retry as page delete.
8. **Palette drag-to-canvas** produced no request in headless Chrome before or after; the dragged item is the wrapper `div`, which has no `data-block-type`, so `handlePaletteDrop` likely posts nothing/undefined. Please verify by hand in Chrome; fix = read the type from the inner `.palette-btn`.
9. **Hard-coded English** remaining in forms/JS (section delete confirm, hero-slider announcement note, picker "Remove", slide/ad image fallbacks) and the new UI strings that live inline in `index.blade.php` — recommend the lead moves `$ui`/`$pbUi` into `lang/{en,ar}/admin.php`.
10. **Additive UX from audit §7A** not done (owner sign-off): expose slug/SEO/OG/publish_at/unpublish_at/app_context in the edit-page modal; Duplicate-page button (warn: picks not copied); block revision drawer; `max_per_page` soft warning.
11. **`/` shortcut** on this screen now focuses the block library instead of the sidebar search (Ctrl/⌘+K unchanged) — confirm acceptable.
12. Templates & saved sections — proposal in 07 §4 (needs migrations + endpoints).

## Known issues
- Focus order follows DOM, not the grouped visual order, where a form interleaves groups (07 §5.2).
- Device dimming/badges refresh on next page load after changing a block's device target (cards are not re-rendered after a visibility save — pre-existing).
- Render-support chips are a static map (update `$renderSupport` when Next.js/Flutter add blocks).
- `mega_deals` registry icon `fire` is not in the shared `<x-heroicon>` set → falls back to the cube (lead-owned component).
