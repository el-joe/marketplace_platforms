# M2-06 — Marketing fees on FBM / FBN / FBP with "all except"

Task T-0807. Written 2026-12-01. Includes the audit the tester left "under verification".

## 1. Goal and client wording

Both the fixed and the variable marketing fees must apply to all three fulfillment types, with an option to apply to all types **except** some.

> «رسوم التسويق : سواء الرسوم الثابته او الرسوم المتغيرة … تطبيق على الانواع الثلاثة … ايضا يكون هناك تطبيق على الانواع باستثناء»

## 2. Audit of `MarketingFeeService` (code read 2026-12-01)

Naming used in this module (decision D8 of the marketing-fees plan, enum `MarketingFeeType`): **FBM = `cross_dock`**, **FBN = `fbn`**, **FBP = `fbm`** (vendor ships). Unknown listing models bill as FBP.

| Check | Result | Evidence |
|---|---|---|
| Where the fee is charged | On **marketer campaigns only** (vendor / agency pays the platform), at campaign creation, on the campaign base. Not on ordinary orders. | `MarketerCampaignQuoteService::feeFor()`; stored on `marketer_campaigns.marketing_fee_fixed/variable/total`; shown in `Vendor\TransactionFeedService::fetchCampaignFees()` and deducted in `PayoutCalculationService` (~L272). |
| Fee base | Max Commission Budget; for an unlimited campaign the influencers' fixed total. | QuoteService docblock. |
| Campaigns allowed for all three types | **Works.** `DEFAULT_ALLOWED_FULFILMENT_MODELS = ['fbn','fbm','cross_dock']`; an environment with a stored `marketer_campaign_allowed_fulfilment_models` setting must include `cross_dock`. | `MarketerCampaignService` L69, L155 |
| Fixed part per type | **Works for all types, but cannot be restricted.** One row per country (`fixed_amount` + `fixed_percentage`), applied to every product, classified and travel campaign. | `MarketingFeeCountrySetting`, `calculate()` |
| Variable part per type | **Works.** Per country × category × type, nearest-ancestor fallback; admin form has "apply to all three types" (upserts three rows). | `MarketingFeeCategorySetting::forCategory()`, `MarketingFeeController::updateVariable()`; test `test_each_fulfilment_type_uses_its_own_variable_rule` |
| Variable "all except" | **Partly possible by hand**: save for all types, then save an explicit 0/0 row for the excluded type (a 0 row stops the ancestor fallback because `forCategory()` returns the first row found). No UI wording, easy to get wrong. | `forCategory()` returns the first matching row |
| Fixed "all except" | **Missing.** | — |
| Classified / travel | Variable part per country × vertical; fixed part from the country row. | `calculateForVertical()` |
| Calculator page | Supports FBM / FBN / FBP. | `MarketingFeeController::calculate()` |
| Tests | `MarketingFeeServiceTest` (7 cases), `AdminMarketingFeesPageTest`, `MarketingFeeReportServiceV3Test`, `OptionalCampaignBudgetTest`. | `tests/Feature` |

**Conclusion:** fees already apply to all three types (variable per type, fixed to everything). The missing parts are (a) an explicit **exclusion** control for the fixed fee and (b) a clear "all except" option for the variable fee instead of the manual 0-row trick.

## 3. Decisions

| # | Decision |
|---|---|
| D1 | Fixed fee row per country gets a type scope: `applies_to_mode` (`all`, `selected`, `all_except`) + `applies_to_types` (subset of fbm/fbn/fbp). Default `all` → current behaviour unchanged. A product campaign whose type is not covered pays no fixed fee. Classified and travel campaigns are not fulfillment-typed: they keep paying the fixed fee (separate toggle `applies_to_verticals`, default all three). |
| D2 | Variable fee form: the "apply to all three types" checkbox becomes a segmented control **All / Selected / All except**. "All except X" writes rows for the other types and an explicit **excluded** row for X (new `is_excluded` flag, value 0) so the ancestor fallback cannot leak a parent fee into the excluded type. |
| D3 | The existing-rules list shows the type badge and "excluded" state; the calculator explains which rows applied. |
| D4 | Reuse the shared `ScopeMatcher` (PROMO-ENGINE) for the mode logic. |

## 4. User stories

- **Admin**: set the fixed fee to apply to "all except FBN"; set a category variable fee for "all except FBP"; check with the calculator.
- **Vendor**: sees the fee lines on the campaign quote and statement as today; excluded types show 0.
- **Marketer / Customer**: none.

## 5. Data model (additive)

- `marketing_fee_country_settings`: `applies_to_mode` enum default `all`, `applies_to_types` json null, `applies_to_verticals` json null.
- `marketing_fee_category_settings`: `is_excluded` bool default false.

## 6. Backend

- `MarketingFeeService::calculate()`: fixed part = 0 when the type is outside the country row's scope; variable part: an `is_excluded` row returns 0 (and stops fallback).
- `calculateForVertical()`: fixed part honours `applies_to_verticals`.
- `MarketingFeeController::updateFixed/updateVariable`: validation for modes; transaction for multi-row writes.
- Tests: new cases for fixed all-except, variable all-except with ancestor, classified unaffected.
- Permission: existing `marketer_commission_settings.view/manage`.

## 7. Money flow & ledger

Unchanged mechanics: fee snapshotted on the campaign, paid from wallet or deducted on the statement (`CampaignFeeService`), reported by `MarketingFeeReportService`. Amounts per country currency; reports never add currencies.

## 8. APIs

Admin web only: `PUT /marketing-fees/fixed` (+ mode fields), `PUT /marketing-fees/variable` (+ mode), `POST /marketing-fees/calculate` (response adds `applied_rows`).

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Finance settings*: `Admin / Marketing fees — scope controls`. Segmented control All / Selected / All except + type chips (FBM, FBN, FBP) on both the fixed and variable cards; "Excluded" badge in the rules table.

## 10. Edge cases

- Existing campaigns keep their snapshotted fee (no recalculation).
- Category with an excluded row for FBN and a parent with an FBN fee: child FBN pays 0 (exclusion wins).
- Setting the fixed fee to "selected: none": treated as validation error (use 0 values instead).

## 11. Acceptance criteria

1. Fixed fee "all except FBN": FBN listing campaign quote shows fixed 0; FBM and FBP show the fixed fee.
2. Variable "all except FBP" on a parent category: child FBP campaign pays 0 variable, child FBN pays the parent fee.
3. Classified and travel campaigns unchanged unless `applies_to_verticals` excludes them.
4. All existing marketing-fee tests still pass.

## 12. Browser QA

Admin marketing fees page (AR/EN): set each mode; use the calculator for each type; create a test campaign per type in the partner panel and read the quote and the statement line.

## 13. Dependencies

`ScopeMatcher` (PROMO-ENGINE or M2-29, whichever ships first). Otherwise independent — good first item.

## 14. Risks

Low. Main risk is confusing "FBM/FBP" labels versus listing values; the UI must keep the D8 labels everywhere.

## 15. Estimate

BE 1.5 · FE 1 · QA 0.5 · Design 0 → **3 dev-days**.

## 16. Open questions for the client

None. (Should the client want marketing fees charged on **ordinary orders** too, not only marketer campaigns, that is a new fee and would be raised separately.)
