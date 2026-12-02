# Nawy Customer App — Delivery Plan

Owner: PM/BA (Claude). Written 2026-11-26. Each phase is run by one teammate (sub-agent), one at a time, in the order below. A phase starts only after the previous one's exit criteria are met.

## 1. Product brief

- **What:** the Nawy customer mobile app (Flutter, `customer_app/`), feature parity with the storefront `nawyweb.com` (`frontend/`).
- **Look and feel:** the **noon mobile app's** screen structure, components and flows, with **Nawy's brand**: logo, teal `#06807f` (main), yellow `#f8b200` (accent), text `#0e0e0e`. No noon logos, names, copy or image assets anywhere in the app.
- **Reference screens:** 47 captures of the real noon app (UAE store) in `/var/www/marketplace/.playwright-mcp/noonapp/*.jpg`. Reference only; never ship or commit them.
- **Data:** our backend only: `https://api.nawyweb.com/api/customer/v1/{site_code}/...` (site codes: `uae`, `egy`, `ksa`, `kwt`, `omn`). JWT auth guard `customer`.
- **Test market:** **UAE** (`uae`, AED). It has a full page-builder home. `egy` home is empty.
- **Languages:** Arabic (RTL) and English, switchable at runtime, matching the web.

## 2. Screen inventory (what "done" means)

| # | Area | Screens | noon reference |
|---|---|---|---|
| 1 | Shell | Splash, country/language picker (first run), 5-tab bar: Home · Categories · Deals (center) · Account · Cart | `home_00`, `p00_launch` |
| 2 | Home | Page-builder renderer for `hero_slider`, `image_slider`, `product_row`, `promo_tiles`, `category_pills`, `full_banner`, `mega_deals`, `ad_images_2col`; sticky collapsing yellow/teal header; vertical service tiles = our sections **Shop / Classifieds (OpenSouq) / Travel / Marketers / Live** | `home_*`, `home_sheet*` |
| 3 | Categories | Tile grid; tap expands subcategory list inline; "View all" → listing | `cat_*`, `sheet_catx` |
| 4 | Search | Search screen (trending, recent, suggestions), results/listing with Filter · Sort · chips, 2-col grid, sponsored rows, filter & sort bottom sheets | `srch_*`, `plp_category` |
| 5 | Product | PDP: gallery, brand, rating, price/discount, installments (Tabby/Tamara), stock, coupons, delivery info, variants (size/color), warranty, seller card, bought-together, reviews, sticky qty + Add to cart, added-to-cart sheet, more-offers sheet, size guide | `acct_*`/`cart_*` sheets (PDP captures) |
| 6 | Cart & checkout | Cart grouped by fulfilment, qty/delete, coupon, empty state, recommendations, sticky total; checkout: address, shipping method, payment (card/wallet/COD/BNPL/gift card), summary, place order, success | `cart_real`, `cart_after` |
| 7 | Auth | Login / Sign-up tabs (email or phone), OTP verify, forgot/reset password | `login_0` |
| 8 | Account hub | Header + quick tiles (Orders, Returns, Wishlist, Credits), list: Profile, Addresses, Payments, Wallet/Credits, Gift cards, Warranties & claims, Disputes, Tickets, Chats, Contracts, Bookings, QR code, Notifications, Security (password, devices), Language, Country, Help, Logout | `acct_*` (guest) + web `(profile)` pages |
| 9 | Orders | List, detail, tracking timeline, invoice, cancel, return request, review | web `orders/*` |
| 10 | Verticals | Classifieds (sections, list, map pins, detail, inquiry, contract sign), Travel (list, detail, book/inquire, my bookings), Marketers (directory, profile, deals), Live streams (list, player, shop-the-stream), Gift cards (store, view, redeem), Deals tab | web `classified`, `travel`, `marketers`, `live-streams`, `gift-cards` |

## 3. Team and phase order

| Phase | Teammate | Output | Exit criteria |
|---|---|---|---|
| P1 | **Senior Backend Developer** | `docs/API_CONTRACT.md`: every endpoint each screen needs, with method, path, auth, request, response shape (taken from the controllers, resources and live `uae` responses); gap list | Every screen in §2 is mapped to an endpoint or listed as a gap. Gaps that block the app are implemented, with new migrations only. |
| P2 | **Senior UI/UX Designer** | Figma file: tokens (color, type, spacing, radius, elevation), components (header, search bar, tab bar, product card, deal rail, chips, sheets, buttons, list rows), all §2 screens in EN, plus key screens in AR/RTL | Figma link recorded in `docs/DESIGN.md` with token table and component list |
| P3 | **Senior Graphic Designer** | App icon (adaptive), splash, empty-state and onboarding illustrations, badge art (express-style delivery tags in Nawy colors), all as SVG/PNG in `assets/` | `assets/` populated; `flutter_launcher_icons` and splash configured |
| P4 | **Senior Flutter Developer — Foundation** | Project structure (`core/` + `features/` like `partner_app`), Riverpod, Dio, go_router, secure token storage, i18n (ar/en, RTL), theme from tokens, shell and tab bar, country/language, auth | App runs on web and Android; login works against `uae` |
| P5 | **Flutter — Shopping** | Home renderer, categories, search, listing, PDP, wishlist | Matches Figma; real `uae` data |
| P6 | **Flutter — Cart & Orders** | Cart, checkout, payment hand-off, orders, tracking, returns, reviews | Can place a COD test order on a test account |
| P7 | **Flutter — Account** | Every account-hub screen in §2 #8 | All screens load real data |
| P8 | **Flutter — Verticals** | Classifieds, travel, marketers, live streams, gift cards, deals | All screens load real data |
| P9 | **Senior QA & QC** | Playwright suite against the Flutter **web** build (semantics on), run in parallel (`fullyParallel`, several workers); `integration_test` on the Android **emulator** (`emulator-5554`, AVD `Medium_Phone_API_36.1`); bug report | All suites green, or remaining bugs listed with repro steps |
| P10 | **Flutter — Fix pass** then **QA re-test** | Fix every P9 bug, re-run the suites | Green |

## 4. Rules for every teammate

- Work only inside `customer_app/` (plus `backend/` for P1). Don't touch the other apps or the web.
- **Backend:** never delete, roll back or edit existing migrations; only add new ones. Never run `schema:dump --prune`.
- Don't commit. The PM reviews and the user decides when to commit.
- Never place real orders, payments or bookings against production. Use a test customer account; COD only.
- Never use noon's name, logo, copy or images in the app or in Figma output.
- **Device testing uses the Android emulator only** (`emulator-5554`; start it, if it isn't running, with exactly `nohup ~/Android/Sdk/emulator/emulator -avd Medium_Phone_API_36.1 -no-snapshot-load -no-snapshot-save -no-window -no-audio -gpu swiftshader_indirect &` (the host-GPU mode hangs at boot on this machine). Don't change the AVD config. If RAM is short, free ComfyUI's models with `curl -X POST http://127.0.0.1:8188/free -d '{"unload_models":true}'`). Never install to, or drive, the user's physical phone (serial `4a8b8651`): it was only used to capture noon reference screens. Always pass `-d emulator-5554` / `-s emulator-5554` explicitly.
- Leave a short `docs/handoff/P<n>.md`: what was done, what was skipped, open issues.

## 5. PM decisions after P1 (2026-11-26)

Gap numbers refer to `API_CONTRACT.md` §11.

- **G6 sign-up:** v1 uses email + password sign-up and login (same as the web); phone is collected and verified by OTP after sign-up. Phone-only/OTP login is a v2 item.
- **G5 Deals tab:** built from the home `mega_deals` block, flash sales, and product listings sorted by discount. No new endpoint in v1.
- **G7 live streams:** v1 shows the stream list and player only. "Shop the stream" is v2.
- **G8 payments:** the app shows only the gateways `payment-options` returns for the country; BNPL rows are hidden when absent. Card payments go through the WebView hand-off.
- **G9 "Noon" content:** the app never displays the server's site name, tagline or footer text; brand strings are hard-coded as Nawy in the app. Admin content cleanup is assigned to the user's team.
- **G10, G11, G16, G18:** use the workarounds in the contract; no backend change now.
- **G12:** the app sends a User-Agent containing `NawyApp/<version> (Mobile; Android|iOS)`.
- **G14:** throttle added to `/v1/otp/send` (5/min) and `/v1/otp/verify` (10/min) in `backend/routes/api_customer.php`. Not deployed.
- **Backend changes from P1 are not deployed.** The app must treat `X-Locale` support and the new PDP fields (`compare_at_price`, `discount_pct`, `in_stock`, `available_quantity`) as optional until they are.

## 6. Image generation (user instruction, 2026-11-26)

All raster artwork (illustrations, onboarding, empty states, splash art, category/vertical tiles, promo placeholders) is generated with the **local ComfyUI** at `http://127.0.0.1:8188` (RTX 5060, 8 GB, started with `--lowvram`).

- Script: `customer_app/tool/comfy/gen.py "prompt" out.png --w 1024 --h 1024 --seed N [--rembg]`. Model: Z-Image Turbo (`z_image_turbo_nvfp4`), Qwen3-4B text encoder, 9 steps, about 2–15 s per image. `--rembg` also writes `out_cut.png` with a transparent background (BiRefNet).
- Keep the seed and prompt for every asset in the single log `assets/design_src/PROMPTS.md` so it can be regenerated.
- Prompts must say "no text" (Arabic/Latin text renders poorly) and use the Nawy palette (#06807f, #f8b200). Never prompt for noon or any other real brand, logo or product.
- Logos, icons and badges stay vector (SVG), drawn by hand, not generated.
- Run one generation at a time; the GPU is shared with other work.

## 7. PM decisions after P2 (2026-11-26)

- **Delivery badge:** show the API's `shipping_badge` label and colours exactly as sent. When it is absent, show a neutral yellow tag with the localized text "Fast delivery" / "توصيل سريع". Don't invent a brand name such as "Nawy Now".
- **Mockup slips to ignore when coding:** PDP price sample "AED 2,799 / 359.00" (inconsistent numbers) and the raw `(order_before_seconds)` text in the delivery line.
- **Sample photos** in `assets/design_src/` are mockup content and never ship. Only the illustrations P3 picks and finishes go into `assets/images/`.
- **Search camera** is hidden in v1; BNPL/installment rows show only when `payment-options` returns them.
  - *Superseded 2026-12-02 (owner: "everything the website has goes in the app"):* the search screen now shows the search-by-photo camera, gated by `GET ai/features` (WP3, `lib/features/ai`).
- **Arabic:** Flutter mirrors the English layouts with `Directionality`; the 6 AR frames are the visual reference for RTL.

## 8. PM decisions after P4 (2026-11-26)

- **Two API targets.**
  - *Browsing* (P5 screens, read-only GETs) may use production `https://api.nawyweb.com` with `uae`.
  - *Anything that writes* (login success path, cart, checkout, orders, returns, reviews, addresses, wallet, account edits) is developed and tested **only against the local backend**. Run it with `cd backend && php artisan serve --host 0.0.0.0 --port 8090`, so web uses `http://localhost:8090` and the emulator uses `http://10.0.2.2:8090`. Select it with `--dart-define=API_BASE=...`. The local DB has `uae` active, 20 products and the same code, including P1's uncommitted changes.
  - Allow cleartext HTTP to `10.0.2.2` in the **debug** Android build only (network security config), never in release. Check CORS for `localhost:5173` on the local backend; fix it via local `.env`/config only if needed, without committing.
- **Local test account.** Create one clearly named test customer in the **local** DB, e.g. `qa+customer@nawy.test` with password `Test@12345`, plus test address data. Never on production.
- **Hide the debug "Widget gallery" link** in release builds (`kReleaseMode`).
- **Never show `express_badge.label`.** It says "Noon Express". Use the PLAN §7 "Fast delivery" tag. Add `express_badge` text to the admin clean-up list.
- **Web images:** keep the HTML-image fallback for `/storage/*` until the backend adds CORS headers (new gap G19).
- **Open, waiting on the user:** the final `applicationId`/bundle id (currently `com.example.customer_app`), and Firebase config for push notifications.

## 9. PM decisions after P5 (2026-11-27)

- **Search on production writes trending terms (G22).** QA and dev must not run search queries against production any more; search tests run against the local backend.
- **AVIF images (G24):** Android shows AVIF only from API 31. Keep `minSdk` as is, but the app must show the normal image placeholder (not a broken image or crash) when decoding fails. Ask the backend to serve WebP/JPEG variants (backlog).
- **Seller page:** stays a placeholder until an endpoint can list products by seller (backlog).

## 10. PM decisions after P6 (2026-11-27)

- **Backend gaps G27–G34 go to the backend backlog** (see `handoff/P6.md`). The most serious is G27: `/cart/merge` returns a 500 when the guest and customer carts share a listing. The app keeps working around them: product-page delivery options instead of `/checkout/shipping-methods` (G30), whole-order cancel only (G33), and "code required / verified" instead of the delivery OTP (G32).
- **Not yet verified end to end:** card (PayTabs has no local credentials), wallet and gift-card payment (no local balance or codes), and BNPL (no gateway). P9 should cover wallet and gift cards once P7 provides a way to top up the wallet or a test gift card is created locally.
- **Cart "Deliver to" row:** P7 wires it to the address book.
- **QA data on the local DB stays.** Listings `QA-SONY-XM5` and `QA-NESCAFE-200`, coupon `QATEST5`, orders 3FXXLC, Q3HXWK and I8XEIY. Never recreate them on production.

## 11. PM decisions after P7 (2026-11-27)

- **Backend gaps G35–G47 go to the backend backlog** (see `handoff/P7.md`).
  - **G44 is a security bug and comes first:** `POST /warranty/claims` doesn't check that the order item belongs to the customer.
  - **G43 is next:** ticket create, reply and show return a 500.
- **"Coming soon" states stay in v1:** avatar upload (G36), change email (G37), saved cards (G39), wallet top-up (G40). The wallet is funded by redeeming gift cards.
- **Local QA data:**
  - Gift cards `QAGIFTAED0000100` and `QAGIFTAED0000025` (PIN 1234) are unused. P9 can use them to test redemption and wallet payment at checkout. Wallet balance is AED 196.
- **"My classified ads"** on the hub is wired in P8.

## 12. PM decisions after P8 (2026-12-01)

- **Backend gaps G48–G55 go to the backlog** (see `handoff/P8.md`). Before any release:
  - **G54:** a gift-card code appears to be returned before payment is captured (read from code, not exercised). Backend to confirm and fix.
  - **G50:** travel contracts are signed without any terms being shown. Business decision needed.
- **P9 QA:** wallet balance is AED 96; unused local gift cards (PIN 1234) are listed in §11 and can top it up. Rebuild the web build before testing (it predates the passport upload).
- **Emulator storage is tight:** build x64-only debug APKs.

## 13. Business decisions (2026-12-01, delegated by the owner to the BA)

**G54 gift cards: fixed in the local backend (uncommitted, not deployed).**
Rule: no code, delivery or redemption until the purchase order's payment is `captured`. Resend returns 422 while unpaid. Redemption locks a card for 24h after 5 wrong PINs, and the route is throttled (10/min). 57 gift card/wallet tests pass. Deploy before the next release; it affects the live web store too.
Backlog: unpaid orders keep their cards reserved (needs auto-release); a gift buyer can still see the recipient's code after payment.

**G50 travel contract: no signature without terms.**
- v1 app: remove the typed-signature step (booking flow and booking detail). Show "By booking you agree to Nawy's Terms of use" linking to the existing terms page. Do not write or copy contract text into the app. Passport upload is unchanged. **To be implemented in P10.**
- Signing returns only when the backend serves the real contract (per agency or package, ar + en, versioned) and stores which version was signed. Legal must approve the text.
