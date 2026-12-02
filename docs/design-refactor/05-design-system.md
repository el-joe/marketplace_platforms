# 05 — Design System

**Figma:** [Nawy — UI/UX Redesign 2026 (Design System + Panels)](https://www.figma.com/design/jxBNi8Fkc8AdRNRv3X0mjc) — new file in the owner's Pro team. The existing file "Nawy — Client Notes Dec 2026" was not touched. Node IDs: `figma/state-ledger.json`.

| Figma page | Contents |
|---|---|
| 00 Cover | Title, principle, page index |
| 01 Design System | Variables, text & effect styles, icons, components, foundations specimen, ComfyUI illustration library |
| 02 Admin Panel | Dashboard AR (RTL) + EN (LTR) |
| 03 Vendor Panel | Dashboard AR, Orders empty state EN |
| 04 Travel Agency Panel | "Today" dashboard AR |
| 05 Marketer Panel | Performance overview AR |
| 06 Supervisor Panel | Operations (attention-first) AR |
| 07 Delivery Panel | Phone: queue, assignment with sticky action, OTP (LTR digits) |
| 08 Mobile Applications | customer_app loyalty card, partner_app home (read-only), carrier_app operations |
| 09 Page Builder | 3-pane editor: toolbar, library, canvas, grouped properties |
| 10 UX Flows & Architecture | Platform map, shared engines, order→payout swimlane, navigation model |
| 11 Storefront | Celebrity stores (boutiqaat pattern), classifieds (OpenSooq pattern), Size & fit (boksha pattern) |

## 1. Tokens (Figma variables ↔ code)
| Collection | Modes | Count | Code |
|---|---|---|---|
| Primitives | Value | 83 (teal, neutral, green, amber, red, blue, violet ×11 + brand accents) | `--color-primary-*`, `--color-gray-*`, … in `backend/resources/css/app.css` `@theme`; storefront `frontend/app/[locale]/globals.css` |
| Color (semantic) | Light, Dark | 29 (`bg/*`, `text/*`, `border/*`, `icon/*`) — all aliases to primitives, scoped (fills / text / stroke) | WEB code syntax `var(--bg-surface)` etc. (future semantic CSS layer) |
| Spacing | Value | 11 (0–64) | Tailwind spacing scale (4-pt) |
| Radius | Value | sm 6 · md 10 · lg 14 · xl 16 · full | `--radius-lg: .625rem`, `--radius-xl: .875rem`, `--radius-2xl: 1rem` |

Text styles: `AR/*` (Cairo) and `EN/*` (Inter) × Display 28 · H1 22 · H2 18 · H3 16 · Body 14 · Body Strong · Small 13 · Caption 12 · Caption Strong · Micro 11.
Effect styles: Elevation e1 card, e2 popover, e3 modal, Focus ring.

## 2. Components (Figma) and their code counterparts
| Figma component | Variants / props | Code |
|---|---|---|
| Button | Style (Primary, Secondary, Ghost, Danger) × Size (Medium, Small) × State (Default, Hover, Disabled); `Label` | `.btn-primary/.btn-secondary/.btn-ghost/.btn-danger` (+ newly defined `.btn-warning/.btn-outline/.btn-danger-outline/.btn-xs`) |
| Status Badge | Tone (Success, Warning, Danger, Info, Neutral, Brand); `Label` | `x-status-badge`, `.badge` + newly defined `.badge-*` |
| Input | State (Default, Focus, Error, Disabled) | `.form-input/.form-label/.form-error/.form-hint` |
| Nav Item | Theme (Dark, Light) × State (Default, Active) × Dir (LTR, RTL); `Label`, `Icon` (instance swap), `Badge`, `Show badge` | `.nav-item`, `.nav-item.is-active`, partner/marketer/travel nav components |
| KPI Card | Dir (LTR, RTL); `Label`, `Value` | `x-stat-card`, `x-partner-stat-card` |
| Table Row | Type (Header, Row, Row Hover) × Dir | `.table-base`, DataTables v2 skin |
| Tabs, Filter Bar, Empty State (`Title`, `Description`, ComfyUI art), Confirm Dialog | — | `x-empty-state`, `x-confirm-modal`, `.modal-*`, SweetAlert2 skin |
| Icon/* (26) | Heroicons outline 24 (exact paths from `x-heroicon`) | `x-heroicon` (22 missing names added, Lucide glyphs) |

## 3. Rules
1. Primary actions are always brand teal; one primary per view.
2. Status colours are semantic (green/amber/red/blue/neutral) and never teal.
3. A surface has a border **or** a shadow, not both (modals excepted).
4. Arabic: Cairo, no letter-spacing, logical properties, mirrored chevrons/progress, numbers/codes/OTP in `dir="ltr"`.
5. Badges only for to-do counts; informational counts neutral.
6. Panel identity = rail style + accent (admin deep teal, vendor/marketer/travel white rail with teal/violet/ocean accent, supervisor slate + amber, delivery green).
7. Illustrations: "Nawy soft 3D" ComfyUI set only (see [06-visual-assets.md](06-visual-assets.md)); never UI screenshots or fake data.

## 4. Dark mode
Semantic `Color` collection has a Dark mode in Figma. Not shipped in code (legacy views hard-code `bg-white`); see master plan D-log.

## 5. Implementation map
- Backend panels: `@theme` tokens (`app.css`), shared refinements `resources/css/redesign/shell.css` (admin-scoped shell under `.nawy-admin`), per-panel `resources/css/redesign/{partner,marketer,travel-agency,carrier,delivery,portal,pos,page-builder}.css`.
- Storefront: `frontend/app/[locale]/globals.css` (teal primary, legacy blue names aliased to teal).
- Flutter: `*/lib/core/theme/app_theme.dart` in the four operator apps aligned to teal + identity accent; customer_app already on-brand.
