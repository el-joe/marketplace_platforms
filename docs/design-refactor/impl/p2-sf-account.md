# P2-S5 — Storefront account area (stream `sf-account`)

Date: 2026-12-02. Scope: the customer account area, `frontend/app/[locale]/(noon)/(profile)/**` (27 routes + detail pages) and the feature folders used only by those routes. Strict Preservation Mode: presentation only. No behaviour changes were in this brief, so the "approved behaviour change" table is empty.

Figma: page **14 Storefront — Account** in `jxBNi8Fkc8AdRNRv3X0mjc` (node ids in [`figma/ledger-sf-account.json`](../figma/ledger-sf-account.json)). 3 local components (Sidebar, Order card, Mobile menu bar, each LTR + RTL) and 16 screens: orders list, order detail, profile form, empty state (desktop 1440) and orders list, menu open, order detail, profile form (mobile 390), in EN and AR-RTL. They reuse the file's Nav Item, Status Badge, Button, Input, Empty State, Icon/* components, the `Color` / primitive variables and the `EN/*` / `AR/*` text styles. Header, footer and bottom nav are placeholders because the storefront shell is unchanged.

## 1. What changed

### Account shell (one shell for every account page)
| File | Change |
|---|---|
| `src/layout/noon/profile/index.tsx` | Canvas `bg-gray-5`. Grid `lg:grid-cols-[280px_minmax(0,1fr)]`. The main column gets `min-w-0`, which fixes the **horizontal overflow at 390 px** (before: every account page was 598 px wide on a 390 px phone). LowerFooter is unchanged. |
| `src/layout/noon/profile/profile-sidebar.tsx` | **Desktop (lg+):** a single side card: user summary, then the three groups (same items, same order, same group headers "My Account" / "Others"), then Sign out. Active item: `bg-brand-50`, teal text, 3 px start indicator, `aria-current="page"`. Active now also matches sub-routes (`/orders/…` highlights Orders). **Mobile/tablet (< lg):** a compact bar (avatar, greeting, email, completion %) plus an "Account menu: *current section*" toggle (`aria-expanded` / `aria-controls`). It expands **the same list** (same items, order, destinations, Sign out). The list is open by default on `/profile` (the bottom-nav "My Account" landing) and closed on other pages. Before, the whole sidebar was stacked above every page on phones. |
| `src/layout/noon/profile/user-summary.tsx` | Brand avatar (800), teal completion pill and bar. Email in `<bdi>`. Same data (`useAuth().profile`). `compact` variant for the mobile bar. |
| `src/layout/noon/profile/nav-icons.ts` (new) | Lucide icons keyed by the existing `labelKey` (the storefront icon family, 2 px stroke). `nav-links.ts` is **unchanged**. If a key has no icon, the original SVG image is shown. |

### Shared presentational components — `src/components/account/` (new)
`AccountPageHeader` (title 22/30, subtitle, end actions that stack on mobile, optional back link with an RTL-mirrored arrow) · `AccountCard` · `AccountEmptyState` (illustration, title, one line, optional existing action) · `StatusBadge` (dot + label, semantic tones; `toneFromVariant()` maps the existing `<Badge variant>` colour names, so every status→colour mapping is unchanged).

### Pages (classes, wrappers and the shared components only)
- **All account pages:** one surface style (white, radius 14, hairline `gray-borders`, no shadow, padding 16/20). One heading scale: H1 22/30 (20 on mobile), section H2 16 semibold. Teal primary buttons (`bg-brand-600`). Filters are full width on mobile and inline on desktop (40 px, radius 10). Done with a scripted class pass (`Card`/`h1`/`h2` class strings only) plus targeted edits.
- **Orders:** `AccountPageHeader` + filter (same `status` query key through `useApiFilter`). Groups "In progress" / "Completed" (same split). `OrderGroupCard` is redesigned: dot status badge (inside the same `h2`), full-width item row links (same `href`), RTL chevron, id footer.
- **Order detail (tracking):** header with a back link to `/orders`. Order id/date card wraps on mobile. Status banner uses semantic emerald/red. **Order timeline:** the stepper is now an `<ol>` with `aria-current="step"`, horizontal on md+ and **vertical on mobile**. Steps, dates and stage logic are unchanged. Address, summary link and item cards are restyled. Item rows use brand links ("File warranty claim").
- **Summary / cancel / invoice:** title and back-link styles. The cancel form rows stack on mobile; the reason `Select` and the submit button are full width on phones.
- **Returns, Payments, Nawy Credits, Addresses:** `AccountPageHeader`. Empty states use `AccountEmptyState` with the same illustrations. Credits keeps its "Add credits" modal trigger as the empty-state action. The returns list is no longer a card inside a card.
- **Profile (form page):** 1 / 2 / 3-column responsive grids (before: a fixed `grid-cols-3`, unusable at 390). Inputs are 44 px with radius 10. Teal gender radio toggles. The submit button is full width on mobile. Same field names, schema and `useFormActions`.
- **My Warranties, Warranty Claims:** a page title is added (they had none; it uses the existing nav label keys) plus shared empty states. Claims rows use `StatusBadge`.
- **Special requests (list / create / detail), Warranty claim create:** the forms sit on a card (max width 672). Teal submit. The "New request" action moves into the header. Status badges use `StatusBadge`.
- **Tickets / Disputes (list, detail), Contracts, My Bookings, Chats, Notifications, Security (+ change password, manage devices), QR, Nawy card:** header and card styles. `StatusBadge` for status/priority/booking/contract badges. Security rows get an icon tile and an RTL chevron. Chat list and booking "no results" states sit on cards.
- `src/components/shared/order-group-card.tsx` was edited in place. It lives in `shared/` but is used **only** by the orders and returns lists (verified with grep); props are unchanged.
- `locale/{en,ar}.json`: one new key, `accountShell.menuLabel` (EN "Account menu", AR "قائمة الحساب"), inserted with the locked read-modify-write. The JSON round-trip was byte-identical.

## 2. Nav mapping (account menu)
No item was added, removed, hidden or moved between groups. The order and destinations are identical on desktop and mobile.

| Group (unchanged) | Items (same order) | Visible to same users? |
|---|---|---|
| (top) | Orders `/orders` · Returns `/returns` · My Bookings `/my-bookings` · Nawy Credits `/noon-credits` · Nawy card & points `/nawy-card` · Wishlist `/wishlist` | yes |
| My Account | Profile · Addresses · Payments · My Warranties · My Contracts · Warranty Claims · Special Requests · Gift Cards · Disputes | yes |
| Others | Chats · Notifications · Security Settings · QR Code | yes |
| — | Sign out (same `logout()` + `router.push("/")`) | yes |

Only change: on < 1024 px the list sits behind the "Account menu" disclosure (open by default on `/profile`). The links stay in the DOM (`hidden` until expanded).

## 3. Preservation checklist
Method: headless Chrome (`channel: 'chrome'`) as the local test customer. 27 routes × EN/AR × 1440/390 = 108 loads before and 108 after. Each load recorded the HTTP status, every `a[href]` outside the header/footer/bottom nav, every `input/select/textarea[name]`, and the console errors (`/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-account/compare.py`).

| Check | Result |
|---|---|
| API calls, payloads, query keys (`status` filter, `page`), React Query keys, server actions | Unchanged. No `api/`, `helpers/*actions*`, schema or hook file was touched. |
| Form field names (profile, change password, special request, warranty claim, cancel) | **Identical** before/after on all 108 loads |
| Link lists | **No link removed** on any route. Added: the `/orders` back link on order tracking (Figma design). The only diff the script reported (`/live-streams` on orders EN 1440) is the floating "On Air" pill, which appears only while a stream is live. |
| Account menu | Same 19 items + Sign out, same order and hrefs (desktop and mobile; checked by clicking: `aria-expanded` false→true, the menu link navigates, `aria-current` on the active item, open by default on `/profile`) |
| HTTP status | Same as before on every route (`/tickets` 500 and `/orders/{n}/invoice` 404 were already failing before; see §7). A `(profile)/loading.tsx` skeleton was tried and **removed**: streaming turned those 404/500 responses into 200. |
| Horizontal overflow at 390 | Before: 6 loads overflowed (orders, order detail, returns; up to 598 px). After: **0**. |
| Console | Pre-existing hydration errors (`<div>` from `<Price>` inside `<p>`) on order detail, cancel, summary and credits are **fixed** (wrapper `p`→`div`). No new errors. Still failing as before: `/tickets` (`data.filter is not a function`, 500) and the invoice / special-request-create 404 resources. |
| Fonts | `h1` computes to Inter (EN) and Cairo (AR) |
| `npx tsc --noEmit -p .` | Clean |
| eslint on changed files | 0 new problems: 21 before / 21 after on the edited files (all older `jsx-no-literals` warnings plus one older `no-explicit-any`). New files are clean. |

## 4. Screenshots
- Before: `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-account/before/<route>-<en|ar>-<1440|390>.png` (108)
- After: `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-account/after/…` (108) + `menu-open-{en,ar}-390.png`. Re-shots after the hydration/overflow fixes are in `/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/sf-account/after2/` and the updated order-detail files in `after/`.
- Reports: `before/report.json`, `after/report.json`. Scripts: `login.cjs` (token cookie for the local test customer; never prints credentials), `shoot.cjs`, `interact.cjs`, `compare.py`.

## 5. Stopped for preservation
- **Wishlist** (`/wishlist`) lives in `(pages-with-footer)` and does not use the account shell. It was left alone; moving it into the shell would change its layout route.
- **`/tickets` has no menu entry**, and **`/warranty-claims/{claim_number}` links to a route that does not exist** (no `[id]` page). Both were kept as they are.
- The orders and returns search inputs (`findItems`) and the returns "Last 3 months" select are **not wired** to anything. They are kept and only styled.
- `console.log(order)` in `orders/summary/index.tsx` (server log) was left in place.
- The shared `ui/badge`, `ui/data-table`, `Card`, `AddressCard`, `Price`, `pagination` and the checkout-shared `addresses/add-address-modal` were not edited. They are used outside the account area.

## 6. Needs owner approval
| # | Item | Recommendation |
|---|---|---|
| A1 | Add **Tickets** (`/tickets`) to the account menu (under Others), next to Disputes | Yes. Today it can only be reached by URL. |
| A2 | `/warranty-claims/{claim_number}` 404s (no detail route) | Add a detail page, or link the row to the existing order. |
| A3 | Orders/returns search box and returns period select do nothing | Wire them to the list APIs, or remove them. |
| A4 | Move Wishlist into the account shell (it is in the account menu) | Yes for consistency. It is a layout-route move, so it needs approval. |
| A5 | `D1` from Phase 1 is still open: `/tickets`, `/my-contracts`, `/nawy-card`, `/chats` are missing from `PROTECTED_ROUTES` in `proxy.ts` | Add them (owner of `proxy.ts`). |
| A6 | For sf-shop: `ui/badge` could adopt the dot + semantic-tone look of `StatusBadge`, so badges outside the account area match | Optional. |

## 7. Known issues
- Local data: returns, disputes, tickets, chats, bookings, payments and warranty claims are empty for the test customer, so those pages were checked in their empty state. No data was created: the pages offer no customer-side way to create returns, disputes or bookings without placing new orders. Orders (14), one special request, one warranty, the wallet and one address have data and were checked with content.
- `/tickets` returns 500 both before and after: the backend has no `GET /tickets` route, and the page expects an array. Not touched.
- The desktop menu and the mobile menu are two DOM copies of the same list (one is `display:none` at each breakpoint). Link extractors see each href twice.
- Figma uses the design-system Heroicons as stand-ins for the Lucide icons used in code.
- One intermittent "attributes didn't match" hydration warning was seen once on `/noon-credits` at 1440 and did not reproduce.
