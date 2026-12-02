# Requirements Analysis — Client Notes Follow-up (30 Nov 2026)

**Source:** Google Doc "متابعة ملاحظات العميل: الحالة والمكان والدليل" (last updated 19:41 30/11/2026), saved verbatim as [SOURCE-REQUIREMENTS-ar.txt](SOURCE-REQUIREMENTS-ar.txt).
**Read in full:** yes — 2 client messages (13 + 35 notes = 48) plus 5 extra findings from the tester (not from the client) = **53 items**.
The document's own summary: 25 not implemented, 18 partially implemented, 5 questions, 0 fully implemented.

Some document images (screenshots) are not included in the text export. Each "current state" entry in the doc is the tester's finding, not verified code; Phase 2 ([PROJECT-AUDIT.md](PROJECT-AUDIT.md)) checks each one against the code.

## ID scheme
- `M1-nn`: first message, note nn. `M2-nn`: second message, note nn. `X-nn`: tester's extra finding nn.
- Categories: FE (storefront/panel UI), BE (backend logic), DB, API, AUTH, BL (business logic), INT (integration), UX, SEC, PERF, TEST, CFG.
- Complexity: S (< ½ day), M (1–2 days), L (3–5 days), XL (> 1 week and needs a business spec).

## Summary by type

| Type | Count | IDs |
|---|---|---|
| Bug / defect | 11 | M1-13, M2-14, M2-24, M2-30, M2-31, M2-32, X-01..X-05 |
| Small/medium enhancement | 17 | M1-3, M1-5, M1-6, M1-8, M1-12, M2-8, M2-19, M2-23, M2-26, M2-27, M2-28, M2-34, M1-7, M1-4, M2-6, M2-7, M2-22 |
| Large feature needing business spec | 20 | M1-1, M1-2, M1-9, M1-11, M2-1, M2-2, M2-3, M2-4, M2-5, M2-9, M2-10, M2-12, M2-13, M2-15, M2-16, M2-17, M2-18, M2-25, M2-29, M2-35 |
| Question for client / developer | 5 | M1-10, M2-11, M2-20, M2-21, M2-33 |

## Requirements

### Message 1

| ID | Requirement (English summary of the original) | Doc status | Category | Cx | Expected behavior / acceptance criteria | Risks / ambiguities |
|---|---|---|---|---|---|---|
| M1-01 | When a customer adds products to the cart, show an offer encouraging them to buy from the platform's own products ("Nawy Option"), chosen by admin. | Not done | FE, BE, DB, BL | L | Admin picks a product set + rules; cart shows an upsell block with those products; add-to-cart works from it. | "Nawy Option" = platform-owned listings? Trigger rules (always / by category / cart value) unspecified. Existing `CartRecommendationService` and cart card offers may be extended. |
| M1-02 | In-store (walk-in) purchases and the loyalty points that follow them — still missing. | Not done | BE, DB, BL, FE | XL | A way to record an in-store sale against a customer and award loyalty points. | No spec for POS, store list, points rate, redemption. Loyalty points exist partially (dashboard/referrals). Needs client spec. |
| M1-03 | COD: admin enable/disable (exists); customer must hold a wallet balance; if the order is not received, a delivery fee is deducted from the wallet. Admin sets "minimum wallet balance" and "non-receipt deduction fee". | Partial | BE, DB, API, FE, BL | M | Per-country settings; COD hidden/refused when wallet < minimum; admin action deducts fee once on non-receipt, with ledger entry. 0 = unchanged behavior. | Currency of the wallet vs country; what counts as "not received" (refused vs failed delivery). |
| M1-04 | Shipment processing fee for FBN inbound (vendor → Nawy warehouses), with a monthly from/to day window when it is free. | Not done | BE, DB, BL, FE | M | Admin sets fee (per shipment or per unit — unspecified) and free window days; inbound charges the fee outside the window and records it on vendor statement. | Fee basis (per shipment/unit/weight) not stated → needs client answer. |
| M1-05 | Export (Word, PDF, Excel) on FBN storage fees, FBN inbound, wishlists and anywhere else useful. | Partial | FE, BE | S | Export buttons on the 3 pages; PDF available. | PDF library availability. |
| M1-06 | Packaging supply requests show the image with the request; returns show the returned product's image. | Not done | FE | S | Images visible in list/detail. | — |
| M1-07 | Prominent homepage entries for Celebrity stores, "Global" (عالمي) categories and classifieds (not only in side menu), with admin show/hide. | Partial | FE, BE, CFG | M | Homepage shows entry tiles; admin toggles each. | "Global" categories depend on M1-11 (category scopes). Celebrity stores = marketer/influencer stores? |
| M1-08 | Remove "prefer not to say" from new customer registration. | Not done | FE | S | Only male/female offered. | Keep existing stored values valid. |
| M1-09 | Search products by image, show similar products. | Not done | BE, FE, INT, AI | XL | Upload/take photo → similar products list. | Needs embeddings provider + vector index; cost/provider choice is a business decision. |
| M1-10 | Category image is cropped (client attached an image). | Question | FE | — | — | Attachment not received: need category name/screenshot. |
| M1-11 | Category scopes: Nawy Option vs General vs Global (عالمي) vs all; admin chooses when creating a category; storefront filter by scope; sort A–Z / newest / oldest. Nawy Option products default to Nawy Option categories, with option to also list under a chosen General/Global category. | Not done | DB, BE, FE, BL | L | Category `scopes` field; product extra-category mapping; storefront filter + sort. | Large impact on catalog/navigation; needs agreement on how scope interacts with country availability. |
| M1-12 | Admin can make some products "cash on delivery only" (no online payment shown). | Not done | DB, BE, API, FE | S–M | Flag on product; cart containing it offers only COD. | Mixed carts: whole order COD-only (assumed). |
| M1-13 | Mobile, Arabic: side menu opens from the left; should open from the right. | Not done (bug) | FE | S | RTL drawer opens from the right. | — |

### Message 2

| ID | Requirement | Doc status | Category | Cx | Acceptance / notes | Risks / ambiguities |
|---|---|---|---|---|---|---|
| M2-01 | Open Affiliate Pool: vendor lists product in an offers market with commission % and free samples/ad materials; influencers pick products and instantly get a link/discount code. Vendor stock must not fall below an admin-set minimum. | Not done | DB, BE, FE (partner+marketer), BL | XL | Vendor offer CRUD; marketer browse + claim → link/code; auto-pause below admin min stock. | Overlaps existing marketer campaigns/product links; samples logistics undefined. |
| M2-02 | Tiered gamification: commission depends on sales volume in a campaign period (1–50: 10%; 51–150: 15% + fixed platform bonus; >150: 20% + homepage feature). Alternative: per-unit amount bonus (e.g. +1 SAR/unit for 51–150, +2 SAR/unit beyond 150). Admin sets tiers per category. | Not done | DB, BE, BL, FE | XL | Tier tables per category; computed at period close; bonuses into marketer earnings ledger. | Interaction with existing commission engine and flash-sale extra commission. |
| M2-03 | Bundle / Buy-more-save-more: vendor enables quantity discounts (2 pcs −15%, buy 3 get 4th free); admin launches a campaign that auto-pulls products with this enabled. | Partial | DB, BE, BL, FE | L | Tiered quantity discount rules on listings; cart pricing applies them; admin campaign aggregates. | Stacking with coupons (max 1 platform + 1 vendor). |
| M2-04 | Classifieds always split, including marketer commission split. | Partial | BE, BL | M | Commission configurable per classified category tree node. | "Split" meaning (per sub-category commission) — inferred from doc. |
| M2-05 | Influencer sees list of all classified items available, sorted by highest commission / best-selling / category. | Not done | FE (marketer), BE | M | Marketer page with sorting. | Depends on M2-04. |
| M2-06 | Marketing fees (fixed and variable) apply to all three fulfillment types, with "all except" option. | Partial | BE, BL | M | Verify fees apply on FBM/FBN/FBP orders; add exclusion. | "Still under verification" in doc. |
| M2-07 | FBN only: admin sets a mandatory minimum price for accepting a product from vendor/marketer; option: if vendor prices below it, vendor bears delivery fee by delivery zone. | Not done | DB, BE, BL | M | Admin min price (per category/country?); validation or fee shift. | Two alternative behaviors — needs client choice. |
| M2-08 | Admin can add new required attachment types for vendors. | Partial | BE, FE | S | Admin creates type → shows to vendors. | Tied to M2-32 bug. |
| M2-09 | AI writing (descriptions, names), image suggestions, and automatic AR↔EN translation in all panels, editable. | Not done | INT, BE, FE | L–XL | "Generate/translate" buttons on product/category forms. | Only a `MockAiProvider` exists — needs a real provider + key + cost approval. |
| M2-10 | AI virtual try-on for clothes/shoes/watches/glasses on the storefront. | Partial | INT, FE | XL | Customer uploads photo → try-on image. | Admin section exists with 0 credits; provider/cost decision. |
| M2-11 | Banner not showing on mobile even though all devices selected. | Question | — | — | — | Not reproducible; need banner name + country. |
| M2-12 | Campaign participation: when adding a product, vendor/marketer can opt-in to Nawy promotional discounts and set the max allowed discount (amount or %). | Not done | DB, BE, FE | M | Listing fields; campaigns use them. | Part of promotions engine (E07). |
| M2-13 | Admin sets per-category minimum allowed discount (amount or %) for a campaign; vendor can't enter less. | Partial | DB, BE, FE | M | Per-category min in flash-sale form; validation. | — |
| M2-14 | Discount % auto-computed from vendor's sale vs original price; customer sees old price struck, new price prominent, discount % (like noon). | Partial (bug) | FE, API | S | Correct display; no struck price when equal. | — |
| M2-15 | Once a campaign starts, vendor cannot change data or reduce stock (only increase) until it ends; warning shown; campaign sales appear in vendor statements labelled with campaign name; admin can still edit. | Not done | BE, BL, FE | M | Lock enforcement + statement labelling. | — |
| M2-16 | Admin campaign targeting: categories (all / selected / all-except), fulfillment model (all / selected / all-except), campaign type (price discount / bundles & quantities / both). Platform commission computed on discounted price. | Partial | DB, BE, BL | M–L | Fields + verified commission base. | Commission base must be verified in code. |
| M2-17 | On campaign creation, vendors see a marketing popup (admin image + link to add products + countdown) each time they open the dashboard; targeting all / selected / all-except, optionally only vendors with products in campaign categories. | Not done | DB, BE, FE (partner, marketer) | M | Popup with targeting + countdown. | — |
| M2-18 | Vendor can propose their own campaign (price/amount to pay admin or % of sales, products, type, start date, duration, banner need + pricing model and placement, other notes); admin replies. | Not done | DB, BE, FE | L | Proposal form + admin review workflow. | — |
| M2-19 | Vouchers & gift cards: promotional image + barcode per voucher/card. | Not done | DB, BE, FE | M | Image upload, barcode generation and display. | Barcode library availability. |
| M2-20 | Can the admin earn commission when the admin promotes a vendor's store/product barcode (vs vendor sharing it themselves)? | Question | — | — | — | Needs developer answer (see IMPLEMENTATION-DECISIONS). |
| M2-21 | Mobile vendor portal: classifieds sub-categories should appear right under "Classifieds", not after celebrities/influencers/affiliates. | Question | FE | — | — | Screen not found by tester; need URL + country. |
| M2-22 | Link/barcode commission: per-section discount type for products and for classified barcodes. | Partial | DB, BE | M | Rule per category section + classifieds. | — |
| M2-23 | Warranty: show the vendor who provided it; customer sees warranty details, remaining period and all info in their profile. | Partial | BE, API, FE | M | Vendor info in admin/partner; "My warranties" on storefront. | — |
| M2-24 | Brand create: upload logo directly and save (no "save first"). | Not done (bug) | FE, BE | S | One-step create with logo. | — |
| M2-25 | Admin trash bin: deleted items restorable within an admin-set period, with notice where restored item reappears and financial-risk warnings. | Not done | DB, BE, FE | XL | Cross-model trash UI + retention purge. | 50 models already use SoftDeletes; restoring financial records is risky — needs a whitelist. |
| M2-26 | Signed contract text kept in the signer's history, shown only on "View contract text" click (vendor and customer). | Partial | FE, BE, AUTH | S | Button opens the exact signed version. | — |
| M2-27 | Abaya size chart standard; admin grants/denies vendor permission to change sizes; standard illustration shown when adding a tailored abaya. | Partial | DB, BE, FE | S–M | Per-vendor permission enforced. | — |
| M2-28 | Vendor chooses FBN / FBP / FBM when adding a product. | Not done | FE, BE, BL | S–M | Selectable field limited to allowed models. | What FBP means in this system must be confirmed in code. |
| M2-29 | Marketer jobs: add "Influencer" job; product sections for marketer jobs = all / all-except / selected (default all). Client asks the difference vs section selection in the fixed influencer commissions. | Partial | DB, BE, FE | M | Job enabled; section scoping. | Includes a developer question. |
| M2-30 | Privacy policy v4 published but new vendor sees old v2; signing page lets users switch countries and read other countries' contracts — must only show registered countries. | Partial (bug) | BE, FE, SEC | M | Latest applicable version shown; country restricted server-side. | Legacy "all countries" scope. |
| M2-31 | Existing vendor (Khaled, UAE) not forced to sign the new contract before using the panel. | Not done (bug) | BE, BL | M | Mandatory re-sign gate for all affected vendors. | Backfill for existing versions. |
| M2-32 | Document types admin: Edit and New buttons don't open the modal (JS error). | Not done (bug) | FE | S | Modal opens; create/update work. | — |
| M2-33 | How to add external links on new pages ("Learn more", "Read more")? | Question | — | — | — | Developer answer needed (page builder). |
| M2-34 | Abaya size picked on the product page (like the Boksha app), not typed in cart. | Not done | FE, BE | M | Size selector on product page. | Depends on how abaya sizes are modelled (variants vs free text). |
| M2-35 | Nawy AI shopping assistant ("gift for my mom, budget 20 SAR"), auto-categorisation, smart pricing, sales analytics; other AI suggestions. | Partial | INT, BE, FE | XL | Chat assistant over catalog; category/price suggestions. | Provider/cost decision. |

### Tester's extra findings (not from client)

| ID | Finding | Category | Cx | Acceptance |
|---|---|---|---|---|
| X-01 | Mobile bottom-bar "Categories" opens `/uae-ar/category` showing "no products". | FE (bug) | S | Shows categories. |
| X-02 | Marketer invitations use wrong domains (noon.codefanz.com / noon.coefanz.com). | BE, CFG (bug) | S | Links use configured domain. |
| X-03 | `/egy-en` shows "Under Construction" while `/egy-ar` works. | FE/BE (bug) | S | English homepage renders. |
| X-04 | Duplicate category names in the store menu ("Beauty & Fragrance" ×2, "Home" vs "Home & Living", "Grocery" vs "Grocery & Food", "Toys" ×2). | Data | S | Admin merges/renames — data cleanup, not code. |
| X-05 | `/uae-ar/deals` shows "no products" while home shows Mega deals. | FE/BE (bug) | S | Deals page lists deal products. |

## Cross-cutting ambiguities (need client decisions)
1. "Nawy Option" (M1-01, M1-11): confirm it means platform-owned products.
2. Fee basis for M1-04, and which alternative for M2-07.
3. AI provider + budget (M1-09, M2-09, M2-10, M2-35).
4. Trash bin scope (M2-25): which entities may be restored (financial records excluded?).
5. Promotions engine (M2-03, M2-12..M2-18) should be designed as one module; client to confirm the combined flow.
6. Gamification tiers (M2-02): percentage vs per-unit amount — both are mentioned; confirm both are needed and how they combine.
