# Task Breakdown

Statuses: PENDING · IN_PROGRESS · BLOCKED · REVIEW · TESTING · COMPLETED. Live status is tracked in [PROGRESS.md](PROGRESS.md); this file holds the definition of each task.
Wave 1 = bounded, well-specified items being implemented now. Wave 2 = large features that need a short client spec before code (see "Blocked on" column).

## EPIC 01 — Defect fixes (Wave 1)

| Task | Title | Req | Type | Priority | Cx | Affected (after audit) | Acceptance criteria | Tests |
|---|---|---|---|---|---|---|---|---|
| T-0101 | Fix document-types Edit/New modal | M2-32 | FE | P0 | S | `backend/resources/views/admin/vendor-document-types/index.blade.php` | Both buttons open modal; create + update persist | Browser check + store/update feature test |
| T-0102 | RTL side drawer opens from the right | M1-13 | FE | P1 | S | storefront mobile header/drawer | Arabic: right; English: left | tsc + manual |
| T-0103 | Correct struck-through price and discount % | M2-14 | FE/API | P0 | S | product card + PDP price components / listing resource | No struck price when equal; % shown when discounted | tsc + resource test if backend change |
| T-0104 | Mobile "Categories" tab shows categories | X-01 | FE | P1 | S | bottom nav / category route | Categories list visible | manual |
| T-0105 | `/egy-en` homepage renders | X-03 | FE/BE | P1 | S | homepage page-builder lookup | EN homepage renders content | manual |
| T-0106 | Deals page lists deal products | X-05 | FE/BE | P1 | S | `/deals` page + API | Deal products visible | manual/API |
| T-0107 | Marketer invitation links use configured domain | X-02 | BE | P1 | S | invitation URL builder | No hardcoded hosts | feature test |
| T-0108 | Brand create with logo in one step | M2-24 | FE/BE | P1 | S | admin brands create/store | Logo saved on create | feature test |

## EPIC 02 — Contracts (Wave 1)

| Task | Title | Req | Type | Pri | Cx | Acceptance | Tests |
|---|---|---|---|---|---|---|---|
| T-0201 | Signup shows latest published applicable version | M2-30 | BE | P0 | M | v4 shown/signed, legacy all-country scope applies | Contracts feature tests |
| T-0202 | Restrict signing page to registered countries (server-side) | M2-30 | BE/SEC | P0 | S | Other-country text refused (403/404) | feature test |
| T-0203 | Mandatory re-sign gate for all affected vendors | M2-31 | BE | P0 | M | Publishing applies to every in-scope active vendor; idempotent backfill command | feature test |
| T-0204 | "View contract text" button in history (vendor + admin views) | M2-26 | FE/AUTH | P1 | S | Opens exact signed version; owner-only | feature test |

## EPIC 03 — Payments & checkout (Wave 1)

| Task | Title | Req | Type | Pri | Cx | Acceptance | Tests |
|---|---|---|---|---|---|---|---|
| T-0301 | COD settings: min wallet balance + non-receipt fee (per country) | M1-03 | DB/BE/FE | P1 | S | Settings saved in payment-gateways admin | feature test |
| T-0302 | Enforce COD wallet minimum at checkout + payment-methods API | M1-03 | BE/API | P1 | M | COD refused below min, reason exposed | feature tests (both paths) |
| T-0303 | Admin "deduct non-receipt fee" action (idempotent, ledger) | M1-03 | BE/FE | P1 | M | Deducts once; ledger entry | feature test |
| T-0304 | Product "COD only" flag + checkout restriction | M1-12 | DB/BE/API/FE | P1 | M | COD-only cart offers only COD | feature tests |
| T-0305 | Vendor chooses fulfillment model on listing create | M2-28 | FE/BE | P2 | S–M | Selectable among allowed models | feature test |
| T-0306 | Storefront checkout respects new flags | M1-03, M1-12 | FE | P1 | S | Message shown / methods hidden | tsc |

## EPIC 04 — Admin & partner panel UX (Wave 1)

| Task | Title | Req | Type | Pri | Cx | Acceptance | Tests |
|---|---|---|---|---|---|---|---|
| T-0401 | Export on FBN storage fees, FBN inbound, wishlists | M1-05 | FE/BE | P1 | S | Buttons work; files download | feature test of export routes |
| T-0402 | PDF export format | M1-05 | FE/BE | P2 | S | PDF (or print view) available | manual |
| T-0403 | Images on packaging requests and returns | M1-06 | FE | P2 | S | Images visible | view test / manual |
| T-0404 | Per-vendor permission to edit standard size chart | M2-27 | DB/BE/FE | P2 | S–M | Enforced in partner size guides | feature test |
| T-0405 | Admin-defined document types reach vendors | M2-08 | BE | P1 | S | New type visible in vendor documents tab | feature test |

## EPIC 05 — Storefront UX (Wave 1)

| Task | Title | Req | Type | Pri | Cx | Acceptance |
|---|---|---|---|---|---|---|
| T-0501 | Remove "prefer not to say" gender | M1-08 | FE | P1 | S | Only male/female in form |
| T-0502 | Size selector on product page for abayas | M2-34 | FE/BE | P2 | M | Size picked on PDP (if sizes are variants) |

## EPIC 06 — Warranty & vouchers (Wave 1)

| Task | Title | Req | Type | Pri | Cx | Acceptance |
|---|---|---|---|---|---|---|
| T-0601 | Warranty provider (vendor) in admin + partner warranty list | M2-23 | BE/FE | P1 | M | Vendor shown; vendor sees own warranty sales |
| T-0602 | Customer "My warranties" API + profile page | M2-23 | API/FE | P1 | M | Own records, remaining period, coverage |
| T-0603 | Voucher/gift card image + barcode | M2-19 | DB/BE/FE | P2 | M | Upload image; barcode rendered; customer sees both |

## EPIC 07 — Promotions & campaigns engine (Wave 2)

| Task | Title | Req | Cx | Blocked on |
|---|---|---|---|---|
| T-0701 | Listing opt-in to Nawy promotions + max allowed discount (amount/%) | M2-12 | M | Spec sign-off of combined flow |
| T-0702 | Per-category minimum discount (amount or %) in campaigns | M2-13 | M | T-0701 |
| T-0703 | Campaign targeting: categories / fulfillment model / type (all, selected, all-except) | M2-16 | M | — (can start) |
| T-0704 | Verify & enforce commission on discounted price in campaigns | M2-16 | S | — (audit first) |
| T-0705 | Campaign lock: no edits / stock decrease during campaign; statement labels | M2-15 | M | T-0703 |
| T-0706 | Vendor dashboard campaign popup with countdown and targeting | M2-17 | M | T-0703 |
| T-0707 | Vendor campaign proposal + admin review | M2-18 | L | client spec of fields/pricing |
| T-0708 | Quantity tiers / bundles on listings + admin "buy more save more" campaign | M2-03 | L | stacking rules with coupons |
| T-0709 | Cart upsell of Nawy Option products | M1-01 | L | Definition of "Nawy Option" |

## EPIC 08 — Marketers & affiliates (Wave 2)

| Task | Title | Req | Cx | Blocked on |
|---|---|---|---|---|
| T-0801 | Open affiliate pool (vendor offers, marketer claim → link/code, min-stock guard) | M2-01 | XL | Spec: samples, approval, min-stock source |
| T-0802 | Tiered commission per category (% and per-unit), period evaluation, bonuses | M2-02 | XL | Spec of combination + homepage feature |
| T-0803 | Classified commission split per classified category | M2-04 | M | — |
| T-0804 | Marketer list of classified items sorted by commission / sales / category | M2-05 | M | T-0803 |
| T-0805 | Link/barcode commission per section + classified barcodes | M2-22 | M | — |
| T-0806 | Enable Influencer job + section scoping (all / except / selected) | M2-29 | M | Answer to client's question |
| T-0807 | Marketing fees apply to FBM/FBN/FBP with exclusions | M2-06 | M | Audit result |

## EPIC 09 — Catalog & fulfillment rules (Wave 2)

| Task | Title | Req | Cx | Blocked on |
|---|---|---|---|---|
| T-0901 | Category scopes (Nawy Option / General / Global) + filter + sort | M1-11 | L | Definition of Nawy Option |
| T-0902 | Homepage entries (celebrity stores, Global, classifieds) + admin toggles | M1-07 | M | T-0901 for Global |
| T-0903 | FBN inbound processing fee with monthly free window | M1-04 | M | Fee basis |
| T-0904 | FBN minimum accepted price / vendor bears delivery fee | M2-07 | M | Which alternative |
| T-0905 | Duplicate category cleanup | X-04 | S | Admin data task |

## EPIC 10 — AI features (Wave 2)

| Task | Title | Req | Cx | Blocked on |
|---|---|---|---|---|
| T-1001 | AI provider integration (replace MockAiProvider) | M2-09 | M | Provider + API key + budget |
| T-1002 | AI write/translate buttons in panel forms | M2-09 | L | T-1001 |
| T-1003 | Image search (embeddings + similar products) | M1-09 | XL | T-1001 / vector store choice |
| T-1004 | Virtual try-on on storefront | M2-10 | XL | Provider credits |
| T-1005 | Shopping assistant, auto-categorisation, smart pricing | M2-35 | XL | T-1001 |

## EPIC 11 — Platform (Wave 2)

| Task | Title | Req | Cx | Blocked on |
|---|---|---|---|---|
| T-1101 | Admin trash bin (soft-deleted models, retention, restore warnings) | M2-25 | XL | Whitelist of restorable entities |
| T-1102 | In-store purchases + loyalty points | M1-02 | XL | Full spec |

## EPIC 12 — Client / developer questions

| Task | Req | Action |
|---|---|---|
| T-1201 | M1-10 | Ask for category name / screenshot |
| T-1202 | M2-11 | Ask for banner name + country |
| T-1203 | M2-20 | Developer answer (see IMPLEMENTATION-DECISIONS) |
| T-1204 | M2-21 | Ask for screen URL + country |
| T-1205 | M2-33 | Developer answer on external links in page builder |
| T-1206 | M2-29 | Developer answer on job sections vs fixed influencer commissions |

## EPIC 13 — QA

| Task | Title |
|---|---|
| T-1301 | Run affected feature suites (Contracts, Checkout, Coupon, Fbn, Marketer) for regressions |
| T-1302 | Browser verification of Wave-1 UI changes |
| T-1303 | Update TEST-REPORT.md |
