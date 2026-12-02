# Redesign Progress

Legend: [x] done · [~] in progress · [ ] pending · [!] stopped for preservation (see final report)

## Phase 1–2 Discovery & audit
- [x] Read owner brief, project overview, prior design specs
- [x] Route baseline captured (`baseline/routes-before.json`, 2,700 routes)
- [x] Audits A admin · B vendor/portal/travel/POS · C marketer/carrier/delivery · D mobile · E page builder · F storefront+tokens (`audit/`)
- [x] `01-current-state-audit.md`

## Phase 3–6 IA, consolidation, navigation
- [x] `02-information-architecture.md` (sitemaps per panel)
- [x] `03-module-consolidation-matrix.md` (+ preservation mapping tables, admin evidence script)

## Phase 7–9 Design
- [x] `04-design-direction.md` (3 directions explored, A chosen)
- [x] Figma file "Nawy — UI/UX Redesign 2026": variables (83 primitives, 29 semantic L/D, spacing, radius), 20 text styles, 4 effect styles, 26 icons, 10 component sets incl. RTL variants
- [x] Figma hi-fi: admin (AR+EN), vendor (+empty state), travel, marketer, supervisor, delivery ×3, mobile apps ×3, page builder editor, storefront ×3, UX flows, cover
- [x] `05-design-system.md`

## Phase 10 Assets
- [x] 33 ComfyUI finals (13 empty states, 8 sign-in, 10 template heroes, 2 storefront heroes) → 134 AVIF/WebP files (~837 KB) + `06-visual-assets.md`; uploaded to the Figma library

## Phase 11 Page Builder
- [x] Editor redesign + `07-page-builder.md` (payloads byte-identical for all 20 block types; `impl/page-builder.md`)

## Phase 12 Implementation
- [x] Panel token layer (`app.css` @theme) + shared shell/components (`redesign/shell.css`), missing icons and classes
- [x] Admin shell + navigation IA (`NavigationService::applyAdminInformationArchitecture`) — 0 entries lost for any admin, AR + EN
- [x] Vendor / portal / POS (`impl/partner.md`)
- [x] Marketer / travel agency (`impl/marketer-travel.md`)
- [x] Supervisor / delivery (`impl/carrier-delivery.md`) + lead: supervisor rail group headings (`carrier.nav.group_*`)
- [x] Storefront (`impl/storefront.md`) + competitor brand copy removed from classifieds strings

## Phase 13 Mobile
- [x] `08-mobile-ux-spec.md` + operator-app theme alignment (`impl/mobile.md`), rating-star colour regression fixed

## Phase 14–15 QA & docs
- [x] Route diff (0 removed/renamed by the redesign) + navigation reachability crawl (all panels, AR + EN)
- [x] Browser regression (AR/EN, 1440/390) per panel — 2 layout regressions found and fixed, 0 open
- [x] `10-testing-report.md`, `09-implementation-notes.md`, `11-final-report.md`

## Phase 2 — storefront pages, page-builder sections, app screens (re-issued brief, 12-02 evening)
- [x] Gap analysis + plan: `12-phase-2-gap-plan.md`
- [x] Owner decisions Q1–Q3 (12 §5): Q1 yes, Q2 customer_app untouched, Q3 all approved
- [x] Figma pages 12, 13, 14, 15a, 15b, 16 (ledgers in `figma/ledger-*.json`)
- [x] S1 PB sections: Figma page 12 + code, lead-reviewed (`impl/p2-sf-sections.md`)
- [x] S2 listing · S3 PDP · S4 cart/checkout · S6 misc + R7, R8, R12, R13, R15, R16: Figma 13 + code, lead-reviewed (`impl/p2-sf-shop.md`). OPEN: /gift-cards intermittent 500 (backend cache), footer payment icons still noon URLs in DB
- [x] S5 account shell + 27 routes: Figma 14 + code, lead-reviewed (`impl/p2-sf-account.md`)
- [x] M1 partner + M4 travel: Figma 15a + code, lead-reviewed (`impl/p2-apps-partner-travel.md`)
- [x] M2 delivery + M3 carrier: Figma 15b + code, lead-reviewed (`impl/p2-apps-delivery-carrier.md`); needs on-device check (GPS, camera proof, maps launch)
- [x] Lead QA: combined tsc clean, PHP lint clean, route diff (+6 expected routes, 0 removed by Phase 2), Chrome pass storefront AR desktop + EN phone; report `13-phase-2-report.md`
- [x] admin-ia: visibility, R14 (additive migration), R18, Finance/People/Reports hubs, Figma 16 — lead-reviewed (`impl/p2-admin-ia.md`). seeder updated (D19); refund side effect: owner kept it (D18)
- [x] backend-fixes: R1–R6, R9–R11, R17 (dev-server only fix in public/index.php), R19 — lead-reviewed (`impl/p2-backend-fixes.md`). `public/docs` moved behind admin login (D19); OPEN: admin WarrantyClaimController has the same column bug (not in R11)
- [x] All 7 streams finished and lead-reviewed (12-02)
