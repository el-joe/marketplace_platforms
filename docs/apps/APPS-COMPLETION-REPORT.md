# Nawy mobile apps — completion report (2 Dec 2026)

Scope: `customer_app`, `partner_app`, `delivery_app`, `carrier_app`, `travel_app` and the backend APIs they call
(`backend/routes/api_*.php`). Nothing was committed. Verification used `flutter analyze`, `flutter build apk --debug`
and curl against `http://admin.noon.loc` with the local QA/E2E accounts in `backend/tests/admin/.auth/e2e-credentials.env`.

## 1. What was incomplete and is now fixed

### Backend

| Area | Problem | Fix |
|---|---|---|
| Legacy `/api/vendor/v1` token API | The `vendor` guard is session-based (it drives the web partner panel), so token login failed with `SessionGuard::setTTL does not exist`. | New `app/Http/Middleware/UseVendorJwtGuard.php`, applied only to the `/api/vendor` route group in `bootstrap/app.php`. It rebinds the `vendor` guard to the same JWT driver/provider as `vendor_api` for that request. The web panel never passes through it, so its session login is unchanged. |
| `Vendor/AuthController` | Refresh token was built with `JWTAuth::customClaims()->setTTL()` (the `JWT` object has no `setTTL`), and `refresh()` had no TTL. | TTL set on the factory before/after the refresh token, and `setTTL(60)` before `refresh()`. |
| Token TTL (`config/jwt.php` `ttl => null` → 0 minutes) | `refresh()` issued already-expired tokens in **delivery**, **carrier** and **travel**. The **marketer** API had no TTL on login *or* refresh. **Travel** login threw (the same `JWT::setTTL` bug as vendor). | Explicit 60-minute TTL in `Delivery/Api`, `Carrier/Api`, `Api/TravelAgencyPortal` and `Api/Marketer` `AuthController`s. Customer and Partner controllers were already correct. |
| Partner API `GET /notifications/unread-count`, `POST /notifications/mark-all-read` | 500: the app's custom `Notification` model has no `unread()` scope, which Laravel's `unreadNotifications()` needs. | `Partner/Api/NotificationController` queries `notifications()->whereNull('read_at')`. |
| Partner API `/classifieds`, `/classifieds/{id}`, `/classifieds/{id}/inquiries` | 500: queried a `vendor_id` column that does not exist, a `category()` relation that does not exist, and a `title` attribute (the table has `title_en`/`title_ar`). It had never worked. | Scoped like the web partner panel (`forVendors()->where('seller_id', …)`). Uses `classifiedCategory`, `withCount('inquiries')` and localized title/description/category name. Image URLs follow the web panel's rule. The response keys the app parses are unchanged. |
| Partner API locale | Server messages were always English. | `SetApiLocale` added to the `/api/partner` group (opt-in `X-Locale: ar|en` header, the same as the customer API). |

Pint was run only on the PHP files changed above.

### partner_app

* **AR/EN localization.**
  * Added `flutter_localizations` and `l10n.yaml`. The ARB files are at `lib/core/i18n/arb/app_{en,ar}.arb` (372 keys, identical key sets). Generated code is in `lib/core/i18n/gen/`, following the `customer_app` layout.
  * `lib/core/i18n/locale_controller.dart` holds the locale state. The language is persisted in `shared_preferences`; the first-run default is the device language, else English.
  * `lib/core/i18n/status_labels.dart` gives localized labels for API status values.
  * Every user-facing string in every screen now goes through `context.l10n`.
* **Language switch.** Profile has a new *Language* row with an English/العربية picker. Switching rebuilds `MaterialApp`, so Arabic gives a full RTL layout from the Material localizations.
* **RTL fixes.**
  * Two `EdgeInsets.only(right:)` became `EdgeInsetsDirectional`.
  * "from → to" arrows flip in Arabic.
  * Bilingual API fields use `*_ar`/`*_en` according to the language.
  * Dates use the app locale.
* **API language.** Every request sends `X-Locale` and `Accept-Language`, and fallback error messages are localized.
* **Campaign proposals.** All 91 AR/EN pairs moved from `CpStrings` into the shared ARB (`cp*` keys). `CpStrings` keeps its accessors (now backed by `AppLocalizations`), so the screens are unchanged. `CpDirectionality` is a pass-through, because direction now comes from the app.
* **Login errors.** Wrong credentials now show the server message instead of a generic error. Login goes through `ApiClient.requestEnvelope`.
* **API base URL.** It can now be overridden per build with `--dart-define=PARTNER_API_BASE_URL=…`. The default is unchanged.
* **`pubspec.lock`.** The committed lock held SDK packages only; it now lists all 103 packages.
  * The lock resolves exactly the versions recorded in the existing `.dart_tool/package_config.json`.
  * The only intended changes are `intl` 0.19.0 → 0.20.3, since `flutter_localizations` on Flutter 3.47.9 requires `^0.20.3` (pubspec constraint `^0.20.2`), and the new `flutter_localizations` entry.
  * `flutter build apk --debug` succeeds from it.

### travel_app

* **Login always failed.** The app read `data.token`; the API returns `data.access_token`. Fixed.
* **Crash after login.** `Agency.id` was cast `as int`, but agency ids are UUIDs. It is now a `String`, and the `Endpoints` id helpers take `String`.
* **Dashboard.**
  * Tiles read keys that don't exist (`pending_bookings`, `confirmed_bookings`, `new_inquiries`). They now read `booking_counts.pending_documents`, `booking_counts.confirmed` and `open_inquiries_count`.
  * `package_counts`/`booking_counts` arrive as `[]` when empty, which crashed the cast. They are now parsed tolerantly.
* **Session handling.** A 401 used to clear the token silently. The client now refreshes through `POST /auth/refresh` and retries. If that fails, it resets the auth state, which sends the router back to `/login`.
* **Endpoint method.** `notificationRead` is documented as POST, and `notificationsMarkAllRead` was added. Neither is used yet.
* **`pubspec.lock`.** It was SDK-only and is now complete.

### delivery_app

* **Placeholder API host.** The base URL was `https://api.example.com/...`, so the app could reach nothing. It now uses the same default host as the other apps and can be overridden with `--dart-define=DELIVERY_API_BASE_URL=…`.
* **Crash after login and on every detail screen.**
  * All models cast `id`/`*_id` as `int`, but delivery ids are UUIDs. Model ids are now `String`.
  * The assignment detail route no longer calls `int.parse`, and the provider family and repository take `String`.
* **COD crash.** `cod_amount`/`cod_amount_due` arrive as decimal strings (`"123.0000"`). New `lib/core/utils/json_num.dart` (`asNum`/`asInt`/`asDouble`) accepts a number or a numeric string. It is used for all numeric model fields.
* **Compile errors that blocked `flutter build`.**
  * `ProfileNotifier.update` clashed with Riverpod's `update`. It was renamed `updateVehicle`; nothing called it.
  * Fixed a nullable `zone.name` access.
  * The template `widget_test.dart` referenced a non-existent `MyApp`.
  * Removed an unused import.
* **`pubspec.lock`.** It was SDK-only and is now complete.

### Round 2 (same day): finishing the remaining work items

**Localization in delivery_app, carrier_app and travel_app.** All three now have AR/EN localization with full RTL, following the partner_app approach:
* ARB files plus generated l10n (keys: delivery 219, carrier 250, travel 195).
* A persisted language choice, `status_labels.dart`, and `X-Locale`/`Accept-Language` headers.
* Where to change the language:
  * delivery_app and travel_app: a picker in Profile (travel_app also has a switch on the login screen).
  * carrier_app has no profile screen, so there is a language button in the Dashboard and Login app bars.
* `SetApiLocale` was added to the `api/delivery`, `api/carrier` and `api/travel-agency` route groups (`backend/bootstrap/app.php`).

**Money formatting.** All five apps now share customer_app's convention:
* Western digits, `AED 2,799` in English and `2,799 د.إ` in Arabic.
* Whole amounts drop the fraction; otherwise 2 decimals, or 3 for KWD/OMR/BHD/JOD.
* Values are never scaled, and the currency comes from the API. Dates are localized with Western digits.
* Fixes along the way:
  * delivery settlement history no longer hard-codes AED;
  * delivery wallet transactions are signed and formatted;
  * the carrier claims list now uses the currency the API already sends.

**travel_app screens.** The 14 placeholder routes are now real screens, each on an existing endpoint:
* Packages and package detail.
* Bookings and booking detail.
* Finance, with wallet, revenue, payouts and sales-report tabs.
* Profile and bank accounts.
* Notifications (list, mark read, mark all read, unread badge).
* Inquiries, including the one write action "mark contacted".
* Campaigns and campaign detail.
* Reports, with revenue, bookings and packages tabs.
* Performance.

Other travel_app work:
* A shared date-range picker for finance, reports and performance.
* Dashboard links now point to these screens. Three dashboard parsing bugs were fixed: revenue key, nested package/customer, media thumbnails.
* Forgot-password and reset-password screens (the token is typed in by hand; there is no email deep link).
* The FCM token is sent at login, re-registered on restore and token change, and unregistered at logout. All of this does nothing while Firebase is unconfigured.

**API hosts.** carrier_app and travel_app can now be overridden at build time with `--dart-define=CARRIER_API_BASE_URL` / `TRAVEL_API_BASE_URL`. Defaults are unchanged.

**customer_app**
* **Nawy points at checkout.**
  * The payment step has a "Use Nawy points" switch and an amount field.
  * Its rules are read from `/loyalty/summary` (fallback: `prepare.loyalty`).
  * Review shows a points line and sends `loyalty_points_to_use` at place-order. The server's `LoyaltyService` still validates it; for example, the 500-point minimum returns a 422.
  * The saving is shown as an estimate, because `prepare` ignores the field (see §2).
* **Seller page `/vendors/:id`.**
  * Store header, rating breakdown and latest reviews from `GET /api/public/v1/sellers/{id}`.
  * The seller's products, with infinite scroll, from `GET /vendors/{id}`.
* **Wallet withdraw.** A bottom sheet (amount, bank, IBAN) posts to `POST /wallet/withdrawal`, with per-field API errors.
* **Unknown routes and browse types.** They now show a localized "Not found" page with "Go to home". Raw route params are no longer shown, and the "Loading" semantics label is localized.
* **Classifieds search bar.** It now searches with `/search?source_type=classified`.
* 33 new ARB keys (EN + AR).

**partner_app.** Its money and date formatting now use the same convention as the other apps.

### Analyze + build results (final, all five apps)

| App | `flutter analyze` | `flutter build apk --debug` |
|---|---|---|
| customer_app | No issues | ✓ |
| travel_app | No issues | ✓ |
| delivery_app | 0 errors / 0 warnings (lint infos in untouched code) | ✓ |
| carrier_app | 0 errors / 0 warnings (lint infos in untouched code) | ✓ |
| partner_app | 0 errors; 1 warning in `test/widget_test.dart` (another session's test file, left as is) | ✓ |

### Verified with curl (local accounts)

Login, the main screens' endpoints, the token refresh, and a call made with the refreshed token. All were re-run after round 2:

| API | Result |
|---|---|
| customer (`/api/customer/v1/uae`) | login, me, home, cart, orders, wallet, loyalty summary/transactions, notifications: 200; refresh (`refresh_token` in body) → new token works. Round 2 also exercised prepare/place-order with points (422 below the minimum; no order created), seller endpoints, withdrawal validation (422) and classified search, in EN and AR. |
| partner (`/api/partner/v1`) | login + 16 main endpoints incl. campaign proposals, classifieds, notifications unread-count: all 200; refresh → new token works |
| vendor legacy (`/api/vendor/v1`) | login, `auth/me`, `onboarding/status`: 200; refresh works. Onboarded-only routes answer 403 "complete your onboarding" for the E2E vendor, which hasn't finished onboarding (correct behaviour). |
| delivery (`/api/delivery/v1`) | login, me, dashboard (also with `X-Locale: ar`), assignments, earnings, wallet, COD current, notifications, profile: 200; refresh works |
| carrier (`/api/carrier/v1`) | login, me, dashboard (also with `X-Locale: ar`), assignments, unassigned, agents, zones, performance, notifications: 200; refresh works |
| travel (`/api/travel-agency/v1`) | login, me, dashboard, packages, bookings, inquiries, wallet, unread-count, profile: 200; refresh works. Round 2 also checked every endpoint the new screens call. |
| marketer (`/api/marketer`) | login, me, dashboard, unread-count: 200; refresh works |

The partner, delivery, carrier and travel APIs return Arabic validation messages with `X-Locale: ar`.

### Round 3 (same day): backend gaps closed

All backend changes are additive. The two new migrations ran. No business rules changed, and English API output without `X-Locale` is byte-identical.

**Checkout points preview (customer).**
* `CheckoutPrepareRequest` accepts `loyalty_points_to_use` with the same rules and messages as place-order.
* `CheckoutController::prepare` applies the same `LoyaltyService::calculateRedemptionDiscount` call. It returns `loyalty_discount`, `loyalty_points_to_use` and the repriced `order_summary`.
* place-order is unchanged.
* The app calls prepare with the points (debounced) and shows the server's exact discount and totals. The estimate is removed.
* curl: 600 points → 200 with `loyalty_discount` 30 (total 1604.4 → 1572.9). Below the minimum, fractional or over-balance amounts → 422, with localized messages.

**Avatar upload.**
* Migration `2026_12_02_310000_add_avatar_path_to_customers_table`.
* `POST /api/customer/v1/{country}/profile/avatar` stores the image through `ImageOptimizer::storeUpload` (served as AVIF) and replaces the old file.
* `CustomerResource` now returns `avatar_url`.
* The app picks a photo with `image_picker`, which was already a dependency, and shows it in the account header.

**Push-notification preference.**
* Migration `2026_12_02_310100_add_push_notifications_enabled_to_customers_table`, default on.
* `push_notifications` is in the preferences GET/PUT and in `CustomerResource`.
* `CustomerFCMService::sendToCustomer`, the only customer push sender, skips customers who turned it off.
* The app's settings screen has a real toggle.

**Gift cards by card gateway.**
* `GiftCardPurchaseService` keeps the gateway redirect URL. The purchase response adds `payment_redirect_url`, `requires_redirect` and `payment_status`.
* The app opens it in the existing checkout `PaymentScreen` (new gift-card mode) and handles the return.
* It was verified with a mocked gateway. The real local PayTabs call fails with "Authentication failed" because local gateway credentials are invalid.

**Classifieds map.**
* `/api/public/v1/settings` adds only `google_maps_api_key`; it is null until set.
* The app shows listings on a Maps JavaScript map inside the existing WebView, and markers open the listing. `google_maps_flutter` was not used because on Android it only reads the key from the manifest at build time.
* With no key, or on web, the app keeps the list fallback.

**Server-side Arabic.**
* `lang/{en,ar}/passwords.php` and `lang/{en,ar}/api.php`.
* `ApiResponse`'s default "Success" message and the JSON messages of 16 auth middlewares are now translated. Laravel's JSON 401 is localized too.
* `app/Support/ApiLocale.php` reads `X-Locale` directly, because auth middlewares run before `SetApiLocale`.
* Travel profile, reports, performance and finance return names and titles in the request language. Existing keys are kept, and `*_en`/`*_ar` fields were added.
* Customer and partner notifications that store both languages follow `X-Locale`. Travel, delivery and carrier notifications are stored in English only and were left as they are.

**delivery_app decimals.**
* Every money field is parsed as a decimal and shown through the shared formatter.
* The COD-collected and withdraw inputs accept up to 2 decimals. The backend already validates `numeric|decimal:0,2` on both.

Results after round 3:
* customer_app: `flutter analyze` reports "No issues found!" and the debug build succeeds.
* delivery_app: 0 errors or warnings, and the debug build succeeds.
* The other three apps had no app changes in round 3; they were built in round 2.
* The curl smoke test (login, main endpoints, refresh, call with the refreshed token, on all seven APIs) is all green.
* Unauthenticated calls return "Unauthenticated." in English and Arabic with `X-Locale: ar`.

### Round 4 (same day, owner request): one partner API + customer_app parity with the website

**Vendor + partner APIs merged** (owner chose `/api/partner/v1` only):
* `routes/api_vendor.php` is deleted and the `/api/vendor` mount is removed; `/api/vendor/*` now returns 404. The file stays recoverable from git.
* All 147 vendor endpoints now resolve under `/api/partner/v1`:
  * 99 moved into `routes/api_partner.php` with their own controllers and gates (`UseVendorJwtGuard` → `vendor.auth` → `vendor.active` → `vendor.onboarded`).
  * 48 collided with an existing partner route, and the partner route was kept. Auth, dashboard, notifications, orders (incl. ship/cancel), returns, listings, coupons, warehouses, inventory, finance, performance, profile, team and classifieds now use the partner versions.
* The block of moved routes is registered before the partner `{id}` routes, so nothing is shadowed.
* `route:cache` succeeds.
* partner_app's endpoints return the same status codes and top-level JSON as before.
* Partner `ship`/`cancel` follow the same rules as the web partner panel: a shipping method and carrier must be assigned, and stock is committed. The legacy vendor `FulfillmentService` ship path is no longer exposed.
* Moved routes keep their `vendor.*` route names, because app code references them.
* The Postman collection, one Blade view, five test files and three docs were updated to the new URL.
* **Tests that need updating** (not run, per the no-PHPUnit rule):
  * `InventoryServiceTest:268`: `vendor.orders.ship` → `partner.api.orders.ship`, with `vendor_api` auth and a carrier and shipping method on the fixture.
  * `PanelSmokeV2Test:270`: `vendor.orders.cancel` → `partner.api.orders.cancel`.
  * `PromoBadgePartnerMarketerTest`: the GET of promo-badges is now a partner route, using the `vendor_api` guard.
* **Web fix found along the way:** the partner panel's return conversation posted from the browser session to the token-only API, so seller replies always failed with 401. It now posts to a new web route, `partner.returns.messages.store` (`routes/partner.php`), with the same handler and `vendor.can:returns.process`.
* **Pre-existing and not changed:** the admin topbar's "Switch to vendor" link resolves to `#`.

**customer_app parity with the storefront.** An inventory compared every storefront page and feature with the app. Most were already present; these 23 gaps were found and built:
* **Product page, cart and checkout:**
  * **Custom measurements, which blocked buying.** `ListingIdentifierService` never loaded a listing's custom attributes. That was fixed in the backend (eager-load only), and the app now has a measurements card with "use my last measurements" and validation.
  * **Marketer contract review and accept, which blocked buying.** A contract sheet for text or PDF contracts; acceptance ids are sent with place-order.
  * Quantity-offer chips.
  * Payment-offer carousel.
  * Cross-sell ad bar and top/inline placement banners.
  * Nawy Options cart upsell. It was not rendering, because the app read the wrong key; adds are now reported.
  * Cart top banner.
  * Bank-transfer details card with receipt upload on the success screen.
* **Discovery:**
  * Campaign landing `/campaigns/:id`.
  * Category sections (All / Nawy Options / General / Global) with sort, and a `/nawy-options` page.
  * Featured marketers on home.
  * Home placement banners, with paid-ad tracking as on the web.
  * Site-wide popup ad, once per app session as on the web.
* **AI** (all gated by `ai/features`). This supersedes `customer_app/docs/PLAN.md` §7, and a dated note was added there.
  * Virtual try-on on the product page.
  * Search by photo.
  * Nawy AI shopping assistant chat.
  * The iOS camera and photo-library usage strings were added.
* **Account, verticals and links:**
  * Special requests: list, create, detail and close.
  * Travel availability calendar in booking.
  * Deep links: `/r /s /n /c` short links, `/marketer/{slug}`, `/seller/{id}`, campaigns, Nawy Options and more now open the right app screen. A new backend endpoint, `GET /api/public/v1/links/resolve`, records the visit through the existing tracking controllers and returns the target.
  * Android `autoVerify` intent filters and iOS associated domains for `nawyweb.com`.
  * Classified "similar ads" already existed.

**Verification**
* customer_app: `flutter analyze` and `flutter build apk --debug`; results in the table below.
* curl in EN and AR on every endpoint the new screens use.
* The smoke test across all APIs is green.

Things that could not be tested locally, because there is no local data:
* the try-on result (no category supports try-on);
* a live campaign's products;
* marketer contracts;
* bookable units;
* ads, banners and the popup;
* a successful bank-transfer upload.

## 2. What remains (owner decisions, keys, or new features)

1. **`/api/vendor/v1` duplicates `/api/partner/v1`.** No app or frontend calls it. It now works and stays routed. Decide whether to keep it or retire it.
2. **Refresh-token type is not enforced.** In delivery, carrier, travel and vendor, the 30-day refresh token also works as an access token.
3. **Keys and credentials to configure:**
   * `flutterfire configure` for partner, delivery, carrier and travel. Push does nothing until then.
   * `google_maps_api_key` in Admin → Settings → Integrations → Maps & media. It must be a browser key with the Maps JavaScript API enabled, and if it is referrer-restricted it must allow the API host.
   * Valid PayTabs credentials, to test gift-card card payment end to end.
   * The release API hosts. Every app can now be overridden with `--dart-define`.
4. **Classified chat with the listing owner — not built.**
   * The only chat module is marketer↔customer, and `marketer_conversations.marketer_id` is NOT NULL.
   * Listing owners are vendors or customers, and vendors have no chat screen anywhere.
   * It needs a new conversation module with seller-side screens and moderation, which is a product decision.
   * Until then, buyers use the existing "Send inquiry" flow.
5. **Saved cards (customer_app).** Still a stub; it needs gateway tokenization keys.
6. **Marketer "Book ad" (customer_app).** Still a stub; it is a seller-side feature.
7. **Web reset-password pages now in Arabic.** The application's default locale is `ar`. With the new `lang/ar/passwords.php`, the web reset-password pages (admin, partner, marketer, customer) now show Arabic where they used to fall back to English.
8. **English-only notifications.** Travel, delivery and carrier notifications are stored in English only. Making them bilingual means changing those notification classes.

9. **Ad impressions on listing pages (billing).** To show the cross-sell ad bar on `/l/{listing}` product pages, `ListingDetailController` now calls `SponsoredProductService::forProductPage`, the same call the product-slug page already makes. Each listing-page view now records an ad impression, and CPM campaigns are charged for it, on web and app. **Owner confirmed on 2 Dec 2026: keep.**
10. **App links setup.**
    * Serve `https://nawyweb.com/.well-known/assetlinks.json` and `/.well-known/apple-app-site-association`. The first needs the final Android package (currently `com.example.customer_app`) and the release-signing SHA-256. The second needs `<TEAM_ID>.<bundle id>`.
    * Set the final package and bundle ids.
    * Customer referral links are built from `app.url`, not the storefront host, so they won't open the app unless the hosts match.
11. **Not built this round:**
    * WebRTC live streams: the app plays recorded/HLS and shows a fallback for live.
    * Realtime chat over Reverb: the app polls every 8 s.
    * Push notifications, which wait on Firebase config.
12. **Partner, travel and carrier web↔app parity** was not selected this round. Their web panels have more features than the apps.

Not testable locally:
* travel campaign detail, because no travel-agency campaigns exist;
* delivery money parsing against real amounts, because the test rider has no assignments or earnings yet (checked against the backend types instead).

## 3. Side effects to be aware of

* `flutter pub get` / `analyze` / `build` (Flutter 3.47.9) applied Flutter's own migrations in the apps it ran on:
  * an `analyzer: exclude:` block in `analysis_options.yaml`;
  * regenerated desktop plugin registrants;
  * two flags in `android/gradle.properties` of partner, delivery, carrier and travel apps (`android.builtInKotlin=false`, `android.newDsl=false`). `customer_app` already commits the same flags, and Flutter re-adds them on every build.
* No other app's lock file or platform files were rewritten unintentionally. The checks were made against a `git status` snapshot.
* Local test data from verification:
  * travel_app's FCM check left one deactivated device-token row for the local QA travel agency.
  * customer_app's checkout checks added and then removed cart items; the cart is empty again.
  * Round 3 left a test avatar on the local test customer's account.
  * A test send through the customer push sender was made with faked HTTP, so nothing was really delivered.
