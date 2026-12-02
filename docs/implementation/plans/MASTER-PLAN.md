# Master Plan — everything not yet built (as of 2026-12-01)

Owner decisions: [../CLIENT-DECISIONS-2026-12-01.md](../CLIENT-DECISIONS-2026-12-01.md). Designs: Figma **"Nawy — Client Notes Dec 2026"** — https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN (specs in [../DESIGN-SPECS.md](../DESIGN-SPECS.md)).
Detailed plans per area: [README-commerce.md](README-commerce.md) · [README-campaigns.md](README-campaigns.md) · [README-ai.md](README-ai.md).

## Coverage check — every "Not done yet" item has a plan

| Req | Item | Plan | Est. (dev-days) |
|---|---|---|---|
| M1-01 | Cart upsell of Nawy Options (always, admin-picked platform listings) | [M1-01](M1-01-cart-upsell-nawy-options.md) | 8.5 |
| M1-02 | In-store purchases + loyalty (4 phases, tablet cashier panel `pos.`) | [M1-02](M1-02-in-store-loyalty.md) | 39 |
| M1-04 | FBN inbound processing fee + monthly free window | [M1-04](M1-04-fbn-inbound-processing-fee.md) | 6.5 |
| M1-07 | Homepage entries: celebrity stores, Global, classifieds + admin show/hide | [M1-07](M1-07-homepage-quick-entries.md) | 6.5 |
| M1-09 | Search by image (OpenAI) | [M1-09](M1-09-search-by-image.md) | 15.5 |
| M1-11 | Category scopes Global / Nawy Options / both + filter + sort | [M1-11](M1-11-category-scopes.md) | 13 |
| M2-01 | Open affiliate pool | [M2-01](M2-01-open-affiliate-pool.md) | see README-campaigns |
| M2-02 | Tiered gamification | [M2-02](M2-02-tiered-gamification.md) | 〃 |
| M2-03, 12, 13, 15, 16*, 17, 18 | Promotions engine (bundles, opt-in, per-category min, lock, targeting, vendor popup, proposals) | [PROMO-ENGINE](PROMO-ENGINE.md) | 47.5 |
| M2-04 / M2-05 | Classified commission split (done) + marketer classified list | [M2-04/05](M2-04-M2-05-classified-commission-split-and-marketer-list.md) | 〃 |
| M2-06 | Marketing fees on FBM/FBN/FBP (works) + "all except" | [M2-06](M2-06-marketing-fees-fulfillment-scope.md) | 〃 |
| M2-07 | FBN minimum price / vendor pays delivery | [M2-07](M2-07-fbn-minimum-price.md) | 8.5 |
| M2-09 | AI writing + AR↔EN translation in all panels | [M2-09](M2-09-ai-writing-translation.md) | 16.5 |
| M2-10 | Virtual try-on | [M2-10](M2-10-virtual-try-on.md) | 18 |
| M2-20 | Admin-promoted QR/link commission | [M2-20](M2-20-admin-promoted-qr-commission.md) | 〃 |
| M2-22 | Link/barcode commission per section + classified barcodes | [M2-22](M2-22-link-barcode-commission-per-section.md) | 〃 |
| M2-25 | Admin trash bin | [M2-25](M2-25-admin-trash-bin.md) | 12.5 (+3–4) |
| M2-29 | Influencer job + section scoping (enforced) | [M2-29](M2-29-influencer-job-section-scoping.md) | 〃 |
| M2-34 | Abaya size on product page | [M2-34](M2-34-abaya-size-on-product-page.md) | 7.5 |
| M2-35 | Nawy AI assistant, auto-categorisation, smart pricing, insights | [M2-35](M2-35-nawy-ai-assistant-and-insights.md) | 41.5 |
| AI platform | OpenAI layer, budgets, metering (+ fixes 2 existing AI bugs) | [AI-00](AI-00-platform.md) | 15 |
| X-03 | Egypt homepage content (published locally; production needs content) | [X-03](X-03-egypt-homepage-content.md) | 3 |
| X-04 | Duplicate categories cleanup | [X-04](X-04-duplicate-categories-cleanup.md) | 3.5 |

\* M2-16 commission-on-discounted-price was **built on 2026-12-01** (flash prices now charged). Targeting fields remain in the engine plan.
Items closed on 2026-12-01 (no plan needed): M1-10 category images, M2-11 banners, M2-21 classifieds menus, M2-16 flash pricing, QA B-01…B-15, public-content rate limit.

**Totals:** commerce 108.5 · campaigns ≈106 · AI ≈106.5 → **≈ 321 dev-days** (all roles). AI running cost ≈ $350–550/month pilot (UAE), $1.3k–2k/month for 3 countries without try-on.

## Follow-ups found during the work (not client requests, should be scheduled)
| # | Item | Why | Size |
|---|---|---|---|
| F-1 | ~~Virtual try-on status endpoint public, public photo link, photos never deleted~~ **FIXED 2026-12-01**: owner-only status/result, private-disk results via owner route, photo deleted after processing, hourly `tryon:purge` (24h, admin setting Settings → Customers → `tryon_retention_hours`; storefront server IPs in Settings → Integrations → `storefront_server_ips`), upload rate limit | Privacy/security | done |
| F-2 | Production queue worker does not listen to the `ai` queue | AI jobs never run | XS |
| F-3 | AI credits: admin offers "marketer" owner but DB only allows "vendor" | Allocation fails | XS |
| F-4 | Flash sale: price sort/filters still use the regular price; an over-limit quantity charges the whole line at regular price instead of splitting; campaign label missing on partner order screens | Polish of 2026-12-01 build | S |
| F-5 | Marketer job sections stored but not enforced; open campaigns have no browse/join page; vendor affiliate % stored but unused; classified QR codes untracked | Found by planners; covered in M2-29/M2-01/M2-22 | in plans |
| F-6 | Online loyalty points not reversed on refunds; one earn rate across currencies; tier drops when points are spent | Covered in M1-02 phase 1 | in plan |
| F-7 | Placement setting "Homepage Hero = desktop" is never read (banner's own device choice wins) | Config clarity | XS |
| F-8 | Seeded home text «تسوق بذكاء في United Arab Emirates» and footer settings are admin content | Content | admin task |

## Recommended roadmap
1. **Now (week 1):** F-1…F-4, X-04, X-03 content, M2-29 + M2-06 (quick wins), AI-00 platform layer.
2. **Phase A (weeks 2–4):** M1-11 → M1-07 → M1-01 (catalog/Nawy Options), promotions engine phase 1 (M2-16 targeting, M2-13, M2-15), M2-09 wave 1, M1-04.
3. **Phase B (weeks 5–8):** promotions phase 2 (M2-12, M2-17), M2-07, M2-25, M2-22 → M2-20, M1-09, M1-02 phases 1–2.
4. **Phase C (weeks 9–14):** M2-04/05 list → M2-01, promotions phase 3 (M2-03 bundles), M2-02, M2-35, M1-02 phases 3–4, M2-34.
5. **Phase D:** promotions phase 4 (M2-18 proposals), M2-10 try-on (after provider bake-off and legal sign-off).
Parallel streams that do not collide: catalog · FBN fees · trash bin · loyalty · AI · campaigns (campaigns and marketer items share the commission engine — never run them in parallel on those files).

## Open questions for the client
Consolidated, client-ready Arabic list: [../CLIENT-QUESTIONS-ar.md](../CLIENT-QUESTIONS-ar.md).
