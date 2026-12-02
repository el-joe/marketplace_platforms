# M1-04 — FBN inbound shipment processing fee with a monthly free window

| | |
|---|---|
| Requirement | M1-04 (message 1, note 4) · Task T-0903 |
| Size | M |
| Estimate | BE 3 · FE admin 1 · FE partner 0.5 · QA 1.5 · Design 0.5 = **6.5 dev-days** |
| Depends on | None |

## 1. Goal and client wording
> «اضافة رسوم معالجة الشحنة … في قسم استلام المنتجات من البائع إلى مستودعات ناوي FBN مع خاصية تحديد تاريخ من الى من كل شهر يكون مجاني بدون رسوم»

When Nawy receives a vendor's FBN inbound shipment into its warehouse, the vendor is charged a processing fee. The admin sets a recurring window each month (e.g. day 1 → day 7) in which receipts are free. The fee appears on the vendor's statement and is deducted from the payout, like storage fees.

## 2. Decisions already made
- The owner said "Plan it". The fee basis was not specified by the client, so this plan supports several bases and asks the client to pick the default (open question 1).

## 3. Current state (verified)
- The inbound flow is `fbn_inbound_requests` (one listing per request: `vendor_listing_id` XOR `admin_listing_id`, `quantity_requested/received`, `received_at`, statuses `draft → submitted → approved → shipped → received | rejected`).
  - Vendor submits: `Partner\FulfillmentController::submitInboundRequest` (partner route `fbn.submit`).
  - Admin approves and receives: `Admin\FbnController::approveInbound`, `::receiveInbound` (line 174). Receiving runs in a DB transaction, restocks through `InventoryService::restock()` and stamps `first_stocked_at`.
  - Admin list: `resources/views/admin/fbn/inbound/index.blade.php` (export added in M1-05).
- `inbound_shipments` / `inbound_shipment_items` exist in the schema but **no app code uses them**, so they are out of scope.
- The storage fee pattern to copy:
  - `fbn_storage_fees` / `fbn_daily_overage_fees`, with status `pending → invoiced → paid` (`FbnStorageFeeStatus`, `StorageFeeStatusService`, revert permission migration `2026_11_23_005841_*`).
  - Picked up per vendor and currency in `App\Services\PayoutCalculationService` (~line 154) and listed by id in the payout result (`storage_fee_ids`).
- Warehouses are per country (`warehouses.country_id`) and already carry fee config (`free_storage_days`, `daily_fee_per_unit`, `daily_fee_currency`).

## 4. User stories
- **Admin (finance/operations):** per country I enable the inbound processing fee and set:
  - the basis (per shipment / per unit / per chargeable kg)
  - the amount
  - an optional minimum and maximum per shipment
  - the free window (day-from, day-to)
  - optionally, a different rate for a specific warehouse.
- **Admin (receiving):** when I mark an inbound request as received, the fee is calculated automatically, or "Free (free window)" is shown. I can waive it with a reason.
- **Vendor:** before I submit an inbound request, I see the fee rule and the free days. After receipt I see the charge on the request and on my payout statement.

## 5. Data model (additive)
1. `fbn_inbound_fee_settings`:
   - `id, country_id fk, warehouse_id null fk` (null = country default; a warehouse row overrides it), `is_enabled bool`
   - `fee_basis enum('per_shipment','per_unit','per_kg')`, `fee_amount decimal(19,4)`, `min_fee decimal(19,4) null`, `max_fee decimal(19,4) null`, `currency char(3)`
   - `free_day_from tinyint null`, `free_day_to tinyint null` (1–31; from > to means the window wraps the month end, e.g. 25 → 5)
   - `updated_by_admin_id, timestamps`
   - `unique(country_id, warehouse_id)`.
2. `fbn_inbound_fees`:
   - `id, fbn_inbound_request_id fk unique` (one charge per request), `vendor_id fk, warehouse_id fk, country_id fk`
   - `fee_basis, quantity_basis decimal(12,3)` (units or kg; 1 for per-shipment), `rate decimal(19,4)`, `amount decimal(19,4)`, `currency`
   - `waived bool, waive_reason enum('free_window','admin_waiver','disabled','zero_rate') null, waived_by_admin_id null, waiver_note null`
   - `status enum('pending','invoiced','paid','void')`, `payout_id null`
   - `settings_snapshot json` (the rule used at charge time), `charged_at, timestamps`.
3. Permissions: `fbn_inbound_fees.settings`, `fbn_inbound_fees.waive` (migration grant to `super_admin`, `finance`, `operations`).

## 6. Backend
- `App\Services\Fbn\InboundFeeSettingsResolver::for(warehouse)`: returns the warehouse override, else the country default, else null.
- `App\Services\Fbn\InboundProcessingFeeService`:
  - `quote(FbnInboundRequest, ?Carbon $receivedAt)`: used by the partner preview.
  - `chargeForReceipt(FbnInboundRequest)`:
    - Skip when `vendor_id` is null (Nawy's own admin listing) or when nothing is enabled.
    - Free window check: compare the **receipt day** (`received_at` in the warehouse country's timezone) against from/to, with wrap support, clamping `to` to the month's last day.
    - Basis:
      - per_shipment → 1
      - per_unit → `quantity_received`
      - per_kg → `quantity_received × chargeable weight` of the listing. The chargeable weight is the max of declared and volumetric weight, using the same helper as `StorageFeeCalculator`.
    - Apply min/max, round to the currency's minor unit, and write `fbn_inbound_fees` (waived rows too, amount 0, for transparency).
    - Idempotent thanks to the unique `fbn_inbound_request_id`.
- `Admin\FbnController::receiveInbound`: call `chargeForReceipt()` **inside** the existing `DB::transaction`, and return the fee in the JSON so the UI can show it.
- New admin actions on the fee: `waive(fee, note)` (only while `pending`), and status changes that reuse `StorageFeeStatusService` semantics (pending/invoiced/paid, revert).
- `PayoutCalculationService::calculate()`:
  - Add `$inboundFees` (vendor, `pending`, same currency) next to storage/overage fees.
  - Add to the result: `inbound_fees` total and `inbound_fee_ids`, and include them in `net_amount`.
  - Payout creation marks them `invoiced` with the `payout_id`; payout paid marks them `paid`, exactly as `storage_fee_ids` are handled today.
- Settings changes are logged through `ActivityLoggerService`.

## 7. APIs and routes
- Admin (web):
  - `GET/PUT admin/fbn/inbound-fee-settings` (country tabs + warehouse overrides)
  - `POST admin/fbn/inbound-fees/{fee}/waive`
  - `GET admin/fbn/inbound-fees` (DataTable + export)
- Partner:
  - `GET partner/fulfillment/fbn/fee-quote?warehouse_id=&qty=`: the expected fee if received today, plus the next free window dates.
  - The fbn-requests list JSON gains `fee_amount`, `fee_waived` and `fee_status`.
- partner_app (Flutter, `lib/features/warehouses`): the same fields from the partner API if the FBN request screen exists there.

## 8. UI
- **Admin:**
  - A new tab "Inbound processing fee" in the FBN section, next to *Storage fees* and *Free period rules*.
  - Per country: enable switch, basis select, amount, min/max, a free window ("from day" / "to day" selects with live helper text like "Free from the 1st to the 7th of every month"), and a warehouse override table.
  - The inbound list (`admin/fbn/inbound/index.blade.php`) gains a "Processing fee" column (amount, or the "Free window" badge) and a waive button.
  - The receive modal shows the computed fee before confirming.
- **Partner:**
  - FBN request form: an info box with the fee rule and the next free window.
  - Requests list: a fee column.
  - Payout detail `partner/payouts/show.blade.php`: an "FBN inbound processing fees" line with a drill-down list of request numbers.
- **Admin payouts:** the same line on the payout detail.
- **Figma:** frames *Admin / FBN inbound fee settings*, *Admin / receive modal with fee*, *Partner / FBN request fee notice*, *Partner / payout line*.

## 9. Edge cases
- **Received inside the window but submitted outside it (or the reverse):** only the receipt date counts (open question 2 confirms this).
- **Window `29 → 31` in February:** clamp to 28/29, so the window is effectively 29 → end of month.
- **Window spanning month end (25 → 5):** free if day ≥ 25 or day ≤ 5.
- **Partial receipt:** per-unit and per-kg bases use `quantity_received`; per-shipment charges once.
- **Rejected request:** no fee. **Re-receiving is impossible** (status guard), so the fee is never charged twice.
- **Settings changed after a receipt:** existing fees are unchanged (snapshot); there is no automatic recalculation.
- **Vendor in another currency than the warehouse country:** the fee is in the warehouse country's currency, and the payout picks it up in that currency bucket. This is the same rule as storage fees; currencies are never mixed.
- **Statement cannot absorb the fee (net would go below 0):** current payout logic clamps `net_amount` at 0. Fees not covered stay `pending` and roll forward, following the existing `selectCampaignFees` cap pattern.

## 10. Acceptance criteria
1. The admin can configure the fee per country (and optionally per warehouse) with basis, amount, min/max and a free window.
2. Receiving a request outside the window creates one pending fee with the correct amount. Inside the window it creates a waived fee of 0 with reason `free_window`.
3. The fee appears on the vendor's next payout as a separate line and is deducted once. Its status moves pending → invoiced → paid with the payout.
4. The admin can waive a pending fee with a note; this is logged.
5. The vendor sees the fee rule before submitting, and the charge afterwards.

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin: UAE, per unit 1.50 AED, window 1→7, save | Helper text correct; reload keeps values |
| 2 | Vendor submits 20 units; admin approves, ships, receives 18 on the 12th (set the local date) | Fee 27.00 AED pending, visible on admin and partner |
| 3 | Same on the 3rd | Fee 0, "Free window" badge |
| 4 | Window 25→5, receive on the 2nd | Free |
| 5 | Admin waives a pending fee with a note | Status waived; activity log entry |
| 6 | Generate the vendor payout | Line "FBN inbound processing fees 27.00"; net reduced; fee → invoiced |
| 7 | Per shipment 50 AED with min/max empty; receive any qty | 50 AED |
| 8 | Admin-listing (Nawy-owned) inbound received | No fee row |

## 12. Dependencies
- None. It shares the payout code path with storage fees, so the payout feature tests need a regression run.

## 13. Risks
- **Payout totals change:** the new deduction must be clearly labelled to avoid vendor disputes. Announce the rule to vendors before enabling it (the setting is off by default).

## 14. Open questions for the client
1. What is the **fee basis**: per shipment (fixed per inbound request), per unit received, or per kg? And what amount per country? All three will be supported; we need the default you want switched on.
2. Should the free window be judged by the **date the goods are received** at the warehouse (recommended), or the date the vendor submits the request?
