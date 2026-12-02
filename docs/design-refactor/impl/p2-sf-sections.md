# P2 stream "sf-sections": storefront page-builder sections (P2-S1, owner decision Q1)

Date: 2026-12-02. Scope: `frontend/src/components/shared/page-builder/sections/*` and the spacing in `page-builder/index.tsx`. These files are read-only and were not touched: `helpers/to-renderable-sections.ts`, `blocks-catalog.ts`, `track-block-click.ts`, `pick-localized.ts`, `types.ts`, `globals.css`, `components/ui/*`, and every other frontend file. No translation keys were added.

## Figma (done first)
Page **"12 Storefront — Page-builder sections"** (`21:2`) in `jxBNi8Fkc8AdRNRv3X0mjc`. It has four boards, and each one shows all 14 sections:

| Board | Node |
|---|---|
| Desktop 1440 · EN · LTR | `23:5620` |
| Mobile 390 · EN · LTR | `23:6206` |
| Desktop 1440 · AR · RTL | `24:621` |
| Mobile 390 · AR · RTL | `24:1207` |

The boards reuse the file's semantic and primitive colour variables, the radius variables, the EN/AR text styles, the Elevation e1/e2 effect styles, the Button (Secondary) component and the Icon components. The images are neutral placeholders. No existing page or node was edited. Node IDs are in `docs/design-refactor/figma/ledger-sf-sections.json`.

## Design rules applied in code
- **Rhythm:** blocks pad 12 px (mobile) or 20 px (desktop) top and bottom, so neighbouring sections sit 24 px or 40 px apart. Sections with a background colour or image become rounded-2xl panels.
- **Section header:** `text-primary`, bold, 18/20/22 px. "View all" is a brand-50 pill with a chevron that mirrors in RTL.
- **Cards:** radius 12 to 16, and either a border or a shadow, not both. On hover: e2 shadow and a brand-200 border. Category chips are rounded brand-800 pills placed at the logical start or end.
- **Slider arrows:** the same Swiper `navigation`, re-skinned through `sliderNavClass`: white, e2 shadow, no border. The global CSS still hides them below 768 px and still hides disabled ones. Swiper mirrors them in RTL.
- **Countdown (mega-deals):** a brand-900 pill with a yellow hourglass and tabular numbers, `dir="ltr"`. It replaces the grey notch shape.
- **Hero:** rounded-2xl on desktop too. Dots are a brand-600 pill on a white chip.
- Only Phase 1 tokens are used: `brand-*`, `shadow-e1/e2`, `text-primary`, `text-light`, `border-color`, `gray-2` and `yellow`. The quick-entries amber/sky/emerald/violet tints and the flash-sale purple/black were replaced by brand tints.

## Files changed
| File | Change |
|---|---|
| `page-builder/index.tsx` | Spacing rhythm. Rounded panel for sections with a background. Column gap `gap-3/4` when there are 2 or more columns (it was `gap-2` from 3 columns). Removed the no-op `mb-6a` typo class. `device_target` classes are unchanged. |
| `sections/section-styles.ts` (new) | Shared class strings: `sliderNavClass`, `sectionHeadingClass`, `imageChipClass`. |
| `section-title.tsx` | Heading style. The View-all `Button` becomes a ghost pill with a chevron. Same `Link` href. |
| `hero-slider.tsx` | Card radius and shadow, rounded on desktop, arrow skin, dots chip. The Swiper props are unchanged. |
| `slide-caption.tsx` | Type scale, inset padding, CTA shadow. |
| `banner.tsx` | Rounded wrapper. |
| `images-grid.tsx` | Rounded tiles with a hover shadow. The background-colour variant gets a rounded panel. The heading uses the shared style. Widths, heights and `object-fill` are unchanged. |
| `images-slider.tsx` | `rounded` shape → `rounded-xl`, ring and hover shadow, label colour, arrow skin. |
| `category-pills.tsx` | Ringed circles with a brand hover, label colour, `lg:gap-4`. |
| `quick-entries.tsx` | Brand tint tiles with a border, a gradient scrim on image tiles, a white icon chip, and a decorative chevron on desktop (RTL-mirrored). `trackBlockClick` and the hrefs are unchanged. |
| `flash-sale.tsx` | Card surface. The category chip sits over the image. The footer band is brand-900, with a truck icon only when `shipping_badge` exists. Arrow skin. The outer `px-4` was removed so the section aligns with the others. |
| `mega-deals.tsx` | Panel (brand-50 when no admin colour is set), countdown pill, header, "All deals" pill. The same `CountDown`, href and translation are used. |
| `mega-deals-card.tsx`, `spotlight-card.tsx` | Card surface, chip, hover zoom. |
| `products-slied.tsx` | Arrow skin only. |
| `html-content.tsx` | Typography through descendant classes (`[&_a]`, `[&_h2]`, …). The `dangerouslySetInnerHTML` path is untouched. The `prose` class was kept, although the typography plugin is not installed, so it is a no-op. |

## Preservation checklist
| Check | Result |
|---|---|
| Props and data fields read, block order, item counts | Unchanged. Only class names and wrapper markup changed. |
| Link hrefs (home, EN/AR × 1440/390) | `main a[href]` lists are **identical and in the same order** before and after: 106 links in each of the 4 views. |
| Sections, slides, buttons in the DOM | 6 / 42 / 60, the same before and after, in all 4 views. |
| `trackBlockClick`, `SponsoredLink` ad tracking, Swiper config (slidesPerView, breakpoints, loop, autoplay, grid) | Unchanged |
| Breakpoints where content changes | Unchanged: `device_target` classes, the hero 768 breakpoint, Swiper breakpoints and the `md`/`lg` image switches. |
| Alt texts | Unchanged |
| `npx tsc --noEmit -p .` | Clean |
| `npx eslint` on the changed files | Clean |
| Console | 0 errors in all 4 views. |
| RTL | The chevrons compute to `rotate: 180deg` in AR. Disabled Swiper arrows still compute to opacity 0. |

## Screenshots
`/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-sections/{before,after}/home-{en,ar}-{1440,390}.png`, plus `report.json` (hrefs and counts). Scripts: `shoot.cjs`, `check.cjs`, `figma-builder.js`.

## Known issues / not verified
- **There is no `/pages/[slug]` or campaign page with blocks in the local DB.** Every page that has blocks is a country home. So mega-deals, image-slider, promo tiles and the spotlight cards were type-checked and designed in Figma, but they were not rendered with data. The UAE home renders hero, quick entries, product rows, category pills and the text block. Flash sale and the banner render nothing there (no data). Re-check them once a CMS page uses them.
- The enabled-arrow skin could not be seen live: every local slider has fewer items than `items_per_row`, so Swiper disables the arrows. The computed styles of the disabled arrows were checked.
- The mega-deals countdown is now always shown LTR (HH:MM:SS). Before, RTL flipped the order of the digits. This follows the design rule "numbers stay LTR".

## Stopped for preservation
- The `CountDown` and `ProductCard` components (outside `page-builder/`) were not restyled; only wrapper classes in my files override them.
- The flash-sale `href={`products/${…}`}` is relative (no leading slash). It was left as is.
- I did not change the Swiper `spaceBetween` values.

## Needs owner approval
- Install `@tailwindcss/typography` (or drop `prose`) so that admin HTML in `text_block` gets full typography.
