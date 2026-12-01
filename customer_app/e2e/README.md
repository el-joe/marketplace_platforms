# Nawy customer app: end-to-end tests (Playwright)

Drives the Flutter **web release** build through its semantics ids (`flt-semantics-identifier`) at 390x844, against the **local backend only**. Requests to `*.nawyweb.com` are aborted and fail the test.

## How to run

Needs: Node 20+, PHP and the local backend with its database, Flutter, python3.

```bash
cd customer_app/e2e
npm install
npx playwright install chromium     # first time only
npm run build:web                   # fresh release build into ../build/web_local
npm test                            # all specs, 4 workers
npm run report                      # HTML report
node support/results.js             # totals + every failure and known-bug message

npx playwright test 10              # one file
npx playwright test -g "coupon"     # by title
E2E_WORKERS=6 npm test
```

`playwright.config.js` starts the backend (`php artisan serve` on 8090, 8 PHP workers) and a static server (5173) unless they are already running. Rebuild after any app change.

## Data

- Each worker owns `qa+e2e<N>@nawy.test` (`N` = parallel index). Tests that change the password, delete the account, lock gift cards or need a clean history use a `throwaway` customer (`qa+e2ex...`).
- `support/local-db.php` creates and resets those customers (cart, wishlist, address, wallet at least AED 300, a notification), adds unused gift cards (PIN 1234), keeps the QA store batches and QA listings in stock, and stands in for staff actions (mark delivered, reject an ad). It refuses to run outside a local environment, only touches `qa+e2e*` customers, and never migrates, truncates or reseeds.
- Rows accumulate on the local DB (orders, returns, disputes, ads, bookings, chats, customers, gift cards, search terms).
- Sessions are minted with tinker-style code and written into the browser's storage, so only the auth specs use the login form (10/min per IP). `place-order` is 5/min per customer; the helpers wait out a 429.

## Reading the results

- A test marked `test.fail(true, 'BUG-0NN: ...')` is a known bug from `docs/qa/BUGS.md`. It shows as passed while the bug exists and turns red when the bug is fixed: delete the `test.fail` line then.
- `node support/results.js` prints why each of them failed; check it is still the bug and not a broken selector.
- `13-verticals` "travel signature (to be removed in P10)" is isolated: delete the block with the P10 change (PLAN §13, G50).
- Retries are 0 on purpose, so flakiness is visible.

## Writing tests

Use `support/app.js` (`open`, `tid`, `tap`, `type`, `scrollTo`, `expectText`). Flutter only creates an `<input>` while a field is focused, so use `type()`, not `fill()`. Toasts cover bottom bars for about 3 s. Lists are lazy: `scrollTo` before tapping something below the fold.

## On-device flows

```bash
php e2e/support/local-db.php seed emu     # qa+e2eemu@nawy.test / Test@12345, prints tokens
flutter test integration_test/smoke_test.dart -d emulator-5554 \
  --dart-define=API_BASE=http://10.0.2.2:8090 --dart-define=LOCAL_MEDIA_HOST=http://admin.noon.loc
flutter test integration_test/layout_test.dart -d emulator-5554 \
  --dart-define=API_BASE=http://10.0.2.2:8090 --dart-define=LOCAL_MEDIA_HOST=http://admin.noon.loc \
  --dart-define=E2E_ACCESS=<accessToken> --dart-define=E2E_REFRESH=<refreshToken> --dart-define=E2E_ORDER=<order number>
```

Always pass `-d emulator-5554`. The tests clear the app's data on the emulator.
