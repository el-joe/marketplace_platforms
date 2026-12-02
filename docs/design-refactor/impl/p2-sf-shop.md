# Phase 2 stream "sf-shop" (storefront listing, PDP, cart, checkout, misc pages): implementation report

Date: 2026-12-02. Scope from the gap plan: P2-S2 (listing), P2-S3 (rest of the PDP), P2-S4 (cart, checkout, success), P2-S6 (seller, gift cards, Nawy Options, live streams, travel). Approved behaviour changes in this stream: R7, R8, R12, R13, R15 and R16.

Strict Preservation Mode applied to everything else:
- No API call, request payload, query-string key, form field name, validation rule, checkout step order, cart, pricing or payment logic changed.
- Every edit outside the R-items is a class, a wrapper element, an empty/loading state, or a new presentational component.
- Files owned by other streams were not touched (page-builder `sections/**`, `(profile)/**`, `backend/`, `*_app/`). Their uncommitted edits in the shared working tree were left alone.
- No new translation keys were needed. Every string comes from existing keys, so `locale/{en,ar}.json` were not edited.

## 0. Figma (designed first)

Page **"13 Storefront — Listing/PDP/Cart/Checkout"** (`23:4349`) in file `jxBNi8Fkc8AdRNRv3X0mjc`. Node ids are in [`figma/ledger-sf-shop.json`](../figma/ledger-sf-shop.json).
- **Reused from "01 Design System":** Button, Empty State, the EN/AR text styles, the e1/e2 effect styles, and the Color + Radius variables. No hex values were used except product swatches.
- **New local component sets on the page:** `SF/Product Card` (LTR/RTL) and `SF/Header` (Desktop/Mobile × LTR/RTL).
- **21 screens:**
  - Listing: desktop EN, mobile EN, mobile AR.
  - PDP: desktop EN, mobile EN, mobile AR.
  - Cart: desktop EN, mobile EN, mobile AR, empty state.
  - Checkout: desktop EN, mobile AR. Checkout success: desktop EN.
  - Seller, Gift cards, Gift card detail (mobile AR), Live streams, Travel, Nawy Options (mobile), Category hub (mobile), Deals/Campaign empty state.
  - Plus a rules note (`25:3918`).

## 1. Files changed

### Approved behaviour changes (R-items)
| R | Before → after | Files | How verified |
|---|---|---|---|
| R7 | Guests got a 500 on `/tickets`, `/my-contracts` and `/nawy-card`, and `/chats` rendered for guests → all four now redirect guests to `/?authDialog=on`, like the other account routes | `proxy.ts` (`PROTECTED_ROUTES` +4) | curl as a guest: 307 → `/?authDialog=on` on all four. With the test customer's cookie: 200 on all four |
| R8 | `/size-guide/[id]` always 404'd because it called the public API base → it now calls the customer API (`/api/customer/v1/{country}/size-guides/{id}`) | `features/noon/size-guide/api/get-size-guide.ts` (dropped the `isPublic` flag) | curl `/uae-en/size-guide/01a23440-…`: 200 with title "Abaya size guide \| Nawy". An unknown id still returns 404 |
| R12 | (a) Every product showed 12 hot-linked noon "customer photos" → removed (the reviews API has no media). The "Verified purchase" pill now shows only when `is_verified_purchase` is true (it was hard-coded on every review). The hard-coded "(185)" mobile count was removed. | `productView/rating-and-reviews/reviews.tsx` | Playwright: 0 review images on the PDP. tsc is clean |
| R12 | (b) Classified card: removed the hard-coded "Verified user" badge (there is no seller-verification flag in the card API). Removed the dead "Contact via chat" button (it only toggled local state) and the dead "Chat" button (no handler). Both sat inside the card `<Link>`; the ad page keeps the real contact and chat actions. | `classified/classifiedList/classified-card.tsx` | Playwright on `/classified`: "Verified user" and "Contact via chat" counts are 0. The card still links to `/classified/find/{slug}` |
| R12 | (c) Classified price select **wired** to the listing API's existing `min_price` / `max_price` params (`BrowseController::classifiedCategory`). It used to set local state only. Ranges: <500k, 500k–1m, 1m–2m, 2m+. | `classifiedList/top-filter-bar.tsx`, new `classifiedList/helpers/price-ranges.ts`, `classifiedList/api/get.ts` (optional `price` arg; map-pin and city calls unchanged), `classifiedList/index.tsx` | Playwright: selecting "500k–1m" pushes `?min_price=500000&max_price=1000000` and the select keeps its value after reload |
| R12 | (d) The classified **sort** select is now hidden. The listing API has no sort param and no caller passed `onSortChange`. It renders again if a caller wires `onSortChange`. | `classifiedList/breadcrumb-and-header.tsx` | Visual |
| R12 | (e) The classified "Filters / More options" cell is **hidden**: no handler and no filter drawer exist. The bar is now three cells. | `classifiedList/top-filter-bar.tsx` | Visual |
| R13 | `/celebrities` and `/classifieds` rendered the category catch-all with HTTP 200 (soft 404) → they now return 404. The guard: not a search, the API resolved no category and no page builder, 0 products, no query params, **and** the slug is absent from the `/categories` tree. That last check is needed because several real categories (`fashion`, `automotive`, `sports`…) also come back with `category: null` locally. | `app/[locale]/(noon)/[...categorySlug]/page.tsx` | curl: `/celebrities`, `/classifieds` → 404. `/fashion`, `/automotive`, `/toys`, `/electronics`, `/search?q=zzzz`, `/fashion?sort=newest` → 200 |
| R15 | Removed the noon CDN hot-links and replaced them with local assets: <br>• Mobile-nav "Eid sale" image → `/images/logos/logo.webp` (same link `/`). <br>• Footer app badges → new local `public/images/redesign/store-badges/{app-store,google-play,app-gallery}.svg`. Footer icons that the API sends pointing at `nooncdn.com` (seeded data) fall back to these local badges. <br>• Wishlist empty video → `empty-states/no-products.webp`. <br>• Address-dialog empty states → `empty-states/no-deliveries.webp`. <br>• Warranty fallback art → local `/images/blue-shield.avif`. <br>• Checkout "promise strip" border-image → new `public/images/redesign/promise-strip.svg`. <br>• Gift-cards hero/redeem fallbacks: the bundled art showed noon logos; when no admin banner exists they now render a Nawy text band (existing `heroTitle`/`heroSubtitle`/`redeemBannerTitle` keys). Admin banners still win. | `layout/noon/MobileNav.tsx`, `layout/noon/Footer.tsx`, `features/noon/wishlist/empty-state.tsx`, `components/shared/dialogs/address-dialog/{address-dialog,addresses-list}.tsx`, `productView/{ExtendedWarranty,dialogs/extended-warranty-sheet}.tsx`, `app/[locale]/globals.css`, `gift-cards/list/index.tsx` | A Playwright request scan over home, 2 PDPs, cart, wishlist and gift cards found no app-badge or code-level nooncdn request left. **Remaining:** the footer *payment-method* icons (Mastercard/Visa/…) are DB data from `FooterLinkSeeder`, see "Needs owner approval" |
| R16 | `html { user-select: none }` blocked copying order numbers and codes → removed | `app/[locale]/globals.css` | Playwright: computed `user-select` on `<html>` = `auto` |

### Presentation-only changes
| Area | Files | Change |
|---|---|---|
| Shared (new) | `components/shared/page-header-band.tsx`, `components/shared/empty-state-card.tsx` | Page title band (plain/tinted) and an empty state that uses the local ComfyUI art (`<picture>` avif+webp, `alt=""`). Server-safe, no hooks |
| Shared | `components/shared/pagination/index.tsx` | 36 px rounded cells, teal filled active page, `aria-current="page"`. Same props and handlers |
| Listing | `[...categorySlug]/page.tsx` | Filter sidebar is a 264 px white e1 card, sticky under the header. The page-level mobile "Filters" trigger now shows only when the toolbar doesn't already render the same trigger (there were two identical buttons on mobile, now one). Same sheet, same facets |
| Listing | `shop/index.tsx`, `search-header/{search-toolbar,sort-select}.tsx`, `filter/mobile-view.tsx`, `filter/sections/{filter-accordion-section,listing-type-filter,price,color-options-list,see-all-toggle}.tsx` | Bold result-count title. Empty state uses `EmptyStateCard`. The special-request CTA sits in an outlined card (same link). Teal selected states, round colour swatches, 40 px controls, sheet header with divider. Query keys (`sort`, `type`, `min_price`, `max_price`, `attr.*`) are unchanged |
| PDP | `productView/index.tsx` | `gray-5` canvas; gallery, info and buy box on separate white e1 cards; overview, reviews and every product rail on their own cards (`empty:hidden` when a rail renders nothing). Same component order |
| PDP | `base-info.tsx`, `delivery-information.tsx`, `Product-images-preview.tsx`, `seller-card.tsx`, `product-overview.tsx`, `rating-and-reviews/{index,rating}.tsx` | Price block on a tinted panel, brand links, selectable delivery cards (teal ring), round gallery arrows and wishlist button, teal active thumbnail, the seller card as a borderless e1 card with teal trust icons, zebra spec tables with rounded borders, review cards |
| Cart | `cart/{index,cart-items,cart-item,order-summary,checkout-button,coupon-input-card,savings-and-benefits-card,suggested-products-section,empty-state}.tsx` | `gray-5` canvas, radius-16 e1 cards, a 56 px teal Checkout button (floats above the mobile nav with a 16 px gutter), an outlined remove button with `aria-label`, variant chips, and an empty state in a card |
| Checkout | `checkout/{index,address-card,order-receiver-card,delivery-instructions-card,items-list,payment-methods-card,payment-summary,offline-payment-proof-card}.tsx`, `layout/checkout/{header,footer}.tsx` | e1 section cards, a teal icon chip on the address, checked delivery instructions highlighted through `has-[[data-checked]]`, payment options as bordered cards with a teal ring on the selected one, a 56 px Place order button. The summary column is sticky from `md` up. The header and white footer are lighter. Field names, handlers and step order are untouched |
| Success | `checkout/success/*.tsx` | Border **or** shadow (rule 3). Blue `#3866df` CTAs → brand teal. `gray-5` canvas |
| Seller | `seller/{index,seller-banner,seller-info-sidebar,seller-reviews-list}.tsx` | Teal dotted cover. The hard-coded placeholder logo ("CallMate – telecom –" on **every** seller) became the store's initial on teal. e1 cards; blue → teal |
| Gift cards | `gift-cards/list/{index,components/gift-cards-list,components/gift-card-offer-card}.tsx`, `gift-cards/view/{index,components/*}.tsx` | Canvas and cards, `card-product` tiles, a teal selected theme and payment option, a teal CTA. Same form, fields and payment flow |
| Nawy Options | `nawy-options/{index,side-list,main-content}.tsx` | White card, teal active rail item (was black), rounded tiles, empty state |
| Category hub | `categories/{index,components/*}.tsx` | Teal scope pills (were black), elevated tiles, grouped sections on `gray-5`, empty state |
| Deals / Campaign | `deals/index.tsx`, `campaigns/index.tsx` | Tinted title band and `EmptyStateCard`. The campaign banner and countdown are unchanged |
| Live streams | `live-streams/{StreamsListFeature,StreamDetailFeature}.tsx` | Tinted header band; status badges at logical positions (`start/end`); teal mini-player buttons; e1 cards; empty and not-found states |
| Travel | `flights/travel-packages/{index,components/package-card,components/travel-hero}.tsx` | `card-product` package cards, an empty state, and `alt=""` fallback on the hero image (this fixes the console error "Image is missing required alt") |
| Assets (new) | `public/images/redesign/store-badges/*.svg`, `public/images/redesign/promise-strip.svg` | Local replacements (R15) |

## 2. Nav mapping
No menu was regrouped, added or hidden. The only nav-adjacent changes:
- R15: the mobile-nav centre image now shows the Nawy mark. It links to the same `/` and is visible to the same users.
- R7: the four routes now require login, as approved.

## 3. Preservation checklist
| Check | Result |
|---|---|
| Cart/checkout request bodies, before vs after | **Identical.** HEAD (`git archive`) was served on a temporary scratch dev server (:3100, stopped afterwards) and the working tree on :3000. The same Playwright flow ran on both as the test customer: empty cart → PDP "Add to cart" → `/cart` → Checkout → `/checkout`. It stopped before Place order. 5 mutating requests on each side: `POST /cart/items` `{vendor_listing_id, quantity:1, listing_type:"vendor", shipping_method_id, warranty_plan_id:null}` and 4× `POST /checkout/prepare` `{address_id, country_payment_gateway_id, receiver_id:null}`. Byte-identical. The set of GET endpoints was identical too. Files: `before/flow-requests.json`, `after/flow-requests.json` |
| Query-string keys | Unchanged, plus the approved R12 `min_price`/`max_price` on classified pages |
| Links | Every `href` is unchanged. No link was added. |
| `npx tsc --noEmit -p .` | Clean |
| eslint on the 90 changed files | 0 new errors. The 8 errors that remain are pre-existing: `payment-method-selector.tsx:3` (restricted `useLocale` import) and `StreamDetailFeature.tsx` (`any` ×2, `react-hooks/refs` ×5). The same 8 appear on the HEAD copy. Warnings are the existing `jsx-no-literals` ones |
| Mobile filters | Exactly one "Filters" button in EN and AR at 390, and the sheet opens (`after/listing-filters-sheet-{en,ar}-390.png`) |
| Console | No new errors. The travel "missing alt" error is fixed |

## 4. Screenshots
Scratchpad: `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-shop/`
- **`before/` and `after/`:** `{listing-search,listing-category,category,deals,campaign,pdp,pdp-abaya,cart,checkout,checkout-success,seller,gift-cards,gift-card,nawy-options,live-streams,live-stream,travel,travel-pkg,celebrities,classifieds}-{en,ar}-{1440,390}.png`.
- **Filled cart and checkout (from the flow):** `{cart,checkout}-filled-{en,ar}-{1440,390}.png`.
- **`after/` only:**
  - `classified-price-filter-en-1440.png`
  - `listing-filters-sheet-{en,ar}-390.png`
  - `interact.txt` (R12/R15/R16 checks)
- **Scripts:** `shoot.cjs`, `flow.cjs`, `interact.cjs`, `common.cjs`, and the Figma helpers in `figma/`.

## 5. Stopped for preservation
- **Gift-cards "Search by category" input** has no handler (dead), and the "Translate all reviews" / "Helpful" / "Translate to English" buttons on PDP reviews have no handlers. They are not in my R12 scope (which covers classified controls), so I left them in place and only restyled them.
- **PDP review "View product" link** points to `#`. Left as is.
- **Classified favourite (heart)** only toggles local state. It is not in the R12 list, so it was kept.
- **Sort labels on the listing** ("Recommended", "Price: Low to High"…) are hard-coded English in `sort-select.tsx`. Translating them needs new keys and a check against the sort values, so I left them.
- **Cart title row** ("Cart · 2 items") from the Figma design was not added. It needs a new translation key and the cart already shows its count in the summary.

## 6. Needs owner approval
| # | Item | Recommendation |
|---|---|---|
| N1 | Footer **payment-method icons** (Mastercard, Visa, …) and the app-store rows are DB data seeded with `f.nooncdn.com` URLs (`FooterLinkSeeder`). The app badges now fall back to local files in code; the payment icons have no local replacement | Upload Nawy payment icons in Admin → Footer (data change), or approve adding local SVGs plus a code fallback like the badges |
| N2 | `noon-deals-ae` (named as an example custom page in the catch-all comment) does not exist locally, so with R13 it now 404s instead of an empty grid | Expected. Confirm that production has that custom page |
| N3 | Unknown slug **with query params** (e.g. `/celebrities?x=1`) still renders the empty catch-all (200). The R13 guard skips requests with params so that filtered empty categories never 404 | Keep, or approve 404 for any unknown slug |
| N4 | Several real categories (`fashion`, `automotive`, `books`, `sports`, `beauty`, `health`) return `category: null` and 0 items from `/products?category=…` because their slug records are missing in the local `slugs` table, so the nav links show "No products" | Data/backend fix: create the slug rows |
| N5 | Seller page "SHARE/COPIED" labels are hard-coded English | Add translation keys |
| N6 | `/gift-cards` 500 (`faqs` arrives as a PHP incomplete-class object from the backend cache) | Backend fix. Separately, decide whether the frontend should guard `Array.isArray(faqs)` |

## 7. Known issues / not verified
- **Checkout success** needs a real placed order (`sessionStorage.last_placed_order`), so it redirects home in screenshots, the same as before. Only its classes changed. No order was placed.
- **Cart and checkout layouts are lighter than the Figma frames.** No title row, and the shipping-group header keeps its admin colour gradient. That gradient comes from `badge_color_hex` data.
- **The data in the screenshots is sparse:** 12 products, no reviews, one seller with no ratings. Review cards, rating bars and the seller ratings were type-checked but not seen with real data.
- **`/gift-cards` returns 500 intermittently, before and after alike** (before: 3 of 4 EN/AR × 1440/390 shots; after: the same 3).
  - The server log shows `TypeError: faqs.map is not a function` in `gift-cards/list/components/faq-section.tsx`.
  - Cause: `GET /page-content/gift-cards` returns `faqs` as `{"__PHP_Incomplete_Class_Name": …}`, a backend cache that unserialised an unknown class.
  - This is a backend bug (cache or serialisation), not a styling issue. I did not mask it in the frontend. **Needs a backend fix (cache clear plus the serialisation code).**
- **`/live-streams/[id]` never reaches `networkidle`** (it keeps a live socket open), so a few shots hit the 60 s timeout and were taken anyway.
- **One `/classifieds` 390 shot also hit the timeout.** All the other routes returned the same status as before; `/celebrities` and `/classifieds` return 404 by design (R13).
