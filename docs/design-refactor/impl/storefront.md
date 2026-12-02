# Storefront stream (Next.js 16): implementation report

Date: 2026-12-02. Scope: `frontend/**` only. Strict Preservation Mode was followed:
- No API call, request payload, query-string key, route, cart, checkout or pricing logic was changed.
- No page-builder block was added or removed.
- Every edit is to classes, markup wrappers or translations. There are also four additive client-only UI pieces: the marketer search/A–Z, the curated-picks rail, the measurement figure and the mega-menu keyboard path.
- Other sessions' uncommitted edits in the same files were kept. Each file was re-read just before a narrow edit.

## 1. Files changed

### Tokens and fonts
| File | Change |
|---|---|
| `app/[locale]/globals.css` | **Brand scale** `--brand-50…950` (same values as the panels' `primary-*`; 600 = #06807F, 800 = #11535F) with utilities `bg-brand-*` etc. Semantic `--action / --action-hover / --action-subtle` (+ `bg-action…`), elevation `--shadow-e1/e2/e3` (`shadow-e1…`), a z-index scale (`--z-sticky/floating/header/overlay`, defined for future use). **Legacy blues kept as names, re-pointed to teal**: `--color-blue` (#0057FF) and `--color-text-blue` (#3E72F7, utility `blue-2`) → brand 600; `--color-blue-2` (#2B4CD7, utility `blue-3`) → brand 700; `--color-light-blue` → brand 50. The original hexes stay available as `--legacy-blue*`. `--main-color` / `--color-green-2` now alias the brand scale. Collisions fixed: duplicate `--color-green-2` in `@theme` removed; self-referencing `--font-sans` replaced by `--font-app`. shadcn `--primary` / `--sidebar-primary` → teal, `--ring` → teal 45 %. (`bg-primary`/`text-primary` utilities are unchanged: they still mean the near-black text colour.) **Fonts**: `--font-app` = Inter → Cairo for LTR, Cairo for RTL, applied to `body`. Global brand `:focus-visible` outline for links, buttons, tabs and radios. Swiper active thumb border is teal. New `@utility card-product` (shared product-card surface). |
| `app/[locale]/layout.tsx` | Adds the `Inter` next/font (`--font-inter`) and `cairo.variable`. Top-loader colour #111 → #06807F. The Geist / Cairo classes are untouched. |

### CTA blues fixed one by one (raw Tailwind / hex blues the tokens could not reach)
| File | Change |
|---|---|
| `features/noon/productView/added-to-cart-sheet.tsx` | `hover:bg-blue-600` → `hover:bg-blue-3` (deep teal) |
| `features/noon/checkout/dialogs/receivers-dialog.tsx` | `blue-NNN` → `brand-NNN` (save button, focus rings, selected states) |
| `features/noon/productView/{base-info,inline-banner-slot}.tsx`, `dialogs/{easy-returns-dialog,extended-warranty-sheet,stander-warranty-dialog}.tsx` | `blue-NNN` → `brand-NNN` |
| `features/classified/**` (16 files) | `blue-NNN` → `brand-NNN`; `#0070f3` call buttons → brand |

### Owner reference (a): celebrity / marketer stores (boutiqaat-inspired)
| File | Change |
|---|---|
| `features/noon/marketers-list/index.tsx` | Adds the title band. Wraps the existing per-type rows in `MarketersDirectory`. Same fetches and params. |
| `…/marketers-list/components/directory-intro.tsx` (new, RSC) | "Marketers & Influencers" title, subtitle and store count. Uses the decorative `storefront/celebrity-stores-{ltr,rtl}` art with `alt=""` when present. |
| `…/marketers-list/components/marketers-directory.tsx` (new, client) | Search box and A–Z first-letter chips (letters come from the loaded names, so they work for Arabic too). While filtering, it shows a flat grid. Otherwise it renders the original rows (`children`) unchanged. There is no request and no URL change. |
| `…/marketers-list/helpers/use-marketer-directory.ts` (new) | The filter state and logic. |
| `…/marketers-list/components/marketer-card.tsx` (new) | Store card: cover band (`banner_url` or a gradient), round avatar, name, type badge, specialty, and **sales (`total_conversions`) + ads (`classified_count`)** counts from the existing list response. Links to the same `/marketer/{slug}`. |
| `…/marketers-list/helpers/constants.ts` (new), `marketers-list.tsx` | The row uses the shared card; the header gets a count pill and an RTL-mirrored "View all" chevron. |
| `features/noon/marketer-profile/profile-header.tsx` | Elevated identity card and violet type badge. Stats row: **followers** (`contact_details.followers_count`, shown only when above 0), **products** (`facets.kinds`), campaigns and sales, in compact number format. The cover falls back to redesign art, then a teal→violet gradient. |
| `…/marketer-profile/components/curated-picks.tsx` (new, RSC) + `index.tsx` | "{name}'s picks" rail made from `own_listings.items`, which the profile response already contains. It is hidden when there are none. |
| `…/marketer-profile/{listing-tabs,filters,price-filter,profile-actions}.tsx` | Brand active states (black → teal). The QR modal panel gets `role="dialog"`, `aria-modal`, a label, a logical close position and the e3 shadow. |

### Owner reference (b): classifieds (opensooq-inspired)
| File | Change |
|---|---|
| `features/classified/classifiedList/classified-card.tsx` | Dense **row card** on every width: thumbnail at the start (112 px on mobile, up to 256 px), then title, a prominent price, attribute chips, then a meta line (📍 location · 🕒 localised posted date · purpose pill). All existing controls are kept (call/"contact via chat", chat, favourite; the hard-coded "Verified user" badge; the exclusive badge; the photo count) with the same handlers. |
| `…/classifiedList/category-tags.tsx` | Category **chips**: round pill with the category image or emoji icon, plus the ad count when the API sends `product_count`. The selected chip is filled teal. |
| `…/classifiedList/classified-sidebar.tsx` | Category **tree** look: a rail, hover/selected rows and counts. The "Post your ad" card is restyled teal (same link, `/profile`). |
| `…/classifiedList/top-filter-bar.tsx` | Elevated bar with caption labels and stronger values. RTL divider fixed. **Dead controls are kept and only styled** (price select, "Filters" cell). |
| `…/classifiedList/classified-page-client.tsx` | List/Map toggle becomes a segmented control (`aria-pressed`); the empty state sits in a card. |
| `…/classifiedList/index.tsx` | `bg-gray-5` canvas. Decorative `storefront/classifieds-{ltr,rtl}` band on the all-ads landing only. |
| `features/classified/classified-view/index.tsx` | Detail page: the single long card is split into panels (gallery + header / specs + description / map + features / inquiry). Same components, same order. The sticky column offset clears the fixed header (`top-28`). |
| `…/classified-view/classified-header-details.tsx` | Brand price colour (was red), round favourite/share buttons and chip-style quick specs. Hard-coded English strings ("Notify me if price drops", "Share", "Reviews"…) are now translated. |

### Owner reference (c): size & fit (boksha-inspired)
| File | Change |
|---|---|
| `components/shared/size-guide/measure-figure.tsx` (new) | **Inline SVG** abaya outline with numbered dashed measurement lines. A line is drawn only for the measurement columns the guide actually has (length / height / bust·chest / waist·hip·width / sleeve / shoulder, matched by key). |
| `…/size-guide/size-guide-view.tsx` | Measurement table: brand header, zebra rows, sticky size column with **size chips**, and the recommended row highlighted. Find-my-size is an input group with a unit suffix; the cm/inch toggle is a segmented control. New **"How to measure" panel**: the figure, a numbered legend (same numbers as the figure), then the vendor's own steps and image. Compact mode (the add-to-cart modal) is unchanged: no panel. |
| `…/size-guide/size-guide-sheet.tsx`, `features/noon/size-guide/index.tsx` | The "Size guide" trigger is a pill button (it was an underlined link). The sheet header is tinted. |
| `features/noon/productView/variants.tsx` | Size/variant chips: rounded, teal selected state with ring, and the selected value shown next to the attribute name ("ABAYA SIZE **50**"). Same links and disabled logic. |
| `features/noon/productView/custom-measurements/index.tsx` | "Your measurements" card: ruler header, unit tags, 40 px inputs with a teal focus, the allowed range shown under number fields (from the existing `MEASUREMENT_RANGES`), and a tinted error box. Validation, values and the cart payload are untouched. |

### Shells
| File | Change |
|---|---|
| `layout/noon/header/Header.tsx` | **Sticky on mobile** (`sticky md:fixed`, CSS only), a hairline border on mobile and the e1 shadow on desktop. The avatar `#101628` → brand 800. Count badges use a logical position (`-end-2`) and grow for 2+ digits. |
| `layout/noon/header/categories-nav.tsx` | Mega menu: **hover unchanged**, plus a keyboard path: focus opens the panel, Escape or tabbing out closes it, and `aria-haspopup` / `aria-expanded` are set. The broken height-cap classes (`…)]s`, `max-h-121s`) are fixed to `max-h-[calc(100vh-200px)]`. Teal hover/active underline, `bg-black/35` scrim, and logical, RTL-mirrored, labelled scroll arrows. |
| `layout/noon/MobileNav.tsx` | Labels **11 px** (were 9 px) and semi-bold. Active tab in teal with `aria-current`. Badge at a logical position. Top border and soft shadow. Same items and destinations. |
| `components/shared/product-card.tsx`, `SpecialProductCard.tsx`, `features/noon/wishlist/product-card.tsx` | **Style-level unification**: the root uses `card-product` (radius 14, border, white, hover e2 + teal border). No prop or handler changes. |
| `components/ui/sheet.tsx`, `components/shared/dialogs/confirm-dialog/index.tsx` | Dialog styling: scrim `black/40`, e3 shadow, radius 16 on dialogs, rounded top on bottom sheets. |
| `helpers/redesign-art.ts` (new) | Server helper that finds optional art in `public/images/redesign/` by keyword. It prefers the page direction (`-ltr`/`-rtl`), then the full-size file, then AVIF. It returns null when the art is absent, so pages fall back to CSS. |
| `locale/{en,ar}.json` | New keys only: `marketers.{cardSales,cardAds,searchLabel,searchPlaceholder,azLabel,clearSearch,noMatches}`, `marketerProfile.{followers,curatedPicks}`, `classifiedHeaderDetails.{notifyPriceDrop,priceDropAlertSet,share,linkCopied,reviewsCount,favorite}`, `header.categoriesNav.{prev,next}`. Round-trip formatting was identical. |

Decision for (c): **improve the existing product-page implementation** (chips → guide sheet → "Your measurements" card), driven by the vendor size-guide columns. A separate attribute-driven module was not built:
- The data model already separates variant sizes (chips) from custom attributes (card).
- Merging the modal and card renderers into one `CustomAttributeField` touches the add-to-cart path and should be a separate, reviewed change.

## 2. Nav mapping
No menu items were regrouped, added or hidden. The header, mega menu, mobile nav, account links and footer keep their items, order and destinations. Only styling and the keyboard/ARIA behaviour of the mega menu changed.

## 3. Preservation checklist
| Check | Result |
|---|---|
| API calls / request payloads / query keys | Unchanged. The marketer search/A–Z filters loaded data client-side only. |
| Cart / checkout / pricing / custom-attribute validation | Unchanged (only classes in `custom-measurements`, `variants`, `receivers-dialog`, `added-to-cart-sheet`) |
| Routes and links | No route added or removed; every `href` is unchanged. |
| Page-builder blocks | Same blocks render. Only `SpecialProductCard`'s root class changed. |
| Dead classified controls (price select, Filters cell, sort) | Kept in place, styled only, not wired. |
| `npx tsc --noEmit` | Clean |
| eslint on changed files | 0 new errors. The remaining errors are older `no-html-link-for-pages` hits in `classified-view/classified-sidebar.tsx` (lines I didn't touch) plus older warnings. |
| No legacy blue left on money paths | A computed-style scan for #0057FF/#3E72F7/#2B4CD7/#0070F3/#0066CC on home, cart, two product pages, the classifieds landing, a marketer profile, `/travel` and a category came back **clean**. |
| Mega menu | Focus → `aria-expanded=true`; Esc → false; hover still opens it (EN + AR). |
| Mobile nav labels | 11 px (EN + AR) |
| Sticky mobile header | Header `top` = 0 after an 800 px scroll at 390 px (EN + AR). |
| Fonts | `body` computes to Inter for EN and Cairo for AR. |
| Console | No new errors. The only console errors are older ones on the classified detail page (Google Maps `ApiProjectMapError` and a 401 on a guest-only call) and the 404 on `/size-guide/[id]` (D5 below). A 404 I introduced (emoji `icon` used as an `<img src>`) was found and fixed. |

## 4. Screenshots
Before and after, for each of home, category, product, abaya product, /marketers, a marketer profile, /classified, a classified category, a listing, cart and size-guide, in EN/AR at 1440/390:
- `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/storefront/before/*.png`
- `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/storefront/after/*.png`

Interaction shots in `after/`:
- `sizeguide-sheet[-bottom]-{en,ar}-{1440,390}.png`
- `megamenu-focus-{en,ar}-1440.png`
- `cart-scrolled-{en,ar}-390.png`

Scripts: `shoot.cjs`, `interact.cjs`, `sheet.cjs`, `blues.cjs` in the same folder.

## 5. Stopped for preservation
- **One shared `CustomAttributeField`** for the add-to-cart modal and the PDP card: it touches the add-to-cart path. Recommended as a separate, reviewed change.
- **Escape / focus trap for the hand-rolled overlays** (QR modal, classified gallery, contract modals, custom-attributes modal): adding key handling changes behaviour. Only ARIA and styling were added to the QR modal.
- **Wiring the classified sort / price / "Filters" controls** (audit D3): left as is.
- **Removing `html { user-select: none }`**: a behaviour change, left as is.
- **Replacing the noon "EID SALE" image in the mobile nav** (hot-linked from nooncdn): it is a visible menu item, so it is kept.

## 6. Needs owner approval (with recommendation)
| # | Item | Recommendation |
|---|---|---|
| D1 | `/tickets`, `/my-contracts`, `/nawy-card` return 500 for guests; `/chats` renders for guests (missing from `PROTECTED_ROUTES` in `proxy.ts`) | Add them to `PROTECTED_ROUTES`. |
| D2 | Soft-404: unknown paths (`/celebrities`, `/classifieds`) render the PLP catch-all with 200 | Make the catch-all call `notFound()` on an empty category lookup. Optionally redirect `/celebrities` → `/marketers` and `/classifieds` → `/classified`. |
| D3 | Classified price select, "Filters" cell and sort are not wired | Wire them to the existing listing API params (`sort`, `price_min/max`) or hide them until they are. Today they look interactive but do nothing. |
| D4 | 12 fake noon "customer photos" on every product's reviews (`rating-and-reviews/reviews.tsx`) | Remove them, or render real review media only. |
| D5 | **New:** `/size-guide/[id]` always 404s. `features/noon/size-guide/api/get-size-guide.ts` calls `fetchInstance(…, true)` (the `/api/public/v1` base), but the route exists only under `/api/customer/v1/{country}/size-guides/{id}` (verified with curl: public 404, customer 200). This breaks the "Open full size guide" link in the sheet. | Drop the `true` (public) flag. This is a one-line request change, so approval is needed. |
| D6 | The "Verified user" badge on every classified card is hard-coded (`{true && …}`) | Drive it from a real seller-verification flag, or remove it. |
| D7 | The classified card's phone button only toggles local state (there is no reveal API) and the "Chat" button has no handler; both sit inside the card `<Link>` (nested interactive) | Point both at the detail page's existing contact/chat actions. |
| D8 | Branded copy from the reference site on the classified detail sidebar ("Sell Anything on **OpenSooq**") | Change it to Nawy wording (translation change). |
| D9 | Hot-linked nooncdn assets (mobile-nav EID image, footer app badges, wishlist/address empty states, warranty art) | Replace them with local Nawy assets; the `public/images/redesign/empty-states/*` art now exists. |
| D10 | The classified detail `<h1>` always shows `titleAr`, with `titleEn` as subtitle, whatever the locale | Show the locale's title first. |
| D11 | Marketer index: a "Celebrity stores" entry in the header / mega menu (none exists today) | Add it as a nav item; this is a menu change, so it needs approval. |

## 7. Known issues / not verified
- **Marketer store cards and search/A–Z are untested with real data.** The local DB has one marketer, with `gender = null`, and `/marketers` always forces a gender, so the list renders its empty state. The code type-checks, and the empty state, the title band and the profile page were checked. Test it once a marketer has a gender.
- The tailored-measurements card could not be shown: no product has `product_custom_attributes` locally. The abaya product shows variant size chips and the size-guide sheet, and both were verified.
- The `card-product` utility sets the radius and border. Callers passing their own `rounded-*` / `border-*` classes may override it, depending on Tailwind's utility order.
- `--z-*` tokens are defined but not yet applied to the floating pills (LiveStream / Nawy Options / PDP bar). Re-stacking them is the next shell step.
- The Geist font classes are still on `<html>`; `body` now sets the family explicitly. Removing Geist is a follow-up.
