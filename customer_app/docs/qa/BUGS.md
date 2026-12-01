# Nawy customer app: bug report (P9)

Tester: Senior QA/QC. Date: 2026-12-01. Local backend only (`localhost:8090`), Flutter web release build at 390x844 and Android emulator `emulator-5554` (API 36).

Severity: **blocker** = must not ship; **major** = a feature fails or money/security is affected; **minor** = works but wrong or confusing; **cosmetic** = appearance or wording.

"Test" names the automated check that stays failing (`test.fail`) until the bug is fixed. Remove the `test.fail` line when you fix it.

## Summary

| Id | Sev | Where | Title |
|---|---|---|---|
| BUG-009 | blocker | backend | Gift-card PIN lock never engages (the G54 fix is ineffective) |
| BUG-006 | major | backend + app | Unpaid gift-card code is still exposed by `GET /gift-cards/mine` and shown in the app |
| BUG-001 | major | app | "Redeem a gift card" in checkout always fails (no PIN field) |
| BUG-002 | major | app | Part-wallet + COD can be chosen, then Place order is rejected |
| BUG-019 | major | app | Session expiry during checkout leaves an "Unauthenticated." Retry loop |
| BUG-023 | major | backend | Throttle counters are shared per customer: chat messages block Place order |
| BUG-003 | minor | app | "You save AED 500" for money paid from the wallet |
| BUG-004 | minor | app | Seller page shows "This screen is being built (P5)" |
| BUG-010 | minor | app | Return detail does not list the returned items |
| BUG-011 | minor | app | Help and static pages opened by link have no back/home control |
| BUG-012 | minor | app | Vertical detail error states have no back control |
| BUG-013 | minor | backend | Gift-card redeem errors are English only |
| BUG-014 | minor | app | Unpaid gift card shows "Being delivered" and "Resend email"; no payment instructions |
| BUG-015 | minor | backend/data | "Automotive" chip has no products although browse counts one |
| BUG-016 | minor | app | "Post an ad" section/city picker opens empty while data is loading |
| BUG-017 | minor | app | Arabic: phone placeholder digit groups are reversed |
| BUG-020 | minor | app | Live player error title is dark text on black |
| BUG-024 | minor | app (Android) | System Back on the order-success screen closes the app |
| BUG-005 | cosmetic | app | 404 page says "Coming soon / being built (404)" and prints the path |
| BUG-007 | cosmetic | app | "1 results" |
| BUG-008 | cosmetic | app | "Cart, 1 items in cart" (screen-reader label) |
| BUG-018 | cosmetic | app | Arabic brand spelled "نوي" and "ناوي" |
| BUG-021 | cosmetic | app | Checkout step label cut to "Payme..." at 390 px |
| BUG-022 | cosmetic | app | Tap ripple hidden on expandable rows (debug assertion) |

## Blocker

### BUG-009: gift-card PIN lock never engages
- **Layer:** backend. **Screen:** Account › Gift cards (redeem).
- **Steps:** redeem a card with a wrong PIN 5 or more times, then with the right PIN. (curl: 7 wrong PINs, then `1234`.)
- **Expected (PLAN §13):** the card is locked for 24 h after 5 wrong PINs.
- **Actual:** the right PIN is accepted and the wallet is credited. `RateLimiter::attempts()` for the card is 0 afterwards.
- **Cause:** `GiftCardService::redeemToWallet` calls `RateLimiter::hit()` inside `DB::transaction()` and then throws. With `CACHE_STORE=database` the counter is rolled back with the transaction. `phpunit.xml` uses the `array` cache, so the backend tests pass.
- **Impact:** a 4-digit PIN is protected only by the 10/min per-account route throttle, which more accounts get round.
- **Fix idea:** count the attempt outside the transaction (catch, then hit), or use a non-transactional limiter store. Add a test with the database cache.
- **Test:** `14-giftcards` "after 5 wrong PINs ..." (en, ar). Screenshot: `screens/BUG-009_lock_never_engages.png`.

## Major

### BUG-006: unpaid gift-card code exposed
- **Layer:** backend (and the app lists it). **Screen:** Account › Gift cards › "Gift cards you bought".
- **Steps:** buy a store card by bank transfer (payment stays `pending`); open Account › Gift cards.
- **Expected:** no code until the payment is captured.
- **Actual:** the full 16-character code is listed. "Cards you bought" (`my-purchases`) hides it correctly, but `GET /{site}/gift-cards/mine` (`CustomerGiftCardResource`) returns `code` unconditionally. Redemption itself is refused by `isPaymentCleared()` (read from code).
- **Test:** `14-giftcards` "the unpaid card code is not exposed". Screenshot: `screens/BUG-006_unpaid_code_exposed.png`.

### BUG-001: checkout gift-card redeem always fails
- **Layer:** app. **Screen:** Checkout › Payment › "Redeem a gift card to your wallet".
- **Steps:** enter a valid, unused code; Apply.
- **Expected:** the card is added to the wallet.
- **Actual:** toast "The pin field is required." The sheet has no PIN field and `CheckoutRepository.redeemGiftCard` sends only `code`; the API requires `code` and a 4-digit `pin`. No card can ever be redeemed here. (Account › Gift cards works.)
- **Test:** `10-checkout` "a gift card can be redeemed from the payment step". Screenshot: `screens/BUG-001_checkout_giftcard_pin.png`.

### BUG-002: part-wallet + COD rejected only at Place order
- **Layer:** app (the backend rule is deliberate). **Screen:** Checkout › Payment/Review.
- **Steps:** wallet balance lower than the total; switch on "Use wallet credit"; choose Cash on Delivery; Review; Place order.
- **Expected:** the combination is not offered, or the rule is explained when it is chosen.
- **Actual:** the review shows "AED 500.00 paid with wallet credit, total to pay 758.95"; Place order fails with "COD orders must be paid fully by wallet or not use wallet at all." Retry repeats the same request.
- **Test:** `10-checkout` "part-wallet + COD ...". Screenshot: `screens/BUG-002_wallet_cod_rejected.png`.

### BUG-019: session expiry during checkout
- **Layer:** app. **Screen:** any checkout step.
- **Steps:** open checkout; invalidate the session (log out elsewhere / password change / refresh token expired); continue.
- **Expected:** back to login, then return to checkout.
- **Actual:** the tokens are cleared and the toast "Your session has expired" shows, but checkout stays: "Something went wrong · Unauthenticated." with Retry, which can never succeed. The router redirect does not reach pushed full-screen routes. Back leads out to an empty guest cart. Account-tab screens do redirect correctly.
- **Test:** `16-robustness` "a session that dies during checkout ...". Screenshot: `screens/BUG-019_session_expiry_checkout.png`.

### BUG-023: shared throttle counter blocks Place order
- **Layer:** backend. **Screen:** Checkout (any throttled action).
- **Steps:** send 5 chat messages (limit 60/min), then place an order (limit 5/min) within a minute.
- **Expected:** each limit counts its own route.
- **Actual:** `429 Too Many Attempts` on the first order. Unnamed `throttle:n,1` middleware keys authenticated requests by user only (guests by IP), so login, register, OTP, redeem, chat and checkout share one counter.
- **Fix idea:** named rate limiters, or a per-route prefix (`throttle:5,1,place-order`).
- **Test:** `10-checkout` "chatting does not use up the place-order limit". No screenshot (API behaviour).

## Minor

### BUG-003: wallet payment shown as a saving
- **App.** Checkout review bar. Steps: switch the wallet on. Expected: "You save" counts discounts only. Actual: "You save AED 500.00" (the customer's own money). Test: `10-checkout`. `screens/BUG-003_you_save_wallet.png`

### BUG-004: developer placeholder on the seller page
- **App.** `/vendors/:id` (PDP seller card). Known deferral (PLAN §9), but badly handled: the user reads "This screen is being built (P5)" and "id: ...", with no back control when opened by link. Expected: hide the link or show a user-facing message. Test: `07-pdp`. `screens/BUG-004_seller_placeholder.png`

### BUG-010: return detail has no items
- **App.** Account › Returns › a return. Expected: items, quantities and refund state. Actual: number, order, reason and status only, although `GET /returns/{n}` sends `items[].product_snapshot`. The error state also has no Retry (read from code). Test: `11-orders`. `screens/BUG-010_return_detail_no_items.png`

### BUG-011: no way out of deep-linked full-screen pages
- **App.** `/help`, `/pages/:slug` opened by URL or app link: no back or home control (iOS and web users are stuck). Test: `12-account`. `screens/BUG-011_help_no_back.png`

### BUG-012: error states without back
- **App.** Travel, classified and marketer detail when the item cannot be loaded: only Retry. Product and order errors do have back. Test: `13-verticals`. `screens/BUG-012_error_no_back.png`

### BUG-013: redeem errors are English only
- **Backend.** `GiftCardService` throws hard-coded English ("Invalid code or PIN.", "This gift card is not active.", "Too many attempts ..."); the Arabic app shows them as sent, with the full stop on the wrong side. The resend refusal is translated correctly. The locked-card message could not be seen on screen because of BUG-009. Test: `14-giftcards`. `screens/BUG-013_redeem_error_english_in_arabic.png`

### BUG-014: unpaid gift card wording
- **App** (instructions: backend G54 gap). "Cards you bought" after a bank-transfer purchase: the pill says "Being delivered" and "Resend email" is enabled (it answers 422 "not yet available"), next to "Waiting for payment confirmation". No order number or bank details are given, so the customer cannot pay. Expected: "Awaiting payment", no Resend, payment instructions. Test: `14-giftcards`. `screens/BUG-014_unpaid_card_being_delivered.png`

### BUG-015: category counted but empty
- **Backend/data** (seen locally). `categories/browse` counts one product under Automotive; `products?category=automotive` returns none (no `slugs` row resolves for it), so the Deals chip and "View all Automotive" are empty. Check production slugs. Test: `13-verticals`. `screens/BUG-015_category_chip_empty.png`

### BUG-016: empty picker on slow network
- **App.** Post/edit ad › Section (same pattern for City). Tap before the list has loaded: an empty sheet with no spinner that never fills; no retry if the request failed. Test: `13-verticals`. `screens/BUG-016_empty_section_picker.png`

### BUG-017: Arabic phone placeholder reversed
- **App.** Profile and address form in Arabic: the hint shows "4567 123 50 971+". Phone fields should be LTR. Order, invoice and address cards are correct. No automated test (visual). `screens/BUG-017_arabic_phone_reversed.png`

### BUG-020: live player error unreadable
- **App.** Live player when the stream cannot load: "Something went wrong" is near-black on black. No automated test (visual). `screens/BUG-020_live_error_title_invisible.png`

### BUG-024: Back on order success closes the app
- **App, Android.** Steps: place a COD order; on "Order placed!" press system Back. Expected: Home or the order. Actual: the app asks the system to close it (`SystemNavigator.pop`), because the success route is the only entry on the stack. Test: `integration_test/smoke_test.dart` "first run, browse ... COD checkout" (stays failing). No screenshot (the app closes).

## Cosmetic

- **BUG-005** (app): unknown routes show "Coming soon · This screen is being built (404) · path: /zzz". Test: `07-pdp`. `screens/BUG-005_not_found_page.png`
- **BUG-007** (app): listing says "1 results" (no plural form). Test: `05-search`. `screens/BUG-007_one_results.png`
- **BUG-008** (app): the cart tab's accessibility label is "Cart, 1 items in cart". Test: `09-cart`. `screens/BUG-008_cart_badge_label.png`
- **BUG-018** (app): Categories ("المزيد من نوي") and the gift-card store use "نوي"; splash, sign-up, Account use "ناوي". Test: `15-rtl`. `screens/BUG-018_brand_spelling.png`
- **BUG-021** (app): at 390 px the checkout stepper reads "Payme..." (P6 allowed this for narrow screens, but it happens at the design width). `screens/BUG-021_checkout_step_label_cut.png`
- **BUG-022** (app): Flutter debug assertion "ListTile background color or ink splashes may be invisible" on expandable rows (product overview, help): no tap feedback. Not visible in release. Found by `integration_test`. No screenshot.

## Exploratory notes

| Area | Result |
|---|---|
| Arabic / RTL | 29 screens plus checkout are translated and mirrored. Defects: BUG-013, 017, 018. Server data stays English or Latin (help centre G45, city G34/G48, "Dubai"). Travel locations use a Latin comma. |
| 360x640 | Primary actions stay on screen (web). Layout overflow sweep: see `integration_test/layout_test.dart` results in `handoff/P9.md`. |
| Offline | Screens show an error with Retry and recover. A failed quantity change rolls back; a failed place order retries with the same idempotency key. |
| Slow network | Loading states, no false empty states; double tap on Add to cart adds one. Defect: BUG-016. |
| Empty and error states | Present on listing, search, cart, wishlist, orders and verticals. Raw server errors are hidden on 500. Defects: BUG-012, 019, 020. |
| Back navigation | In-app back is correct (listing, PDP, tabs, success screen). On web, browser history does not follow pushed screens (known, P4). |
| Session expiry | Refresh works; a dead session drops to guest and shows login, except inside checkout (BUG-019). |

Known gaps seen again and handled acceptably (not re-filed): G19, G22, G30, G32-G34, G42, G43, G45, G47, G48, G50. Observation for content owners: the UAE privacy policy cites the law of Oman and an Omani payment gateway.

