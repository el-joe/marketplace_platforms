# M1-01 — Cart upsell of Nawy Options

| | |
|---|---|
| Requirement | M1-01 (message 1, note 1) · Task T-0709 |
| Size | M–L |
| Estimate | BE 2.5 · FE web 2 · FE mobile (customer_app) 1.5 · QA 1.5 · Design 1 = **8.5 dev-days** |
| Depends on | None to start. M1-11 is optional: if it lands first, the block can link to the Nawy Options categories. |

## 1. Goal and client wording
> «عندما يضيف العميل سلة منتجات في السلة يأتيه عرض لتشجيعه شراء من منتجاتنا الخاصة ( ناوي أوبشن) حسب ما يختاره الادمن»

Whenever a customer has items in the cart, show a prominent offer block with Nawy's own products (Nawy Options). The admin picks those products. The goal is a higher share of platform-owned sales and a bigger basket.

## 2. Decisions already made (CLIENT-DECISIONS-2026-12-01)
- "Nawy Options" means the platform's own listings: `admin_listings`, sold by Nawy. The storefront already calls these `nawy_now` (`X-Listing-Type` header, `App\Services\ListingModeResolver`).
- The block is shown **always** when the cart has at least one item, with no trigger rules.
- The admin picks the products.

## 3. Current state (verified in code)
| Piece | Where | Finding |
|---|---|---|
| Recommendation engine | `backend/app/Services/CartRecommendationService.php` | It builds 4 sections (`frequently_bought_together`, `from_your_categories`, `best_sellers`, `recently_viewed`). It already has an `ADMIN_WITH` eager-load set and an admin-listing card shape, has a 5-minute cache helper, and excludes items already in the cart. |
| Recommendations API | `GET /api/customer/v1/{country}/cart/recommendations` → `Customer/CartRecommendationsController` | It works, but **the storefront never renders it**: `getRecommendationsService` in `frontend/src/features/noon/cart/api/get.ts` has no caller. |
| What the cart shows today | `CartController::resolveSuggestedProducts()` → `cart.suggested_products` → `frontend/src/features/noon/cart/suggested-products-section.tsx` | Only sponsored ads (placement `cart_suggestions`), and only on desktop (`hidden lg:block`). |
| Cart card offers | `CartCardOffer` + `Admin/CartCardOfferController` + `admin/cart-card-offers/*` | These are bank-card cashback offers, so the module does not fit products. Its admin CRUD pattern (per-country rows, active window, sort order, policy, permission `cart_card_offers.view`) is the template to copy. |
| Admin listing picker | `FlashSaleController::searchAdminListings`, `PageBuilderController::searchAdminListings` | An AJAX search for admin listings that can be reused as-is. |
| Add to cart | `POST cart/items` with `listing_type=admin`, `admin_listing_id` (`AddCartItemRequest`) | Already supports Nawy listings. |

## 4. User stories
- **Admin (marketing):** I pick, order and schedule the Nawy Options products shown in the cart for each country. I can also set the block title and turn the block on or off per country.
- **Customer (web/app):** with items in my cart, I see a "Complete your order with Nawy Options" strip and add one of its products with a single tap, without leaving the cart.
- **Admin (reporting):** I see how many cart additions and orders the block produced.

## 5. Data model (additive migrations)
1. `cart_upsell_settings` — one row per country.
   `id uuid, country_id fk unique, is_enabled bool default 1, title_en, title_ar, subtitle_en null, subtitle_ar null, max_items tinyint default 12, updated_by_admin_id null, timestamps`.
2. `cart_upsell_items`
   `id uuid, country_id fk, admin_listing_id fk→admin_listings (cascade), sort_order int, is_active bool, starts_at null, ends_at null, badge_en null, badge_ar null, created_by_admin_id, timestamps`, with `unique(country_id, admin_listing_id)` and an index on `(country_id, is_active, sort_order)`.
3. Attribution for reporting: `cart_items.added_from varchar(30) null` and `order_items.added_from varchar(30) null`. The value is `cart_upsell`, and checkout copies it across when it builds the order items.
4. A permission migration adds `cart_upsell.view` and `cart_upsell.manage` and grants them to `super_admin` and `marketing`. This follows the pattern of `2026_10_13_300001_grant_categories_edit_to_super_admin.php`.

## 6. Backend
- Models `CartUpsellSetting` and `CartUpsellItem`, with a `scopeLive()` (active and inside the date window). On saved/deleted they flush the cache key `cart_recs:nawy_options:{country}`.
- `CartRecommendationService`:
  - Add the section type `nawy_options` as the **first** entry of `SECTIONS_ORDER`.
  - The new builder `nawyOptionsSection()` loads the live items for `$cart->country_id`, then joins `admin_listings` where `status=active`, `country_id` matches and stock > 0 (the same stock rule the admin-listing browse uses).
  - It excludes `admin_listing_id`s already in the cart, keeps the admin's order, cuts to `max_items`, and uses the existing admin card shape.
  - It runs in **both** listing modes (marketplace and `nawy_now`).
  - Section title comes from `cart_upsell_settings`, falling back to the default `__('cart.nawy_options_upsell')`.
- Fallback when the admin list is empty or fully in the cart: **omit the section**. Do not auto-fill from the best sellers; see open question 1.
- `Admin\CartUpsellController`: index, a DataTable of items, store, update, destroy, reorder, settings save, and a `stats` endpoint. Form requests are `StoreCartUpsellItemRequest` and `UpdateCartUpsellSettingsRequest`. Policy: `CartUpsellPolicy`.
- `CartController::addItem` accepts an optional `added_from` (whitelist: `cart_upsell`) and stores it. `CheckoutService` copies it to `order_items`.
- Report: on the admin page, count adds per item (`cart_items.added_from`) and orders/revenue per item (`order_items.added_from`, completed sub-orders only).

## 7. APIs
- `GET /api/customer/v1/{country}/cart/recommendations`. Same endpoint, with a new section in the response:
  `{section_type:"nawy_options", title:{en,ar}, subtitle:{en,ar}, listings:[…card…]}`.
- `POST /cart/items` takes an extra optional field, `added_from: "cart_upsell"`.
- Admin (web): `GET admin/cart-upsell`, `POST admin/cart-upsell/items`, `PUT …/items/{item}`, `DELETE …/items/{item}`, `POST …/reorder`, `PUT …/settings/{country}`.

## 8. UI
- **Admin:** new page *Marketing → Cart upsell (Nawy Options)* at `resources/views/admin/cart-upsell/index.blade.php`.
  - Country tabs.
  - A settings card: on/off, title AR/EN, max items.
  - A sortable table of items: image, product, price, stock, window, active.
  - An "Add products" modal with the admin-listing search.
  - A stats panel.
  - Use `<x-table.datatable>` inside `.table-responsive`. Sidebar entry sits under Marketing next to Cart card offers. Add AR/EN strings to `lang/{ar,en}/admin.php`.
- **Storefront (Next.js):**
  - New `frontend/src/features/noon/cart/nawy-options-upsell.tsx`, a client component that uses React Query on `getRecommendationsService` and renders only the `nawy_options` section.
  - Show it on **mobile and desktop**, above the order summary on desktop and under the cart items on mobile. It is a horizontal swiper of `ProductCard`s with an inline "Add" button that sends `listing_type=admin` and `added_from=cart_upsell`.
  - It refetches when the cart changes, because an added item must drop out of the strip.
  - Also render it in `productView/added-to-cart-sheet.tsx`, which counts as "items in cart".
  - Brand styling uses the Nawy teal and the ⚡ Nawy Options badge already used by `NawyOptionsButton.tsx`.
- **customer_app (Flutter):** `lib/features/cart` gets the same strip, fed by the same endpoint.
- **Figma** ("Nawy — Client Notes Dec 2026"): frames *Cart / Nawy Options upsell (desktop, mobile, RTL)*, *Added-to-cart sheet with upsell*, and *Admin / Cart upsell*.

## 9. Edge cases
- All picked listings are already in the cart, out of stock or inactive → the section is hidden and no empty box shows.
- A listing is deactivated or soft-deleted after being picked → the scope filters it out and the admin table shows it as "unavailable".
- A guest cart works, because `guest.cart.token` already resolves the cart.
- A country switch uses a different cart country, so it shows a different list.
- A COD-only product (`products.is_cod_only`, M1-12) may be offered. Adding it makes the whole cart COD-only, so the card shows the COD-only badge.
- The flash-sale price is not applied today (see M2-16), so the card shows the listing price, which is the price actually charged.
- Cache: 5 min, flushed on admin save.

## 10. Acceptance criteria
1. With ≥1 cart item, the cart shows the Nawy Options strip on mobile and desktop, in AR and EN, listing only the admin-picked, active, in-stock listings for that country, in the admin's order.
2. With an empty cart, there is no strip.
3. "Add" puts the item in the cart, the strip refreshes, and the added product disappears from it.
4. Turning the block off for a country hides it immediately (after the cache flush).
5. The admin report shows adds and orders per item; `order_items.added_from='cart_upsell'` is set for items added from the strip.
6. Users without the permission cannot see the admin page (403).

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin: add 3 admin listings for UAE, reorder them, save | The order persists after reload |
| 2 | Guest on `/uae-ar`: add any vendor product, open `/uae-ar/cart` (mobile 375px and desktop) | The strip shows the 3 items in order, RTL |
| 3 | Click "Add" on item 2 | The cart count goes up; item 2 leaves the strip |
| 4 | Admin sets item 1 `ends_at` in the past | Item 1 is no longer shown |
| 5 | Admin disables UAE | No strip; the KSA cart is unaffected |
| 6 | Set an admin listing's stock to 0 | It is hidden |
| 7 | Place the order, then open the admin stats | 1 add and 1 order attributed |
| 8 | Log in as a marketing admin without the permission | 403 / menu hidden |

## 12. Dependencies
- None blocking.
- Uses the admin listings the client creates; local data needs at least 3 active UAE admin listings.

## 13. Risks
- Showing the block "always" could feel like spam on small screens. Mitigation: one compact strip, never a modal.
- Attribution columns touch checkout (`CheckoutService` builds the order items), so they need a regression run of the Checkout feature tests.

## 14. Open questions for the client
1. When every picked product is already in the cart or out of stock, should the block **disappear** (recommended) or fall back to Nawy best sellers?
