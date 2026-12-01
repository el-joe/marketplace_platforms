# Nawy Customer App — API Contract (P1)

Author: Senior Backend Developer (P1). Date: 2026-11-26.
Sources: `backend/routes/api_customer.php`, `backend/routes/api_customer_v1.php`, `backend/routes/api_public.php`, the controllers/resources they point to, the web storefront's services (`frontend/src`), and live `GET` calls to `https://api.nawyweb.com` with site code `uae` (public endpoints only; nothing was posted to production).

Notation: `{site}` = site code (`uae`, `egy`, `ksa`, `kwt`, `omn`). **Auth** column: `—` public, `opt` optional (guest or JWT), `JWT` requires `Authorization: Bearer <access_token>`. `T` = translated pair `{ "ar": string|null, "en": string|null }`. Money is always in **major units** (e.g. `150` = 150.00 AED) as a number, sometimes as a decimal string (travel); ignore names like `fee_cents`.

---

## 0. Basics

### 0.1 Base URLs

| Base | Used for |
|---|---|
| `https://api.nawyweb.com/api/customer/v1/{site}` | almost everything (country-scoped) |
| `https://api.nawyweb.com/api/customer/v1` | country-agnostic: `/countries`, `/countries/{site}/cities`, `/otp/*`, `/return-requests*`, `/reviews*`, `/coupons/*`, `/device-tokens`, `/products/{variantId}/{listingId}` |
| `https://api.nawyweb.com/api/public/v1` | `/streams*` (live), `/settings`, `/sellers/{id}`, `/{site}/marketers`, `/{site}/footer`, `/{site}/active-popup` |
| `https://api.nawyweb.com/api/customer/broadcasting/auth` | Reverb private-channel auth (chat realtime), JWT |
| Images | absolute URLs under `https://api.nawyweb.com/storage/...` (exception: `payment-gateways[].image` is a relative storage path — prefix it with `https://api.nawyweb.com/storage/`) |

An unknown/inactive `{site}` returns 404 `{"success":false,"message":"Country not found or not active."}`.

### 0.2 Request headers

| Header | When | Notes |
|---|---|---|
| `Accept: application/json` | always | |
| `Content-Type: application/json` | JSON bodies | use `multipart/form-data` for uploads (review images, passport, bank-transfer proof, ticket attachments) |
| `Authorization: Bearer <access_token>` | JWT routes; also send on `opt` routes when logged in | do **not** send on `auth/login`, `auth/register`, `auth/forgot-password`, `auth/reset-password`, `otp/*` (stale token can break them; the web does the same) |
| `X-Locale: ar\|en` | always | **added in P1.** Language of server strings (messages, validation errors, single-locale labels like country `name`). Without it the API answers in Arabic (app default). `Accept-Language` is ignored by the API. |
| `X-Cart-Token: <guest_cart_token>` | guest cart calls (and harmless when logged in) | see §0.6 |
| `X-Session-Id: <uuid>` | always | stable per install; used for ad attribution, A/B buckets, cart banner, sponsored rows. Generate once, persist. |
| `User-Agent` containing `Mobile` (e.g. `NawyCustomerApp/1.0 (Android; Mobile)`) | always on Android/iOS | home page builder picks blocks by UA: contains `mobile`/`android`/`iphone` → `mobile`, else `desktop`. Dart's default UA (`Dart/x (dart:io)`) is treated as **desktop**. On Flutter web the browser UA is used (can't be overridden). |
| `X-App-Context: main\|nawy_now\|classifieds\|travel` | optional | defaults to `main`. Any other value → 400. Leave unset. |
| `X-Listing-Type` | optional | dual-mode catalog (`nawy_now` express). Leave unset for the main marketplace. |

### 0.3 Response envelope

Success (`ApiResponse::success`):
```json
{ "success": true, "message": "Success", "data": <object|array> }
```
`data` is omitted when null (e.g. logout). Some endpoints omit `message`.

Paginated (`ApiResponse::paginated` and most hand-built lists):
```json
{ "success": true, "data": { "items": [ ... ], "meta": { "current_page": 1, "last_page": 3, "per_page": 20, "total": 45 }, ...extra } }
```
Query params: `page` (1-based), `per_page` (max 100 where allowed). Stop when `current_page >= last_page`.
Exceptions: `/{site}/travel`, `/{site}/classified`, `/{site}/browse/classified/*` nest it as `data.listings.{items,meta}`; `/streams` returns a plain array.

### 0.4 Error format

| Case | Status | Body |
|---|---|---|
| Business/validation error from controller | 4xx (mostly 422) | `{"success":false,"message":"...","errors":{field:[msg]}}` (`errors` optional) |
| FormRequest validation | 422 | `{"message":"...","errors":{"field":["..."]}}` (no `success` key) |
| Not logged in / bad token | 401 | `{"message":"Unauthenticated."}` |
| Login bad credentials | 401 | `{"success":false,"message":"..."}` |
| Account suspended/banned/deleted | 403 | `{"success":false,"message":"..."}` |
| Rate limit | 429 | `{"message":"Too Many Attempts."}` + `Retry-After` header |
| Route/model not found | 404 | `{"message":"...", ...}` — **on production this currently includes `exception`, `file`, `line`, `trace` (APP_DEBUG is on, see Gap G1)**. Read only `message`. |
| DB errors | 500 | `{"success":false,"message":"<generic>"}` |

Some errors carry a machine `code` and `data` (e.g. `customer_contract_required` at checkout). The app should: show `message`; map `errors` to fields; treat 401 as "refresh then retry once".

### 0.5 Translated fields

Most content fields are `T` objects `{ "ar": ..., "en": ... }` (names, titles, labels, image URLs of banners/slides). Either side can be `null` → fall back to the other side. Some older payloads use flat pairs (`title_en`/`title_ar`, `name_en`/`name_ar`, `product_name_en`, `specialty_en`...). Some fields are single strings resolved by the server locale (country `name`, `type_label`, notification text, shipping method `name` in places) → send `X-Locale`.
Rich text (`product.description`, static pages) is HTML.

### 0.6 Auth flow (guard `customer`, JWT)

| Step | Call |
|---|---|
| Register | `POST /{site}/auth/register` `{name, email, phone?, password, password_confirmation, gender?: male\|female, referral_code?: 8 chars}` → 201 |
| Login | `POST /{site}/auth/login` `{email_or_phone, password}` → 200 (throttle 10/min) |
| Response (both) | `data: { customer: Customer, access_token, refresh_token, token_type: "bearer", expires_in: 3600 }` |
| Refresh | `POST /{site}/auth/refresh-token` `{refresh_token}` → `data: {access_token, refresh_token, token_type, expires_in}`. **Rotation**: the old refresh token is invalidated; store the new pair. Access TTL 60 min, refresh TTL 30 days. 401 → force logout. |
| Me | `GET /{site}/auth/me` (JWT) → `Customer` |
| Logout | `POST /{site}/auth/logout` (JWT) → `success`, no data. Then delete tokens locally and `DELETE /{site}/notifications/device-token`. |
| Verify phone / email (OTP, after login) | `POST /{site}/security/verify-phone/send-otp` → `POST /{site}/security/verify-phone/verify` `{otp}`; same for `verify-email`. JWT. throttle 5/min send, 10/min verify. |
| Forgot password (app flow, OTP) | `POST /v1/otp/send` `{email_or_phone}` → always success (no enumeration; 429 if resent < 60 s). `POST /v1/otp/verify` `{email_or_phone, otp: 6 digits, new_password, new_password_confirmation}` → success. OTP valid 15 min. |
| Forgot password (web flow, link) | `POST /{site}/auth/forgot-password` `{email_or_phone, locale?}` emails a web link; `POST /{site}/auth/reset-password` `{token, email, password, password_confirmation}`. Use the OTP flow in the app. |
| Delete account | `DELETE /{site}/profile` (JWT) |

`Customer` = `{id, name, email, phone, gender, nationality, is_tourist, status, date_of_birth, profile_completion, total_orders, total_spent, loyalty_points, loyalty_tier, referral_code, referral_link, qr_code_url, email_verified: bool, phone_verified: bool, member_since, locale, marketing_preferences: {email, sms, whatsapp}}`.

### 0.7 Guest cart token and merge

1. Guest calls `GET /{site}/cart` (no token yet). The response contains `data.guest_cart_token` (also `data.cart.session_token`). Store it (secure storage, per site).
2. Send `X-Cart-Token: <token>` on every `/cart*` call as a guest (also accepted as `cart_token` query/body).
3. After login/register: `POST /{site}/cart/merge` with JWT and body `{ "guest_cart_token": "<token>" }` → `data: Cart` (merged). Then delete the stored guest token.
4. Carts are per (customer|guest) **and per country**; switching `{site}` gives another cart.
5. Guest cart expires (`cart.expires_at`, ~30 days).

### 0.8 Push notifications

`POST /{site}/notifications/device-token` (JWT) `{token: <FCM token>, platform: ios|android}`; `DELETE` same path on logout. (`POST /v1/device-tokens` is an equivalent country-agnostic alias.)

---

## 1. Shell — splash, country/language picker, tab bar

| Method | Path | Auth | Params | Response `data` |
|---|---|---|---|---|
| GET | `/v1/countries` | — | — | `[{id, iso_code_2, iso_code_3, name (server locale), flag_emoji, phone_prefix, currency_code, site_code, cod_available, timezone}]` — 5 launched countries |
| GET | `/v1/countries/{site}/cities` | — | — | `[{id, name (server locale), latitude, longitude, cod_available}]` (city list for address forms) |
| GET | `/{site}/currencies` | — | — | `[{code, name, symbol_type: "image"\|"text", symbol, symbol_image_url, decimal_places}]` — AED uses an image symbol |
| GET | `/public/v1/settings` | — | — | `{site_name, default_locale, loyalty_enabled, loyalty_earn_rate, loyalty_redeem_rate, loyalty_min_redeem, live_stream_button_enabled, support_email, support_phone, business_*...}` — **do not display `site_name`/`site_tagline`/`footer_text_*`: they still say "Noon" (Gap G9)** |
| GET | `/public/v1/{site}/active-popup` | — | — | `null` or popup ad (`{id, image..., link...}`) |
| GET | `/{site}/notifications/unread-count` | JWT | — | `{count}` (badge on Account tab) |
| GET | `/{site}/cart` | opt | — | cart (badge on Cart tab: `cart.summary.item_count`) |

Tab bar sources: Home → §2, Categories → §3, Deals → §10.6, Account → §8, Cart → §6.

---

## 2. Home — page builder

| Method | Path | Auth | Params | Response |
|---|---|---|---|---|
| GET | `/{site}/home` | opt (audience `authenticated` vs `guest`) | UA decides device (§0.2) | `data: {page_builder: PageBuilder\|null, has_page_builder: bool, meta: {country_code: "ae", currency: "AED", locale}}` |
| GET | `/{site}/classified/sections?placement=home` | — | `placement=home\|landing\|nav` | classified sections with newest ads (the web renders them under the page-builder) |
| POST | `/{site}/blocks/{blockId}/click` | — | `{click_target, click_target_type: product\|category\|url\|cta, session_id, device_type?: desktop\|mobile\|app}` | analytics (throttle 60/min) |
| POST | `/{site}/banners/{bannerId}/click` | — | — | analytics |
| POST | `/{site}/ads/impressions` | — | `{items:[{id, sig}], session_id}` | for blocks/items with `is_paid: true` / paid-ad meta |
| POST | `/{site}/ads/clicks` | — | `{id, sig, session_id}` | |

`egy` currently has `page_builder: null` → show an empty state.

### 2.1 PageBuilder

```
PageBuilder {
  page_id: uuid, page_type: "home", version: int,
  seo: {title, description, og_image_url},
  sections: Section[],            // RENDER THESE, in array order (position)
  blocks: Block[]                 // unsectioned blocks — the web ignores them; the app should too
}
Section {
  id, name: string, name_i18n: T, position: int,
  layout: "stack" | "columns",
  columns_config: null | { columns: int, widths: "2/3 1/3" },   // widths per column, space-separated
  background_color: "#hex"|null, background_image_url: T, background_image_type: "section"|"header",
  blocks: Block[],                // used when layout = "stack"
  columns: Block[][]              // used when layout = "columns": columns[i][0] is the block of column i
}
Block (common) {
  id, block_type: string, position: int,
  device_target: "all"|"mobile"|"desktop"|"app",
  background_color: "#hex"|null,
  config: object                  // raw admin config (string numbers like "4", 0/1 flags) — prefer the hydrated fields below
}
```
Unknown `block_type` → skip. Empty sections (no blocks) can appear → skip.
`link_url` / `cta_url` / `view_all_url` values are **web paths** (e.g. `/smartphones`, `/deals`, `/products/{url_param}`, `/browse/product/{id}`, `/travel`, `/classified/...`, full `https://` URLs). The app needs a router: bare `/{slug}` → listing `GET /{site}/products?category={slug}`; `/products/{x}` → PDP `/{site}/l/{x}`; `/browse/{type}/{id}` → browse; `/search?q=` → search; `http(s)` external → browser. `link_type` + `link_reference_id` (slides/banners) are typed links when set.

### 2.2 Block data shapes (live `uae`)

**hero_slider**
```
config: {loop, show_dots, show_arrows, transition: "slide", autoplay_seconds: "4", height_desktop: "3:11"|"4375×938", is_announcement: 0|1}
slides: [{ id, position, desktop_url: T, mobile_url: T, title: T, subtitle: T, cta_label: T,
           cta_url: string|null, cta_open_new_tab: bool, text_color, text_position: "left"|..., overlay_opacity: float,
           link_type: string|null, link_reference_id: string|null, is_paid: bool }]
```
Use `mobile_url[lang] ?? mobile_url.en ?? desktop_url[...]`.

**image_slider** (round/square category icons, scrollable rail)
```
title: T, columns: int, rows: int, scrollable: bool, show_label: bool, show_badge: bool,
image_shape: "rounded"|"circle"|..., size_preset: "small"|"medium"|"large", aspect_ratio: string ("" = default)
items: [{ image_url: T, link_url: string|null, title: T, subtitle: T, badge: T }]
```

**product_row**
```
config: {source: "new_arrivals"|"best_sellers"|"top_rated"|"trending"|"category"|"flash_sale"|"manual"|"personalized",
         title_ar, title_en, card_style: "normal", rows_count, max_products, items_per_row, show_ratings, show_view_all,
         view_all_url, scrollable_row, show_discount_badge, category_id, flash_sale_id}
products: ProductCard[]
```
(Title comes from `config.title_en/title_ar`.)

**promo_tiles** (desktop-only on uae today)
```
title: T, columns: int, rows: int,
tiles: [{ label: T, badge: T, image_url: T, link_url: string|null, is_paid: bool }]
```

**category_pills**
```
config: {max_items: int, show_product_count: bool}
title: T
categories: [{ id, name: T, slug, image_url: string|null }]
```

**full_banner** (desktop-only on uae today)
```
config: {banner_id, aspect_ratio: "4:1", mobile_aspect_ratio: "2:1"}
banner: { image_url: T, mobile_image_url: T, link_url, link_type, link_reference_id, alt_text: T, aspect_ratio, mobile_aspect_ratio }
```
`banner` is absent if the banner has no image → skip block.

**mega_deals**
```
title: T, show_countdown: bool, seconds_remaining: int|null, ends_at: ISO8601|null,
columns: int, show_view_all: bool, view_all_url: string|null ("/deals"),
products: ProductCard[]
```
`seconds_remaining` 0 = ended (uae's ended 2026-10-31; hide the timer).

**ad_images_2col** (also `ad_images_4col`)
```
config: {aspect_ratio: "4:3"}
items?: [{ id, position, url: T, title: T, link_url, link_open_new_tab: bool, alt_text: T, show_title_overlay: bool, aspect_ratio, is_paid: bool }]
```
`items` is **absent** when the block has no images (true on uae today) → skip. Note the image key is `url`, not `image_url`.

Other types the backend can emit (render if cheap, else skip): `ad_images_3col` (`images: [{image_url: T, link_url, title: T, subtitle: T, is_paid}]`), `flash_sale` / `deal_of_day` (`products`), `brand_strip` (`brands: [{id, name: T, slug, logo_url, browse_url}]`), `search_trends` (`terms: string[]`, `title: T`), `newsletter_signup`, `sponsored_grid` (`products`, `show_sponsored_badge`), `app_download_banner`, `text_block`, `divider`, `countdown_*`, `video_banner`.

### 2.3 ProductCard (shared by home rows, listing, search, PDP rails)

```
ProductCard {
  listing_id: uuid, listing_type: "vendor"|"admin"|"marketer", listing_ref: string,
  sku, vendor_sku, admin_sku?, product_id, product_slug, slug, variant_id, variant_slug,
  product_url: string (API URL), url_param: "<variantId>--<listingId>"   // ← use for PDP: GET /{site}/l/{url_param}
  name: T, variant_name: T, product_name: T, name_en, name_ar,
  thumbnail, primary_image, variant_image, image: {url, alt: T}, images: [{id, url, alt: T, is_primary, position}],
  category_name: T,
  brand: {id, name: T, slug, logo_url} | null,
  price: number, price_formatted: "5,000.00", compare_at_price: number|null, currency: "AED",
  condition: "new"|..., is_admin_listing, is_express_fbn, fulfillment_model: "fbm"|"fbn"|...,
  vendor: {id, store_name, rating} | null,
  shipping_badge: { label: T, color_hex, text_color_hex, icon_color_hex, show_delivery_time, delivery_text: T, icon, badge_image_url,
                    delivery_days_min, delivery_days_max, is_express } | null,
  rating_avg: number|null, rating_count, total_sold,
  promo_badges: [...], is_wishlisted: bool, is_sponsored: bool, ad?: {id, sig} (sponsored),
  has_custom_attributes: bool, custom_attributes: []
}
```
Discount % = `round((1 - price/compare_at_price)*100)` when `compare_at_price > price`.
Do **not** use `listing_ref` with `/l/` — it 404s for vendor refs (Gap G11). Use `url_param` or `listing_id`.

---

## 3. Categories

| Method | Path | Auth | Params | Response `data` |
|---|---|---|---|---|
| GET | `/{site}/categories/browse` | — | — | **Recommended for the Categories tab.** 21 product root categories: `[{id, type: "product", name: T, slug, parent_id, image_url, product_count, brands: [{id, name: T, slug, logo_url}], attributes: [], children: Category[] }]` |
| GET | `/{site}/categories` | — | — | same shape, all verticals mixed (`type: product\|classified\|travel`, 32 roots). The web header uses it. |
| GET | `/{site}/nav` | — | — | `{nav: [{section: "products"\|"classifieds"\|"travel", label: T, nodes: [{type, id, name: T, slug, icon, children: [...]}]}]}` — use for the Shop/Classifieds/Travel service tiles and vertical menus |
| GET | `/{site}/browse/product/{categoryId}` | — | listing filters (§4) | `data: {category, category_node, page_builder, items..., meta}` |

There is **no** `/{site}/categories/tree`: that path falls into the legacy `GET /{site}/categories/{slug}` redirect, which looks up a category with slug `tree` and 404s ("No query results for model Category") — see Gap G2. `GET /{site}/categories/{slug}` 301-redirects to `/browse/product/{id}`; don't call it.

"View all" on a category → `GET /{site}/products?category={slug}` (§4).

---

## 4. Search and listing

| Method | Path | Auth | Params | Response `data` |
|---|---|---|---|---|
| GET | `/{site}/search/popular` | — | — | `{keywords: string[]}` (trending) |
| GET | `/{site}/search/suggestions` | — | `q` | `{trending: [], queries: string[], products: [{id, product_id, slug, name (string), vendor, type, primary_image}], categories: [{id, source_type, name: T, slug, icon, link}], vendors: []}` |
| GET | `/{site}/search` | opt | `q` (required), `category` (uuid), `brand` (uuid), `price_min`, `price_max`, `rating_min` (1–5), `condition`, `fulfillment_model` (`fbm\|fbn\|cross_dock`), `sort` (`relevance\|price_asc\|price_desc\|rating\|newest\|best_selling`), `include_oos`, `attributes[code][]=value`, `source_type`, `page`, `per_page` | `{items: ProductCard[], facets: {price_range: {min, max}, attributes: [...]}, meta, page_builder, has_page_builder, top_banner}` |
| GET | `/{site}/products` | opt | same filters; `category` = slug **or** id (also custom-page slugs); `type` (`admin_listing\|vendor_listing\|marketer_listing`) | `{items, facets, meta, page_builder, has_page_builder, category: {id, name: T, slug, image_url, has_filters} \| null}` — listing screen for a category (404 if inactive) |
| GET | `/{site}/brands/{brandId}` | — | | brand page |
| GET | `/{site}/vendors` / `/{site}/vendors/{vendorId}` | — | `page` | seller directory / seller page |

Recent searches: client-side only (no API).
Sponsored rows: items with `is_sponsored: true` are injected server-side; report impressions/clicks via `/ads/*` and `POST /{site}/ads/sponsored/click`.

---

## 5. Product (PDP)

| Method | Path | Auth | Params | Response |
|---|---|---|---|---|
| GET | `/{site}/l/{identifier}` | opt (`is_wishlisted`) | identifier = `url_param` (`variantId--listingId`), listing UUID, variant SKU, or product slug | PDP (below) |
| GET | `/{site}/products/{slug}/reviews` | — | `page` | `{items: Review[], meta, rating_breakdown: [{stars, count, percentage}]}` |
| POST | `/{site}/reviews/{id}/helpful` | JWT | — | |
| GET | `/{site}/size-guides/{uuid}` | — | — | size map |
| GET | `/{site}/coupons/{code}` | — | — | coupon info |
| POST | `/{site}/catalog-listings/{listingId}/shipping-estimate` | — | `{address_id?/city...}` | delivery estimate |
| GET | `/{site}/wishlist/check?listing_id=` | JWT | `item_type?=classified` | `{is_wishlisted, ...}` |
| POST | `/{site}/cart/items` | opt | §6 | add to cart (added-to-cart sheet uses response `data.item`, `data.cart`) |

PDP `data`:
```
{
  listing: { listing_id, listing_type, listing_ref, vendor_sku, sku, price, price_formatted, currency, condition, condition_notes,
             is_admin_listing, is_express_fbn, fulfillment_model, global_system_type, status, max_order_quantity, total_sold,
             rating_avg, rating_count, is_global_shipping, is_wishlisted, international_shipping,
             compare_at_price: number|null, discount_pct: int|null, in_stock: bool|null, available_quantity: int|null   // ← added in P1
             (marketer listings also: vendor: null, marketer: {id, name, marketer_type, profile_slug, profile_url}, referral_code) },
  seller: { id, store_name, rating_avg, rating_count, is_admin_listing,
            vendor_details: {rating_avg, rating_count, positive_rating_pct, item_as_shown_pct, partner_since_years, warranty_months,
                             easy_returns_enabled, secure_payments_enabled} },
  delivery_options: [{ shipping_method_id, code, name: T, badge_label: T, is_express, is_primary, shipping_fee, is_free,
                       estimated_delivery_date: "YYYY-MM-DD", order_before_seconds }],
  coupons: [ applicable coupons ],
  payment_options: [ installment / card offers (Tabby/Tamara etc.) — empty on uae, see Gap G8 ],
  best_seller_badge: object|null,
  banner, top_banner, inline_banner_1, inline_banner_2: placement ads | null,
  product: { id, slug, name: T, description: T (HTML), brand: {id, name: T, slug, is_verified, authenticity},
             category: {id, name: T, slug}, breadcrumbs: [{id, name: T, slug}], images: [{url, is_primary}],
             rating_avg, rating_count, attributes_summary: T, highlights: [], specifications: [], seo,
             is_mega_deal, is_flash_sale, flash_sale_ends_at, promo_badges, has_custom_attributes, custom_attributes,
             size_guide, size_guide_image },
  product_attributes: [{ attribute_id, name: T, values: [{ attribute_value_id, slug, value: T, url, url_param, color_hex,
                         variant_image, selected, disabled, variant_id, listing_id, listing_ref }] }],   // variant pickers (size/color)
  variant: { id, sku, barcode, variant_name: T, is_default, attributes: [{attribute_name: T, value: T}] },
  other_sellers: [{ listing_id, is_selected, listing_type, listing_ref, url, seller_name, seller_rating, price, price_formatted,
                    currency, condition, is_admin_listing, is_express_fbn, shipping_badge, vendor_details }],   // "more offers" sheet
  other_variants: [...],
  reviews: { rating_avg, rating_count, rating_percentage, rating_breakdown: [{stars, count, percentage}], items: Review[] },
  frequently_bought_together: { items: [{product_id, listing_id, listing_type, listing_ref, name: T, image_url, price, price_formatted, currency}],
                                total_price, total_price_formatted, currency },
  related_products, more_from_brand, previously_browsed, top_picks: ProductCard[],
  warranty_plans: [{ id, name, duration_months, price, ... }]
}
```
Variant switch: call `/l/{value.url_param}`. Review = `{id, rating, title, body, is_verified_purchase, helpful_count, not_helpful_count, reviewer_name, created_at, images, listing_id, seller, variant, vendor_reply}`.

---

## 6. Cart and checkout

### 6.1 Cart (all `opt`: guest via `X-Cart-Token`, or JWT)

| Method | Path | Body | Notes |
|---|---|---|---|
| GET | `/{site}/cart` | `?address_id=` (logged in, for delivery preview) | full cart |
| POST | `/{site}/cart/items` | `{listing_type?: vendor\|admin\|marketer (default vendor), vendor_listing_id (vendor/marketer), admin_listing_id (admin), quantity 1–999, shipping_method_id?, warranty_plan_id?, custom_attribute_values?: [{product_custom_attribute_id, value}]}` | 201; use the card's `listing_type`/`listing_id` |
| POST | `/{site}/cart/items/bulk` | `{items: [{listing_type, vendor_listing_id\|admin_listing_id\|marketer_listing_id, quantity, shipping_method_id?}]}` (max 50) | "add all bought-together" |
| PUT | `/{site}/cart/items/{cart_item_id}` | `{quantity, shipping_method_id?}` | |
| PATCH | `/{site}/cart/items/{cart_item_id}/warranty` | `{warranty_plan_id: uuid\|null}` | |
| DELETE | `/{site}/cart/items/{cart_item_id}` | — | |
| DELETE | `/{site}/cart` | — | clear |
| POST / DELETE | `/{site}/cart/coupon` | `{code}` | |
| POST / DELETE | `/{site}/cart/promo-code` | `{code}` | |
| POST | `/{site}/cart/wallet` | `{use_wallet: bool}` | wallet credit in cart |
| GET | `/{site}/cart/recommendations` | — | recommendation rail |
| POST | `/{site}/cart/merge` | `{guest_cart_token}` | **JWT**; see §0.7 |

Cart `data` (GET):
```
{
  cart: { cart_id, session_token?, currency,
          summary: {subtotal, discount, wallet_amount_to_use, estimated_shipping, warranty_total, estimated_tax, estimated_total, item_count},
          coupon: {code, type, description} | null, coupon_error?: string,
          items: CartItem[], expires_at },
  shipping_groups: [{ shipping_method: {id, name, code, badge_label_en, badge_label_ar, badge_color_hex, is_express_type,
                       estimated_delivery_date, order_cutoff_at, is_free_shipping, distance_pricing},
                      group_subtotal, items_count, items: [{id, quantity, unit_price, line_total, product_url, product_name_en, product_name_ar,
                       max_order_quantity, variant_name, primary_image, image, images, listing_id, listing_type, vendor, selected_shipping_method,
                       warranty_plan, custom_attributes}] }],          // "grouped by fulfilment"
  cart_banner: placement ad | null,
  savings_and_benefits: { installments: [], card_offers: [] },
  wallet: { balance, currency_code, applicable, max_usable, remaining_after_wallet },
  item_warranty_plans: [...],
  suggested_products: ProductCard[],
  guest_cart_token: string      // only for guest carts
}
CartItem { cart_item_id, listing_id, listing_ref, sku, vendor_sku, name: T, product_name: T, thumbnail, unit_price, quantity, line_total,
           max_order_quantity, vendor: {id, store_name}|null, promo_badges, is_admin_listing, listing_type, shipping_badge, in_stock: bool,
           price_changed: bool, selected_shipping_method, applicable_coupons, custom_attributes, warranty_plan_id, warranty_plan }
```
Mutations return the same envelope with `data.cart` (+ `data.item` on add).

### 6.2 Checkout (JWT)

| Method | Path | Body / params | Response |
|---|---|---|---|
| GET | `/{site}/addresses` / POST / PUT `/{id}` / DELETE `/{id}` / PUT `/{id}/set-default` | Address body below | `Address` |
| GET | `/{site}/receivers` (+ CRUD, set-default) | `{name, phone, ...}` | "deliver to someone else" |
| GET | `/{site}/payment-gateways` | — (public) | `{gateways: [{id, gateway_code, type: internal\|offline\|redirect, display_name: T, image (relative path), is_redirect, supports_cod, fee_pct, fee_fixed}]}` — uae: `wallet`, `cod`, `bank_transfer`, `paytabs` |
| GET | `/{site}/checkout/shipping-methods` | `?address_id` | shipping methods for the cart |
| GET | `/{site}/checkout/payment-options` | `?order_total` | installment / card offers |
| POST | `/{site}/checkout/prepare` | `{address_id: int, receiver_id?, country_payment_gateway_id: uuid, coupon_code?, warranty_selections?: [{listing_id, warranty_plan_id}]}` | summary: `order_summary`, `shipment_groups`, `available_payment_gateways`, `coupon`, `wallet`, `loyalty`, `delivery_instructions`, `marketer_contract_gates`, `checkout_banner`, `address`, `receivers` ... |
| POST | `/{site}/checkout/place-order` | `{address_id, receiver_id?, country_payment_gateway_id, coupon_code?, wallet_amount_to_use?, customer_notes?, delivery_instruction?: get_items_together\|leave_at_door, idempotency_key (required, new uuid per attempt), warranty_selections?, loyalty_points_to_use?, contract_acceptance_ids?: uuid[]}` | 201 `{order_id, order_number, ..., payment_redirect_url: string\|null, requires_redirect: bool}` (throttle 5/min) |
| GET | `/{site}/checkout/{order_number}/confirmation` | — | `Order` (success screen) |
| GET | `/{site}/checkout/payment/success/{orderNumber}` / `.../cancel/{orderNumber}` | — | gateway return URLs (JSON). In a WebView, open `payment_redirect_url`, and when the WebView navigates to a URL containing `/checkout/payment/success/` or `/checkout/payment/cancel/`, close it and load the confirmation. |

Address body: `{label?, recipient_name, recipient_phone, city_id? (uuid) | city_name?, country_code?, area?, street_address, building?, floor?, apartment?, landmark?, latitude?, longitude?, address_type: home|work|shipping|billing|both, is_default?}`.
Address = `{id (int), label, recipient_name, recipient_phone, country_id, city_id, city, area, street_address, building, floor, apartment, postal_code, landmark, latitude, longitude, is_default, address_type, full_address}`.
Gift card as payment: redeem it into the gift-card wallet first (§8) and pay with `wallet`. COD: pick the `cod` gateway id (`supports_cod`), availability depends on the address.
`/{site}/checkout/calculate` and `/{site}/checkout/place` (Api\Customer\CheckoutController) are an older parallel flow — the web uses `prepare` + `place-order`; the app should too.

---

## 7. Auth screens

See §0.6. Login tab "email or phone" → `email_or_phone`. Sign-up tab: `email` is required (phone optional) — Gap G6. OTP verify screen → `security/verify-phone|verify-email`. Forgot/reset → `/v1/otp/send` + `/v1/otp/verify`.

---

## 8. Account hub (all JWT unless noted; prefix `/{site}`)

| Screen | Endpoints |
|---|---|
| Header / dashboard | `GET /account/dashboard`, `GET /profile` (Customer) |
| Profile | `PUT /profile` `{name, date_of_birth?, phone?, gender?, nationality?, is_tourist?}`; `PUT /profile/password` |
| Orders | §9 |
| Returns | `GET /returns`, `GET /returns/{return_number}` (ReturnRequest `{id, return_number, order_number, reason, reason_description, return_type, status, refund_amount, rejection_reason, created_at, items}`); messages via `/v1/return-requests/{n}/messages` |
| Refunds | `GET /refunds`, `GET /refunds/{id}` |
| Wishlist | `GET /wishlist/groups` → `GET /wishlist/groups/{id}` (items `{id, added_at, type, listing_type, listing}`); `POST /wishlist/groups` `{name, is_public?}` (max 20); `PUT/DELETE /wishlist/groups/{id}`; `POST /wishlist/items` `{listing_id, product_variant_id, item_type?: classified\|marketer, group_id?}`; `DELETE /wishlist/items/{id}`; `POST /wishlist/items/move` `{item_ids[], target_group_id}`; `GET /wishlist/check?listing_id=` |
| Credits / Wallet | `GET /wallet`, `GET /wallet/transactions`, `POST /wallet/withdrawal` (also `/api-wallet*` aliases) |
| Payments | `GET /payment-history` |
| Gift cards | `GET /gift-card-wallet`, `GET /gift-card-wallet/transactions`, `POST /gift-card-wallet/redeem-gift-card` `{code}`, `POST /gift-card-wallet/redeem/voucher`, `POST /gift-card-wallet/gift-card/balance`, `GET /gift-cards/mine`, `POST /gift-cards/validate`; store: §10.5 |
| Warranties & claims | `GET /warranties`, `GET /warranties/{id}`, `GET /warranty/purchases`, `GET /warranty/plans/{orderItemId}`, `POST /warranty/purchases`, `GET/POST /warranty/claims`, `GET /warranty/claims/{claimNumber}`, `POST /warranty/claims/{n}/messages` (web uses the `/warranty/*` family; `/warranty-claims*` is an alias family) |
| Disputes | `GET /disputes`, `GET /disputes/{dispute_number}`, `POST /disputes/{n}/messages`, `POST /orders/{order_number}/disputes` |
| Tickets | `GET/POST /support/tickets`, `GET /support/tickets/{n}`, `POST /support/tickets/{n}/messages`, `PUT /support/tickets/{n}/rate`; `GET /help-center/tree` (public) |
| Special requests | `GET/POST /special-requests`, `GET /special-requests/{id}`, `PATCH /special-requests/{id}/close` |
| Chats (marketers) | `GET /chats`, `POST /chats` (start), `GET /chats/{id}`, `POST /chats/{id}/messages`, `POST /chats/{id}/read`, `GET /chats/unread-count`; realtime via Reverb private channels authorised at `/api/customer/broadcasting/auth` |
| Contracts | `GET /account/contracts`, `GET /account/contracts/{id}`, `.../download`, `.../file` |
| Bookings | `GET /my-bookings`, `GET /account/travel-bookings`, `GET /account/travel-bookings/{id}`, `POST .../{id}/cancel`, `POST .../{id}/passport` (multipart) |
| My classified ads / inquiries | `GET/POST /account/classified-listings`, `GET/PUT/DELETE /account/classified-listings/{listing_number}`, `.../inquiries`; `GET /account/inquiries`, `/account/inquiries/{id}` |
| QR code | `GET /profile/qr-code`, `POST /profile/qr-code/regenerate` |
| Notifications | `GET /notifications` (paginated), `PATCH /notifications/{id}/read`, `PATCH /notifications/read-all`, `GET /notifications/unread-count`, `GET/PUT /notifications/preferences` |
| Security | `GET /security/active-sessions`, `DELETE /security/sessions/{device_token_id}`, `DELETE /security/sessions/all`, `POST /security/change-password`, verify email/phone OTP (§0.6) |
| Language | client-side + `X-Locale` header |
| Country | client-side (switch `{site}`; cart is per country) |
| Help | `GET /help-center/tree` (public), `GET /static-pages/{slug}` (public, e.g. `about-us`) |
| Logout | §0.6 |

Guest Account tab: only Help, Language, Country, static pages are public.

---

## 9. Orders (JWT, prefix `/{site}`)

| Screen | Method | Path | Notes |
|---|---|---|---|
| List | GET | `/orders` | `status?` (`placed, confirmed, partially_shipped, shipped, partially_delivered, delivered, completed, cancelled, refunded, disputed`), `date_from?`, `date_to?`, `page`. Items: `{id, order_number, status, payment_status, payment_method, currency, subtotal, discount, shipping, tax, cod_fee, total, placed_at, shipping_address, coupon_code_used, sub_orders: [{id, sub_order_number, status, fulfillment_model, vendor_name, subtotal, shipping, tax, tracking_number, estimated_delivery_date, sla_ship_deadline, ...}]}` |
| Detail | GET | `/orders/{order_number}` | `{order_number, status, status_label_en, status_label_ar, payment_method, payment_status, placed_at, currency, summary: {subtotal, discount, shipping, cod_fee, tax, total}, shipping_address, sub_orders (with items), bank_transfer_details, refunds}` |
| Tracking timeline | GET | `/api-orders/{orderNumber}/tracking` | `{order_number, sub_orders: [{status, carrier, tracking_number, estimated_delivery_date, shipped_at, delivered_at, shipments: [{carrier_id, tracking_number, awb_label_url, status, picked_up_at, delivered_at, events: [{status, description, location, occurred_at}]}]}]}`; also `POST /sub-orders/{id}/track` |
| Invoice | GET | `/api-orders/{orderNumber}/invoice` | `{order_number, placed_at, currency, payment_method, payment_status, shipping_address, summary, sub_orders}` — **not** `/orders/{n}/invoice` (does not exist; Gap G4) |
| Cancel | POST | `/orders/{order_number}/cancel` | `{reason}` (required, ≤1000) |
| Return request | POST | `/orders/{order_number}/returns` | `{order_item_ids: uuid[], reason: changed_mind\|wrong_item\|defective\|damaged\|not_as_described\|size_issue\|quality_issue\|arrived_late\|other, return_type: refund\|exchange\|store_credit, comments?}` |
| Review | POST | `/orders/{order_number}/reviews` | multipart `{order_item_id, vendor_listing_id?\|admin_listing_id?, rating 1–5, comment?, images[]? (≤5, ≤5 MB)}`; edit `PUT /reviews/{id}`; mine `GET /v1/reviews/mine` |
| Bank transfer proof | POST | `/orders/{order_number}/bank-transfer-proof` | multipart |
| Sub-order detail | GET | `/api-orders/{orderNumber}/sub-orders/{subOrderNumber}` | |

---

## 10. Verticals

### 10.1 Classifieds (OpenSouq) — public reads, JWT for actions
| Method | Path | Notes |
|---|---|---|
| GET | `/{site}/nav` (section `classifieds`) or `/{site}/classified/sections?placement=nav` | sections: `[{id, type, name: T, slug, parent_id, icon, image_url, description: T, placements, children, total, listings: []}]` |
| GET | `/{site}/classified` | all ads: `data.listings.{items, meta}`; item `{listing_id, listing_number, source_type, title_en, title_ar, slug, thumbnail, images, price, price_formatted, currency, price_negotiable, listing_purpose: rent\|sale\|..., location, seller_type, images_count, attributes, created_at, exclusive_contract}` |
| GET | `/{site}/browse/classified/{categoryIdOrSlug}` | `listing_purpose, seller_type, min_price, max_price, city_id, lat, lng, radius_km, per_page` |
| GET | `/{site}/classified/map-pins` | `bounds`, `category`, `purpose`, `city_id` → pins (≤300) |
| GET | `/{site}/classified/cities` | cities with ads |
| GET | `/{site}/listings/classified/{listing_number}` (or `/{site}/classified/{uuid}`) | detail |
| GET | `/{site}/listings/classified/{slug}/similar` | |
| POST | `/{site}/listings/classified/{slug}/inquiries` | JWT |
| GET / POST | `/{site}/listings/classified/{slug}/customer-contract` / `.../sign` / `.../file/{ar\|en}` | JWT, contract sign |
| CRUD | `/{site}/account/classified-listings*` | post own ad |

### 10.2 Travel
| Method | Path | Notes |
|---|---|---|
| GET | `/{site}/travel` | `departure_from, departure_to, country_id, city_id`; `data: {category, available_categories: [{id, name: T, slug, icon, package_count}], page_builder, listings: {items: [{package_id, source_type, title_en, title_ar, slug, thumbnail, images, destination: {country_id, country_en, country_ar, city_id, city_en, city_ar}, departure_date, return_date, duration_days, duration_nights, price: "520000.0000" (string), price_formatted, currency, available_seats, seats_remaining, agency_name, categories: [{name_en, slug}], link}], meta}}` |
| GET | `/{site}/browse/travel/{categoryId}` | by category |
| GET | `/{site}/listings/travel/{slug}` or `/{site}/travel/{uuid}` | detail |
| GET | `/{site}/packages/{packageId}/units`, `/{site}/bookable-units/{unit}/calendar?month=YYYY-MM` | units / availability |
| POST | `/{site}/listings/travel/{slug}/inquiries` | public (guest allowed) |
| POST | `/{site}/listings/travel/{slug}/bookings` | JWT — **never book on production** |
| POST | `/{site}/listings/travel/{slug}/bookings/{booking_number}/contract` | JWT |
| GET | `/{site}/my-bookings`, `/{site}/account/travel-bookings*` | JWT |

### 10.3 Marketers
| Method | Path | Notes |
|---|---|---|
| GET | `/public/v1/{site}/marketers` | `data: {items: [{id, slug, name, marketer_type, type, type_label, gender, profile_slug, profile_url, banner_url, avatar_url, total_campaigns, total_conversions, avatar_initial, specialty, specialty_ar, specialty_en, ad_price, ad_price_currency, classified_count}], meta}` (per_page 24) |
| GET | `/public/v1/{site}/marketers/{slug}` or `/{site}/marketers/{slug}` | profile (deals/listings) |
| GET | `/{site}/directory/{type}` | directory by marketer type (only valid types; `marketers` is not one) |
| GET | `/{site}/marketers/{marketer}/contract`, `POST .../accept` (JWT), `GET .../download` (JWT) | contract gate before buying a marketer listing |
| — | chat | §8 Chats |

### 10.4 Live streams (public API, country-agnostic)
| Method | Path | Notes |
|---|---|---|
| GET | `/public/v1/streams` | `data: [{id, title: T, thumbnail_url, status: live\|scheduled\|ended, media_mode, source: recorded\|live, media_type: video\|audio, playback_mode, duration_seconds, scheduled_at, scheduled_end_at, started_at, ended_at, total_viewers, likes_count}]` |
| GET | `/public/v1/streams/{id}` | + `description: T, playback: {url, type, duration_seconds, offset_seconds...}, stream_key, comments: []` |
| POST | `/public/v1/streams/{id}/comments`, `/like`, `/signal` (WebRTC) | throttled; don't post on prod |
Shop-the-stream products: **not available** (Gap G7).

### 10.5 Gift cards
| Method | Path | Auth | Notes |
|---|---|---|---|
| GET | `/{site}/gift-card-store/available?currency_code=AED` | — | `currency_code` required. `[{id, title_en, title_ar, description, amount, currency_code, image_url, min_quantity, max_quantity, available_count}]` |
| GET | `/{site}/gift-card-store/{batchId}` | — | detail |
| POST | `/{site}/gift-card-store/purchase` | JWT | buy — **not on production** |
| GET | `/{site}/gift-card-store/my-purchases`, `POST .../resend/{purchase}` | JWT | |
| GET | `/{site}/page-content/gift-cards` | — | `{banners: {gift_cards_hero, gift_cards_redeem}, faqs: []}` |
| — | view / redeem | JWT | §8 Gift cards |

### 10.6 Deals tab
No dedicated endpoint (Gap G5). Use, in order: the home page's `mega_deals` block(s) (`GET /{site}/home`), plus `GET /{site}/products?category=deals` (the "Deals" category exists on uae but has 0 products today), optionally `sort=best_selling`, and show `compare_at_price` discounts.

---

## 11. Gaps

Severity: **Blocks** = the app cannot ship that screen/behaviour correctly without a backend change. **Nice** = workable workaround in the app or content/config only. **Security** = not an app blocker but should be fixed.

| # | Gap | Severity | Status / proposed fix |
|---|---|---|---|
| G1 | Production returns Laravel debug output (`exception`, `file: /var/www/marketplace_platforms/...`, full `trace`) on 404/500 JSON — `APP_DEBUG=true` on `api.nawyweb.com`. Leaks paths and code. | Security (high) | Not code — set `APP_DEBUG=false` in the prod `.env` and `php artisan config:cache`. **PM/ops decision; I did not touch prod.** |
| G2 | `GET /{site}/categories/tree` → 404 "No query results for model [App\Models\Category]". Cause: no `tree` route exists; the path matches the legacy `categories/{slug}` redirect closure, which does `Category::where('slug','tree')->firstOrFail()`. (Shown as a 500-looking trace because of G1.) | Nice | Not a bug to fix: the app should use `GET /{site}/categories/browse` (product tree with images, product counts, brands) for the Categories tab and `GET /{site}/nav` for vertical menus. No change made. |
| G3 | API ignored the language: server strings (messages, validation errors, country `name`, `type_label`...) always Arabic; `Accept-Language` not read by any API middleware. | **Blocks** (bilingual app) | **Fixed in P1**: new `SetApiLocale` middleware on the `api/customer` and `api/public` groups; client sends `X-Locale: ar\|en`. No header → unchanged behaviour (web unaffected). |
| G4 | `GET /{site}/orders/{n}/invoice` does not exist (the web calls it and silently gets 404). | Nice (for app) | App uses `GET /{site}/api-orders/{n}/invoice`. Web bug noted for the web team (out of scope). |
| G5 | No Deals endpoint / deals page; `/pages/{type}` is broken (see G10); "deals" category is empty. | Nice | App builds Deals tab from `mega_deals` + `products?category=deals`. Content: merchandiser fills the Deals category. Later: a `page_type=deals` page via fixed `/pages/{type}`. PM decision. |
| G6 | Sign-up requires email (`email` required, phone optional); no phone-only sign-up, no passwordless OTP login. | Nice / PM decision | Ship email+password sign-up, login with email **or** phone, phone verification OTP after sign-up. Phone-only/OTP login would need a new endpoint + SMS provider → PM decides. |
| G7 | Live streams have no product association (shop-the-stream). | Nice | New feature (table + admin UI + API) — out of P1. PM decides; hide the "shop" sheet for now. |
| G8 | No BNPL (Tabby/Tamara) gateways configured on uae; PDP `payment_options` and cart `installments` are empty. | Nice (config) | Admin config of gateways; app renders the sections only when non-empty. |
| G9 | Branding data still says "Noon": `/public/v1/settings` (`site_name: "Noon"`, tagline, footer, announcement "200 EGP"), help-center article texts ("selling on noon"), a home promo-tiles AR title ("نوّنها أكثر..."). Violates the no-noon rule if displayed. | Nice (content) — **must not ship** | App must not render `settings.site_name/tagline/footer_*`; hard-code Nawy branding. Content fix in admin (PM to assign). |
| G10 | `GET /{site}/pages/{type}` always 404: `PageController::show(string $type, Request $request, $country)` gets the route params positionally, so `$type` receives the site code (`uae`). | Nice | One-line fix: reorder the signature to `show(Request $request, $country, string $type)`. Not done (no app screen depends on it yet); do it together with G5 if PM wants a deals page. |
| G11 | `/{site}/l/{listing_ref}` 404s for vendor refs like `C2C3EADD80--874c117b` (parser expects `variantId--listingPrefix`). | Nice | App uses `url_param` / `listing_id`. |
| G12 | Home blocks with `device_target: "app"` are never served (device detection only yields `mobile`/`desktop`). Native Dart UA counts as desktop. | Nice | App sends a UA containing `Mobile`. Later: a header such as `X-Client: app` mapped to `['all','mobile','app']` in `PageBuilderService::detectDevice()` + cache key. |
| G13 | PDP listing had no was-price/discount and no stock state (cards have `compare_at_price`, PDP didn't; no `in_stock`). | **Blocks** (PDP price/discount + stock per §2 #5) | **Fixed in P1**: `listing.compare_at_price`, `discount_pct`, `in_stock`, `available_quantity` added (additive). |
| G14 | `POST /v1/otp/send` and `/v1/otp/verify` (password reset by OTP) have **no throttle**; verify has no attempt limit → 6-digit OTP can be brute-forced within its 15-min life (account takeover). | Security (high) | Add `->middleware('throttle:5,1')` to `send` and `throttle:10,1` to `verify` in `routes/api_customer.php` (same as the `security/verify-*` routes), plus a per-token attempt counter. Not changed (not an app blocker) — **recommend doing it before the app launches**, PM decision. |
| G15 | CORS: production allows `http://localhost` only on ports 3000/5173 (and no port). Flutter web dev server picks a random port → blocked. | Nice | Run Flutter web with `--web-port 5173` (or 3000). Optionally add `allowed_origins_patterns` for localhost in `config/cors.php`. |
| G16 | Adding an admin listing (`listing_type: admin`) to the wishlist only works in `nawy_now` mode (`X-Listing-Type`); in main mode the item is looked up as a vendor listing. | Nice | App hides the heart for `listing_type=admin` cards, or backend change in `WishlistController::addItem` (accept `item_type=admin`). PM decision. |
| G17 | Mixed field styles: `T` objects vs `*_en/*_ar` pairs; travel `price` is a decimal string; `payment-gateways[].image` is a relative path; `ad_images_*` uses `url` while sliders use `image_url`. | Nice | Handled in the app's JSON parsing (documented above). |
| G18 | `GET /{site}/directory/marketers` 404 — `directory/{type}` only accepts real marketer types. | Nice | Use `/public/v1/{site}/marketers` for the directory. |

Everything else in §2 maps to an existing endpoint.
