# F — Storefront UX and design-system audit (read-only discovery)

> Phase 1 (discovery) input for Phases 3 and 5 of `00-OWNER-BRIEF.md`. **Strict Preservation Mode applies.** Nothing below proposes removing a route, feature, field or behaviour. Every "problem" is a presentation-layer finding, or an observed defect that is **documented only** and handed to the lead for a decision.
> Auditor scope: the Next.js 16 storefront (`frontend/`), plus the token sources of every codebase (storefront, Laravel panels and the five Flutter apps).
> Method: I read the source files. I used curl against the local storefront at `http://localhost:3000/uae-ar/...` for status codes only, with no login. I changed no code.
> Date: 2026-12-02.

---

## 1. Stack and conventions (what the redesign must respect)

| Item | Finding | File |
|---|---|---|
| Framework | Next.js **16.2.6**, React 19.2, App Router, RSC-first feature folders (`index.tsx` orchestrator, `components/`, `helpers/`, `api/`) | `frontend/package.json`, `frontend/CLAUDE.md` |
| Styling | Tailwind **4** (CSS-first `@theme inline`, no `tailwind.config`), `tw-animate-css`, `shadcn/tailwind.css`, `@toolwind/corner-shape` | `frontend/app/[locale]/globals.css` |
| UI primitives | shadcn CLI 4 with the **`base-nova`** style on **`@base-ui/react`** (not Radix). `components.json` has `"rtl": false` and base colour `neutral` | `frontend/components.json`, `src/components/ui/*` |
| Icons | `lucide-react`, plus static SVGs under `/public/images/*_profile.svg` (profile menu) | `src/layout/noon/header/Header.tsx` |
| Carousels | Swiper 12, used everywhere (header category strip, product-card image slider, rows, marketers) | `globals.css` overrides `.swiper-button-*` |
| i18n | `next-intl` 4. Locale = `{country}-{lang}`, for example `uae-ar` or `uae-en`. `localePrefix: "always"`. Messages are in `frontend/locale/{ar,en}.json` (2,063 lines each) | `i18n/routing.ts` |
| RTL | `<html dir>` comes from the locale. `DirectionProvider` (Base UI) is in `src/providers/index.tsx`. Arabic letter-spacing is neutralised in `globals.css` | `app/[locale]/layout.tsx` |
| Toasts / loaders | `react-hot-toast` (`position="bottom-right"`, a physical side), `nextjs-toploader` (`#111111`), plus a custom `NavigationLoadingOverlay` | `app/[locale]/layout.tsx` |
| Dark mode | `next-themes` is installed. The `.dark` blocks are **commented out**. `ThemeToggle.tsx` exists and is **unused** (0 imports) | `globals.css`, `src/components/shared/ThemeToggle.tsx` |
| Auth gate | `proxy.ts` `PROTECTED_ROUTES` sends guests to `/?authDialog=on` | `frontend/proxy.ts` |

---

## 2. Storefront route / page inventory

The prefix `/{country}-{lang}` is omitted below. Route groups: `(noon)` = main shell (header + mobile nav + floating buttons). `(pages-with-footer)` adds Popular searches + Help + Footer. `(profile)` adds the account sidebar + lower footer. `(flights)` has its own header and footer. `checkout` has its own minimal header and footer.

| # | Route | Page file (`frontend/app/[locale]/…`) | Feature folder (`frontend/src/features/…`) | Purpose | Auth | curl (guest) |
|---|---|---|---|---|---|---|
| 1 | `/` | `(noon)/(pages-with-footer)/page.tsx` | `noon/home` (+ `components/shared/page-builder`) | Home, page-builder driven (10 block types) + placement banners | – | 308→200 |
| 2 | `/category` | `…/category/page.tsx` | `noon/categories` | Category grid + scope filter (All / Global / Nawy Options, M1-11) | – | 200 |
| 3 | `/{...categorySlug}` | `(noon)/[...categorySlug]/page.tsx` | `noon/shop` (+ `shop/filter/{desktop,mobile}-view`) | PLP / search results. **Catch-all**: any unknown path renders here | – | 200 |
| 4 | `/products/[slug]` | `…/products/[slug]/page.tsx` | `noon/productView` (+ `custom-measurements`, `try-on`, `rating-and-reviews`, `dialogs`) | PDP | – | – |
| 5 | `/size-guide/[id]` | `(noon)/size-guide/[id]/page.tsx` | `noon/size-guide` → `components/shared/size-guide` | Stand-alone vendor size guide | – | 404 for id 1 (no data) |
| 6 | `/cart` | `…/cart/page.tsx` | `noon/cart` (+ `nawy-options-upsell`) | Cart, coupons, upsell (M1-01) | – | 200 |
| 7 | `/checkout` | `checkout/page.tsx` | `noon/checkout` | Checkout (address, receiver, payment, marketer contract modal) | yes | 307 |
| 8 | `/checkout/success` | `checkout/success/page.tsx` | `noon/checkout/success` | Order confirmation, bank-transfer card | yes | – |
| 9 | `/deals` | `…/deals/page.tsx` | `noon/deals` | Deals listing | – | 200 |
| 10 | `/nawy-options` | `…/nawy-options/page.tsx` | `noon/nawy-options` | Platform (Nawy) listings | – | 200 |
| 11 | `/campaigns/[campaignId]` | `…/campaigns/[campaignId]/page.tsx` | `noon/campaigns` | Campaign landing | – | – |
| 12 | `/gift-cards` | `…/gift-cards/page.tsx` | `noon/gift-cards/list` | Gift-card catalogue | yes (proxy) | 307 |
| 13 | `/gift-cards/[slug]` | `…/gift-cards/[slug]/page.tsx` | `noon/gift-cards/view` | Buy a gift card (offline payment proof) | yes | – |
| 14 | `/marketers` | `…/marketers/page.tsx` | `noon/marketers-list` | Celebrity / marketer stores listing (redirects to `?gender=female` when no gender is given) | – | 200 |
| 15 | `/marketer/[slug]` | `…/marketer/[slug]/page.tsx` | `noon/marketer-profile` | Marketer store: header, banners, tabs (products / classified / travel), filters, share/QR | – | 200 |
| 16 | `/seller/[seller_id]` | `…/seller/[seller_id]/page.tsx` | `noon/seller` | Vendor storefront | – | – |
| 17 | `/classified` | `…/classified/page.tsx` | `classified/classifiedList` | Classifieds landing (all ads, admin-placed sections) | – | 200 |
| 18 | `/classified/[categorySlug]` | `…/classified/[categorySlug]/page.tsx` | `classified/classifiedList` | Classified category browse (list / map) | – | – |
| 19 | `/classified/find/[slug]` | `…/classified/find/[slug]/page.tsx` | `classified/classified-view` | Classified listing detail, inquiry, customer contract | – | – |
| 20 | `/travel` | `(flights)/travel/page.tsx` | `flights/travel-packages` | Travel packages hub (category tabs, filters) | – | 200 |
| 21 | `/travel/[slug]` | `(flights)/travel/[slug]/page.tsx` | `flights/package-details` | Package detail, pricing tiers, booking form, contact modal | – | – |
| 22 | `/live-streams` | `(noon)/live-streams/page.tsx` | `noon/live-streams/StreamsListFeature` | Live-stream list (no footer group) | – | 200 |
| 23 | `/live-streams/[id]` | `(noon)/live-streams/[id]/page.tsx` | `noon/live-streams/StreamDetailFeature` | Stream player | – | – |
| 24 | `/pages/[slug]` | `…/pages/[slug]/page.tsx` | `noon/static-page` | CMS static pages (About, Terms…) | – | 200 |
| 25 | `/wishlist` | `…/wishlist/page.tsx` | `noon/wishlist` | Wishlist (products + classifieds) | yes | 307 |
| 26 | `/reset-password` | `…/reset-password/page.tsx` | `noon/auth/reset-password` | Password reset | – | – |
| 27 | `/profile` | `(profile)/profile/page.tsx` | `noon/profile/profile` | Account details (reference RSC implementation) | yes | 307 |
| 28 | `/orders` | `(profile)/orders/page.tsx` | `noon/profile/orders` | Order history | yes | – |
| 29 | `/orders/[id]` | `(profile)/orders/[id]/page.tsx` | `noon/profile/orders/tracking` | Order tracking | yes | – |
| 30 | `/orders/[id]/summary` | `…/summary/page.tsx` | `noon/profile/orders/summary` | Order summary | yes | – |
| 31 | `/orders/[id]/invoice` | `…/invoice/page.tsx` | `noon/profile/orders/invoice` | Invoice | yes | – |
| 32 | `/orders/[id]/cancel` | `…/cancel/page.tsx` | `noon/profile/orders/cancel-items` | Cancel items | yes | – |
| 33 | `/returns`, `/returns/[id]` | `(profile)/returns/…` | `noon/profile/returns`, `…/details` | Returns list / detail | yes | 307 |
| 34 | `/my-bookings`, `/my-bookings/[id]` | `(profile)/my-bookings/…` | `my-bookings`, `flights/booking-details` | Unified bookings (travel / bookable units) | yes | 307 |
| 35 | `/my-contracts`, `/my-contracts/[id]` | `(profile)/my-contracts/…` | `noon/profile/customer-contracts` | Customer contracts (classified / marketer) | **not in proxy list** | **500** |
| 36 | `/my-warranties` | `(profile)/my-warranties/page.tsx` | `noon/profile/warranties` | Warranties | yes | – |
| 37 | `/warranty-claims`, `/create` | `(profile)/warranty-claims/…` | `noon/profile/warranty-claims` | Warranty claims | yes | – |
| 38 | `/special-requests`, `/create`, `/[id]` | `(profile)/special-requests/…` | `noon/profile/special-requests` | Special requests | yes | – |
| 39 | `/noon-credits` | `(profile)/noon-credits/page.tsx` | `noon/profile/credits` | Wallet + gift-card wallet ("Nawy Credits") | yes | – |
| 40 | `/nawy-card` | `(profile)/nawy-card/page.tsx` | `noon/profile/nawy-card` | Loyalty card + QR (M1-02) | **not in proxy list** | **500** |
| 41 | `/qr-code` | `(profile)/qr-code/page.tsx` | `noon/profile/qr-code` | Customer QR | yes | – |
| 42 | `/addresses` | `(profile)/addresses/page.tsx` | `noon/profile/addresses` | Address book (map step) | yes | – |
| 43 | `/payments` | `(profile)/payments/page.tsx` | `noon/profile/payments` | Saved payment methods | yes | – |
| 44 | `/notifications` | `(profile)/notifications/page.tsx` | `noon/profile/notifications` | Notifications | yes | – |
| 45 | `/chats`, `/chats/[id]` | `(profile)/chats/…` | `noon/chat` | Customer–vendor chat | **not in proxy list** | 200 (guest) |
| 46 | `/tickets`, `/tickets/[id]` | `(profile)/tickets/…` | `noon/profile/support/case-list`, `case-detail` | Support tickets (same components as disputes, `mode=ticket`) | **not in proxy list** | **500** |
| 47 | `/disputes`, `/disputes/[id]` | `(profile)/disputes/…` | same as 46 (`mode=dispute`) | Disputes | yes | 307 |
| 48 | `/security-settings` (+ `/change-password`, `/manage-devices`) | `(profile)/security-settings/…` | `noon/profile/security-settings` | Security | yes | – |
| 49 | `/c/[token]` | `c/[token]/page.tsx` | – (client redirect) | Classified QR / share link → API → listing (M2-22) | – | – |
| 50 | `/n/[token]` | `n/[token]/page.tsx` | – | Nawy promotion link / QR (M2-20) | – | – |
| 51 | `/r/[code]` | `r/[code]/page.tsx` | – | Marketer referral link | – | – |
| 52 | `/s/[token]` | `s/[token]/page.tsx` | – | Vendor product share link (WS12 #24) | – | – |

**Not routes, but referenced:**
- `/celebrities`: there is no route. The home "Celebrity stores" tile links to `/marketers` (`backend/app/Services/PageBuilder/QuickEntriesBlock.php` `HREFS`). `/celebrities` and `/classifieds` return **200** because the catch-all PLP swallows them (soft-404).
- `/help`: the profile dropdown opens a `HelpSheet` instead of navigating.
- `/digital-cards`: the link is commented out in `layout/noon/profile/nav-links.ts`.

**Orphan / dead UI (document only, do not delete):**
- `components/shared/listing-card.tsx` + `carousel-listing.tsx` (`IDemoListing`) have 0 importers.
- `components/shared/ThemeToggle.tsx` has 0 importers.
- `features/noon/profile/dashboard/` and `features/noon/profile/warranty/` hold only `api/`.
- `src/layout/Header` is commented out in `(noon)/layout.tsx`.

---

## 3. Layout / navigation inventory

| Element | File | Behaviour today | Observations |
|---|---|---|---|
| **Main header** | `src/layout/noon/header/Header.tsx` (416 l.) | `md:fixed`, teal `bg-main` bar (h-15) on desktop. White on mobile and **not sticky** there. Contents: drawer trigger, logo, "deliver to" address button, search, language toggle, login / "Hi, name" dropdown, Orders, Wishlist, Chats, Cart (badge). Mobile has a second row with "Deliver to …" | The profile dropdown wraps `DropdownMenuItem` inside `<Link>` (nested interactive). The avatar uses the hard-coded `bg-[#101628]!`. Menu icons are static PNG/SVGs rather than lucide. The dropdown lists 7 of the 20 account links. |
| **Search** | `header/search-field.tsx` (448 l.) | History, suggestions, AI / image-search entry | Large client component. No visual tokens of its own. |
| **Category strip + mega menu** | `header/categories-nav.tsx` (251 l.) | Desktop Swiper strip of root categories (product / classified / travel virtual roots). Hover with a 300 ms delay opens a full-width panel: sub-category columns, "Top brands" (96×64 tiles), category image (w-80) | **Hover-only**: no keyboard / focus / ARIA expanded. Broken class tokens `h-[calc(100vh-200px)]s` and `max-h-121s` (stray `s` suffix, so the panel has no height cap). Scrim is `bg-[#0000005b]`. Swiper arrows use physical `-left-1` / `-right-1`. Link hover is `hover:text-blue` (noon blue, not brand). |
| **Mobile drawer** | `header/SideCategoriesList.tsx` (260 l.) | Category tree drawer | DESIGN-SPECS §1 expects 300 w, sliding from the right in AR, 52 h rows, 40 px thumbs. Verify in the browser. |
| **Mobile bottom nav** | `src/layout/noon/MobileNav.tsx` | 5 items: Home, Categories, **a hot-linked noon "eid sale" PNG from `f.nooncdn.com` linking to `/`**, Account (or login), Cart | Labels are `text-[9px]` (below the legibility floor). No active state. `<Link><Button>` nesting. Badge at physical `-right-2`. `z-10`, the same as the PDP floating cart bar. `overflow-auto flex-wrap` on a 60 px bar. |
| **Floating actions** | `components/shared/LiveStreamButton.tsx` (`z-50`, `bottom-20 end-4`), `NawyOptionsButton.tsx` (`z-40`, `bottom-36 inset-e-4`), `features/noon/ai/assistant` pill, `productView/floating-cart-button.tsx` (`z-10`, `bottom-15`), `ads/serious-featured-popup.tsx` | Up to 3 floating pills stacked on the end side on mobile, above the bottom nav | No z-index scale. They can collide with the PDP sticky bar and with each other. |
| **Footer** | `src/layout/noon/Footer.tsx` (RSC) | API-driven category columns + static-page groups + social + app-store badges (**hot-linked from nooncdn**) + payment methods | Uses Accordion on mobile. |
| **Pre-footer** | `PopularSearchesTags.tsx`, `HelpSection.tsx` (links to `/tickets`) | Only on `(pages-with-footer)` | – |
| **Lower footer** | `src/layout/shared/lower-footer.tsx` | Profile and flights pages | `(flights)/layout.tsx` imports it but renders the full `Footer` instead. |
| **Profile shell** | `src/layout/noon/profile/{index,profile-sidebar,nav-links,user-summary}.tsx` | `grid lg:[300px_1fr]` on `bg-gray-100`. Sidebar = 3 `Card` groups, 20 links | Below `lg` the **whole sidebar (20 links) renders above every account sub-page**, so the user scrolls past it on every visit. Active match is exact (`pathname === href`), so `/orders/123` loses the highlight. `/tickets` and `/chats` are not in the sidebar list. |
| **Checkout shell** | `src/layout/checkout/{header,footer}.tsx` | Minimal header (logo, secure) | Good pattern: distraction-free. |
| **Flights shell** | `(flights)/layout.tsx` | Duplicates `Header` + `MobileNav` + `Footer` outside the `(noon)` group, so it has no LiveStream / NawyOptions buttons, no Echo / Radio providers and no `pages-with-footer` extras | Inconsistent chrome between travel and the rest. |

---

## 4. UI component inventory and duplication

### 4.1 Primitives (`src/components/ui`)
`accordion, badge, breadcrumb, button, calendar, data-table, dropdown-menu, field, file-dropzone, input-group, label, otp-input, popover, separator, sheet, skeleton, spinner, table, tabs, tooltip`, plus `base-inputs/{checkbox,input,select,switch,textarea}`, `form-inputs/form-*` (react-hook-form wrappers) and `rating/*`.

There is **no `dialog.tsx`, `card.tsx` (shadcn), `radio-group`, `chip`, `price`, `empty-state` or `segmented` primitive**.

### 4.2 Duplication matrix

| Concern | Variants found | Evidence |
|---|---|---|
| **Buttons** | (a) `ui/button.tsx`, whose `default` variant is **white** (`bg-white text-primary-foreground`), with no brand variant. (b) **155 raw `<button>`** vs 161 `<Button>`. (c) CTA colours chosen ad hoc: `bg-blue` (#0057FF) on PDP add-to-cart, cart checkout and coupons; `bg-blue-2` (#3E72F7) on the product-card add-to-cart; `bg-blue-3` (#2B4CD7) across travel; `bg-blue-600/700` in the checkout receivers dialog; `bg-main` (teal) only in the header, Nawy Options and marketer tabs; `bg-primary` (near-black) in the marketer price filter | `features/noon/productView/cart-button.tsx:105,153`, `cart/checkout-button.tsx:21`, `components/shared/add-to-cart-button.tsx:62`, `flights/**`, `checkout/dialogs/receivers-dialog.tsx` |
| **Product cards** | `components/shared/product-card.tsx` (285 l., with an image Swiper, wishlist, flash countdown, badges), `SpecialProductCard.tsx` (page-builder `products-slied`), `page-builder/sections/spotlight-card.tsx`, `mega-deals-card.tsx`, `features/noon/wishlist/product-card.tsx`, the Nawy upsell mini card (`cart/nawy-options-upsell`), `CarouselProducts.tsx` | 6+ visual treatments of the same entity |
| **Classified cards** | `classified/classifiedList/classified-card.tsx` (191 l.), `classified-map-card.tsx`, `noon/wishlist/classified-card.tsx`, `noon/home/classified-sections/components/section-ad-card.tsx`, orphan `shared/listing-card.tsx` | 4 live variants |
| **Travel package cards** | `components/shared/travel-package-card.tsx` (marketer profile) **and** `features/flights/travel-packages/components/package-card.tsx` (travel hub) | 2 cards for one entity |
| **Address cards** | `shared/AddressCard.tsx`, `shared/dialogs/address-dialog/Address-card.tsx`, `features/noon/checkout/address-card.tsx`, `profile/orders/tracking/components/delivery-address-card.tsx`, `orders/summary/.../delivery-address-summary-card.tsx` | 5 |
| **Card container** | `shared/Card.tsx` (`bg-white rounded-2xl` = 18 px), used by 48 files, against inline `rounded-xl border` and `rounded-[16px]` (13×) | Radius drift |
| **Pagination** | `shared/pagination/*` vs `flights/travel-packages/components/packages-pagination.tsx` | 2 |
| **Modals** | Base UI dialog in `confirm-dialog`, `sheet` and `serious-featured-popup`, plus **7 hand-rolled `fixed inset-0` overlays** without `role="dialog"` / focus trap: `custom-attributes-modal.tsx`, `checkout/marketer-contract-modal.tsx`, `classified-view/customer-contract-modal.tsx`, `classified-gallery.tsx`, `marketer-profile/profile-actions.tsx` (QR), `checkout/index.tsx`, `navigation-loading-overlay.tsx` | Only 4 `role="dialog"` / `aria-modal` in the whole storefront |
| **Selects / inputs** | `ui/base-inputs/select` (13 uses) vs **native `<select>`** (7: classified top filter, custom measurements, size guide…). `ui` inputs (25) vs **native `<input>`** (35) with local `inputClass` strings | `productView/custom-measurements/index.tsx` defines its own `inputClass` |
| **Custom-attribute renderers** | `components/shared/custom-attributes-modal.tsx` (add-to-cart modal) **and** `features/noon/productView/custom-measurements/index.tsx` (inline PDP card) both switch on `text/number/select/checkbox/notes`. `custom-attribute-values.tsx` renders the read-only form | Two input implementations of one data contract |
| **Countdowns** | `shared/CountDown.tsx`, `shared/order-cutoff-countdown.tsx`, `hooks/useCountDown` inline in `product-card.tsx`, flash-sale block | 3+ |
| **Badges** | `ui/badge.tsx`, `shared/ad-badge.tsx`, `animated-badge.tsx`, `shipping-badge-pill.tsx`, `international-shipping-indicator.tsx`, `lib/promo-badges` | No single Badge / Pill spec |
| **Empty states** | Per feature (`cart/empty-state.tsx`, `wishlist/empty-state.tsx` = **noon MP4/GIF from nooncdn**, `addresses/empty-state`, `marketers-list/empty-state.tsx`, address dialog = **noon SVGs**) | No shared EmptyState |

### 4.3 Third-party (noon) assets still hot-linked (23 references to `f.nooncdn.com`)
- `globals.css` `.bg-border-strip`
- `MobileNav.tsx` centre icon
- `Footer.tsx` app-store / Google Play / Huawei badges
- `wishlist/empty-state.tsx`
- `address-dialog.tsx` and `addresses-list.tsx` empty states
- `productView/ExtendedWarranty.tsx` and `dialogs/extended-warranty-sheet.tsx`
- **`productView/rating-and-reviews/reviews.tsx`: a hard-coded `customerPhotos` array of 12 noon review photos shown on every product's reviews section.** This is presentation of fake content. The lead should decide; replacing it with real review media would be a behaviour change and needs approval.

---

## 5. Storefront design and UX problems (concrete)

### Brand and visual consistency
1. **Two brand colours fight.** Teal `#06807F` is the documented primary (DESIGN-SPECS §0), yet every money-path CTA (add to cart, checkout, coupons, travel booking) is **noon blue** in three different hexes (`#0057FF`, `#3E72F7`, `#2B4CD7`) plus Tailwind `blue-600`. Raw Tailwind palette use: gray 460, **blue 115**, amber 45, red 34, emerald 29, green 26. Brand utilities: `main` 32, `green-2` 7.
2. **The shadcn semantic layer is unbranded.** `--primary` is `oklch(0.205 0 0)` (near-black), `--ring` is grey and the charts are greyscale. In `@theme`, `--color-primary` is mapped to *text* black (`#0E0E0E`), so `bg-primary` means black and `text-primary` means body text. The Button's `default` variant is white. A new developer cannot produce a brand button from the primitives.
3. **Token naming collisions in `globals.css`.**
   - `:root --color-blue-2 = #2B4CD7`, but the `@theme` utility `blue-2` resolves to `--color-text-blue` (`#3E72F7`), and `blue-3` resolves to `#2B4CD7`.
   - `--color-green-2` is declared twice.
   - `--font-sans: var(--font-sans)` is self-referential. `--font-cairo` is created by next/font but never wired into `@theme`.
   - `<html>` gets **three** next/font classes (Geist, Geist Mono, Cairo), so the effective family depends on stylesheet order. Verify the computed `font-family` in the browser. Latin text probably does not render in Cairo as DESIGN-SPECS intends.
4. **96 hard-coded hex arbitrary values** in TSX (e.g. `[#3866df]` ×8, `[#006300]` ×7, `[#f5ced7]` ×6, `[#0b5893]`, `[#101628]`, `[#feee00]`, `[#f58220]`).
5. **Type scale drift.** 11 arbitrary sizes (`text-[8px]` ×11, `[9px]` ×17, `[10px]` ×30, `[11px]` ×28, `[13px]`, `[15px]`, `[17px]`, `[19px]`, `[28px]` ×23…). Sizes of 8–9 px appear on the mobile nav and badges, which fails legibility, especially for Arabic.
6. **Radius drift.** `rounded-full` 203, `lg` (10 px) 141, `md` (8) 102, `xl` (14) 87, `2xl` (18) 46, `[16px]` 13, `[10px]` 4. The spec says sm 6 / **md 10** / lg 16 / pill, but Tailwind's `lg` = 10 and `md` = 8, so the names are shifted against Figma.
7. **Shadow drift.** `shadow-sm`, `xs`, default, `md`, `lg`, `xl`, `2xl`, `2xs` are all in use. The spec defines only Card and Modal.
8. **The home quick-entry tiles disagree with the Figma spec.** The code uses amber, sky and emerald gradients (`page-builder/sections/quick-entries.tsx` `TINTS`). DESIGN-SPECS §2 specifies purple `#460173`, teal and orange `#F36302`, with the crown, globe and megaphone icons. The code uses a Star icon.

### Interaction, accessibility, RTL
9. **`html { user-select: none }`** globally (`globals.css`). Customers cannot copy order numbers, coupon codes, addresses or classified phone text. Accessibility and UX regression.
10. Mega menu is hover-only (no keyboard or touch path on tablets ≥ md), and its height cap is broken (§3).
11. Hand-rolled modals have no focus trap, no Escape handling and no `aria-modal` (§4.2).
12. **RTL handling is mixed.** 131 physical direction classes (`ml-/mr-/pl-/pr-/left-/right-/text-left/right/rounded-l/r`) against 149 logical ones and only 31 `rtl:` variants. `components.json` has `"rtl": false`. Toaster is `bottom-right`. Swiper arrows and badges are positioned physically.
13. Nested interactive elements (`<Link><Button>` in MobileNav and `<Link><DropdownMenuItem>` in Header).
14. **z-index has no scale:** values are 10, 20, 30, 40 and 50 set ad hoc. Floating pills overlap the sticky PDP bar on mobile.
15. The mobile header is not sticky while the desktop header is fixed. With the mobile nav, the PDP floating bar and up to 3 floating pills, the mobile viewport loses about 25 % of its height to chrome.
16. Account sidebar UX on mobile (§3). There is no account "home" or dashboard: the `profile/dashboard` folder has only `api/`.
17. Loading: `NextTopLoader` (#111) **and** `NavigationLoadingOverlay` **and** skeletons run together, so the progress feedback is duplicated.

### Observed defects (document only; route to the lead, NOT part of visual work)
- D1: `/tickets`, `/my-contracts` and `/nawy-card` return **500 for guests**, and `/chats` renders for guests, because they are missing from `PROTECTED_ROUTES` in `frontend/proxy.ts` (`/gift-cards` and `/notifications` are listed twice).
- D2: Soft-404. Unknown paths (`/celebrities`, `/classifieds`) return 200 through the PLP catch-all.
- D3: **Classifieds controls that look interactive but do nothing.**
  - The price `<select>` in `classifiedList/top-filter-bar.tsx` only sets local state.
  - The "Filters / more options" cell has no handler.
  - Sort in `breadcrumb-and-header.tsx` calls `onSortChange?.()`, but `classifiedList/index.tsx` never passes it.
  - Wiring them would change behaviour and needs approval. Visually they must not be presented as working until then.
- D4: The noon review photos (§4.3).

---

## 6. Owner reference areas: current UX against the reference patterns

> The references are described from general knowledge of these patterns. Nothing was fetched or copied, and Nawy keeps its own identity.

### 6.1 Celebrity / marketer stores (reference: a Gulf celebrity-store marketplace like boutiqaat)

**Typical reference pattern:**
- An Arabic-first "Celebrities" index: a dense grid of portrait or circular avatars with name, A–Z jump and search, and gender / category filters.
- Each celebrity store has a cover + avatar + short bio, a "celebrity picks" curated rail, and category tabs inside the store with sort and filters.
- Store cards are image-led, with minimal text and a prominent follow / share action.

**Current Nawy implementation:**
- Listing (`features/noon/marketers-list`):
  - Hero + strip banners and gender tabs (`?gender=female` is forced).
  - Marketers are grouped by `type`, one Swiper row per type, with "View all" switching to a 2–6-column grid and pagination.
  - Cards (`marketers-list.tsx`) are a square bordered image (w-40 → w-75) with the name underneath.
- Store (`features/noon/marketer-profile`):
  - `ProfileHeader`, a desktop filter sidebar (w-75) with a mobile Sheet (`listing-toolbar.tsx`), hero banners, and tabs **products / classified / travel** with counts.
  - Price filter, pagination, share + QR + download (`profile-actions.tsx`, a hand-rolled modal).

**Gaps (all presentation-level):**
- The entry is called "Celebrity stores" (home tile) but lands on `/marketers`, whose wording and visual are "marketers". There is no header / mega-menu entry for celebrities.
- No search or A–Z on the index. Cards have no secondary info (product count and type badge are available from the API facets / type). Mobile cards are wide: `w-40` inside a Swiper with `slidesPerView="auto"`.
- The type grouping into horizontal rows hides most stores behind swipes. A grid-first index with type chips would match the reference better, using the same query params.
- Store header: cover / avatar / bio hierarchy, sticky tabs, a "curated picks" rail (can reuse existing listing data with `sectionBadge` in `product-card.tsx`), and an RTL-correct filter sheet.
- Brand colour: tabs use `bg-main`, the price filter uses `bg-primary` (black). Unify.

### 6.2 Classifieds (reference: a GCC classifieds portal like opensooq)

**Typical reference pattern:**
- Location-first: country / city is always visible.
- A category tree with icons and ad counts.
- Dense result rows: thumbnail left (start), title, price, location and time-ago, plus featured / VIP / "premium" badges.
- **Category-specific attribute filters** (e.g. make / model / year, rooms / area) in a side panel or bottom sheet, plus sort and a saved search.
- A prominent "Post ad" CTA.
- Detail page: gallery, key-specs grid, description, seller card with call / chat / WhatsApp, safety tips, report, similar ads.

**Current Nawy implementation** (`features/classified/*`, 3,672 lines):
- Landing and category share `classifiedList`: `TopFilterBar` (city select, near-me with radius, a price select, a "Filters" cell), breadcrumb + title + count + sort select, a `CategoryHeader` banner with sub-categories, category pills, a sidebar (`classified-sidebar.tsx`), list / **map** toggle (`classified-map-view.tsx`, pins, hover sync — a strong feature), and `classified-card.tsx`.
- The page background is a hard-coded `bg-[#f8f9fa]`.
- Detail (`classified-view`): gallery (custom overlay), header details, features, specs table, description, sidebar, inquiry form (`use-inquiry-actions.ts`), customer contract modal, recommended.

**Gaps:**
- Controls presented as filters are not wired (D3).
- There are no attribute-driven filters. Price ranges are hard-coded real-estate bands (500k–1m, 1m–2m) shown for every category.
- No "Post ad" entry was found in the storefront (`grep` for post-ad / create-classified returns nothing). Posting lives in other panels. The lead must confirm where customers post before designing a CTA. Do not invent a flow.
- Card density: the reference favours list rows on desktop with a grid toggle. Today it is a card grid only.
- Badges (featured / sponsored) exist elsewhere (`ad-badge.tsx`, `sponsored-link.tsx`). Reuse them on classified cards.
- 4 classified card variants should become one `ClassifiedCard` with `variant="grid|row|map|compact"`.

### 6.3 Made-to-measure / custom attributes and size guide (reference: an abaya store's size guide like boksha)

**Typical reference pattern:**
- A size-guide page with a measurement table per size (length / bust / sleeve) in cm and inches, a body-diagram "how to measure" illustration with numbered points, and an abaya length-by-height chart.
- On the PDP, size chips with a "Size guide" link opening a sheet. For tailored items, a short measurement form with per-field hints, all before add-to-cart.

**Current Nawy implementation** (M2-34 plan, already partly built):
- `productView/variants.tsx`: variant chips + `SizeGuideSheet`.
- `components/shared/size-guide/size-guide-view.tsx`: cm/in segmented toggle, "find my size" by height giving a recommended size, a sticky-first-column table, how-to-measure steps and a diagram. There is a compact mode for the modal.
- `productView/custom-measurements/index.tsx`: a "Your measurements" card on the PDP: required marker, unit, "use my last measurements" (logged in), inline guide toggle, range validation with `role="alert"`, and scroll-to-card on add-to-cart failure.
- `custom-attributes-modal.tsx` is still used from product cards.
- `/size-guide/[id]` is a stand-alone page.

**Gaps:**
- The accent is `bg-blue` / `text-blue`, not brand teal.
- The guide trigger is an underlined text link.
- Inputs are a plain 2-column grid with `text-xs` labels, and min / max are shown only after an error.
- No per-field measuring hint or diagram callout. No unit toggle on the measurement inputs (the guide has one).
- Two renderers (modal vs card) can drift.

**Recommended approach (decision for the lead; additive only):**
- Use an **attribute-driven presentation**. When the product has `size_guide` **or** measurement-preset custom attributes (length / width / chest / sleeve…), render a "Size & fit" module: chips → guide sheet → measurement card, using one shared `CustomAttributeField` component (used by both the modal and the card).
- Every other custom-attribute product gets the same field component in a generic "Options" card.
- No change to the attribute storage, validation rules, pricing or the cart payload. This is a pure component extraction plus restyle.

---

## 7. TOKEN INVENTORY per codebase

### 7.1 Storefront: `frontend/app/[locale]/globals.css` (+ fonts in `app/[locale]/layout.tsx`)

| Category | Tokens (value) |
|---|---|
| Brand | `--main-color` **#06807F** (utility `main`), `--color-green-2` **#11535F** (main-dark), `--bg-section` #E4F1EE, `--color-yellow` #F8B200, `--color-orange` #F36302, `--color-badge-1` #460173 (purple / AI) |
| Text | `--color-text-primary` #0E0E0E (utility `primary`), `--color-text-secondary` #212121, `--color-text-light` #404553 (`light`), `--color-text-gray` #7E859B (`gray`) |
| Status | green #38AE04, light-green #EFFDF2, green-3 #006300, green-4 #05AF25, red #E12413, light-red #FFF7ED, fg-red #973414, destructive #E7000B |
| Blues (noon legacy) | `--color-text-blue` #3E72F7 (utility `blue-2`), `--color-blue` #0057FF (`blue`), `--color-blue-2` #2B4CD7 (utility `blue-3`), light-blue #F6F6FD |
| Neutrals | border #E5E5E5 (`border`, `border-color`), gray-2 #F3F4F8, gray-3 #F7F7F7, gray-4 #F2F3F7, gray-5 #FCFCFD, background #FAFAFA, muted #0E0E0E0A |
| shadcn semantic | primary oklch(0.205 0 0) (black), secondary / accent oklch(0.97), ring oklch(0.708), input oklch(0.922), chart-1..5 greys, sidebar-* greys. **Unbranded.** |
| Fonts | next/font **Cairo** (latin + arabic), **Geist**, **Geist Mono**. `--font-sans: var(--font-sans)` (self-reference). `currency-font` (`/fonts/currency-symbol.otf`, U+E000–E001) |
| Radius | `--radius` 0.625rem (10). sm 6, md 8, lg 10, xl 14, 2xl 18, 3xl 22, 4xl 26 |
| Shadows | none tokenised (Tailwind defaults, 8 levels in use) |
| Spacing / layout | Tailwind default 4 px scale. `container` max 1800 px, `padding-inline: 1rem` (spec says desktop gutter 60, content 1320 on `/category`). Header offset `md:pt-26` |
| Motion | `--animate-inf-y-scroll`, `--animate-help-pulse`, `--animate-marquee` |
| Spec-only (Figma "Nawy Tokens", DESIGN-SPECS §0) | Radius sm 6 / **md 10** / lg 16 / pill. Shadows Card `0 2 12 rgba(0,0,0,.08)`, Modal `0 12 40 rgba(0,0,0,.18)`. Type 24/36, 18/28, 16/24, 14/22, 12/18, 10/14. Buttons and inputs 44 h. AI gradient #06807F→#460173 |

### 7.2 Laravel panels: `backend/resources/css/app.css` (Tailwind 4 `@theme`) + `components.css` + per-layout inline CSS

| Category | Tokens |
|---|---|
| Primary | **sky**: `--color-primary-50…900` (#F0F9FF … **600 #0284C7** … #0C4A6E). `.btn-primary`, `.nav-item.is-active`, focus rings and the logo tile all use `primary-600`. 1,580 `*-primary-*` class uses in Blade |
| Semantic | success = Tailwind green (600 #16A34A), warning = amber (600 #D97706), danger = red (600 #DC2626) |
| Fonts | `--font-sans` **Inter**, Figtree…. `--font-figtree`, `--font-cairo`, `--font-inter`. `body { font-family: Figtree }`, overridden by `[dir=rtl]` → **Cairo** and `[dir=ltr]` → **Inter**. Per-layout inline overrides: delivery / helpcenter Figtree, adsupport Inter, portal Cairo + Figtree, advertise Figtree + Cairo, others Cairo |
| Font loading | admin: Google Fonts Inter + Cairo. Others: bunny.net with **six different Cairo weight sets** and three Figtree sets. **Delivery and storefront-mobile load only Figtree, but the `[dir=rtl]` rule asks for Cairo**, so Arabic falls back to a system font there |
| Component classes | `.btn`, `-sm/-lg`, `-primary/secondary/danger/success/ghost` (rounded-lg, px-4 py-2, text-sm). `.form-input/select/textarea` (rounded-lg, gray-300, focus primary-500). `.table-base`, `.nav-item`, `.nav-group*`, `.modal-panel` (rounded-2xl, shadow-2xl), `.badge` (pill), select2 skins (focus ring `rgb(186 230 253)` = sky-200) |
| Raw palette in Blade | `text-blue-600` 186, `text-indigo-600` 132, `bg-blue-600` 65, emerald 50+ — i.e. primary-sky, blue and indigo all used as "the" accent |
| Brand teal in Blade | `#0F807E` **213×** (portal / marketing site, `layouts/portal.blade.php` + `portal/**`, hover `#0c6665`): a **near-duplicate of #06807F**. `#06807F` 37×. `#11535F` 7× (POS) |
| Sidebar chrome per panel | admin `bg-gray-900` + sky active. partner / vendor `bg-gray-800` + `yellow-400` "Nawy" logo chip. marketer `bg-gray-800`. travel-agency `#0f172a` (inline CSS). delivery dark slate (#0f172a / #1e293b) + yellow #facc15. carrier `bg-gray-100` + **indigo-600** logo. POS `#11535F` header + `#F8B200` chip (the only on-brand panel). portal teal `#0F807E` |
| Radius / shadow / spacing | Tailwind defaults. `#content` padding 24 (16 on mobile). Sidebar 16 rem (collapsed 4 rem). Partner / marketer sidebars 240 px. Topbar 64 px |
| Scrollbar | zinc-500 / 600 thumbs |

### 7.3 Flutter apps

| App | Theme files | Primary / palette | Font | Mode | Radius / other |
|---|---|---|---|---|---|
| `customer_app` | `lib/core/theme/{app_theme,nawy_colors,nawy_text,nawy_tokens}.dart` | `teal500` **#06807F** (pressed 700 #045A59, subtle 50 #E6F3F3), `yellow500` #F8B200, logoYellow **#FAB82F** (≠ #F8B200), neutrals 0–900 (#0E0E0E, #404553), blue500 **#3866DF**, green600 #006300, red500 #D92D20, orange600 #B54708 | **Cairo** (`NawyText.family`). pubspec also has Schyler and Trajan | light (+ `NawyColors` structure) | `NawySpace` 0–64, gutter 16; `NawyRadius` xs 4 / sm 6 / md 8 / lg 12 / xl 16 / xxl 24 / full; `NawySize` touch 44, button 32/44/52, input 48, appBar 56; `NawyShadows` e1–e4; full type ramp display 28 → micro 10 with tabular price styles. **The most mature token set in the repo** |
| `partner_app` (vendor) | `lib/core/theme/app_theme.dart` | dark bg #1A1F2E, card #222840, **primary amber #FBBF24**, success #22C55E, warning #F59E0B, error #F87171, text #E2E8F0 / #94A3B8 | **Roboto** (explicit) | dark | 12 / 16 |
| `delivery_app` | `lib/core/theme/app_theme.dart` | **primary #0F62FE** (IBM blue), success #16A34A, danger #DC2626, warning #D97706, surface #F7F8FA | default (Roboto) | light | 12 / 16 |
| `carrier_app` | `lib/core/theme/app_theme.dart` | dark bg #1E2433, surface #232B3C, **primary indigo #6366F1**, success #22C55E, warning #FBBF24, danger #F87171 | default | dark | 12 / 16 / 20 |
| `travel_app` | `lib/core/theme/app_theme.dart` | dark bg #0F1724, card #1A2535, **primary sky #0EA5E9**, accent teal #14B8A6 | default (pubspec lists Schyler, Trajan) | dark | 10 / 14 |

### 7.4 Conflict summary

| Dimension | Storefront | Panels (Blade) | customer_app | partner | delivery | carrier | travel |
|---|---|---|---|---|---|---|---|
| Primary | teal #06807F (+ 3 noon blues on CTAs) | **sky #0284C7** (+ blue / indigo raw), portal teal #0F807E | teal #06807F | **amber #FBBF24** | **blue #0F62FE** | **indigo #6366F1** | **sky #0EA5E9** |
| Accent | yellow #F8B200 | yellow-400 (vendor logo), #facc15 (delivery) | yellow #F8B200 / logo #FAB82F | – | – | – | teal #14B8A6 |
| Latin font | Geist? / Cairo (ambiguous) | Inter / Figtree | Cairo | Roboto | Roboto | Roboto | Roboto |
| Arabic font | Cairo | Cairo (missing in delivery / storefront-mobile) | Cairo | Roboto fallback | fallback | fallback | fallback |
| Base radius | 10 (md labelled `lg`) | 8 (`rounded-lg`) | 8 md / 12 lg | 12 | 12 | 12 | 10 |
| Shadows | untokenised | Tailwind | e1–e4 | M3 default | M3 | M3 | M3 |
| Dark mode | disabled | none | prepared | dark only | light only | dark only | dark only |
| Success green | #38AE04 | #16A34A | #006300 | #22C55E | #16A34A | #22C55E | #22C55E |
| Danger red | #E12413 / #E7000B | #DC2626 | #D92D20 | #F87171 | #DC2626 | #F87171 | #F87171 |

There are 4 brand "teals" (#06807F, #0F807E, #11535F, #14B8A6), 7 different primaries and 6 success greens.

---

## 8. Recommended token unification

### 8.1 Single source of truth
1. Create **`design/tokens/nawy.tokens.json`** (W3C DTCG format) at the repo root, owned by the Design System lead and mirrored 1:1 in the Figma variable collection **"Nawy Tokens"** (the existing collection in file `h5y36xjhChPLESjy4BI0ZN`; extend it, do not overwrite).
2. Generate outputs with a small script (Style Dictionary or a 100-line Node script; no runtime dependency):
   - `frontend/app/[locale]/tokens.css`: CSS variables + `@theme inline` mapping, imported by `globals.css`.
   - `backend/resources/css/tokens.css`: `@theme` block imported by `app.css`, replacing the hand-typed sky scale.
   - `*/lib/core/theme/nawy_tokens.g.dart` for every Flutter app. `customer_app`'s `NawyColors` / `NawySpace` / `NawyRadius` / `NawyShadows` / `NawyText` API becomes the **shared shape**, because it is already the most complete.
3. Seed values: `customer_app/lib/core/theme/*` + DESIGN-SPECS §0, because they agree (teal #06807F, yellow #F8B200, Cairo, neutrals #0E0E0E / #404553).

### 8.2 Naming (three tiers)
- **Core palette** (raw values only, never used in components): `color.teal.50…900` (500 = #06807F, 700 ≈ #11535F), `color.yellow.*`, `color.neutral.0…900`, `color.red.*`, `color.green.*`, `color.orange.*`, `color.purple.*` (#460173).
- **Semantic** (used by components):
  - `color.action.primary` / `-hover` / `-pressed` / `-subtle`
  - `color.action.accent`
  - `color.text.primary|secondary|tertiary|disabled|on-action`
  - `color.surface.page|card|raised|sunken|overlay`
  - `color.border.default|strong|focus`
  - `color.status.success|warning|danger|info` (+ `-subtle`)
  - `color.ai.gradient`
- **Component** (optional): `button.height.md = 44`, `input.height = 44`, `card.radius = 16`, `chip.height = 32`.
- Plus `radius.xs 4 / sm 6 / md 10 / lg 16 / xl 24 / full`, `space.0…16` (4-pt), `shadow.card`, `shadow.raised`, `shadow.modal`, `z.base / sticky / header / dropdown / drawer / modal / toast`.
- `font.family.base = Cairo` (Arabic + Latin; one family keeps the bilingual UI consistent), `font.family.mono`, and the type ramp `display / title-lg / title-md / title-sm / body-lg / body-md / body-sm / label / caption / micro (min 10)`.

### 8.3 Per-panel identity without separate design systems
- The brand primary (teal) is shared everywhere.
- Each panel may set **one** `color.panel.accent` used only for its sidebar logo chip / active indicator. Suggested: admin teal-700, vendor yellow, delivery yellow on dark, travel teal-500, carrier and marketer neutral. This satisfies "unified design language with role-specific experiences" (rule 4) without the current 7 primaries.
- Dark surfaces for field apps (delivery, carrier) become a `dark` mode of the same tokens, not separate palettes.

### 8.4 Backward-compatible migration (presentation only, no class renames needed at first)
- **Storefront.**
  - Keep every existing utility name and re-point it in `@theme`:
    - `--color-blue`, `--color-blue-2/3` and `--color-text-blue` → `color.action.primary` (teal) on CTA surfaces. Audit each use first: some blues are informational links.
    - `--primary` (shadcn) → teal, and `--ring` → teal / 40.
  - Add a `brand` variant to `ui/button.tsx` and keep `default` intact.
  - Add `--font-sans: var(--font-cairo)` and drop the Geist class on `<html>`, after visual QA.
  - Define the `z.*` scale.
  - Removing `user-select: none` is a behavioural UX change; needs lead approval.
- **Blade.** Re-map `--color-primary-50…900` to the teal scale. All 1,580 `*-primary-*` uses follow automatically, with no template edits. Then normalise `#0F807E` → token and load Cairo + Inter once from a shared head partial.
- **Flutter.** Replace each `AppColors` constant's value with the generated token. Keep the constant names so widgets do not change.
- **Risks.**
  - Sky → teal changes the admin's info / link colour. Status colours must stay distinct from primary: use `status.info` = blue, separate from the action colour.
  - Contrast: teal #06807F on white is ≈ 4.6 : 1. That passes AA for body text, but white text on yellow fails, so use dark text on yellow, as DESIGN-SPECS already does.
  - Verify RTL and EN in the browser per Phase 10.

### 8.5 Component consolidation candidates (visual-only extraction; each needs a preservation checklist)
- `ProductCard` with variants `default | mini | spotlight | deal | wishlist`. Same props, same handlers.
- `ClassifiedCard` with `grid | row | map | compact`.
- `TravelPackageCard`.
- `AddressCard`.
- `EmptyState` (local assets replace nooncdn).
- `Dialog` (Base UI) to wrap the 7 hand-rolled overlays.
- `CustomAttributeField`.
- `Pill / Badge`.
- `Countdown`.
- `SegmentedControl` (scope filter, size unit, list / map, gender tabs).

---

## 9. Summary

1. The storefront has 52 route entries (≈ 63 `page.tsx`) across five shells (noon, pages-with-footer, profile, flights, checkout) and four token redirect pages. The inventory with feature folders is in §2.
2. The brand teal #06807F is documented but the money-path CTAs are noon blue in three different hexes. The shadcn `primary` is black, and the Button default variant is white.
3. `globals.css` has naming collisions (blue-2/blue-3, green-2 declared twice, a self-referencing `--font-sans`), and three font classes are applied to `<html>`.
4. Drift counts: 155 raw `<button>`s, 96 hard-coded hex values, 11 arbitrary font sizes (down to 8 px), 7 radius values, 8 shadow levels and no z-index scale.
5. Duplication: 6+ product-card treatments, 4 classified cards, 2 travel cards, 5 address cards, 2 paginations, 2 custom-attribute renderers, and 7 hand-rolled modals without dialog semantics.
6. Still hot-linked from `f.nooncdn.com`: the mobile-nav icon, app badges, empty states, warranty art, and 12 fake "customer photos" on every product's reviews.
7. Navigation:
   - The mega menu is hover-only and its height cap is broken.
   - The mobile nav labels are 9 px.
   - The whole account sidebar sits above every account page on mobile.
   - The mobile header is not sticky.
   - Floating pills collide with sticky bars.
8. Observed defects (document only):
   - Guest 500s on `/tickets`, `/my-contracts` and `/nawy-card`.
   - Soft-404s via the catch-all route.
   - The classified price filter, "Filters" button and sort control do nothing.
9. Reference gaps:
   - Celebrities: no search, A–Z or celebrity naming, and the stores are row-grouped.
   - Classifieds: no category-attribute filters or post-ad entry, and the price bands are hard-coded.
   - Size guide: off-brand blue, a plain measurement grid and two renderers. The recommendation is an attribute-driven "Size & fit" module with one shared field component, which is additive.
10. Tokens: there are 7 primaries across the codebases (teal, sky, amber, IBM blue, indigo, sky-dark, portal #0F807E) and 4 font stacks. The recommendation is one DTCG `nawy.tokens.json`, seeded from `customer_app` + DESIGN-SPECS, generating CSS, Tailwind `@theme` and Dart, with backward-compatible aliases (re-point `primary-*` and `blue*` without renaming any class).
