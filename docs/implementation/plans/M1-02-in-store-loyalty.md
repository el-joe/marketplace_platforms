# M1-02 — In-store (walk-in) purchases + loyalty points

| | |
|---|---|
| Requirement | M1-02 (message 1, note 2) · Task T-1102 |
| Size | XL, delivered in 4 phases |
| Estimate | BE 16 · FE POS web 6 · FE admin 3 · FE storefront 2 · FE customer_app 2 · QA 6 · Design 4 = **39 dev-days** |
| Depends on | No code dependency. Client answers to the open questions are needed before phase 2. Phase 1 (loyalty ledger) can start now. |

## 1. Goal and client wording
> «شراء الحضوري ونقاط الولاء تابعه له : ما زال غير موجود»

Let a physical Nawy store record a walk-in sale against a known customer, award loyalty points for it, and let the customer spend points in-store and online. All of this goes on one trustworthy points ledger with expiry, tiers, reversals, reports and fraud controls.

## 2. Decisions already made
- The owner asked for this to be "built professionally" (CLIENT-DECISIONS-2026-12-01).
- One loyalty wallet per customer, shared by the online and in-store channels (the same `customers.loyalty_points` the website already shows).

## 3. Current state (verified)
| Area | Where | Finding / gap |
|---|---|---|
| Points balance | `customers.loyalty_points decimal(10,2)` | A single number with **no ledger**: no history, no expiry, no audit of why it changed. |
| Earn (online) | `App\Services\Customer\LoyaltyService::earnForSubOrder()`, called from `SubOrderObserver` on **delivered** | Earned before the return window ends and **never reversed** on return/refund. The rate `loyalty_earn_rate` is a single global setting applied to amounts in different currencies (1 EGP and 1 KWD earn the same points). |
| Redeem (online) | `LoyaltyService::calculateRedemptionDiscount/debitPointsForOrder`, `orders.loyalty_points_used/loyalty_discount`; restore in `OrderCancellationService` (~line 593) and `creditPointsBackForOrder` | Works, but only with global settings (`loyalty_redeem_rate`, `loyalty_min_redeem`). |
| Referral bonus | `App\Jobs\ReferralRewardJob` | Increments the balance directly. |
| Admin adjust | `Admin\CustomerController` (~line 510–545), logs `loyalty_adjusted` activity | Direct increment/decrement. |
| Tiers | Settings `loyalty_tier_{silver,gold,platinum}_points`; `AccountDashboardService::resolveTier()`, `CustomerResource` | The tier is computed from the **current balance**, so spending points drops the tier. |
| Customer QR | `App\Services\CustomerQrCodeService` | Encodes the public **referral link** `/r/{referral_code}`. It is static and shareable, so it is unsafe as a membership/identity code. Reuse the library (endroid/qr-code), not the payload. |
| Stores / POS | — | Nothing exists. `warehouses` has types `platform_fbn, seller_owned, third_party`. |
| Inventory | `App\Services\Inventory\InventoryService` (restock/deduct + `InventoryMovement`) | Can be reused if store sales must move stock. |
| Ledger (money) | `App\Services\LedgerService::record()` | Can be reused to post in-store revenue. |
| Customers | `customers.phone` (unique), `phone_verified_at`, `country_id` | Phone lookup is feasible. |

## 4. Recommended architecture
1. **Loyalty engine first (phase 1).** An append-only `loyalty_transactions` ledger with earn **lots** (FIFO consumption, so expiry is exact). All existing mutations are re-routed through one `LoyaltyLedgerService`, and the program is configured per country. `customers.loyalty_points` stays as a cached balance, updated in the same DB transaction, so every existing reader keeps working.
2. **Cashier screen: a new lightweight POS panel `pos.` (same Laravel app).** It has its own guard `store_staff`, its own `routes/pos.php`, and tablet-first Blade + Alpine UI, matching how the other panels are split.
   - **Why not the admin panel:** cashiers would hold admin-guard accounts, and the admin UI is too heavy for a till.
   - **Why not the partner panel:** stores are Nawy's, not a vendor's.
   - **Why not a Flutter app first:** it doubles the build and needs store distribution; the web POS works on any tablet or PC, with a USB/Bluetooth barcode scanner (keyboard wedge) and the camera for QR.
   - A Flutter POS (or an offline mode) can come later behind the same API.
   - Configuration and reports live in the **admin panel**.
3. **Customer identification** is a dynamic membership QR (best) or phone number, plus a one-time code (OTP) when points are **redeemed**. Earning by phone alone is allowed: low risk, and capped.
4. **Money** for in-store sales is posted to `LedgerService` (new accounts `instore_cash`, `instore_card`) so finance reports include stores. In-store sales never touch the online order tables (`orders`/`sub_orders`), which keeps vendor payouts, marketer attribution and delivery untouched.

## 5. User stories
- **Admin (operations):** I create stores (country, address, receipt header/footer, linked stock location) and staff accounts with roles: cashier, supervisor, store manager.
- **Admin (marketing/finance):** per country I set the earn rate, point value, minimum redemption, max % of a bill payable by points, pending days, expiry months, tiers and bonus rules (e.g. double points on a category or date range).
- **Cashier:**
  - Open a shift.
  - Identify the customer by scanning their app QR or typing their phone; enrol a new customer by phone in 10 seconds.
  - Add lines by scanning a barcode/SKU or searching the product, or add a manual line (within limits).
  - Take payment: cash, card (terminal reference) or split.
  - Apply points if the customer confirms with an OTP or dynamic QR.
  - Print or send the e-receipt, then close the shift with a cash count.
- **Supervisor:** approve voids, refunds, manual prices above limits and discounts, using a PIN.
- **Customer:**
  - Show "My Nawy card" (QR) in the app or website.
  - See in-store purchases and every points movement (earned, pending, spent, expired, reversed) with dates.
  - See my tier and progress, and get notified before points expire.
- **Finance:** daily sales per store, cashier and payment method; shift X/Z reports with cash variance; the points liability per country (outstanding points × value); exceptions (voids, manual lines, large discounts).

## 6. Data model (additive migrations only)
**Loyalty (phase 1)**
- `loyalty_programs`: `id, country_id unique, is_enabled, earn_points_per_unit decimal(10,4)` (points per 1 unit of country currency), `point_value decimal(19,4)` (currency value of 1 point), `min_redeem_points, max_redeem_pct tinyint, pending_days_online` (0 = until sub-order completed), `pending_days_instore` (default 0), `expiry_months` (null = never), `rounding enum(floor,round), signup_bonus, referral_bonus, referee_bonus, daily_earn_cap_points null, timestamps`.
- `loyalty_tiers`: `id, country_id, code, name_en, name_ar, min_qualifying_points, earn_multiplier decimal(4,2), benefits_en, benefits_ar, sort_order, badge_color`.
- `loyalty_earn_rules`: `id, country_id, name, channel enum(online,in_store,both), target_type enum(all,category,product,store,brand), target_id null, multiplier decimal(4,2) null, bonus_points null, min_spend null, starts_at, ends_at, is_active, priority`.
- `loyalty_transactions` (append-only):
  - `id, customer_id, country_id, type enum(earn,redeem,expire,reverse_earn,reverse_redeem,adjust,signup_bonus,referral_bonus,migration_opening)`
  - `status enum(pending,available,void), points decimal(12,2)` (signed), `remaining_points decimal(12,2)` (earn lots only), `balance_after decimal(12,2)`
  - `source_type, source_id` (morph: sub_order, order, store_sale, store_refund, admin, referral)
  - `available_at, expires_at, channel enum(online,in_store,system,admin), store_id null, created_by_type, created_by_id, note`
  - `idempotency_key unique`
  - indexes `(customer_id, created_at)`, `(status, available_at)`, `(expires_at, remaining_points)`.
- `loyalty_redemption_allocations`: `redeem_txn_id, earn_txn_id, points`. This records which lots were consumed, for exact expiry and reversal.
- `customers`: add `loyalty_points_pending decimal(12,2) default 0`, `loyalty_qualifying_points decimal(12,2) default 0`, `loyalty_tier_id null`, `loyalty_member_since null`.

**Stores and POS (phases 2–3)**
- `stores`: `id, country_id, code unique, name_en, name_ar, city_id, address_text, lat, lng, phone, warehouse_id null` (stock source), `vendor_id null` (future vendor stores), `timezone, receipt_header_en/ar, receipt_footer_en/ar, tax_registration_no, is_active, timestamps, deleted_at`.
- `store_staff`: `id, name, phone unique, email null, password, pin_hash, role enum(cashier,supervisor,manager), status, last_login_at, timestamps`, plus the pivot `store_staff_store (store_staff_id, store_id)`.
- `store_shifts`: `id, store_id, store_staff_id, register_label, opened_at, closed_at, opening_cash, counted_cash, expected_cash, variance, status enum(open,closed), closed_by`.
- `store_sales`:
  - `id, sale_number unique` (e.g. `S-UAE01-000123`), `store_id, store_shift_id, store_staff_id, customer_id null, country_id, currency`
  - `subtotal, discount_total, tax_total, total, points_earned, points_redeemed, points_discount`
  - `customer_identified_via enum(dynamic_qr,phone_otp,phone,none)`
  - `status enum(completed,voided,partially_refunded,refunded), voided_by, void_reason, approved_by_supervisor_id null`
  - `receipt_sent_to null, timestamps`.
- `store_sale_items`: `id, store_sale_id, product_variant_id null, admin_listing_id null, sku, barcode, description, category_id null, qty, unit_price, line_discount, tax, line_total, is_manual bool, refunded_qty`.
- `store_sale_payments`: `id, store_sale_id, method enum(cash,card,points,wallet,other), amount, reference, created_at`.
- `store_refunds` + `store_refund_items`: `id, store_sale_id, refund_number, staff_id, supervisor_id, amount, points_reversed, points_returned, method, reason, created_at`.
- Permission migration:
  - admin: `stores.view`, `stores.manage`, `store_staff.manage`, `pos_reports.view`, `loyalty.settings`, `loyalty.adjust`
  - `store_staff` guard: `pos.sell`, `pos.refund`, `pos.void`, `pos.manual_line`, `pos.override_price`, `pos.shift_close`

Money columns are `decimal(19,4)` with `currency char(3)`, matching `sub_orders` and the recent COD migration.

## 7. Backend
**Loyalty (phase 1)**
- `App\Services\Loyalty\LoyaltyLedgerService`. It is the **only** writer of points, and every method runs in `DB::transaction` with `lockForUpdate` on the customer.
  - `earn()` (creates a lot, pending or available), `redeem()` (consumes lots FIFO by `expires_at`), `reverseEarn()` (proportional, for refunds), `reverseRedeem()` (restores the consumed lots, keeping their original expiry), `expire()`, `adjust()`.
  - All methods are idempotent through `idempotency_key`, e.g. `earn:sub_order:{id}`.
- `LoyaltyProgramResolver::forCountry()` and `EarnRuleEvaluator` (best rule by priority, times the tier multiplier, capped by the daily cap).
- Re-route the existing code:
  - `LoyaltyService` (earn/redeem/credit back), `ReferralRewardJob`, `Admin\CustomerController` adjust and `OrderCancellationService` restore all call the ledger.
  - Online earn becomes **pending at delivered → available when the sub-order is completed** (`AutoCompleteOrdersJob` path) and is **reversed** by `RefundService` on refund or return.
- Migration command `loyalty:open-balances`: writes one `migration_opening` lot per customer with a non-zero balance. Expiry runs from the go-live date. It is idempotent and the owner runs it; DB data is never edited by hand.
- Jobs, scheduled in `routes/console.php`:
  - `ReleasePendingLoyaltyPointsJob` (hourly)
  - `ExpireLoyaltyPointsJob` (daily 01:30)
  - `RecalculateLoyaltyTiersJob` (daily; qualifying points = earned in the last 12 months)
  - `NotifyExpiringPointsJob` (weekly; push via `CustomerFCMService`, plus WhatsApp/SMS)
- Tier: `AccountDashboardService::resolveTier()` and `CustomerResource` read `loyalty_tier_id`.

**Stores and POS (phases 2–3)**
- Guard `store_staff` (`config/auth.php`), middleware `pos.store` (current store chosen at login, stored in session), routes `routes/pos.php` on the `pos.` subdomain, and a login throttle.
- `App\Services\Pos\PosCustomerLookupService`:
  - `byPhone()` returns a **masked** name (e.g. "Mo*** A***") and the tier.
  - `byDynamicQr(token)` verifies an HMAC-signed `{customer_id, exp≤90s, nonce}`; the nonce is single-use via cache.
  - `quickEnrol(phone, name)` creates a customer with `country_id` from the store and sends a set-password link.
- `PosOtpService` sends a 4–6 digit code via `WhatsAppService`/SMS when redeeming points, or when a phone-only identified sale exceeds a threshold. Five attempts allowed.
- `PosCatalogService` scans barcode/SKU → `product_variants` → the price from the store's country `admin_listings` (or a manual price with permission).
- `StoreSaleService::complete()` runs in one transaction:
  - validate lines and payments (sum = total, points ≤ `max_redeem_pct`)
  - number the sale
  - optionally deduct stock (`InventoryService`, `referenceType=store_sale`) when the store has a `warehouse_id`
  - post the money via `LedgerService`, redeem points, earn points (status per `pending_days_instore`)
  - write the activity log and queue the receipt.
- `StoreSaleService::void()` (same shift, supervisor PIN) and `StoreRefundService::refund(items)`: proportional `reverseEarn`, `reverseRedeem` of the points share, stock restock, ledger reversal.
- `StoreShiftService` open/close: expected cash = opening + cash sales − cash refunds; variance recorded.
- Receipt: `GET pos/sales/{sale}/receipt` (80 mm print CSS) and a signed public e-receipt URL sent by WhatsApp/SMS.

**Reports (phase 4):** `App\Services\Pos\PosReportService` and `App\Services\Loyalty\LoyaltyReportService`. Exports reuse the export trait (Excel/CSV/Word/PDF) that every admin list already has (M1-05).

## 8. APIs
- Customer API (`routes/api_customer_v1.php`, `auth:customer`):
  - `GET loyalty/summary`: balance, pending, tier, progress, the next expiry date and amount.
  - `GET loyalty/transactions?page=`: the ledger, localized.
  - `GET loyalty/card-token`: a dynamic QR payload, refreshed every 60 s.
  - `GET store-purchases`, `GET store-purchases/{sale_number}`.
- POS (web, session):
  - `POST pos/login`, `POST pos/shifts/open|close`
  - `GET pos/customers/lookup?phone=`, `POST pos/customers/scan`, `POST pos/customers/enrol`
  - `GET pos/catalog/scan?code=`
  - `POST pos/sales` (with `Idempotency-Key`), `POST pos/sales/{id}/otp`, `POST pos/sales/{id}/void`, `POST pos/sales/{id}/refunds`
- An integration API, `POST api/pos/v1/sales` (token-auth per store), only if the client keeps an existing POS (open question 2).

## 9. UI
- **POS panel** (tablet landscape, 1024×768 minimum, AR/EN, big touch targets):
  - Login with phone and password or a PIN.
  - Select the store.
  - The sale screen: left side cart lines and scan field; right side the customer card (tier, balance, "Use points"), totals and pay buttons.
  - Payment modal (split), OTP modal, receipt screen, and shift open/close with a cash count.
  - "Today's sales" list with void/refund buttons.
- **Admin:**
  - *Stores* (CRUD + staff assignment), *Store staff*.
  - *Loyalty → Program per country* (replaces the global settings in the "customers" settings group), *Tiers*, *Earn rules*.
  - *Customer → Loyalty history* tab in `admin/customers/show.blade.php`.
  - *Reports → In-store sales / Shifts / Points liability / Exceptions*.
- **Storefront:** *Profile → Nawy card & points* (QR, balance, tier progress bar, history with filters) and *Profile → Orders → In-store* tab. The checkout points widget (`features/noon/checkout/payment-summary.tsx`) shows the country point value.
- **customer_app:** an Account → "Nawy card" screen. It shows the full-brightness QR with auto-refresh and adds the card to Apple/Google Wallet later (phase 5).
- **Figma:** frames *POS / login, sale, payment, OTP, receipt, shift close*, *Admin / stores, loyalty program, tiers, rules, reports*, *Web+App / Nawy card & points history*.

## 10. Fraud controls
- Redemption always needs a dynamic QR or OTP; phone-only identification can earn but never redeem.
- Earning on phone-only sales above a configurable amount needs an OTP.
- A daily earn cap per customer (program setting), plus a flag for more than N sales to the same customer within M minutes in a store.
- Staff cannot earn on their own phone number (matched against `store_staff.phone`).
- Manual lines, price overrides, discounts above X % and voids need a supervisor PIN. Voids are allowed only within the open shift; after that, a refund is required.
- Every POS action is written to `activity_log` (`ActivityLoggerService`) with the staff member, store, IP and device. The exceptions report lists them daily.
- Phone lookup is rate-limited per staff member (e.g. 30/min) and returns only a masked name, so the till cannot be used to harvest customer data.
- Points are never converted to cash; refunding a points-paid portion returns points, not money.

## 11. Edge cases
- **Refund after the points were spent:** the balance may go negative (redemption is blocked until it is positive), or the cashier deducts the points' value from the refund. The default comes from open question 4.
- **Partial refund:** reverse points in proportion to the refunded line value. Refunding the points-paid share returns points (`reverseRedeem`) with the original lot expiry; if that expiry has passed, the points expire immediately.
- **Customer in another country:** points are per country program, so a UAE customer buying in an Egypt store either earns into their wallet under the Egypt program (a separate country balance) or is refused. Recommendation: **one balance per customer per country** (`loyalty_transactions.country_id`). Show only the current country's balance in the UI.
- **Offline / network loss at the till:** the sale is not completed and the screen shows a retry, with no silent offline queue in v1. The `Idempotency-Key` prevents duplicates on retry.
- **Tier drop:** recalculated nightly from 12-month qualifying points; spending never lowers the tier.
- **Online order cancelled before delivery:** pending points were never created. A refund after completion triggers `reverseEarn`.
- **Gift cards / vouchers sold in-store:** excluded from earning by default.
- **Taxes:** points are earned on the amount excluding tax and delivery.
- **Duplicate customer accounts (same person, new phone):** admin merge is out of scope; the admin can adjust points with a reason.

## 12. Acceptance criteria
1. Every points change (online earn, redeem, referral, admin adjust, in-store) creates a `loyalty_transactions` row. The sum of available rows equals `customers.loyalty_points` for every customer (verified by the command `loyalty:reconcile`).
2. Online points become available only after the sub-order completes, and are reversed proportionally on refund.
3. A cashier can complete an identified sale in ≤ 4 taps after scanning; points appear on the customer's web/app history immediately (or as pending, per the program).
4. Redemption at the POS fails without a valid OTP or dynamic QR.
5. Void/refund reverse the points, stock (if linked) and ledger entries exactly once.
6. Points expire FIFO at `expires_at`. A reminder is sent 30 days before.
7. Tiers follow the 12-month qualifying points and apply their earn multiplier.
8. Shift close shows expected vs counted cash and the variance.
9. Reports export to Excel/PDF, and the points liability report matches the sum of outstanding lots × point value.

## 13. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin: create store "Dubai Mall" (UAE) + cashier + supervisor | Staff can log in at `pos.` |
| 2 | Cashier: open shift (cash 500) | Shift open |
| 3 | Scan the customer QR from `/uae-ar/profile/nawy-card` (second device) | Customer card shows a masked name, tier and balance |
| 4 | Scan 2 SKUs, pay cash | Sale S-… completed; receipt printable; customer history shows "+X points (in-store, Dubai Mall)" |
| 5 | New sale, phone only, use points | OTP required; a wrong code is rejected 5 times, then locked |
| 6 | Correct OTP, points cover 50 %, rest by card with reference | Split payment saved; balance reduced |
| 7 | Refund 1 of 2 lines | Points reversed proportionally; refund receipt |
| 8 | Void a sale as cashier | Supervisor PIN asked |
| 9 | Close shift, counted cash differs by 10 | Variance 10 recorded; Z report |
| 10 | Online order → delivered | Points pending; after auto-complete they become available |
| 11 | Online return refunded | Points reversed |
| 12 | Time-travel (local) past expiry → run job | Lot expired; history shows "Expired" |
| 13 | Admin: points liability report UAE | Matches the reconcile command |
| 14 | Mobile 375 px customer "Nawy card" | The QR refreshes every 60 s; the old QR is rejected at the POS |

## 14. Phasing
1. **P1 Loyalty ledger and per-country program** (BE 6, FE 2, QA 2): fixes today's gaps for online even before any store exists.
2. **P2 Stores, staff, POS sale and earn** (BE 5, FE 4, QA 1.5, design 2).
3. **P3 Redemption with OTP/QR, refunds, voids, shifts** (BE 3, FE 2, QA 1.5, design 1).
4. **P4 Reports, tiers, expiry jobs, customer UI, customer_app card** (BE 2, FE 5, QA 1, design 1).
5. **P5 (optional, separately priced):** Flutter/offline POS, vendor-owned stores, Apple/Google Wallet card, external POS integration.

## 15. Dependencies
- None on other client notes. It touches `RefundService`, `OrderCancellationService`, `SubOrderObserver` and the checkout redemption, so it needs a full Checkout/Refund regression run.

## 16. Risks
- **Converting a live balance column to a ledger.** Mitigation: the opening-balance command, reconcile command, dual-write period and feature tests.
- **Per-country rates change the points customers earn.** Communicate this to customers before go-live.
- **Cashier misuse.** Mitigated by the controls in section 10.
- **Hardware variety.** Support a keyboard-wedge scanner and the browser camera; thermal printing via browser print only (no drivers).

## 17. Open questions for the client
1. Are the stores **only Nawy-owned branches**, or will vendors' own shops also record sales and award points? If vendors are included, who pays for the points?
2. Do the stores already use a POS/cash register system? If so, should we **integrate** with it (it calls our API to award and redeem points) instead of providing our own cashier screen?
3. Must an in-store sale **deduct stock** from the same inventory the website sells (Nawy warehouse / admin listings), or are store stocks separate?
4. Please confirm or adjust the proposed defaults per country:
   - earn 1 point per 1 unit of currency
   - 100 points = 1 unit of currency
   - minimum redemption 500 points; max 50 % of a bill
   - points pending until the return window ends (online) / immediately (in-store)
   - expiry 12 months
   - tiers Silver/Gold/Platinum at 500/2,000/5,000 qualifying points per 12 months
   - refund after points were spent → the balance may go negative
