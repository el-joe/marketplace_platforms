# Progress Tracker

Last update: 2026-12-01. Wave 1 code complete and browser-verified except the items listed under "Not verified" in TEST-REPORT.md.

Legend: **COMPLETED** = implemented and verified in a browser. **TESTING** = implemented, static checks pass, browser check pending. **BLOCKED** = waiting on a client decision, data or access.

## Wave 1

| Task | Req | Status | What changed / evidence |
|---|---|---|---|
| T-0101 | M2-32 | COMPLETED | Modal script read `dt_code`, inputs render `dt-code` → fixed in `admin/vendor-document-types/index.blade.php`. Browser spec written. |
| T-0405 | M2-08 | TESTING | No code needed: vendor documents tab already reads active types from DB; a new type gets an "optional" requirement per country. |
| T-0102 | M1-13 | COMPLETED | Drawer opens right in Arabic / left in English. Verified in browser + Playwright. |
| T-0103 | M2-14 | COMPLETED | `ListingQueryService::strikeThroughPrice()` (old price only when > current) + `Price.tsx` + product page. Verified: 1,199 / ~~1,499~~ / 20%; 120 item shows no strike. |
| T-0104 | X-01 | COMPLETED | New `/category` route + categories grid. Verified. |
| T-0105 | X-03 | COMPLETED (code) | Loose page-builder blocks now rendered. `/egy-en` renders locally. Production needs a published Egypt home page (content). |
| T-0106 | X-05 | TESTING | New `/deals` route lists Mega Deals products. Route verified; populated case needs a Mega Deals block (local UAE home has none). |
| T-0501 | M1-08 | COMPLETED | Only male/female in registration. Verified. |
| T-0502 | M2-34 | BLOCKED | Size chips already exist for variant attributes; the abaya product has no Size variant attribute (catalog data). |
| T-0401/0402 | M1-05 | COMPLETED | Export (Excel/CSV/Word/PDF) on FBN storage fees, FBN inbound, wishlists; PDF (print view) added to every existing export menu (~50 controllers). |
| T-0403 | M1-06 | TESTING | Images on packaging requests and returns (list + detail). |
| T-0108 | M2-24 | COMPLETED | Logo upload on brand create. |
| T-0204 | M2-26 | COMPLETED | "View contract text" in partner history, admin vendor contracts, admin signatures; customer contract text behind a toggle. |
| T-0404 | M2-27 | COMPLETED | `vendors.can_edit_size_guides` (default true) + enforcement in partner size guides. |
| T-0301..0303 | M1-03 | COMPLETED | COD min wallet balance + non-receipt fee per country; checkout enforcement; admin deduct action (once, ledger). |
| T-0304/0306 | M1-12 | COMPLETED | `products.is_cod_only`; checkout offers only COD. |
| T-0305 | M2-28 | COMPLETED | Fulfillment model selectable on listing create, limited by vendor warehouses. |
| T-0201/0202 | M2-30 | TESTING | Newest applicable agreement (country or legacy all-countries) used; signing page restricted to registered country (403 otherwise). |
| T-0203 | M2-31 | COMPLETED | Re-sign gate now includes vendors whose country has its own older agreement; `contracts:notify-pending-agreement` command for missed notices. |
| T-0107 | X-02 | TESTING | Invitation links built at display time from `FRONTEND_URL`. |
| T-0601/0602 | M2-23 | TESTING | Provider (selling vendor) in admin + new partner `/warranty-purchases`; customer API fields; storefront `/my-warranties` (also fixed a bug that always showed it empty). |
| T-0603 | M2-19 | TESTING | Promo image on vouchers and gift-card batches; QR code per code (no 1D barcode library installed). |
| T-0803 | M2-04 | COMPLETED | Already implemented; dropdown now shows full classified path. PHPUnit 10/10 passed (run before the switch to browser testing). |
| T-0704 | M2-16 | BLOCKED | Commission already follows the charged listing price. Flash-sale prices are never charged (cart/checkout ignore `flash_price`), so campaign commission can't differ yet. Needs approval to apply flash prices at checkout. |
| T-1203/1205/1206 | M2-20, M2-33, M2-29 | COMPLETED | Answers in IMPLEMENTATION-DECISIONS.md. |

## Wave 2 and questions
| Item | Status |
|---|---|
| EPIC 07–11 (20 large features) | BLOCKED — client decisions listed in REQUIREMENTS-ANALYSIS.md |
| M1-10, M2-11, M2-21 | BLOCKED — need screenshot / banner name / screen URL |
| X-04 duplicate categories | PENDING — admin data cleanup |

## Round 2 — 2026-12-01 (team round)
| Item | Status | Evidence |
|---|---|---|
| M2-16 flash-sale prices charged + commission on discounted price + override % + release on cancel + statement label | COMPLETED | Browser: 999/~~1,199~~/17%; real order commission 99.90 (999×10%); QA pass 2 8/8 |
| M1-10 category images (1:1, uncropped, letter fallback, admin hint 1000×1000, reject <300px) | COMPLETED | QA pass 2 6/6 |
| M2-11 banners (device targeting, titles, homepage Hero/Secondary/Mid-page placements now rendered) | COMPLETED | QA pass 3 |
| M2-21 classifieds sub-categories under Classifieds (portal + storefront mobile) | COMPLETED | QA pass 2 2/2 |
| X-03 Egypt home page | COMPLETED locally (already published, renders AR/EN); production needs publishing/content | Browser |
| QA bugs B-01…B-15, N-01…N-13 | COMPLETED | QA passes 2–3 + lead check of checkout console |
| Public footer/popup rate limit (site-wide 429 risk) | COMPLETED | 80/80 requests 200 |
| Plans for every remaining item | COMPLETED | plans/MASTER-PLAN.md, CLIENT-QUESTIONS-ar.md, Figma file |
| Category commission via category rate on a real flash order | PENDING owner approval | needs a temporary rate on a shared category |
| F-1 Virtual try-on privacy (owner-only access, private results, photo deletion, 24h purge, rate limit) | COMPLETED | Chrome: owner 200 / stranger 404 on status+result; result `private, no-store`; photo deleted after processing; purge cleared files. Migration `2026_12_01_210133_make_customer_photo_path_nullable_on_virtual_tryon_sessions` |
