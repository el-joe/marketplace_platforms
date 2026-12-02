# M2-07 — FBN minimum mandatory price (or the vendor bears the delivery fee by zone)

| | |
|---|---|
| Requirement | M2-07 (message 2, note 7) · Task T-0904 |
| Size | M |
| Estimate | BE 4 · FE admin 1 · FE partner/marketer 1 · QA 2 · Design 0.5 = **8.5 dev-days** |
| Depends on | None. It shares `ShippingFeeCalculator` with checkout, so a checkout regression run is needed. |

## 1. Goal and client wording
> «في نموذج FBN فقط: الادمن يضع حد ادنى لسعر إلزامي عند قبول اي منتج من البائع او المسوق. وخيار اخر اذا وضع البائع اقل من الحد الأدنى … يتحمل البائع رسوم التوصيل - وتكون رسوم حسب منطقة توصيل»

Low-priced FBN items cost Nawy more in handling and delivery than they earn. The admin sets a minimum selling price for FBN listings and chooses one of two policies:
- **A. Block:** a price below the minimum is refused.
- **B. Allow, but the vendor pays delivery:** the listing is accepted, and the delivery fee of each order, computed for the customer's delivery zone, is charged to the vendor.

## 2. Decisions already made
- The owner said "Plan it". Both policies are built, and the admin picks one per rule, so no client choice blocks development (open question 1 only sets the default).

## 3. Current state (verified)
- **Fulfillment:**
  - `vendor_listings.global_system_type` (`express_fbn | merchant_fbp | merchant_fbm | marketplace`) + `fulfillment_model` (`fbm|fbn|cross_dock`); enum `App\Enums\GlobalSystemType`.
  - `admin_listings` are always FBN.
  - `marketer_listings` (`fulfillment_model enum('fbn')`, `price bigint`, statuses incl. `pending_review`) are created in `Marketer\ListingController`.
- **Where prices are set or accepted:**
  - `Partner\ListingController` store (~line 996: auto-`active` for vendors with ≥10 orders, else `pending_review`), update, `updatePrice` (route `listings/{listing}/update-price`), resubmit (~1242).
  - `Admin\VendorListingController@update` (status → active, ~line 191).
  - `Admin\MarketerListingController@approve` (line 52).
- **"Vendor bears delivery" already exists:**
  - `vendor_listings.vendor_covers_delivery`. `ShippingFeeCalculator` STEP 13 (~line 302) sets the customer fee to 0 and adds the fee to `vendor_contribution`.
  - `ShippingSubsidyService::resolve()` previews it per zone and method.
  - `sub_orders.vendor_contribution_amount` is already netted out of `vendor_payout` and so out of the payout (`PayoutCalculationService` ~line 126).
  - Today `Vendor\ListingService::updateDeliveryCoverage()` only allows it for `merchant_fbp`.
- Zones: `shipping_zones` (per country) + `shipping_rates` (`destination_zone_id`, `shipping_method_id`, `base_fee`, `rate_per_kg`), resolved per customer address.

## 4. User stories
- **Admin (catalog/finance):** per country, and optionally per category (inherited by sub-categories), I set the FBN minimum price, the policy (block / vendor pays delivery) and whether it applies to vendors, marketers or both.
- **Vendor:** when I create or edit an FBN listing below the minimum, I either get a clear error, or a warning such as "Below the FBN minimum of 25 AED: you will pay the delivery fee for each order (based on the customer's zone, e.g. 12–18 AED)", which I must accept.
- **Marketer:** the same rule applies to my FBN listing price.
- **Admin (review):** in the vendor/marketer listing review I see a "Below FBN minimum" badge, and cannot activate a listing that the block policy forbids.
- **Customer:** for policy B, I just see "Free delivery" on that item, the same as today's vendor-covered delivery.

## 5. Data model (additive)
1. `fbn_minimum_price_rules`:
   - `id, country_id fk, category_id null fk` (null = country default)
   - `min_price decimal(19,4)`, `currency char(3)`
   - `policy enum('block','vendor_pays_delivery')`, `applies_to enum('vendor','marketer','both') default 'both'`
   - `is_active, updated_by_admin_id, timestamps`
   - `unique(country_id, category_id)`.
2. `vendor_listings`: add
   - `fbn_below_min bool default 0`
   - `fbn_min_price_snapshot decimal(19,4) null`
   - `fbn_min_rule_id null`
   - `fbn_below_min_accepted_at timestamp null` (the vendor's acknowledgement).
3. `marketer_listings`: the same 4 columns.
4. `sub_orders`: add `vendor_delivery_charge_reason varchar(30) null`, with values `vendor_choice` or `fbn_below_min`. This labels the statement line; the amount stays in the existing `vendor_contribution_amount`.
5. Permission `fbn_min_price.manage` (migration grant to `super_admin`, `catalog`, `finance`).

## 6. Backend
- `App\Services\Fbn\FbnMinimumPriceService`:
  - `ruleFor(country_id, category_id, actor: vendor|marketer)`: walks up the category ancestors (nested set `ancestorsAndSelf`), then falls back to the country default.
  - `evaluate(listing, price)`: returns `{ok, rule, policy, below}`.
  - `apply(listing, price)`:
    - Policy `block` → throws `ValidationException` (price) with the localized message.
    - Policy `vendor_pays_delivery` → sets `fbn_below_min=1` + snapshot. It requires `fbn_below_min_accepted` in the request, otherwise a 422 with a confirm prompt.
    - When the price rises back above the minimum, it clears the flags.
  - Only for FBN: `global_system_type=express_fbn` or `fulfillment_model=fbn`. The rule never applies to FBM/FBP.
- Validation points, all calling `apply()`:
  1. `Partner\ListingController@store`, `@update`, `@updatePrice`, `@resubmit`, and any fulfillment-model switch to FBN (M2-28 selector).
  2. `Marketer\ListingController` store/update.
  3. `Admin\VendorListingController@update` and `Admin\MarketerListingController@approve`: a second check at acceptance time (the rule may have changed since submission).
  4. Bulk/import price updates, if present in the partner listings bulk actions.
- When a rule changes, the job `ReevaluateFbnMinimumPricesJob` flags existing active listings:
  - Under `vendor_pays_delivery`, it sets `fbn_below_min`.
  - Under `block`, it **does not deactivate automatically**. Instead it notifies the vendor and puts the listing on a report (open question 2).
- Checkout:
  - In `ShippingFeeCalculator` STEP 13, treat `($listing->vendor_covers_delivery || $listing->fbn_below_min)` as vendor-covered.
  - The fee is what the existing zone/method/weight calculation gives for the customer's destination zone, so it is "by delivery zone" without new rate tables.
  - When the reason is `fbn_below_min`, set `sub_orders.vendor_delivery_charge_reason='fbn_below_min'`.
  - `ShippingSubsidyService::resolve()` follows automatically because it delegates to the calculator.
  - Marketer listings resolve their fulfilment listing via `CartLineSource`, so the flag must be read from the marketer listing for marketer lines.
- `Vendor\ListingService::updateDeliveryCoverage()` is unchanged (the vendor's voluntary option stays FBP-only). The system flag is separate.
- Statements: `PayoutCalculationService` already nets `vendor_contribution_amount`. Partner and admin payout detail views show a breakdown line "Delivery fees borne (below FBN minimum)" summed by the reason column.

## 7. APIs and routes
- Admin (web): `GET/POST/PUT/DELETE admin/fbn/minimum-prices` (DataTable, filter by country) and `POST admin/fbn/minimum-prices/reevaluate`.
- Partner: `GET partner/listings/fbn-min-price?country_id=&category_id=&price=` for a live hint in the form. The store/update endpoints accept `fbn_below_min_accepted`.
- Marketer: the same hint endpoint.
- Customer API: no change. `vendor_covers_delivery` in `VendorListingResource` becomes true when either flag is set, so the "Free delivery" badge shows.

## 8. UI
- **Admin:**
  - *FBN → Minimum prices* page: country tabs, a "country default" row plus category rows (category select2), min price, policy radio, applies-to, active.
  - On the review screens, a red badge "Below FBN minimum (25 AED) · policy" with a tooltip.
- **Partner listing form (FBN):** an inline hint under the price field showing the minimum for the selected category. Depending on the policy, the field shows an error, or a yellow warning plus a checkbox "I accept to pay the delivery fee per order".
- **Marketer listing form:** the same.
- **Payout detail (partner + admin):** a new breakdown line.
- **Figma:** frames *Admin / FBN minimum prices*, *Partner / listing price hint (block + warning variants)*, *Payout line*.

## 9. Edge cases
- **Category moved or rule deleted after listing:** the snapshot keeps the history. Re-evaluation runs on the next price edit or the rule job.
- **Discounted campaign price below the minimum** (flash sale `flash_price`, once M2-16 charges it): see open question 3. Default: the rule checks the regular listing price only.
- **Multi-item order with one flagged line:** the calculator works per line, so only that line's fee share is vendor-borne.
- **Free-shipping threshold already makes delivery free:** the vendor contribution is whatever fee the calculator produces (0), so the vendor pays nothing extra.
- **International / cross-border shipping:** the rule applies to domestic FBN only. International rates are excluded (no flag effect).
- **Currency:** the minimum is in the country currency, and the comparison uses the listing currency of the same country.
- **Admin listings (Nawy-owned):** excluded, since the platform does not charge itself.

## 10. Acceptance criteria
1. The admin can define country and category minimums with either policy, for vendors, marketers or both.
2. Under `block`, saving or accepting an FBN listing below the minimum fails with a clear AR/EN message, on create, edit, price update, resubmit and admin activation.
3. Under `vendor_pays_delivery`, the listing saves only after acknowledgement. The customer sees free delivery, `sub_orders.vendor_contribution_amount` equals the zone fee, the reason is `fbn_below_min`, and the vendor payout is reduced by exactly that amount.
4. FBM/FBP listings are never affected.
5. A sub-category inherits its parent's rule unless it has its own.

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin: UAE default 25 AED, block | Saved |
| 2 | Vendor: FBN listing at 20 AED | Error under the price |
| 3 | Same vendor, FBM listing at 20 AED | Saved |
| 4 | Admin: category "Accessories" 25 AED, vendor pays delivery | — |
| 5 | Vendor: FBN accessory at 20 AED without ticking accept | Prompt; after ticking, saved with the badge |
| 6 | Customer (Dubai zone) buys it | "Free delivery"; order placed |
| 7 | Customer (Abu Dhabi zone, different rate) buys it | Vendor contribution = that zone's fee |
| 8 | Complete orders and generate the payout | Line "Delivery fees borne (below FBN minimum)" equals the sum |
| 9 | Marketer FBN listing at 15 AED | Same rule applied |
| 10 | Admin raises the minimum to 30 and runs re-evaluate | Affected listings flagged; vendors notified |

## 12. Dependencies
- M2-28 (fulfillment model selector, done) must call the same check.
- M2-16 if campaign prices are to be checked.

## 13. Risks
- Changing `ShippingFeeCalculator` affects every order, so it needs the full Checkout and Shipping feature test suites.
- Vendors may dispute charges. Mitigation: explicit acknowledgement stored with a timestamp, and the statement label.

## 14. Open questions for the client
1. Which **default policy** do you want: refuse prices below the minimum, or accept them with the vendor paying the delivery fee? Both are built; this only sets the default.
2. When the admin raises a minimum (policy "refuse"), what happens to listings already live below it: **keep them live and notify the vendor** (recommended), or pause them automatically?
3. Should a campaign/flash-sale price below the minimum also be refused, or does the minimum apply only to the regular price?
