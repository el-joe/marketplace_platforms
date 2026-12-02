# M2-01 — Open Affiliate Pool (السوق المفتوح للتسويق بالعمولة)

Task T-0801. Written 2026-12-01.

## 1. Goal and client wording

Vendors publish products into an **offers market** with a commission %, free samples and ready-made ad materials; marketers browse it, pick what fits their audience and instantly get a tracking link / QR / discount code. The vendor's stock must never fall below an admin-set minimum.

> «يضع البائع منتجه في "سوق العروض" ويحدد نسبة العمولة … يولد رابطاً أو كود خصم فورياً»
> «الانتباه الى المخزون لدى البائع لا يقل عن المحدد من جانب الأدمن»

## 2. What already exists (verified)

| Piece | Where | Use for the pool |
|---|---|---|
| Campaigns open to all affiliates/brokers | `marketer_campaigns.open_to_affiliates`; `MarketerCampaignService::joinOpenCampaign()` creates + accepts an invitation (referral code, link, QR) | **Core of the pool.** No marketer-side route or page calls `joinOpenCampaign()` today, so there is no way to browse/join. |
| Vendor commission % on listing | `vendor_listings.affiliate_commission_percentage`, `influencer_commission_percentage` (min from settings `min_affiliate_commission_percentage`, seeded 5) | Stored but not read by the commission calculation (COMMISSIONS_REPORT §2.4). v3 `MarketerCommissionCalculator` takes the affiliate % from the marketer's profile rule. |
| Sample quotas | `vendor_listings.affiliate_sample_quota`, `influencer_sample_quota`; `CampaignSampleService` (plan, reserve, dispatch, commission on samples) | Free samples. |
| Min stock | `categories.min_stock_for_campaign` (default 10), `MonitorCampaignStockJob` (hourly) pauses below, resumes above, ends at 0; `MarketerCampaignService::checkStockAndUpdateStatus()` | Admin min-stock guard. |
| Budget & fees | `max_commission_budget` (optional, unlimited needs `ends_at`), `MarketingFeeService` campaign fee, `CampaignSaleRecorder` budget guard | Unchanged. |
| Promo codes | `affiliate_promo_codes` (`marketer_id`, `code`, type/value…), applied via `POST /cart/promo-code` | No creator in code; codes are not tied to a campaign/listing. |
| Approval | `pending_admin` → approve / auto-approve (`ProcessCampaignAutoApproveJob`) | Pool offers go through it. |

So the pool is mostly a **marketplace view + claim flow** over open campaigns, plus three gaps: vendor-set commission %, campaign-scoped discount codes, and ad materials.

## 3. Decisions

| # | Decision |
|---|---|
| D1 | A pool **offer** is a `marketer_campaigns` row with `open_to_affiliates = true` and new `listed_in_pool = true`. No new campaign table. |
| D2 | The vendor sets the **offer commission %** on the offer (prefilled from `affiliate_commission_percentage`). It must be ≥ the admin minimum (existing setting) and becomes the rate for every marketer who claims it, overriding the marketer's profile rule for this campaign. Brokers' fixed part from their profile is not added on pool offers (one clear rate per offer). |
| D3 | Claiming = `joinOpenCampaign()`; instant, no vendor approval per marketer. Claim allowed only if the marketer's job scope allows the category (M2-29) and the marketer is in the offer's country. |
| D4 | The **discount code** is generated on claim as an `affiliate_promo_codes` row tied to the invitation and limited to the offer's listing. If the vendor set a buyer discount on the offer, the code carries it (vendor-funded); otherwise the code is attribution-only (0 discount). |
| D5 | **Min-stock guard** = max(`categories.min_stock_for_campaign` on the nearest category, new country setting `affiliate_pool_min_stock`) + stock reserved for undispatched samples. Below it: offer hidden from the pool, campaign paused (existing job), claimed marketers notified; new claims blocked. Listing at the limit cannot be published to the pool. |
| D6 | **Samples**: a marketer may request a free sample when claiming if the offer has quota left (`affiliate_sample_quota`); vendor approves/declines in the partner panel; dispatch via existing sample flow. **Materials**: vendor uploads images/videos/captions to the offer; marketers download them. |
| D7 | Pool offers need admin approval once (existing `pending_admin` + auto-approve window). |

## 4. User stories

- **Admin**: set country min pool stock; see pool offers list (filters: country, category, status, commission); approve/reject offers; set min commission % (existing setting); pause an offer; see claims and sales per offer per currency.
- **Vendor**: "Publish to offers market" from a listing: commission %, optional buyer discount %, sample quota, materials, optional budget/end date; see claims, sample requests, sales, commission paid; pause/resume.
- **Marketer (affiliate/broker; influencer see Q1)**: browse pool (filters: category, commission %, price, has samples, newest; sort: highest commission, best-selling, newest); open offer, download materials, "Claim" → gets link, QR and code at once; request sample; see claimed offers in "Active campaigns".
- **Customer**: uses the link/QR (attribution) or the code at cart (discount if any); sees normal price/discount.

## 5. Data model (additive)

- `marketer_campaigns`: `listed_in_pool` bool default false; `offer_commission_rate` decimal(5,2) null; `offer_buyer_discount_type` enum percent|amount null; `offer_buyer_discount_value` decimal null; `pool_published_at` null; index (`listed_in_pool`, `status`, `country_id`).
- `affiliate_promo_codes`: `marketer_campaign_invitation_id` null FK, `marketer_campaign_id` null FK, `vendor_listing_id` null, `funded_by` enum vendor|platform default vendor.
- New `marketer_campaign_materials` (`id`, `marketer_campaign_id`, `type` image|video|text|file, `path` null, `caption_ar`, `caption_en`, `sort_order`, timestamps).
- New `marketer_campaign_sample_requests` only if `marketer_campaign_samples` cannot hold `requested` / `declined` statuses; prefer adding those statuses to the existing table (check enum first).
- Setting rows: `affiliate_pool_min_stock` per country (settings table, existing `setting()` helper).

## 6. Backend

- `Marketer\AffiliatePoolService` (new): `browse(Marketer, filters, sort)` (query over open+listed campaigns in marketer country, job-scope filter, stock guard, eager loads); `publish(VendorListing, data)` → `createCampaign()` with pool flags; `claim(campaign, marketer, wantsSample)` → `joinOpenCampaign()` + code creation + optional sample request.
- `MarketerCommissionCalculator::compute()`: when `campaign.offer_commission_rate` is set, use it for affiliate/broker (and for pool influencers if Q1 = yes, via `perSale = true`). Source label `offer_rate`.
- `CartController::applyPromoCode` / `CheckoutController`: code tied to a listing applies only to that listing's line; attribution to the invitation is recorded like a referral click (priority over last click).
- `MarketerCampaignService::checkProductStock()`: use the D5 threshold.
- Jobs: existing `MonitorCampaignStockJob`; new `NotifyPoolOfferPausedJob`.
- Permissions: admin `marketers.view` / `marketers.manage` (existing); partner team permission `marketer_campaigns.manage` (existing pattern); marketer guard only.

## 7. Money flow & ledger

Same as any campaign: conversion created by `CampaignSaleRecorder` at the offer rate on the basis "item price excl. VAT after discounts"; approved after return window; `MarketerCommissionPostingService` posts Dr `seller_payable` (vendor) / Cr `marketer_payable` (net) / Cr `platform_commission` (commission fee). Campaign marketing fee charged at publish via `MarketingFeeService` (fixed + variable by fulfillment type). Buyer discount from a code = vendor-funded coupon cost (`vendor_coupon_cost` on the sub-order). Refund/cancel → `MarketerConversionReversalService` reverses; budget freed. Samples: existing sample commission/statement logic. All per campaign currency (offer country); no cross-currency totals.

## 8. APIs

Marketer web (`routes/marketer.php`): `GET /pool`, `GET /pool/{campaign}`, `POST /pool/{campaign}/claim`, `GET /pool/{campaign}/materials/{material}/download`. Marketer API (`routes/api_marketer.php`) mirrors them for a future app.
Partner: `GET /listings/{listing}/pool-offer`, `POST /listings/{listing}/pool-offer`, `PUT /pool-offers/{campaign}`, `POST /pool-offers/{campaign}/materials`, `POST /sample-requests/{id}/approve|decline`.
Admin: `GET /marketer-campaigns?pool=1` filter, setting field on marketer settings page.
Storefront: none new (codes use `POST /cart/promo-code`).

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers*: frames `Marketer / Offers market grid`, `Marketer / Offer detail + claim sheet`, `Partner / Publish to offers market`, `Admin / Pool offers`.
- Marketer: card grid (image, title, price, commission % badge, sample badge, stock state), filter bar, sort; detail page with materials and Claim button; after claim a sheet with link, QR, code and copy/share buttons (WhatsApp).
- Partner: "Offers market" tab on listing page; offers list with claims/sales; sample requests inbox.
- Admin: pool filter on marketer campaigns; min-stock setting per country.

## 10. Edge cases

- Stock falls below guard after claims: offer paused for everyone; links still resolve but show "temporarily unavailable"; no commission on orders placed while paused (line not purchasable).
- Vendor changes commission % after claims: not allowed while active; vendor must end and republish (keeps conversions consistent).
- Budget exhausted: campaign done (existing), codes deactivated.
- Same marketer claims twice: returns existing invitation (existing idempotency).
- Code used with another coupon: only if that coupon `is_stackable` (existing rule).
- Return/refund after commission released: existing reversal rules (paid-out commissions cannot be reversed; flagged).
- Marketer in another country: not shown, claim refused.

## 11. Acceptance criteria

1. Vendor publishes a listing at 15% with 3 samples and 2 materials; after admin approval it appears in the pool for marketers of that country whose job scope covers the category.
2. Claim returns link, QR and code in one step; a test order via the code credits that marketer at 15% of the line basis.
3. A listing whose stock is below the guard cannot be published; a live offer dropping below is hidden and paused within one job run.
4. Commission below the admin minimum is refused.
5. Sample request → vendor approve → dispatched; quota decrements.
6. Pool sorts by highest commission and best-selling correctly.

## 12. Browser QA

1. Partner: publish offer (AR/EN, mobile). 2. Admin: approve. 3. Marketer: browse, filter, sort, claim, copy code. 4. Storefront: apply code, checkout test order (COD). 5. Admin: run conversion approval job locally; marketer wallet pending shows amount. 6. Partner: reduce stock below guard (before campaign lock rules apply — pool offers are not promo-engine campaigns) → offer hidden. 7. Sample request round trip.

## 13. Dependencies

M2-29 job scoping (claim eligibility), existing marketer v3 engine, `CampaignSampleService`. Independent of PROMO-ENGINE except shared stacking rules for codes.

## 14. Risks

- Override of profile rule by offer rate changes payouts for marketers with higher personal rates — communicate; rate is visible before claim.
- Promo codes without per-customer limits could be abused: default `usage_limit_total` null, per-customer 1 — reuse coupon checks.

## 15. Estimate

BE 6 · FE 5 · QA 2 · Design 1.5 → **14.5 dev-days**.

## 16. Open questions for the client

1. May **influencers** also claim pool offers and be paid the offer % per sale (instead of their usual fixed fee per campaign)? Default if no answer: affiliates and brokers only, as today.
2. Should a pool code always give the **buyer a discount** (and if so, who funds it — vendor by default), or may the vendor publish attribution-only codes?
