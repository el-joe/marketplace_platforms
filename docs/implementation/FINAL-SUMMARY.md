# Final Summary — Client Requirements (Nov 22 → Dec 2, 2026)

All work is local and **uncommitted** (no commits, no pushes, no deploys). 47 new additive migrations (`2026_12_01_*`, `2026_12_02_*`) — all already run locally. Verification was done in the browser (Claude in Chrome, headless Chrome) per the owner's rule; no Pest/PHPUnit runs (regression test files were added but not run).

## 1. What was built

### Wave 1 — fixes and smaller requirements
| Req | Result |
|---|---|
| M1-03 COD wallet guarantee | Per-country min wallet balance + non-receipt fee; checkout blocks COD below the minimum; admin "deduct non-receipt fee" (once, ledger) |
| M1-05 Exports | Excel/CSV/Word/PDF on FBN storage fees, FBN inbound, wishlists; PDF added to every export menu |
| M1-06 Images | Packaging requests and returns show product images |
| M1-08 | "Prefer not to say" removed from registration |
| M1-10 Category images | 1:1 uncropped tiles everywhere, letter fallback, admin hint 1000×1000 |
| M1-12 COD-only products | Product flag → checkout offers only COD |
| M1-13 | Arabic mobile menu opens from the right |
| M2-04 | Classified commission per category (existed) + full path in admin |
| M2-08 / M2-32 | Document types: modal bug + blank-size SQL error fixed |
| M2-11 Banners | Mobile/desktop targeting, visible titles, Homepage Hero/Secondary/Mid-page placements now rendered |
| M2-14 | Struck-through old price + discount % only when really discounted |
| M2-16 | Flash-sale prices actually charged; platform commission on the discounted price; override %; stock released on cancel; statement label |
| M2-19 | Voucher/gift-card promo image + QR code |
| M2-21 | Classified sub-categories directly under "Classifieds" (portal + storefront mobile) |
| M2-23 | Warranty provider, partner warranty list, customer "My warranties" |
| M2-24 | Brand logo uploaded on create |
| M2-26 | "View contract text" in seller/admin contract history |
| M2-27 | Admin permission for vendors to edit the abaya size chart |
| M2-28 | Seller chooses FBN/FBP/FBM on listing create |
| M2-30 / M2-31 | Latest agreement version shown/signed, country locked on signing page, mandatory re-sign gate for all affected sellers |
| X-01 / X-03 / X-05 | Categories tab, Egypt home rendering, deals page |
| X-02 | Invitation links use FRONTEND_URL |

### Wave 2 — the large features
| Req | Result |
|---|---|
| M1-01 Cart upsell (Nawy Options) | Always-on strip in cart (mobile/desktop) + added-to-cart sheet; admin picks platform listings per country; report |
| M1-02 In-store + loyalty | Points ledger (pending → available, refund reversal, per-currency rates, stable tiers); stores, staff; tablet POS panel `pos.` (shifts, scan, member QR/phone + OTP, cash/card/split, receipts, void/refund with PIN); admin reports; storefront `/nawy-card` |
| M1-04 FBN inbound fee | Per-country fee (per shipment/unit/kg) with monthly free window; charged at receive; payout line; reversible |
| M1-07 Homepage quick entries | Page-builder block: celebrity stores, Global, classifieds tiles with show/hide |
| M1-09 Search by image | Storefront camera search (OpenAI path ready; mock locally) |
| M1-11 Category scopes | General / Global / Nawy Options per category; storefront tabs + sort; extra placements; vendors blocked from Nawy-Options-only categories |
| M2-01 Affiliate pool | Vendor offers market; marketer claim → link/QR/code; min-stock guard; open campaigns browse/join |
| M2-02 Tiered challenges | Per-country challenges, per-category tiers (% and per-unit), bonuses, homepage feature, settlement + clawback |
| M2-03/12/13/15/16/17/18 Promotions engine | Campaign targeting (all/selected/except), per-category minimum discount, listing opt-in, campaign lock, dashboard popup with countdown, quantity offers + buy-more-save-more, vendor proposals with admin review, campaign landing page, partial-return refunds |
| M2-06 | Marketing fees "all except" |
| M2-07 FBN minimum price | Per category/country; reject or seller-pays-delivery (vendors and marketers); below-minimum report; payout label; cap at 0 |
| M2-09 AI writing/translation | Admin products/categories + partner/marketer product requests |
| M2-10 Try-on | Storefront try-on (glasses/watches first), private photos, 24h purge |
| M2-20 | Nawy promotion links/QR with platform fee rules |
| M2-22 | Link/QR commission per section; tracked classified barcodes |
| M2-25 Trash bin | Whitelist with financial exclusions, restore warnings, retention setting, purge |
| M2-29 | Influencer job section scoping enforced |
| M2-34 Abaya size | Size chips + size guide + "your measurements" on product page; admin settings + command |
| M2-35 Nawy AI | Shopping assistant, auto-categorisation, smart pricing, insights |
| X-04 | Category merge tool (preview + typed confirmation + redirects) |

### Cross-cutting
- **Settings instead of .env**: every value of `config/services.php` (payment gateways, carriers, email APIs, Slack, Firebase, Google Maps, AI, TURN) + OpenAI keys are now Admin → Settings → Integrations (secrets encrypted). Also `storefront_server_ips`, `tryon_retention_hours`, image optimisation, loyalty, AI budgets.
- **AVIF images**: every admin/partner upload is resized + converted to AVIF automatically (93–96% smaller); command for old images.
- **Security/privacy**: try-on photos owner-only + auto-deleted; public footer rate limit no longer throttles the whole site.
- **Shipping rates bug**: seeded rates were 100× too high (cents in a decimal column) — seeder fixed + repair command.
- **Generated artwork (local ComfyUI)**: 15 category images, 3 quick-entry tiles, UAE + Egypt home hero banners (EN + mirrored AR, desktop + mobile) — attached locally as AVIF. Source PNGs: `docs/implementation/assets/`.
- **Storefront polish**: 28 QA bugs fixed (mobile header, floating buttons, money formatting, titles, translations, console errors, cart crash on coupons without terms, empty-cart button colours).

## 2. What you need to do (owner)

### A. Keys and settings (Admin → Settings)
| Where | What |
|---|---|
| Integrations → AI (OpenAI) | `openai_api_key` (model fields are dropdowns fed by the AI dashboard's model price list), then set **AI provider = OpenAI**; optional organization/project; review monthly budget (default $500), try-on types, guest access, daily limits, free writing credits |
| Payment Gateways → Provider credentials | PayTabs, Tabby, Noon Payments, Stripe keys (pre-filled from current config where present) |
| Shipping Settings → Carriers → Carrier API credentials | Aramex, Bosta, DHL, FedEx credentials |
| Integrations → Notifications | Firebase project + credentials file path (Slack and email-provider API keys are hidden: unused) |
| Integrations → WhatsApp | Meta access token + phone number id (POS codes and receipts are only logged until set) |
| Integrations → Maps, AI and live video | Google Maps key, TURN server credentials |
| Integrations → Storefront server | IP(s) of the production Next.js server |
| Business Info | support email (footer "Email support" is hidden while empty) |
| Payment gateways (per country) | COD min wallet balance + non-receipt fee |
| FBN → Inbound processing fee / Minimum prices | amounts per country / category |
| In-store & Loyalty | real rates for KWD/BHD/OMR/JOD, stores, staff, receipt details |
| Cart upsell | pick the Nawy Options products per country |
| Marketers → Nawy promotion fee | add the fee clause to the seller agreement **before** setting a non-zero fee |

`.env`: nothing new. Only check the existing production `FRONTEND_URL=https://nawyweb.com` (locally it is `noon.codefanz.com`).

### B. Deploy steps (production)
```
php artisan migrate --force
cd backend && npm run build            # backend assets
cd frontend && npm run build           # storefront
pm2 start ecosystem.config.cjs --only mp-queue-ai   # new AI queue worker
php artisan shipping:fix-seeded-cents-rates --dry-run   # then without --dry-run if rows match
php artisan loyalty:open-balances --dry-run             # then without --dry-run (opening points balances)
php artisan contracts:notify-pending-agreement --dry-run # then without --dry-run
php artisan classifieds:regenerate-barcodes
php artisan images:convert-avif --dry-run -v
php artisan images:convert-avif --only=category --limit=20 -v   # trial, check storefront
php artisan images:convert-avif --chunk=100
php artisan images:convert-avif --delete-originals --dry-run -v # then without --dry-run
php artisan ai:embeddings:backfill      # after the OpenAI key is set
php artisan catalog:ensure-abaya-size-attribute   # with the real abaya category slug
```
Server: PHP needs AVIF support (Imagick with libheif or GD with AVIF — check `php -r 'var_dump(function_exists("imageavif"));'`) and nginx must serve `.avif` as `image/avif`. Scheduled jobs added: `tryon:purge` (hourly), `trash:purge`, `loyalty:maintain`, challenge settlement (03:40) — the scheduler must run.

**Before deploying the contracts fix:** run `contracts:notify-pending-agreement --dry-run` on production — its count is how many sellers the new rule will require to sign before using the panel.

### C. Content tasks (admin)
- Publish an Egypt home page; add the **Quick entries** block to each country's home page.
- Upload category images / banners for production (the local ComfyUI artwork in `docs/implementation/assets/` can be reused).
- Merge the duplicate categories with the new merge tool.
- Create the abaya products with the Size variant attribute.

### D. Client decisions still open
26 questions with our suggested defaults (already applied where needed): `docs/implementation/CLIENT-QUESTIONS-ar.md`. Defaults taken are listed in `IMPLEMENTATION-DECISIONS.md` → "Wave 2 assumptions".

## 3. Completion round (Dec 2, after "make what not done working")
- **Flutter**: customer_app "Nawy card & points" screen (card, rotating member QR, history, in-store receipts); partner_app campaign proposals (list, 4-step wizard, detail + conversation) with new partner API endpoints `/api/partner/v1/campaign-proposals`. `flutter analyze` clean, debug APKs build.
- **Partner app login fixed** — `config/jwt.php` has had `ttl => null` since the first commit, so partner API tokens expired instantly (the seller app could never log in). The partner API now issues 60-minute tokens like the other apps.
- **AI**: writing/translation on brands, banners, blog posts, travel packages; category image suggestion; the real OpenAI path was exercised end to end against a local fake server (request shapes, metering, retries, errors) — only the real key is missing.
- **Production bug fixed**: product pages of Nawy (platform) listings `/products/p-{id}` showed "An error has occurred" (API rejected `/l/p-{id}`; seller card crashed without vendor details) — likely broken on production since September; the backend fix covers it without a frontend deploy.
- **Fixed**: abaya setup command crash, product page without brand, one card per product (not per size), size-guide units, Arabic measurement labels (new `label_ar` column), breadcrumb order, FBN inbound modal labels and raw HTML.
- **Local data made real**: 20 product photos generated (ComfyUI → AVIF), quick entries + full Egypt home page published (10 Egypt Nawy listings), abaya product with sizes 50–62, and previously untested flows verified: FBN inbound fee → payout line, classified share link, featured marketers, try-on (mock).

## 4. Remaining (needs you)
- The OpenAI API key (everything else for AI is built and tested).
- Duplicate categories: none exist locally; merge them on production with the merge tool (rule recorded in IMPLEMENTATION-DECISIONS).
- The old `/api/vendor` token API was merged into `/api/partner/v1` (2026-12-02): one route file, `routes/api_partner.php`; `/api/vendor` no longer exists.
- The partner app has no app-wide localization; the new proposal screens are AR/EN on their own.
- partner_app's committed `pubspec.lock` is incomplete (SDK packages only) — the first `pub get` on a fresh checkout rewrites it.

## 5. Where everything is
- Requirements, audit, tasks, decisions: `docs/implementation/` (REQUIREMENTS-ANALYSIS, PROJECT-AUDIT, TASK-BREAKDOWN, DEPENDENCY-MAP, PROGRESS, IMPLEMENTATION-DECISIONS, CLIENT-DECISIONS-2026-12-01, CLIENT-QUESTIONS-ar)
- Plans: `docs/implementation/plans/` (MASTER-PLAN + one per feature)
- QA: `docs/implementation/QA-REPORT-2026-12-01.md`, `TEST-REPORT.md`
- Designs: Figma "Nawy — Client Notes Dec 2026" — https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN ; specs `DESIGN-SPECS.md`
- Generated artwork: `docs/implementation/assets/`
- Test logins (local only): `backend/tests/admin/.auth/e2e-credentials.env` (git-ignored)
- Next: UI/UX redesign brief `docs/design-refactor/00-OWNER-BRIEF.md` (runs in its own session after this one)
