# Nawy Marketplace — UI/UX Redesign Master Plan

Owner brief: [00-OWNER-BRIEF.md](00-OWNER-BRIEF.md) (verbatim). **Section 4 "Strict Preservation Mode" overrides everything in this plan.**
Progress checklist: [PROGRESS.md](PROGRESS.md). Started 2026-12-02.

## 1. Mission in one line
Change how the platform looks and how users navigate it — never what it does.

## 2. Team (Phase 11 operating model)
| Role | Who | Owns |
|---|---|---|
| Project Manager / BA / Lead architect | Lead session | Decisions, IA, consolidation matrix, design direction, token architecture, integration, final docs |
| UX auditors (×6, parallel) | Subagents | Admin · Vendor+Portal+Travel+POS · Marketer+Supervisor+Delivery · Mobile apps · Page Builder · Storefront+Design tokens |
| UI/UX Designer + Design System Engineer | Lead (Figma MCP) | Figma design system + hi-fi screens |
| Senior Graphic Designer | Subagent (local ComfyUI) | Illustrations / empty states / onboarding / page-builder template art |
| Senior Frontend Developer(s) | Subagents, one stream per file set | Storefront, Page Builder editor, panel shells |
| Senior Backend Developer | Lead review | Confirms no controller/route/validation/permission changes; Blade-only edits |
| Team Leader / Senior Software Engineer | Lead | Code review of every stream, conflict control (no two writers on the same files) |
| Senior QA/QC | Subagent + lead | Route-diff, browser regression (headless Chrome / Claude in Chrome), RTL/LTR, console errors |

Rule: one design system, one token source per platform, one lead deciding. Subagents never edit the same files concurrently.

## 3. Phases (brief Phase 11 order) and deliverables
| # | Phase | Deliverable |
|---|---|---|
| 1–2 | Discovery + current-state audit | `audit/A–F-*.md` → `01-current-state-audit.md` |
| 3–5 | Duplicates, IA, consolidation | `02-information-architecture.md`, `03-module-consolidation-matrix.md` (with preservation mapping tables) |
| 6 | Navigation redesign | inside 02 (per-panel sitemaps) |
| 7 | Design direction exploration | `04-design-direction.md` |
| 8–9 | Design system + Figma hi-fi | New Figma file (link in §7) + `05-design-system.md` |
| 10 | ComfyUI assets | `assets/` + `06-visual-assets.md` + reusable workflow JSON |
| 11 | Page Builder redesign | `07-page-builder.md` + editor implementation |
| 12 | Frontend implementation | Code + `09-implementation-notes.md` |
| 13 | Mobile | `08-mobile-ux-spec.md` (+ safe theme improvements) |
| 14 | Testing | `10-testing-report.md` |
| 15 | Final documentation | `11-final-report.md` (changes per panel, preservation evidence, remaining issues, owner actions) |

## 4. Preservation guard-rails (how we prove nothing is lost)
1. **Route baseline**: `baseline/routes-before.json` (2,700 routes, captured before any change). Final diff `routes-after.json` must show zero removed/renamed routes and zero changed middleware.
2. **Navigation baseline**: every sidebar destination per panel recorded before change (audit files); after change a script asserts every original route name is still reachable from the panel's navigation (sidebar, settings hub, or page-level tabs) — table in the consolidation matrix.
3. **Edits allowed**: CSS/token files, layout/partials Blade markup, Blade view markup (classes/wrappers only), NavigationService *ordering/grouping/labels/icons* (not routes, permissions or badges logic), storefront presentation components, page-builder editor UI.
4. **Edits forbidden**: controllers, requests/validation, models, migrations, services' business methods, API resources, routes files, permissions/seeders, JS event contracts (IDs/classes/data-attributes used by JS must survive — listed per audit), form field `name`s, page-builder saved JSON shape and storefront render output.
5. Every stream ends with a browser pass (headless Chrome via `@playwright/test` channel chrome) on each changed screen in AR + EN, console clean.

## 5. Decision log
| # | Date | Decision | Why (preservation-first) |
|---|---|---|---|
| D1 | 12-02 | Redesign panels through the shared Tailwind 4 `@theme` + `components.css` layer first (re-skin by tokens), then per-layout shell markup | 857 Blade views share one token source; token-level change touches no logic and covers every screen consistently |
| D2 | 12-02 | Admin navigation regrouping is done inside `NavigationService::adminNavigation()` by moving whole item arrays between groups; route/permission/badge keys untouched | Grouping is data, not behaviour; menu search, active state and permission filter keep working |
| D3 | 12-02 | No module is merged at the screen level; "consolidation" = navigation grouping + cross-links + shared visual components | Brief §4.3: combined screens only if behaviour is identical — not guaranteed without logic changes |
| D4 | 12-02 | New Figma file; the existing "Nawy — Client Notes Dec 2026" file is read-only for us | Brief rule 7 |
| D5 | 12-02 | Visual assets from local ComfyUI (Z-Image Turbo) only, exported AVIF/WebP | Brief Phase 7; Figma AI image generation was refused before |

| D6 | 12-02 | Direction A "Calm Teal Operations" + B's table density; role identity via rail + accent, primary always teal | [04-design-direction.md](04-design-direction.md) |
| D7 | 12-02 | Implementation streams started once tokens/components were locked in Figma, with screens designed in parallel | Tokens + components are the design decisions code depends on; screens reuse them |
| D8 | 12-02 | Dark mode designed (Figma Dark mode) but not shipped | Legacy views hard-code light surfaces; partial dark mode would look broken |
| D9 | 12-02 | `firstAccessibleAdminUrl()` keeps the original menu order | Regrouping must not change the post-login landing page of limited admins |
| D10 | 12-02 | Orphaned admin pages get menu entries only with the route's own permission | Same users, one more way in — no access change |
| D11 | 12-02 | Nothing hidden that was visible (incl. travel Bank Accounts link, partner staff links, admin Settings link) | Hiding changes what users see → owner approval |
| D12 | 12-02 | Shell CSS scoped under `.nawy-admin` | Other layouts reuse `#sidebar`/`#topbar` ids |
| D13 | 12-02 | Competitor name in classifieds copy ("Sell anything on OpenSooq") replaced by Nawy | Copy-only; brief forbids using reference brands |
| D14 | 12-02 | Page-builder bugs (preview 404, audience mismatch, unsanitised `text_block`) documented, not fixed | They change behaviour/render output → owner approval |
| D15 | 12-02 | Figma file created in the owner's Pro team (the other plan has a view-only seat) | Only plan with edit rights |
| D16 | 12-02 | Phase 2: storefront PB sections restyled (owner Q1); customer_app frozen (Q2); R1–R19, visibility changes and hub screens approved (Q3) | Owner answers in chat, recorded in 12 §5 |
| D17 | 12-02 | Hubs are new read-only landing pages that link to the existing screens; no existing screen is replaced or merged | Approval covers new pages, not replacing old ones |
| D18 | 12-02 | `finance_admin` keeps refund approve/reject via `transactions.view` (R14 side effect) | Owner: "Keep it" |
| D19 | 12-02 | Finance view permissions added to the seeder; `public/docs` moved behind admin login at `/docs/internal` | Owner: "Yes, do both" |

## 6. Risks
| Risk | Mitigation |
|---|---|
| Uncommitted Dec 1–2 work in the same files | Never revert/overwrite; edit in place, re-read before editing, no formatting of untouched files |
| JS relies on CSS classes/IDs (DataTables, sidebar, modals, page builder) | Audits list selectors; we only add classes or restyle existing ones |
| Token remap changes semantic colours (e.g. blue = info) | Remap only `primary`/neutral scales; status colours keep their semantic hues |
| Other sessions editing concurrently | Check `git status`/mtime before editing a file; leave notes in the shared notes folder |

## 7. Links
- Figma redesign file: https://www.figma.com/design/jxBNi8Fkc8AdRNRv3X0mjc (node ids in `figma/state-ledger.json`)
- Existing (do not overwrite): https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN
- Phase 2 plan: [12-phase-2-gap-plan.md](12-phase-2-gap-plan.md)
