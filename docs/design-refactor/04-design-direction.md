# 04 — Design Direction

Status: **chosen — Direction A "Calm Teal Operations", with B's density rules for data-heavy admin screens.** Decision D6 in the master plan.

## 1. Constraints that shape the direction
- Brand already exists and customers know it: teal `#06807F`, deep teal `#11535F`, yellow `#F8B200`, Cairo, Arabic-first.
- Today the web panels do **not** use the brand: Tailwind `primary` = sky `#0284c7`, admin sidebar `gray-900`, `theme-color #0284c7`, Figtree/Inter. Every panel layout invents its own chrome (marketer/delivery/travel layouts carry 400+ lines of inline nav/CSS).
- 857 Blade views share one Tailwind 4 `@theme` and `components.css`. The direction must be expressible as **tokens + a small set of shared shell components**, so it can land everywhere without touching behaviour.
- Brief anti-patterns: no generic AI-dashboard look, no heavy gradients/glass, no card soup, no random colours, no excessive borders.

## 2. Directions explored

| | A. Calm Teal Operations | B. Dense Command Center | C. Airy Light Rail |
|---|---|---|---|
| Idea | Light neutral canvas, white surfaces, brand teal for action and focus, **deep-teal sidebar** as the anchor | Dark sidebar + dark top bar, compact 36 px rows, monospace numerals, lots of data per screen | White sidebar with teal "pill" active state, large whitespace, big type |
| Strength | On-brand, calm, legible in AR + EN, strong hierarchy, works on 857 legacy views via tokens | Excellent for finance/ledger/ops tables | Friendly and modern; great for low-frequency users (vendors, marketers) |
| Weakness | Needs discipline on borders/cards | Feels heavy for vendors/marketers; dark-on-light mixing in legacy views looks patchy | Sidebar loses contrast with 40+ admin items; brand anchor weak |
| Risk on legacy views | Low (token remap) | Medium (many hard-coded `bg-white` panels clash) | Low |
| Verdict | **Chosen as the platform language** | Borrow: compact table density + numeric alignment for admin finance/ops tables | Borrow: white sidebar variant for lower-frequency role panels |

## 3. The chosen language ("one product, role-specific experiences")

**Shared everywhere:** colour tokens, type scale, spacing, radius, elevation, iconography (Heroicons outline 24 / 20 in panels; Lucide on the storefront — same 2 px stroke family), components (buttons, inputs, tables, badges, modals, empty states, page header, filter bar), interaction states and RTL rules.

**Role-specific:** each panel has a *panel identity* = sidebar style + a small accent used only for the brand mark, active indicator and the panel name chip. Primary actions are **always brand teal** so users never wonder what the main button is.

| Panel | Sidebar | Identity accent | Why |
|---|---|---|---|
| Admin | Deep teal `#0D3D45` (dark rail) | Teal 400 | Control center; dense, long menu needs strong contrast |
| Vendor (partner) | White rail, teal active pill | Teal 600 | Merchants, daily use, friendlier |
| Seller portal | No rail — centered onboarding stepper | Teal 600 | It's a funnel, not a dashboard |
| Marketer | White rail | Violet `#6D28D9` (celebrity/influencer hue already used on storefront `#460173`) | Creator identity |
| Travel agency | White rail | Ocean `#0369A1` | Travel identity |
| Supervisor (carrier) | Deep slate rail | Amber `#D97706` | Ops monitoring |
| Delivery | Bottom tab bar on phones, slim rail on desktop | Green `#16A34A` | Field users on phones |
| POS | Full-screen tablet, no rail | Teal 600 | Speed at the counter |

## 4. Tokens (implementation values)

### Colour
| Token | Value | Notes |
|---|---|---|
| primary-50…950 | `#EEF8F7 #D5EEEC #ABDCD9 #77C4C0 #3FA5A2 #12908E #06807F #086B6B #11535F #0D3D45 #082A30` | **600 = brand `#06807F`**, 800 = brand deep `#11535F`. Replaces sky. |
| gray-50…950 (neutral) | `#FAFAFB #F3F4F8 #E6E8EE #D3D6DF #A3A9B8 #7E859B #5B6275 #404553 #2A2E38 #16181E #0B0C10` | Brand-tinted neutral; 100/500/700 equal the storefront's `gray-2`, `text-gray`, `text-light` |
| accent (yellow) | `#F8B200` / soft `#FFF6DB` | Loyalty, highlights, AI sparkle only |
| success / warning / danger / info | Tailwind green / amber / red / blue (unchanged) | Semantic hues stay recognisable; status badges must not turn teal |
| surface / canvas | `#FFFFFF` / `gray-50` | Cards on canvas; avoid cards inside cards |

### Typography
- Arabic: **Cairo** 400/600/700. English: **Inter** 400/500/600/700. Numbers in tables: `font-variant-numeric: tabular-nums`.
- Scale (px/line): Display 28/36 · H1 22/30 · H2 18/26 · H3 16/24 · Body 14/22 · Small 13/20 · Caption 12/18 · Micro 11/16.
- No letter-spacing on Arabic (already enforced in `app.css`).

### Spacing, radius, elevation
- 4-pt grid: 4, 8, 12, 16, 20, 24, 32, 40, 48. Page padding 24 desktop / 16 mobile. Card padding 20 (16 compact).
- Radius: inputs/buttons 10 (`--radius-lg`), cards 14 (`--radius-xl`), modals 16, pills 999.
- Elevation: e0 border only (`gray-200`), e1 `0 1px 2px rgba(16,24,40,.05)` cards, e2 `0 8px 24px rgba(16,24,40,.08)` popovers/drawers, e3 `0 20px 48px rgba(16,24,40,.16)` modals. Rule: a surface has a border **or** a shadow, not both, except modals.

### Layout
- Breakpoints: 640 / 768 / 1024 / 1280 / 1536 (Tailwind defaults). Sidebar 264 expanded / 72 collapsed. Top bar 64. Content max width 1440 (forms 880).
- RTL: logical properties (`ps-/pe-/start-/end-`), sidebar on the right, chevrons and progress mirrored, numbers and codes stay LTR (`dir="ltr"` spans), charts keep LTR time axis with RTL legend.

### Components (behaviour unchanged, look unified)
Page header (title, breadcrumb, primary + secondary actions, optional tabs) · Filter bar (search + chips + "More filters" drawer, same order everywhere) · Data table (sticky header, 44 px rows, compact 36 px for finance/ops, row actions in a kebab menu at the end, bulk bar) · KPI card (label, value, delta, sparkline slot, link) · Status badge (dot + label, semantic colours) · Empty state (illustration 160, title, one-line help, primary action) · Skeletons · Confirm dialog (destructive red, names the object) · Drawer · Tabs (underline) · Toasts.

## 5. Dark mode
Designed in Figma for the admin dashboard and tables as a token mode (`Nawy/Dark`). **Not shipped in code in this phase**: hundreds of legacy views hard-code `bg-white`/`text-gray-900`, so a partial dark mode would look broken. Recorded as a follow-up (needs per-view adoption of semantic surface tokens).

## 6. References used (patterns only, nothing copied)
Linear / Stripe dashboard (density, quiet chrome), Shopify admin (merchant navigation grouping), Noon/Amazon seller centre (Arabic-first operations), boutiqaat (celebrity store browsing), OpenSooq (classified category tree + dense lists), boksha (size guide with measurement table + how-to-measure).
