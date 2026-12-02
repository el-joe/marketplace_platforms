# 12 — Phase 2: Gap Analysis & Plan (2 Dec 2026, evening)

The owner re-issued the full brief (same three documents as [00-OWNER-BRIEF.md](00-OWNER-BRIEF.md)) with extra emphasis on:
1. **Storefront (Next.js) pages** and the **page-builder components** as they render on the storefront.
2. **Application panels** (the Flutter apps), redesigned "Figma first, then code".
3. Making modules look more professional, merging where needed, **without changing logic**.

Phase 1 (docs 01–11, commit `5c4594dc`) already delivered the audit, IA, consolidation matrix, Figma design system, panel shells, page-builder *editor*, and mobile *themes*. Phase 2 covers only what Phase 1 left out. Strict Preservation Mode (brief §4) still overrides everything.

## 1. What Phase 1 did NOT cover

### 1.1 Storefront: 63 pages, about 10 redesigned
| Area | Routes | Phase 1 | Phase 2 |
|---|---|---|---|
| Shell (header, mega menu, mobile nav, product card, dialogs) | all | ✅ restyled | — |
| Marketers / marketer profile | `/marketers`, `/marketer/[slug]` | ✅ | — |
| Classifieds | `/classified/**` | ✅ | — |
| Size guide / variants / custom measurements | PDP parts, `/size-guide/[id]` | ✅ | — |
| **Home + CMS pages (page-builder output)** | `/`, `/pages/[slug]`, `/campaigns/[id]` | ❌ | **P2-S1** |
| **Category / search listing** | `/[...categorySlug]`, `/category`, `/deals` | ❌ | **P2-S2** |
| **Product detail (rest of page)** | `/products/[slug]` | partial | **P2-S3** |
| **Cart + checkout + success** | `/cart`, `/checkout/**` | ❌ (one dialog) | **P2-S4** |
| **Account area (27 routes)** | `(profile)/**`: orders, returns, addresses, payments, wishlist, tickets, disputes, warranties, bookings, contracts, special requests, security, notifications, credits, Nawy card, QR | ❌ | **P2-S5** (one shared account shell + list/detail/empty patterns) |
| Seller page, gift cards, Nawy Options, live streams, travel | 8 routes | ❌ | **P2-S6** |
| Share/redirect token pages | `/c`, `/n`, `/s`, `/r` | ❌ | Skip (redirect/utility, nothing to design) |

### 1.2 Storefront page-builder sections: 0 of 14 redesigned
`frontend/src/components/shared/page-builder/sections/`: `hero-slider`, `banner`, `images-grid`, `images-slider`, `category-pills`, `quick-entries`, `flash-sale`, `mega-deals`, `mega-deals-card`, `products-slied`, `spotlight-card`, `section-title`, `slide-caption`, `html-content`.
Phase 1 redesigned only the admin editor and kept the storefront render untouched (brief §5 "do not change rendering behavior").
**Phase 2 proposal (needs approval, Q1 below):** restyle these sections (spacing rhythm, section titles, card radius/shadow, slider controls, countdown, RTL arrows) using the same data, block order, links, click tracking and responsive breakpoints. Saved JSON and API untouched. Existing pages will **look** different but show the same content in the same order.

### 1.3 Flutter apps: themes only, no screen-level redesign
| App | Screens | Phase 1 | Phase 2 |
|---|---|---|---|
| partner_app | 34 | theme | **P2-M1** dashboard, orders list/detail, products, finance summary |
| delivery_app | 15 | theme | **P2-M2** task queue, delivery detail, proof/OTP, history |
| carrier_app | 12 | theme | **P2-M3** monitor dashboard, assignments, agents |
| travel_app | 17 | theme | **P2-M4** bookings, booking detail, finance summary |
| customer_app | 33 | untouched | **P2-M5** follows the noon UX reference (see project memory), so it needs the owner's phone references before any redesign |

Scope stays as in [08-mobile-ux-spec.md](08-mobile-ux-spec.md): mostly read-only and minimal, never dashboard replicas. Screen edits are widget/layout only (no providers, repositories, routes or API calls).

### 1.4 "Merge modules": already analysed, blocked on approvals
[03-module-consolidation-matrix.md](03-module-consolidation-matrix.md) classifies 18 areas. Everything safe (navigation grouping, cross-links, shared components) shipped in Phase 1. The remaining merges create **new screens** (Finance hub, People directory, Reports hub) or **hide items** (11-final-report §5.1). Under the preservation rules, both need the owner's yes.

## 2. Execution order (Figma first, then code)
1. **Figma** (new pages in the existing redesign file `jxBNi8Fkc8AdRNRv3X0mjc`, reusing its variables/components; nothing overwritten):
   `12 Storefront — Page-builder sections` (14 sections × desktop/mobile × LTR/RTL) → `13 Storefront — Listing/PDP/Cart/Checkout` → `14 Storefront — Account` → `15 Apps — Operator screens`.
2. **Code**, one stream per file set (no two writers on the same files): S1 sections → S2 listing → S3 PDP → S4 cart/checkout → S5 account shell → S6 misc; then M1–M4 in parallel (separate apps = separate files).
3. **QA** per stream: route list unchanged, API request bodies captured before/after and identical, AR+EN at 1440/390, console clean, existing CMS pages compared before/after (same blocks, same order, same links). Flutter: `flutter analyze` adds 0 issues; widget tree keeps every action.

## 3. Preservation checklist for Phase 2 (in addition to MASTER-PLAN §4)
- Page-builder: `to-renderable-sections.ts`, `blocks-catalog.ts`, `track-block-click.ts`, `pick-localized.ts` are **read-only**. Only the JSX/classes in `sections/*.tsx` change.
- Checkout: no change to form field names, validation, payment widgets, address/receiver payloads, or step order.
- Account: every list keeps its columns/fields, filters, pagination and actions. Shared shell = layout only.
- Flutter: no change to `*_provider.dart`, `*_repository.dart`, `api_client`, routers, `pubspec.yaml`.

## 4. Decisions needed before code
| # | Question | Default if unanswered |
|---|---|---|
| Q1 | Restyle the 14 storefront page-builder sections (same content/order, new look)? | Design in Figma only. No code until approved. |
| Q2 | customer_app: redesign now, or wait for noon phone references? | Wait |
| Q3 | Approve the pending Phase 1 items (R1–R19 bug fixes, visibility changes, Finance/People/Reports hubs)? | Stay documented, untouched |

## 5. Owner decisions (2 Dec 2026, in chat)
| # | Decision |
|---|---|
| Q1 | **Approved:** redesign the 14 storefront page-builder sections, Figma first, then code. Same data, block order, links and tracking. |
| Q2 | **customer_app: do not touch anything.** It stays out of scope for design and code. |
| Q3 | **Approved:** R1 XSS fix · R2–R19 bug fixes · visibility changes (11-final-report §5.1) · new hub screens (Finance hub, People directory, Reports hub). |

These approvals are limited to the listed items. Everything else stays under Strict Preservation Mode.
