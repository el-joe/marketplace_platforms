# Stream "marketer-travel": implementation report

Date: 2026-12-02. Scope: the marketer panel (`marketer.`) and the travel agency panel (`travel-agency.`). Presentation only, under Strict Preservation Mode.

## 1. Files changed (and why)

| File | Change |
|---|---|
| `resources/views/layouts/marketer.blade.php` | The dark `gray-800` 240 px sidebar is now a white 264 px rail with the violet `#6D28D9` identity (Nawy logo, "Marketer Portal" chip, violet avatar and active indicator).<br>The 27 flat links are now 7 groups, built from a config array that keeps the same route names, `routeIs()` patterns, visibility conditions and badge variables.<br>Conversations now has a chat icon.<br>Added an off-canvas drawer below `lg`: hamburger, backdrop, close button and Esc, with presentational inline JS.<br>Sticky top bar.<br>Fonts now load from Google (Inter + Cairo); the `font-cairo` / `font-inter` class is set by locale.<br>Flash messages restyled.<br>Kept: the Dec-2 additions by the other session (Offers market, Challenges, Classifieds to promote), the badge `@php` queries, `#chat-unread-badge` with its `data-count` and `hidden`/`flex` contract, the Echo chat script, `window.trans`/`t()`, `data-testid="flash-warning"`, the locale form, the logout form and the onboarding behaviour (the sidebar still renders on onboarding pages; the middleware redirect is unchanged). |
| `resources/views/layouts/travel-agency.blade.php` | The slate rail is now white with the ocean `#0369A1` identity. The 19 links are grouped by the agency day: Overview, Inquiries & bookings, Packages, Team, Finance & reports, Settings. Every `@if` condition is identical, including the owner-only Team/Roles and the `hidden` class on Bank Accounts.<br>The 140-line inline `<style>` block moved to `travel-agency.css`.<br>Fonts now load from Google.<br>Added a backdrop and an in-drawer close button, and Esc closes the drawer.<br>Kept: `#ta-sidebar` (and its `.open` class), `#ta-content`, `#ta-topbar`, `#ta-main`, `toggleMobileSidebar()`, the `aria-label="{{ __('travel.nav.toggle_menu') }}"` outside-click handler, `.nav-badge` / `.nav-badge.rose`, `.brand`, `.sidebar-footer`, the language dropdown forms and the portal JS bundle.<br>The brand still shows the guard user's name. The agency name (`$taAgency`) is shown as a small caption in the footer only when it differs. |
| `resources/css/redesign/marketer.css` | Rail, nav, badge, drawer and top bar styles, plus the dashboard KPI tiles (`.mk-*`), all in `@layer components` so utilities still win. |
| `resources/css/redesign/travel-agency.css` | The former inline sidebar CSS, rebuilt on tokens: white rail, ocean active state, drawer with backdrop, KPI tiles (`.ta-*`). Also one deliberately unlayered rule; see "Stopped for preservation". |
| `resources/views/marketer/dashboard.blade.php` | The 4 KPI tiles are now links with icons, pointing to Invitations, Active campaigns, Reports and Commissions. All four routes sit in the same `auth.marketer` group as the dashboard.<br>Invitation rows are restyled; Accept is teal and Reject is a secondary button. The same forms are still posted.<br>Chart colour changed from yellow to violet. |
| `resources/views/travel-agency/dashboard.blade.php` | The 5 count tiles are reordered to put today's queue first: pending documents, new inquiries, pending review, active packages, total bookings. Each has an icon and a clear number.<br>A tile is a link only when `is_owner \|\| can(<perm>)` holds. That is the exact check in `TravelAgencyPermissionMiddleware`, so only users who can open the target see a link. Targets use the existing `status` query keys: `bookings?status=pending_documents`, `inquiries?status=new`, `packages?status=pending_review` and `packages?status=active`; total bookings links to `bookings.index`.<br>The package status breakdown is a compact grid linking to `packages?status=<key>` under the same check.<br>Revenue sits beside it. Tables are wrapped in `.table-responsive`. |
| 56 + 29 marketer/travel views (two scripted passes; diffs in the scratchpad `recolor-applied.diff` and `recolor2-applied.diff`) | Colour tokens only:<br>• yellow primary buttons/CTAs (`bg-yellow-400/500 text-gray-900`) → teal `bg-primary-600 hover:bg-primary-700 text-white`<br>• blue primary buttons and active filter pills → teal<br>• `focus:ring/border-yellow-*` and `focus:ring/border-blue-*` → `primary-*`<br>• yellow/blue text links → `text-primary-700`<br>• travel Alpine tab underline → teal<br>Semantic status maps (`bg-yellow-100 text-yellow-700`, `bg-blue-100 text-blue-700`, …), KPI numbers and the JS-driven cover badge / ring in `bookable-units/edit` were deliberately not touched. No `name`, `id`, `data-*`, `x-*`, route or form target changed. |
| `marketer/profile`, `marketer/auth/login`, `travel-agency/auth/login` | Identity tiles moved to the panel accent: violet for marketer, `sky-700` (#0369A1) for travel. The buttons were already covered by the token pass. |
| `marketer/{promote/bookings/index,promote/bookings/show,listings/show,listings/edit,inventory/*}`, `travel-agency/{change-requests/index,roles/index,bookings/show,bookings/create,finance/sales-report,finance/payouts}` | Physical direction classes replaced with logical ones: `text-left` → `text-start`, numeric `text-right` → `text-end`, Arabic-first `text-right` headers → `text-start`, `mr-1` → `me-1`, `pr-5` → `ps-5`, `ml-2` → `ms-2`. Absolute-positioned overlay buttons are left as they are because JS writes the same classes. |

No PHP, routes, controllers, lang files, JS business logic or shared components were changed, so pint was not needed. `resources/js/{marketer,travel_agency}/**` was not changed. The drawer script is inline in each layout, so the double-bundled `promote-bookings.js` → `app.js` cannot register it twice.

## 2. Navigation mapping

### Marketer (27 original items + 2 added entry points)
Group headers are inline AR/EN strings in the layout. Lang files are not in this stream's ownership; see "Needs owner approval".

| # | Item | Route name | Original group | New group | Same users? |
|---|---|---|---|---|---|
| 1 | Statistics | `marketer.dashboard` | flat | Overview | yes |
| 19 | Conversations (badge `#chat-unread-badge`, now has an icon) | `marketer.conversations.index` | flat | Overview | yes |
| 3 | Campaign Invitations (badge) | `marketer.invitations.index` | flat | Campaigns & offers | yes |
| 4 | Active Campaigns | `marketer.campaigns.active` | flat | Campaigns & offers | yes |
| 10 | Finished Campaigns | `marketer.campaigns.finished` | flat | Campaigns & offers | yes |
| 5 | Offers market | `marketer.offers.index` (active: index/show/claimed) | flat | Campaigns & offers | yes |
| 6 | Challenges | `marketer.challenges.index` | flat | Campaigns & offers | yes |
| 11 | Samples | `marketer.samples.index` | flat | Campaigns & offers | yes |
| 13 | Orders | `marketer.orders.index` | flat | Links & tracking | yes |
| 14 | Reports | `marketer.reports.index` | flat | Links & tracking | yes |
| 9 | Promoted by others | `marketer.campaigns.promoted-by-others` | flat | Links & tracking | yes |
| 2 | Customer Requests (badge) | `marketer.special-requests.index` | flat, `isBroker()` | Deals & jobs, still `isBroker()` only | yes |
| 8 | Influencer products | `marketer.campaigns.peer-products` | flat | Deals & jobs | yes |
| 7 | Classifieds to promote | `marketer.offers.classifieds` | flat | Deals & jobs | yes |
| 21 | Exclusive Contracts | `marketer.exclusive-contracts.index` | flat | Deals & jobs | yes |
| 15 | Product Listings | `marketer.listings.index` | flat | Selling | yes |
| new | Inventory management | `marketer.inventory.index` (active `inventory.*`) | none (URL only) | Selling | **Added entry point, no access change.** It sits in the same `auth.marketer` group with no extra middleware or controller gate, so every marketer who sees the link can already open the route. |
| 16 | Product Requests | `marketer.product-requests.index` | flat | Selling | yes |
| 18 | Classifieds (badge `$unreadInquiries`) | `marketer.classified-listings.index` | flat | Selling | yes |
| 23 | Flash Sales (badge) | `marketer.flash-sales.index` | flat | Selling | yes |
| 17 | Voucher Share Invitations | `marketer.coupon-participation.index` | flat | Selling | yes |
| 26 | Paid Promotion | `marketer.promote.index` (active `promote.*` except `promote.bookings.*`) | flat | Selling | yes |
| new | My Promotions | `marketer.promote.bookings.index` (active `promote.bookings.*`) | none (URL only) | Selling | **Added entry point, no access change.** Same `auth.marketer` group; the controller scopes data to the logged-in marketer. |
| 22 | Ad Packages | `marketer.ad-packages.index` | flat | Selling | yes |
| 24 | Commissions | `marketer.finance.commissions` | flat | Earnings & payouts | yes |
| 25 | Wallet | `marketer.finance.wallet` | flat | Earnings & payouts | yes |
| 12 | Profile | `marketer.profile` | flat | Account & support | yes |
| 20 | My contracts | `marketer.contracts.index` (active `contracts.*`, `contract.*`) | flat | Account & support | yes |
| 27 | Technical Support | `marketer.support.index` | flat | Account & support | yes |
| – | Log out (POST) | `marketer.logout` | footer | footer | yes |

The only active-state change is that "Paid Promotion" is no longer highlighted on `promote.bookings.*` pages, because "My Promotions" is highlighted there instead.

### Travel agency (19 items)
| Item | Route | Condition (unchanged) | Original | New group | Same users? |
|---|---|---|---|---|---|
| Dashboard | `travel-agency.dashboard` | always | flat | Overview | yes |
| Performance | `travel-agency.performance.index` | `can('reports.view')` | flat | Overview | yes |
| Interested Customers (rose badge) | `travel-agency.inquiries.index` | always | flat | Inquiries & bookings | yes |
| Bookings (amber badge) | `travel-agency.bookings.index` | always | flat | Inquiries & bookings | yes |
| Packages | `travel-agency.packages.index` | always | flat | Packages | yes |
| Bookable Units | `travel-agency.bookable-units.index` | always | flat | Packages | yes |
| Campaigns | `travel-agency.campaigns.index` | `can('campaigns.view')` | flat | Packages | yes |
| Team | `travel-agency.team.index` | `isOwner()` | flat | Team | yes |
| Roles | `travel-agency.roles.index` | `isOwner()` | flat | Team | yes |
| Revenue | `travel-agency.finance.revenue` | `can('reports.view')` | flat | Finance & reports | yes |
| Payouts | `travel-agency.finance.payouts` | `can('reports.view')` | flat | Finance & reports | yes |
| Sales Report | `travel-agency.finance.sales-report` | `can('reports.view')` | flat | Finance & reports | yes |
| Wallet | `travel-agency.finance.wallet` | `can('bank_accounts.view')` | flat | Finance & reports | yes |
| Revenue Report | `travel-agency.reports.revenue` | `can('reports.view')` | flat | Finance & reports | yes |
| Bookings Report | `travel-agency.reports.bookings` | `can('reports.view')` | flat | Finance & reports | yes |
| Packages Performance | `travel-agency.reports.packages` | `can('reports.view')` | flat | Finance & reports | yes |
| Profile | `travel-agency.profile.edit` | always | flat | Settings | yes |
| Bank Accounts (`class="hidden"` kept) | `travel-agency.bank-accounts.index` (active also `change-requests.*`) | `can('bank_accounts.view')` | flat | Settings | yes. It renders exactly as before; see below. |
| Support (amber badge) | `travel-agency.support.index` | `can('support.view')` | flat | Settings | yes |
| Logout (POST) | `travel-agency.logout` | always | footer | footer | yes |

## 3. Preservation checklist
- [x] Every original nav destination is still present, with the same route name, the same visibility condition and the same badge variable. Checked by `drawer.cjs`: 28 marketer links for an influencer test account (26 originals; Customer Requests is broker-only and correctly absent; plus 2 added entry points) and 19 travel links for an owner.
- [x] Every marketer link returns HTTP 200. Travel links return 200 except Wallet (500) and Bank Accounts (404), both pre-existing; see Known issues.
- [x] No change to routes, controllers, requests, models, migrations, lang files, permissions or JS business logic.
- [x] No form `name`, `action` or method changed. No `id`, `data-*`, `data-testid`, `x-data`, `x-*` or `__ID__` hook changed. Every JS hook listed in audits B §3.10 and C §1.11 was grepped after the passes.
- [x] Chat badge contract (`#chat-unread-badge`, `data-count`, `hidden`/`flex` toggling, `refreshChatBadge`, Echo listener) unchanged. `.mk-badge` sets no `display`.
- [x] Travel hooks are unchanged: `#ta-sidebar`, `.open`, `toggleMobileSidebar()`, the aria-label outside-click handler, `#ta-content`, `#ta-topbar` and `#ta-main`.
- [x] Onboarding: the layout still shows the sidebar during onboarding, and `MarketerAuth` redirects as before.
- [x] Primary buttons are teal everywhere. Violet and ocean are used only for the rail identity, the active state, avatars and logo tiles.
- [x] AR (rtl) and EN (ltr) at 1440 and 390 for 18 marketer and 16 travel pages (136 loads). No new console errors; the only errors are the Reverb WebSocket (dev server not running) and the pre-existing failures listed below. No horizontal overflow at 390.
- [x] Drawer opens and closes in both directions. Closing works via the backdrop, the X button and Esc. The rail slides in from the right in RTL.

## 4. Screenshots
All in `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/marketer-travel/`:
- `before/`: `{marketer,travel}_<page>-{en,ar}-{1440,390}.png` plus `report.json` (132 loads).
- `after/`: the same set (136 loads; adds travel `/support/tickets` and `/bank-accounts`) plus `report.json`.
- `after/{marketer,travel}-drawer-open-{en,ar}-390.png`.
- Scripts: `shoot.cjs`, `drawer.cjs`, `recolor.py`, `recolor2.py`, plus the applied diffs.

## 5. Stopped for preservation
- **Travel "Bank Accounts" link is visible today, not hidden.** The audit (and this brief) say it is "never visible", but before the redesign the inline `#ta-sidebar nav a { display:flex }` rule was unlayered and out-ranked Tailwind v4's layered `.hidden`. Users with `bank_accounts.view` therefore saw the link; it is visible in the before screenshot. I kept that rendering exactly: the markup keeps `class="hidden"`, and one unlayered `#ta-sidebar nav a.hidden { display:flex }` rule reproduces the old behaviour. Changing it either way changes what users see, so it needs owner approval.
- The travel login page is hard-coded `lang="ar" dir="rtl"`. Localising it changes the document direction for English users, so I left it.
- The marketer dormant `#marketer-sidebar` / `#marketer-content` rules in `app.css` are not reused. Their RTL `margin-right: 240px` applies at every width and would fight the 264 px rail. The new shell uses `#mk-*` ids. `app.css` belongs to the lead and was left untouched.
- Tables were not switched to `.table-base`, because its `thead th { text-left }` is not RTL-safe, so it is not a drop-in. Shared `x-stat-card`, `x-status-badge` and `x-empty-state` were not adopted where their markup or behaviour differs. KPI tiles use panel-local classes instead.
- Absolute-positioned `left-*` / `right-*` overlay buttons were left as they are, because JS writes the same classes in `bookable-units/edit`, `packages/_form` and `listings/index`.

## 6. Needs owner approval
1. Travel Bank Accounts link: hide it for real (it is currently visible, and the page returns 404 while `features.travel_agency_bank_accounts` is off) or remove the dead `hidden` class. Change Requests is reachable only through it.
2. Travel Team and Roles are shown only to `isOwner()`, while the routes allow members with `team.view` / `roles.view`. Showing them to permitted members is a visibility change.
3. Marketer type-aware ordering, for example putting broker or influencer groups first. Not done; the order is the same for every type.
4. Group header labels are inline AR/EN strings in the two layouts. Move them to `lang/{ar,en}/marketer.php` (`nav.groups.*`) and `lang/{ar,en}/travel.php`; the lead owns the lang files.
5. Marketer dashboard extras the audit suggested (wallet balance, copy-my-link card, challenge progress). These need new controller data.
6. A shared travel status-badge component for the booking, package and inquiry enums. This is a lead-owned component.

## 7. Known issues (pre-existing, not caused by this stream)
- `travel-agency/finance/wallet`: HTTP 500 for an agency without a wallet row (`Attempt to read property "balance" on null` in `finance/wallet.blade.php`). Reproduced in the before run.
- `travel-agency/team`: the DataTable XHR returns 500 (`Array to string conversion`, `TeamController.php:128`). The page itself loads.
- `travel-agency/bank-accounts`: 404 because the feature flag is off, while the nav link is visible (item 1 above).
- One transient 500 "Vite manifest not found" during another stream's concurrent build. It cleared on rerun.
- Reverb WebSocket connection refused in dev (console noise on every page).
- A local travel test account was created for this stream: `TRAVEL_AGENCY_TEST_*` in `backend/tests/admin/.auth/e2e-credentials.env`, under `# Added by redesign marketer-travel`. It is an active agency plus an owner member, and has no wallet row, which is why the wallet 500 shows up.
