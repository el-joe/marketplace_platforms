# PROMO-ENGINE — Nawy promotions & campaigns engine

Covers **M2-03, M2-12, M2-13, M2-15, M2-16, M2-17, M2-18** (tasks T-0701…T-0708). One module, built by extending the existing **FlashSale** module, not by adding a second campaign system.

Status of inputs: written 2026-12-01 from the client notes (message 2, notes 3, 12, 13, 15, 16, 17, 18), [CLIENT-DECISIONS-2026-12-01.md](../CLIENT-DECISIONS-2026-12-01.md), [PROJECT-AUDIT.md](../PROJECT-AUDIT.md), [IMPLEMENTATION-DECISIONS.md](../IMPLEMENTATION-DECISIONS.md) D-05, and the code listed in §2.

---

## 1. Goal and client wording

Give the admin one "Nawy campaign" tool that can run **price-discount campaigns**, **quantity / bundle campaigns** or **both**, targeted by category, fulfillment model and vendor; let vendors and marketers pre-authorise discounts on their listings; lock campaign listings while live; label campaign sales on statements; advertise the campaign to sellers with a dashboard popup; and let vendors propose their own campaigns.

| Req | Client wording (one line) |
|---|---|
| M2-03 | «اشترِ قطعتين واحصل على خصم 15%، أو اشترِ 3 واحصل على الرابعة مجاناً» |
| M2-12 | «يحدد فيها كم المبلغ او النسبة المسموح به خصمه من سعر المنتج عندما تحدث حملة» |
| M2-13 | «الادمن يحدد الحد الأدنى لكل فئة … ولا يسمح للبائع كتابة اقل» |
| M2-15 | «عندما تبدأ الحملة لا يمكن تغير اي بيانات او تخفيض مخزون إلا بزيادة المخزون» |
| M2-16 | «عمولات المنصة في الحملات تكون على سعر بعد الخصم وليس على سعر الأصلي» |
| M2-17 | «تظهر للبائع في كل مرة يفتح لوحة تحكمه مباشرة نافذة تسويقية» |
| M2-18 | «يقترح فيها رغبة بإنشاء حملة خاصة به … مع انتظار الرد من الأدمن» |

## 2. What exists today (verified in code)

| Piece | Where | State |
|---|---|---|
| Campaign header | `flash_sales` / `App\Models\FlashSale` | Per country; status machine `draft → submission_open → submission_closed → under_review → approved → live → ended / cancelled`; `min_discount_pct` (one value, % only); `eligible_categories` (JSON ids, "selected" only); `eligible_seller_tiers`; `max_products_per_seller`; `max_total_slots`; `commission_override_pct` (analytics only, COMMISSIONS_REPORT §2.6); `is_featured`, `is_exclusive`, `price_drop_required`. |
| Vendor participation | `flash_sale_vendor_invititions`, `FlashSaleService::inviteEligibleVendors()` (filters by categories + seller tier), partner `/flash-sales` (`Partner\FlashSaleController`, `Vendor\FlashSaleSubmissionService`) | Vendor submits `flash_price` per listing; validated `< listing price` and `discount ≥ min_discount_pct`. |
| Submissions | `flash_sale_submissions` | `flash_price`, `original_price`, `calculated_discount_pct`, `reference_price_30d`, `max_quantity_total`, `max_quantity_per_customer`, `quantity_sold`, generated `quantity_remaining`; vendor **or** admin listing. |
| Orders link | `flash_sale_orders` (`FlashSaleOrder`) | Table exists; never written today. |
| Marketer bonus | `flash_sale_marketer_invitations` | Extra commission for invited marketers while live. |
| Jobs | `FlashSaleSchedulerJob`, `TransitionFlashSaleStatusJob` (every 5 min), `FlashSaleAnalyticsJob`, `FlashSaleLiveNotificationJob`, `FlashSaleInviteBulkJob` | Status changes only. |
| Checkout | `CheckoutPricingEngine` | Commission base = `commission_base_unit_price × qty` (line ~516), gross before coupon (decision D1). **Teammate change in progress (approved 2026-12-01):** live flash-sale price becomes the charged `unit_price` and the commission base, `quantity_sold` is incremented and a `FlashSaleOrder` row is written. This plan assumes that change ("FS-LIVE") is merged. |
| Coupons | `carts.coupon_id` (one coupon per order) + `carts.affiliate_promo_code_id` (only when the coupon `is_stackable`) | Coupon `funded_by` platform / vendor / shared (`vendor_share_pct`); split into `vendor_coupon_cost` / `platform_coupon_cost`. Types: %, fixed, free shipping, BOGO. **Note:** the business rule "max 1 platform + 1 vendor coupon" in PROJECT_OVERVIEW is not how the cart stores coupons: there is one coupon slot plus the affiliate code. This plan does not change coupon slots (see §7). |
| Statements | `Vendor\TransactionFeedService`, `PayoutCalculationService` | Sales rows per sub-order; no campaign label. |
| Popups | `paid_ad_slots.shows_popup` (storefront ad popups) | No vendor/marketer dashboard popup. |
| Proposals | `coupon_participation_invitations/requests` (admin invites, participant offers a fee, bank-transfer proof) | Pattern to reuse for M2-18 review states and payment proof. |

## 3. Decisions made in this plan

| # | Decision | Why |
|---|---|---|
| P-1 | `flash_sales` stays the campaign header. In the UI it is renamed "Campaigns / الحملات الترويجية" with a **type**: `price_discount`, `quantity_bundle`, `both`. Old flash sales become `price_discount` (migration default). | No second engine; existing invitations, submissions, analytics, marketer bonus and FS-LIVE checkout keep working. |
| P-2 | Targeting uses one pattern everywhere: `mode ∈ {all, selected, all_except}` + an id list. Applies to categories (nearest-ancestor match), fulfillment models (`fbm`, `fbn`, `cross_dock`, shown as FBP / FBN / FBM per the marketing-fee labels, decision D8 of the marketing-fees plan) and popup audiences. | Client asked for exactly these three modes (M2-16, M2-17, M2-29). |
| P-3 | Commission on campaign lines = commission on the **price actually charged** after the flash price and the quantity offer, before coupons (D1 unchanged). `commission_override_pct` stays analytics-only. | Approved 2026-12-01; keeps D1 for coupons. |
| P-4 | Per-category minimum discount (M2-13) is a child table of the campaign; each row is **% or amount** in the campaign country currency. Resolution: the listing's category, then its nearest ancestor with a row, then the campaign-wide `min_discount_pct` / new `min_discount_amount`. | Category trees are deep; ancestor fallback avoids configuring every leaf. |
| P-5 | Listing opt-in (M2-12) is stored per listing (vendor, marketer and admin listings), not per campaign: "I allow Nawy to discount up to X% / X amount". A campaign can **auto-enrol** opted-in listings in scope. The applied discount = the campaign's target discount, raised to the category minimum, and never above the seller's maximum; a listing whose maximum is below the category minimum is skipped and the seller is notified. Auto-enrolled submissions still go through admin review. | Gives the admin a pool of pre-approved discounts without vendor action each time; vendor keeps a hard ceiling. |
| P-6 | Quantity offers (M2-03) are vendor-defined tiers on the listing (`buy N → x% off`, `buy N → fixed off per unit`, `buy N get M free`). Each offer is `always` or `campaigns_only` (default `always`). A `quantity_bundle` campaign auto-pulls listings with an active offer in scope (submissions with a frozen offer snapshot). Multi-product bundles (different products sold together) are **out of scope** for this phase; the client's examples are all same-product quantities. | Matches the examples; cross-product bundles need a separate catalog object. |
| P-7 | The vendor funds campaign price discounts and quantity offers (they are the seller's price). The platform funds nothing in the price layer unless the admin creates a platform coupon. | Consistent with "commission on discounted price" (the platform already gives up commission on the discount). |
| P-8 | Lock (M2-15) starts at `sale_starts_at` (status `live`) and ends at `ended`/`cancelled`. Locked for the seller: price, compare-at price, status (deactivate/delete), fulfillment model, warehouse, quantity offer, stock **decrease**, product content edits on products they own. Allowed: stock increase. Admin can still edit everything; every admin edit on a locked listing is written to the activity log with the campaign id. | Client rule + admin exception («الادمن يستطيع تغير بيانات المنتج»). |
| P-9 | Statement labelling uses new columns on `order_items` (campaign id, original unit price, campaign discount, quantity-offer discount). Statements and payouts show "Campaign discount — {campaign name}". No new ledger account for price discounts: they reduce the sale amount; they are not a platform expense. | The money never existed; labelling is a reporting concern. |
| P-10 | The dashboard popup (M2-17) shows on **every** dashboard open while the campaign is `submission_open` or `approved`/`live` (countdown to `sale_starts_at` or to `submission_closes_at`), until the seller has submitted at least one listing to that campaign. "Close" hides it for the current session only. Audience: vendors and/or marketers, each `all / selected / all_except`, plus "only sellers with listings in the campaign categories". | Client asked for "every time"; stopping after the seller joins avoids nagging. |
| P-11 | Vendor proposals (M2-18) are a new object that, when accepted, **creates a draft campaign** (`flash_sales.origin = vendor_proposal`, scoped to that vendor only). The fee the vendor offers (fixed, % of campaign sales, or both) is recorded and charged like campaign fees today: fixed part from wallet or deducted on the statement; % part accrued per order line at payout time. Banner requests in the proposal create a linked `paid_ad_bookings` draft using the existing slot pricing models. | Reuses the campaign + ads modules; admin edits the draft before opening it. |
| P-12 | Stacking (see §7): per line at most **one campaign price layer** (flash price, or quantity offer, or both only when the campaign type is `both`), capped by the seller's M2-12 maximum when one exists. Coupons then apply on the post-campaign price as today. Each campaign has `allow_platform_coupons` and `allow_vendor_coupons` (both default true). | Predictable totals; admin can make a campaign "no coupons". |

## 4. User stories

**Admin**
- A1: Create a campaign with type, country, dates, category scope (all / selected / all except), fulfillment scope (all / selected / all except), seller scope (existing tiers + vendors all / selected / all except).
- A2: Set a campaign-wide minimum discount and per-category minimums, each as % or amount.
- A3: Turn on auto-enrolment of opted-in listings with a target discount; see the preview count before opening.
- A4: Configure the popup: image (AR/EN), link (defaults to the campaign's "add products" page), audience, "only sellers with listings in scope".
- A5: Review submissions (manual, auto-enrolled, quantity offers) in one list with a source badge.
- A6: Edit a locked listing during a live campaign (logged).
- A7: Allow/forbid platform and vendor coupons on campaign items.
- A8: Receive vendor proposals, comment, request changes, accept (creates draft campaign) or reject.
- A9: See campaign revenue, discount given, commission taken, units sold, per currency.

**Vendor**
- V1: On listing create/edit, tick "Allow Nawy promotional discounts" and set the maximum (% or amount).
- V2: Add quantity offers to a listing (tiers) and choose always / campaigns only.
- V3: See the campaign popup with countdown, open "Add products" directly.
- V4: Submit listings; the form refuses a discount below the category minimum and shows the minimum per listing.
- V5: While live, see a lock banner on campaign listings; only "increase stock" works.
- V6: See campaign sales on statements labelled with the campaign name and the discount.
- V7: Propose a campaign (fee offer, products, type, start date, days, prices/discounts, banner need + pricing model + placement, notes); follow its status and reply to admin comments.

**Marketer (owner of marketer listings)**
- M1: Same opt-in and maximum on own marketer listings (V1).
- M2: Popup when targeted (V3); submit marketer listings to campaigns.
- M3: Existing flash-sale marketer invitations (extra commission) keep working.

**Customer**
- C1: Sees the campaign price, struck original price and % (T-0103 display already fixed), countdown and campaign badge.
- C2: Sees quantity offer chips on PDP ("Buy 2, save 15%") and the applied saving in cart.
- C3: Pays the campaign price at checkout (FS-LIVE) and sees per-customer limits enforced.

## 5. Data model (additive migrations only)

All new tables use UUID keys like the rest of the schema. Money columns follow the current convention (decimal money via `DecimalMoney` casts, currency = campaign country currency).

**5.1 `flash_sales` — new columns**
| Column | Type | Note |
|---|---|---|
| `campaign_type` | enum `price_discount, quantity_bundle, both`, default `price_discount` | M2-16 |
| `origin` | enum `admin, vendor_proposal`, default `admin` | M2-18 |
| `campaign_proposal_id` | uuid null, FK | M2-18 |
| `category_scope_mode` | enum `all, selected, all_except`, default `selected` when `eligible_categories` not empty else `all` (backfill command) | `eligible_categories` keeps the id list |
| `fulfillment_scope_mode` | enum `all, selected, all_except`, default `all` | |
| `eligible_fulfillment_models` | json null | `fbm`, `fbn`, `cross_dock` |
| `vendor_scope_mode` | enum `all, selected, all_except`, default `all` | ids in `flash_sale_targets` |
| `min_discount_type` | enum `percent, amount`, default `percent` | `min_discount_pct` kept |
| `min_discount_amount` | decimal(12,2) null | |
| `auto_enrol_opted_in` | bool default false | M2-12 |
| `target_discount_type` / `target_discount_value` | enum / decimal null | M2-12 applied discount |
| `allow_platform_coupons`, `allow_vendor_coupons` | bool default true | §7 |
| `lock_listings` | bool default true | M2-15 |
| `popup_enabled` | bool default false | M2-17 |
| `popup_image_en_path`, `popup_image_ar_path`, `popup_link_url` | string null | |
| `popup_vendor_mode`, `popup_marketer_mode` | enum `none, all, selected, all_except`, default `none` | |
| `popup_only_in_scope_sellers` | bool default false | |

**5.2 New tables**
- `flash_sale_category_rules` (`id`, `flash_sale_id`, `category_id`, `min_discount_type` percent|amount, `min_discount_value`, timestamps; unique `flash_sale_id+category_id`) — M2-13.
- `flash_sale_targets` (`id`, `flash_sale_id`, `purpose` enum `vendor_scope, popup_vendor, popup_marketer`, `target_type` vendor|marketer, `target_id`) — the id lists for `selected` / `all_except`.
- `flash_sale_popup_views` (`id`, `flash_sale_id`, `viewer_type`, `viewer_id`, `views_count`, `last_viewed_at`, `clicked_at` null) — analytics only.
- `listing_promo_consents` (`id`, `listing_type` vendor_listing|marketer_listing|admin_listing, `listing_id`, `opted_in` bool, `max_discount_type` percent|amount, `max_discount_value`, `currency`, `updated_by_type`, `updated_by_id`, timestamps; unique `listing_type+listing_id`) — M2-12.
- `listing_quantity_offers` (`id`, `listing_type`, `listing_id`, `min_qty` smallint, `offer_type` enum `percent_off, amount_off_per_unit, free_units`, `value` decimal null, `free_units` smallint null, `availability` enum `always, campaigns_only` default `always`, `is_active`, `valid_from`, `valid_until`, `currency`, timestamps; index `listing_type+listing_id`) — M2-03. Tiers = several rows; the highest `min_qty ≤ cart qty` wins.
- `campaign_proposals` (`id`, `vendor_id`, `country_id`, `currency`, `status` enum `draft, submitted, under_review, changes_requested, accepted, rejected, withdrawn`, `title`, `campaign_type`, `proposed_start_at`, `proposed_days`, `fee_model` enum `fixed, percent_of_sales, both`, `fee_fixed_amount`, `fee_percent`, `needs_banner` bool, `banner_pricing_model` (values of `paid_ad_slots.pricing_model`), `banner_period` enum `weekly, monthly, campaign`, `banner_placement` (free text + optional `paid_ad_slot_id`), `notes`, `admin_reply`, `reviewed_by_admin_id`, `reviewed_at`, `flash_sale_id` null, timestamps).
- `campaign_proposal_items` (`id`, `campaign_proposal_id`, `vendor_listing_id`, `proposed_price` null, `proposed_discount_type`, `proposed_discount_value`, `quantity_offer_snapshot` json null, `max_quantity` null).
- `campaign_proposal_messages` (`id`, `campaign_proposal_id`, `author_type` admin|vendor, `author_id`, `body`, `attachment_path` null, timestamps).

**5.3 `flash_sale_submissions` — new columns**
`source` enum `manual, auto_opt_in, quantity_offer, proposal` default `manual`; `applied_discount_type`/`applied_discount_value`; `quantity_offer_snapshot` json null; `listing_type` (vendor|marketer|admin) + `marketer_listing_id` null (marketer listings can join).

**5.4 `order_items` — new columns (statement labelling)**
`flash_sale_id` null, `flash_sale_submission_id` null, `original_unit_price` null, `campaign_discount_amount` default 0, `quantity_offer_discount_amount` default 0, `quantity_offer_id` null. FS-LIVE may already add part of this; align with the teammate before writing the migration (single migration, no duplicates).

**5.5 `ledger_entries.account_type`** — extend the enum (same pattern as `2026_09_17_023001_extend_ledger_entries_account_type_enum.php`) with `promotion_fee_revenue` for proposal fees.

## 6. Backend

**Services (new or extended)**
- `FlashSaleService` (extend): targeting helpers `inScope(FlashSale, listing)`; `inviteEligibleVendors()` honours fulfillment and vendor scope; `autoEnrol(FlashSale)`; `pullQuantityOffers(FlashSale)`.
- `Promotions\ScopeMatcher` (new, shared): `matches(mode, ids, value, ancestorResolver)` — reused by M2-29 job scoping and M2-06 fee exclusions.
- `Promotions\CampaignDiscountFloor` (new): resolves the minimum for (campaign, category) per P-4.
- `Promotions\ListingPromoConsentService` (new): read/write opt-in; validation that `max ≥ 0`, % ≤ 90.
- `Promotions\QuantityOfferService` (new): CRUD + `bestOfferFor(listing, qty, ?campaign)`.
- `Promotions\CampaignLineResolver` (new): given a cart line returns `{unit_price, original_unit_price, flash_sale_id, submission_id, quantity_offer_id, campaign_discount, quantity_offer_discount}`; called by `CartService` / `CartItemEnrichmentService` and `CheckoutPricingEngine::normalize()` so that the engine's `unit_price` and `commission_base_unit_price` are the post-campaign price. Built on top of FS-LIVE's flash-price lookup, not in parallel to it.
- `Promotions\CampaignLockService` (new): `isLocked(listing)`; used by `Vendor\ListingService` (`updatePrice`, `updateStatus`, `updateShippingMethod`, `delete`), partner listing stock adjust, product update, marketer `ListingController::update/adjustStock`, quantity-offer and consent edits. Throws a validation error with the campaign name and end date.
- `Promotions\CampaignPopupService` (new): `popupsFor(viewer)` (vendor or marketer), applying audience, in-scope filter, "already submitted" rule, status window.
- `Promotions\CampaignProposalService` (new): state machine, messages, `accept()` → draft `flash_sales` row + submissions from proposal items + optional `PaidAdBooking` draft; fee charging via the `CampaignFeeService` pattern (wallet, else statement).
- `Vendor\TransactionFeedService`, `PayoutCalculationService`, `FinancialReportService`: read the new `order_items` columns and print the campaign label.

**Jobs**
- `FlashSaleAutoEnrolJob` — runs when the campaign moves to `submission_open` (and on demand from admin) in chunks of 200.
- `FlashSaleQuantityOfferPullJob` — same trigger for `quantity_bundle` / `both`.
- `FlashSaleSchedulerJob` / `TransitionFlashSaleStatusJob` — on `live`: lock flag becomes effective (computed, no row writes); on `ended`: release, notify sellers.
- `ProposalFeeAccrualJob` (daily) — for accepted proposals with a % fee: accrue `% × campaign line sales` of completed sub-orders into the proposal fee settlement (vendor statement deduction).
- `NotifyCampaignPopupAudienceJob` — optional push/email when a popup campaign opens (reuses `VendorFCMService`).

**Permissions (Spatie, admin)**: reuse `flash_sales.view/create/edit/review_submissions`; add `flash_sales.override_lock`, `campaign_proposals.view`, `campaign_proposals.review`. Partner: vendor team permission `campaigns.manage` (existing team permission pattern in `TeamService`). Marketer: no new permission (own listings only).

## 7. Stacking rules (price layer + coupons)

Order of application per cart line:
1. **Listing price** (`vendor_listings.price`).
2. **Campaign price layer** (`CampaignLineResolver`):
   - `price_discount`: live submission → `flash_price`.
   - `quantity_bundle`: best quantity offer for the line qty (always-on offers apply even without a campaign; `campaigns_only` offers only while a live campaign includes the listing).
   - `both`: flash price, then the quantity offer computed on the flash price.
   - If the seller has an M2-12 maximum, the total campaign discount on the line is capped at that maximum.
   - A listing in two live campaigns at once is refused at submission time (one live campaign per listing).
3. **Commission base** = result of step 2 × qty (P-3). The product-link discount (ProductLinkAttributionService) still applies to the commission after this.
4. **Coupon** (one per order, as today) on the post-campaign subtotal, only on lines whose campaign allows that coupon's funding type (`funded_by = platform` → `allow_platform_coupons`; `vendor` / `shared` → `allow_vendor_coupons`). Ineligible lines are excluded from the coupon's pro-rata allocation; if no line is eligible the coupon is refused with a clear message.
5. **Affiliate promo code** only if the coupon `is_stackable` (unchanged).
6. Loyalty, gift card, shipping, COD fee, tax as today.

BOGO coupons on a line that already has a `free_units` quantity offer: coupon is not applied to that line (prevents double free items).
If the business later moves to two coupon slots (1 platform + 1 vendor), steps 4–5 extend naturally; this plan does not change the cart's coupon storage.

## 8. Money flow & ledger

| Event | Effect | Ledger |
|---|---|---|
| Campaign line sold | Customer pays the campaign price; vendor gross = campaign price × qty; platform commission on that amount | Unchanged `postOrderCapture` group (customer_payment / seller_payable / platform_commission / …). Description gains "campaign {name}" when any line has a campaign. |
| Quantity offer | Same as above (lower gross). `free_units` = unit price 0 for the free units, reported as `quantity_offer_discount_amount`. | Unchanged |
| Refund / return of a campaign line | Refund the amount actually paid for the returned units (campaign price; for quantity offers, recompute the offer on the kept qty and refund the difference, never more than paid). Decrement `flash_sale_submissions.quantity_sold`. | Existing `reversePartialCapture` |
| Cancellation before shipping | Full reversal; `quantity_sold` released. | Existing `reverseOrderCapture` |
| Proposal fixed fee | Charged on acceptance: wallet debit, else statement deduction | Dr `seller_payable` (vendor) / Cr `promotion_fee_revenue`, `reference_type = campaign_proposal_fee` |
| Proposal % fee | Accrued per completed sub-order line of the campaign | Same accounts, `reference_type = campaign_proposal_fee_accrual`, one group per payout run per currency |
| Proposal cancelled by admin before start | Fixed fee refunded to wallet | Reverse group |

Currency: a campaign belongs to one country, so all its amounts are in that country's currency. Reports group by currency and never add amounts across currencies.

## 9. APIs

Storefront (Next.js, `routes/api_customer_v1.php`):
- `GET /listings/{id}` and listing/card resources: add `campaign` `{id, name, type, ends_at, flash_price, original_price, discount_pct}` and `quantity_offers[]` `{min_qty, label, offer_type, value, free_units}`.
- Cart/checkout responses: per item `campaign_discount`, `quantity_offer_discount`, `campaign_name`; coupon error `coupon.not_allowed_on_campaign_items`.
- `GET /campaigns/{id}` (landing page for a campaign: products in scope, countdown).

Partner (web, `routes/partner.php`) and partner API (`routes/api_partner*.php` for `partner_app` later):
- `GET /campaign-popups` (JSON for the dashboard), `POST /campaign-popups/{id}/click`.
- `PUT /listings/{id}/promo-consent`, `GET|POST|PUT|DELETE /listings/{id}/quantity-offers`.
- `GET /flash-sales/{id}/eligible-listings` extended with `min_discount` per listing and `locked`.
- `GET|POST /campaign-proposals`, `GET|PUT /campaign-proposals/{id}`, `POST /campaign-proposals/{id}/submit|withdraw|messages`.

Marketer (web): `GET /campaign-popups`, consent + quantity offers on marketer listings, submit marketer listings.

Admin (web): flash-sales create/edit extended; `GET /flash-sales/{id}/scope-preview` (counts of categories, vendors, opted-in listings); `GET|POST /campaign-proposals…` (`review`, `request-changes`, `accept`, `reject`, `messages`).

## 10. UI per panel

Figma: **"Nawy — Client Notes Dec 2026"**, page *Campaigns (M2-03/12/13/15/16/17/18)*. Frames to be produced by the designer (names proposed, to match in review): `Admin / Campaign form (tabs)`, `Admin / Campaign popup settings`, `Admin / Proposals list + detail`, `Partner / Listing promo consent`, `Partner / Quantity offers`, `Partner / Dashboard popup`, `Partner / Locked listing banner`, `Partner / Propose campaign wizard`, `Storefront / PDP quantity chips`, `Storefront / Campaign landing`. Until frames exist, build with the existing Tailwind 4 admin/partner components.

- **Admin → Campaigns (was Flash Sales)**: tabbed form — *Basics* (type, country, dates), *Targeting* (three scope pickers, each a segmented control All / Selected / All except + tree/multiselect), *Discount rules* (campaign minimum % or amount; per-category table with add row), *Enrolment* (auto-enrol toggle, target discount, preview counts), *Coupons* (two toggles), *Popup* (image AR/EN upload, link, audiences, in-scope toggle, live preview with countdown), *Marketers* (existing invitations). Submissions table gets a Source column and filter. DataTables via `window.initDataTable()`, wrapped in `.table-responsive`.
- **Admin → Campaign proposals**: list (status filter, vendor, country, currency), detail with proposal, items, fee, banner request, message thread, actions.
- **Partner → Listing form**: "Nawy promotions" card (toggle + type + max value, helper text with the strictest category minimum among open campaigns); "Quantity offers" repeater (min qty, offer type, value/free units, availability).
- **Partner → Dashboard**: modal popup with image, countdown (`sale_starts_at` or `submission_closes_at`), CTA "Add products" → `/flash-sales/{id}`; one modal at a time, queue if several.
- **Partner → Flash sales page**: shows per-listing minimum, the lock state, and a "Locked until {date}" banner on listing edit pages; disabled inputs except "Increase stock".
- **Partner → Propose campaign**: 4-step wizard (Type & dates → Products & prices → Fee & banner → Review); list page with statuses and thread.
- **Partner → Statements/Transactions**: campaign column/label.
- **Marketer panel**: popup on dashboard; consent + quantity offers on marketer listings.
- **Storefront**: PDP chips for quantity tiers, cart line "Campaign: {name} −X", campaign landing `/{country}-{lang}/campaigns/{slug}`; RTL respected; mobile first.

## 11. Edge cases

- Listing price changed by admin during live campaign: flash price stays; if the new price ≤ flash price, the submission is auto-ended for that listing (no negative discount).
- Seller lowers stock via an order (sales) — allowed; only manual decreases are blocked. Returns increase stock normally.
- Submission sold out (`quantity_remaining = 0`): line falls back to the regular price; `max_quantity_per_customer` enforced in cart and again at checkout.
- Quantity offer + quantity limit: free units count toward `max_quantity_per_customer`.
- Multi-vendor cart: coupon eligibility per line (§7); quantity offers per listing (not per cart).
- Mixed currencies: one cart = one country = one currency; cross-country campaigns are separate rows.
- Refund of part of a quantity offer (buy 3 get 1 free, return 1): refund recomputed so the customer never gets more back than paid; documented in the refund breakdown.
- Campaign cancelled while orders pending: orders keep the price they were placed at; `order_items` keep the label.
- Opted-in seller raises price after enrolment but before live: applied flash price recalculated at approval; if it violates the seller maximum the submission returns to the seller.
- Popup for a vendor suspended or with unsigned contract: not shown (the contract gate runs first).
- Proposal accepted but vendor wallet empty: fixed fee posted as a statement deduction (existing `markPaidViaStatement` pattern).
- Lock during admin listing (platform as seller): admin is not locked.

## 12. Acceptance criteria

1. A campaign with type `both`, categories "all except Grocery", fulfillment "selected FBN" invites only FBN-capable vendors with listings outside Grocery.
2. A submission with 8% discount is refused when its category minimum is 10%; with a 15 AED amount minimum a 10 AED discount is refused; the error names the category and minimum.
3. A listing opted in with max 20% is auto-enrolled at the campaign target 15%; a listing with max 5% is skipped when the category minimum is 10% and the seller gets a notification.
4. During `live`, a vendor cannot change price, status, fulfillment model, quantity offers, or decrease stock (server-side, also via API); increasing stock works; admin edit works and is logged.
5. A cart line in a live campaign is charged the campaign price; commission on that line = rule rate × campaign price × qty (verified against `order_items.commission_amount`).
6. Buy 2 at 15% off: cart shows the saving, order item shows `quantity_offer_discount_amount`, vendor payout uses the discounted gross.
7. A platform coupon is refused on campaign-only carts when `allow_platform_coupons = false`; allowed lines still get it.
8. The vendor statement and payout detail show "Campaign discount — {name}" on campaign lines.
9. The popup shows on every dashboard load for targeted vendors until they submit a listing; not shown to excluded vendors or to vendors with no listings in scope when that toggle is on.
10. A vendor proposal goes submitted → changes requested → submitted → accepted, creates a draft campaign with its products, and the fixed fee appears on the vendor statement.
11. No report sums AED and SAR together.

## 13. Browser QA cases (local, test accounts)

1. Admin: create a `both` campaign for UAE with each scope mode; save; reopen — values persist.
2. Admin: per-category minimum rows (% and amount); partner submission below/above minimum.
3. Partner: opt-in on listing create; admin auto-enrol preview count; run enrol; submission appears with source "Auto".
4. Partner: add quantity tiers; storefront PDP shows chips (AR and EN, mobile and desktop); add 2 to cart → saving shown.
5. Move campaign to live (status action); partner listing edit shows lock banner; try price change (blocked), increase stock (ok); admin edits price (ok, activity log entry).
6. Checkout as test customer: pay with card test mode / COD; verify order items, commission and vendor payout preview.
7. Coupons: platform coupon with campaign coupons disabled → error; vendor coupon allowed.
8. Popup: login as targeted vendor (shows, countdown ticks), excluded vendor (absent), marketer (shows when marketer audience set); click CTA lands on add-products.
9. Proposal: vendor wizard submit; admin requests changes; vendor resubmits; admin accepts; draft campaign visible; statement shows fee.
10. Return one unit of a quantity-offer order; refund amount correct; `quantity_sold` decremented.

## 14. Dependencies

- **FS-LIVE** (teammate, in progress): flash price charged at checkout, `quantity_sold`, `FlashSaleOrder` rows. Everything in §7 builds on it; coordinate `order_items` columns.
- T-0103 price display (done).
- `ScopeMatcher` is shared with M2-29 and M2-06 — build it once here (or in M2-29 if that ships first).
- Ads module (`paid_ad_slots`, `PaidAdBooking`) for proposal banners.
- `CampaignFeeService` statement-deduction pattern for proposal fees.

## 15. Risks

- **Checkout regression**: price layer touches `CartService`, `CartItemEnrichmentService`, `CheckoutPricingEngine`, refunds. Mitigation: one resolver used everywhere, Checkout/Coupon/Refund feature suites + new scenario tests before merge.
- Lock enforcement scattered across many write paths (web, partner API, partner_app, marketer panel, bulk import). Mitigation: enforce in services and a model `updating` guard for the locked columns.
- Rename "Flash sales → Campaigns" confuses existing docs and translations; keep route names, change labels only.
- Auto-enrol at scale (thousands of listings) — chunked job, idempotent.
- Commission drop on campaign lines is a revenue change for the platform (approved).

## 16. Estimate (dev-days)

| Part | BE | FE | QA | Design |
|---|---|---|---|---|
| M2-16 targeting + type + ScopeMatcher + commission verification | 3 | 2 | 1 | 0.5 |
| M2-13 per-category minimum (% / amount) | 1.5 | 1 | 0.5 | — |
| M2-12 listing opt-in + auto-enrol | 2.5 | 2 | 1 | 0.5 |
| M2-15 lock + statement labels | 3 | 1.5 | 1 | 0.25 |
| M2-17 dashboard popup (vendor + marketer) | 2 | 2 | 1 | 0.75 |
| M2-03 quantity offers + bundle campaign + cart/checkout/refund | 5 | 4 | 2 | 1 |
| M2-18 vendor proposals + admin review + fees | 3 | 3 | 1.5 | 1 |
| **Total** | **20** | **15.5** | **8** | **4** |

≈ 47.5 dev-days. Delivery in four phases: P1 (M2-16, M2-13, M2-15) → P2 (M2-12, M2-17) → P3 (M2-03) → P4 (M2-18).

## 17. Open questions for the client (only what is undecided)

1. **M2-03 bundles across different products** ("buy shampoo + conditioner together"): needed now, or same-product quantity offers only for this phase?
2. **M2-18 fee as % of sales**: is the % taken on the campaign sales after discount (our default) and deducted from the vendor statement, or must the vendor prepay an estimate?
3. **M2-12 for marketers**: may a marketer's own listing (marketer listing price) be discounted by Nawy campaigns the same way, or only vendor listings? (Default in this plan: yes, both.)
