# P2 stream: admin-ia (admin navigation, visibility, R14, R18, hubs)

Date: 2 Dec 2026. Scope: the owner-approved Phase 2 items for navigation (12-phase-2-gap-plan §5 Q3): the visibility changes (11-final-report §5.1), R14, R18, and the three new read-only hub pages. No git state changes were made. No Pest/PHPUnit runs.

## 1. Files changed

| File | Why |
|---|---|
| `backend/app/Services/NavigationService.php` | Hub constants (`ADMIN_HUB_PERMISSIONS`, `ADMIN_HUB_SECTIONS`); hubs placed as menu entry points; exact-duplicate entry shown once; `filterByPermissions()` accepts `a\|b` any-of (same as the `admin.permission` middleware); new `adminCanOpenRoute()`, `vendorCanOpenRoute()`, `adminHubSections()`; the entry-point list moved into `adminNewEntryPoints()` (unchanged content plus 3 hubs) |
| `backend/routes/admin.php` | 3 new GET routes `admin.hubs.{finance,people,reports}` (`/hubs/*`), admin auth group plus an any-of `admin.permission` taken from `NavigationService::ADMIN_HUB_PERMISSIONS`; 2 `use` lines |
| `backend/app/Http/Controllers/Admin/AdminHubController.php` (new) | Read-only hub controller. Links come from `adminHubSections()`. Counts are plain `COUNT` queries, cached for 120 s, shown only next to a screen the viewer may open, and never shown to vendor-scoped admins (`is_scoped_admin`) |
| `backend/resources/views/admin/hubs/show.blade.php` (new) | One view for all 3 hubs (header, headline `x-stat-card`s, section cards with link tiles, `x-empty-state`) |
| `backend/resources/css/redesign/admin.css` (new) + 1 `@import` line in `resources/css/app.css` | Hub styles, using logical properties only. **Note for the lead:** `app.css` is a lead file. The only change is the import line after `page-builder.css`. |
| `backend/lang/{en,ar}/admin_hubs.php` (new) | Hub copy and link descriptions. Link titles reuse the existing `admin.nav.*` labels. |
| `backend/resources/views/layouts/partials/sidebar.blade.php` | The bottom "Settings" link now shows only when the viewer passes the route's permission |
| `backend/resources/views/layouts/partials/topbar.blade.php` | R18: "Switch to vendor" now opens `partner.dashboard` |
| `backend/resources/views/components/partner-nav-item.blade.php`, `partner-nav-group.blade.php` | Vendor staff no longer see links their `vendor.can` route middleware refuses; a group with no links left is not rendered |
| `backend/resources/views/layouts/travel-agency.blade.php` | Travel Team/Roles follow the route rule. Bank Accounts follows the feature flag, owner and permission rule, and its dead `hidden` class is gone. |
| `backend/database/migrations/2026_12_02_320000_grant_finance_admin_finance_view_permissions.php` (new, additive) | R14: grants 6 read permissions to the existing `finance_admin` role. It was run on the local DB only: `migrate --path=<this file>` |
| `docs/design-refactor/figma/ledger-admin-ia.json`, `docs/design-refactor/evidence/admin-nav-p2-admin-ia.txt` (new) | Figma node ids, plus before/after navcheck evidence |

Pint was run on the PHP files I created or changed, except `routes/admin.php`. Pint already fails on that file at HEAD (import ordering), so I only kept my own `use` lines in order.

## 2. Figma (designed first)
File `jxBNi8Fkc8AdRNRv3X0mjc`, new page **"16 Admin — Hubs"** (`23:4251`). It reuses the KPI Card, Icon/* components, Color/Spacing/Radius variables and the EN/AR text styles. Rail and top bar are **copies** of the 02 Admin frames; the originals were not touched.
- Component set **Hub Link Tile** `23:4274` (Dir=LTR/RTL; Title, Description, Count, Show count)
- Finance hub EN 1440 `23:4526`, AR 1440 `23:4850`, AR 390 `23:7578`
- People directory EN 1440 `23:6965`
- Reports hub EN 1440 `23:7205`

The code follows the design: a header with an "only your screens" note, then the headline count cards, then one white card per section with a grid of tiles (icon chip, title and description, optional count chip, chevron that flips in RTL). One difference: in code, a tile's count chip is hidden when the count is 0.

## 3. Approved changes: before → after → files → verification

### 3.1 Visibility changes (11-final-report §5.1)
| Change | Before | After | Justification ("route denies this user") | Files | Verified |
|---|---|---|---|---|---|
| Admin bottom **Settings** link | Shown to every admin | Shown only when `adminCanOpenRoute('admin.settings.index')` | Route is `admin.permission:settings.view`. Finance test admin gets **403** on `/settings` (browser request) | `layouts/partials/sidebar.blade.php` | hubcheck: link visible ⇔ `settings.view` for all 7 admins. Browser: super admin 1 link, finance admin 0 links (EN+AR) |
| **Vendor staff** sidebar links | Every link for the vendor type, apart from 4 already gated | A link is hidden when the route's `vendor.can:<perm>` middleware would refuse (`NavigationService::vendorCanOpenRoute`, same `can()` call). Empty groups are not rendered. | For each hidden link I ran the real `VendorPermissionMiddleware` as that user: **302 back with "You don't have permission"** (list below) | `components/partner-nav-item`, `partner-nav-group` | Rendered sidebar per account (EN+AR): owner 47 → 47 links; `vendor_staff` 44 (computed from the old conditions) → 35; no-role staff 27 links. Browser with the owner test login: 47 links, 46 × 200, 1 × 500 (`/warranty-claims`, pre-existing R11), no overflow at 1440/390 |
| **Travel Bank Accounts** | Rendered for `bank_accounts.view` (the `hidden` class was ineffective), so it was visible; the page returns 404 while `features.travel_agency_bank_accounts` is off | Shown only when the flag is on **and** owner (`requireOwner`) **and** the route middleware passes (`is_owner \|\| can('bank_accounts.view')`) | `BankAccountController::index` does `abort_unless(flag, 404)` then `requireOwner()`. The flag is `false` locally | `layouts/travel-agency.blade.php` | Browser (travel owner): 19 → 18 links. Bank Accounts gone; the other 18 resolve except `/finance/wallet` 500 (pre-existing R11) |
| **Travel Team / Roles** | Owner only (`isOwner()`) | Owner **or** a member with `team.view` / `roles.view`, same as `TravelAgencyPermissionMiddleware` (owner bypass + `can()`); the index actions have no owner check | Adds links only; nothing is hidden from owners | `layouts/travel-agency.blade.php` | Owner still sees both (browser). No member test login exists; the rule is checked against the middleware and controller code |
| **Exact-duplicate admin entry** | "Product link / QR commission" (same route, params and permission) listed in Finance **and** Marketers & Affiliates | Shown once, in Finance (client retest R11 put it there) | Not a hidden destination: same permission, so every viewer still has it once | `NavigationService::applyAdminInformationArchitecture` | navcheck: super admin `missing=1` = this duplicate only; the route is still in their menu (dump diff) |
| "Celebrity stores" in storefront header | — | **Not done** (storefront streams own `frontend/`, per brief) | — | — | — |

Hidden vendor links per account type (each is refused by its route):
- `vendor_staff` (5 accounts): `ad-slots` (ad_slots.view), `documents`, `profile`, `payment-methods`, `shipping-companies` (settings.view), `finance.transactions`, `finance.sales-report` (finance.view), `payouts`, `nawy-promotions` (finance.payouts.view). Team, Roles and Campaign proposals were already hidden before.
- No-role staff (1 account): also `orders`, `returns`, `disputes`, `listings`, `product-requests`, `size-guides`, `marketer-campaigns`, `offers-market`.
- Owners (7 accounts): nothing hidden.

### 3.2 R14: `finance_admin` saw no Finance items
- **Before:** the role held `dashboard.view, orders.view, orders.refund, ai.view`. Every Finance route enforces `payouts.view` / `transactions.view` / `ledger.view` / `wallets.view` / `subscriptions.view` / `analytics.view`, and the menu already uses those same names. A finance-only admin therefore had **0 Finance entries** (28 entries: Overview, Orders, Docs).
- **Why a code-only fix was not possible:** NavigationService already uses the permission names the routes enforce. Showing the items without the permissions would only produce 403 links, which breaks the rule "never show what the user can't open". The mismatch was in the role's default permissions, so this needed data.
- **After:** the additive migration grants the role `payouts.view, transactions.view, ledger.view, wallets.view, subscriptions.view, analytics.view`. It grants no approve or manage permission, revokes nothing, and its `down()` is a no-op. The finance test admin now sees **11 Finance entries + Finance overview** (42 entries total), and all of them are 200 in the browser.
- **Side effects to note:**
  - `transactions.view` alone already allows refund approve/reject (existing route definition). The role already had `orders.refund`.
  - `payouts.view` also opens the Carrier scorecard, and `analytics.view` also opens Analytics. Both are read-only.
  - The combined admin `150a1d19` (which has the finance role) gained the same items (see diff).
- **Files:** the migration. The matching line in `RolesAndPermissionsSeeder` (fresh installs only) was **blocked by the permission system in this session**, so on a brand-new install the role still starts without these permissions. See §6.
- **Verified:** navcheck, hubcheck, and the browser (finance test admin, EN+AR).

### 3.3 R18: "Switch to vendor"
- **Before:** `route('vendor.dashboard')` resolved to `/api/vendor/v1/dashboard` and returned 401 (QA).
- **After:** `route('partner.dashboard')`, which is `http://partner.noon.localhost:8099/dashboard` locally and asks for a vendor login when needed.
- **File:** `layouts/partials/topbar.blade.php`.
- **Verified:** the href was read from the rendered page for both admins, EN+AR.

### 3.4 New hubs (admin)
| Hub | Route (GET) | Middleware permission (any-of = union of the linked routes' permissions) | Menu entry | Sections → existing screens | Headline counts |
|---|---|---|---|---|---|
| Finance overview | `admin.hubs.finance` `/hubs/finance` | payouts, delivery, wallets, transactions, ledger, analytics, warranty_plans, product_link_commission, subscriptions `.view` | First item of **Finance** group | Money out (Payouts, Delivery payouts, Withdrawal requests, Wallets) · Money in & reconciliation (Transactions, Refunds, Ledger, COD settlements, Wallet COD settlements) · Reports & commissions (Financial reports, Warranty purchases, Product link/QR commission) · Subscriptions (Subscriptions, Plans, Invoices) | Payouts pending · Withdrawal requests pending · Refunds pending |
| People directory | `admin.hubs.people` `/hubs/people` | customers, vendors, marketers, travel, delivery, shipping_companies `.view`, store_staff.manage, admins.view, roles.view | **Overview** (flat) | Buyers (Customers) · Sellers & partners (Vendors, Applications, Marketers, Travel agencies) · Delivery (Agents, Shipping companies) · In-store (Store staff) · Platform team (Admins, Roles) | Total count chip on each list |
| Reports | `admin.hubs.reports` `/hubs/reports` | analytics, ai, marketer_campaigns, payouts, pos_reports, fbn_min_price, products, portal_analytics `.view`, activity-log.view | **Overview** (flat) | Business overview (Analytics, AI dashboard) · Finance (Financial reports, Campaign revenue) · Operations (Carrier scorecard, POS reports, FBN minimum prices) · Catalog & content (Bestsellers, Portal analytics) · Audit (Activity log) | none |

Rules that guarantee "never show what can't be opened":
1. Each link is filtered by `adminCanOpenRoute()`, which evaluates the target route's own `admin.permission` middleware with `canAny`, exactly like `CheckAdminPermission`.
2. The hub permission is the union of its links' route permissions. The script check reports 0 uncovered and 0 unused entries.
3. hubcheck shows "can open hub ⇔ hub has ≥1 link" for all 7 admin accounts.

Existing screens, routes and controllers are unchanged.

## 4. Nav mapping table (admin, Phase 2 delta only; all other entries unchanged from 02-IA §3)
| Item | Route | Before group | After group | Visible to same users? |
|---|---|---|---|---|
| Finance overview (new) | `admin.hubs.finance` | — | Finance (first) | New entry. Visible ⇔ the route allows |
| People directory (new) | `admin.hubs.people` | — | Overview | New entry. Visible ⇔ the route allows |
| Reports (new) | `admin.hubs.reports` | — | Overview | New entry. Visible ⇔ the route allows |
| Product link / QR commission (2nd copy) | `admin.product-link-commission.index` | Marketers & Affiliates + Finance | Finance only | Yes: same users, shown once |
| Settings (bottom link) | `admin.settings.index` | Bottom, everyone | Bottom, `settings.view` only | Removed only for admins the route refuses (403) |
| Finance items for `finance_admin` | Finance routes | Not visible (no permission) | Visible | Changed by the R14 role grant, not by menu code |

Per account (navcheck, EN and AR identical):

| Account | Before | After |
|---|---|---|
| super_admin ×2 | 159 | 161 (+3 hubs, −1 duplicate) |
| no-role | 25 | 24 (−Settings link, route 403) |
| combined ops+finance+marketing | 55 | 70 (+3 hubs, +11 finance items from R14, −Settings link) |
| marketing_admin | 38 | 39 (+People, +Reports, −Settings) |
| operations_admin | 44 | 45 (+People, +Reports, −Settings) |
| finance test admin | 28 (pre-grant) | 42 |

Full output: `evidence/admin-nav-p2-admin-ia.txt`.

## 5. Preservation checklist
- No existing route, controller, request, model, existing migration or job was changed. 3 GET routes were added. Every original admin menu entry is still present for every account, except the two justified removals.
- Login landing (`firstAccessibleAdminUrl`) still walks the original definition. No account landed on a different page (both test admins landed on `/`).
- Partner/travel: routes, labels, order, `match` patterns and badges are unchanged. Only the visibility conditions above changed.
- Browser (installed Chrome, headless, Playwright):
  - Admin: super admin + finance admin, EN/AR × 1440/390 on `/` and all 3 hubs. All 200 (People hub 403 for the finance admin, as intended). No horizontal overflow. Every hub link 200. Every menu link 200 (160/160 super, 42/42 finance).
  - Console: 0 errors, apart from the intentional 403 probes.
  - Partner and travel dashboards: 1440/390, no overflow, 0 console errors.

## 6. Stopped / needs owner or lead attention
- **Seeder line for R14 not added** (blocked in this session). Fresh installs will still create `finance_admin` without the Finance read permissions. Recommendation: append `payouts.view, transactions.view, ledger.view, wallets.view, subscriptions.view, analytics.view` to the `finance_admin` list in `RolesAndPermissionsSeeder`. That list only seeds newly created roles.
- `app.css` (lead file): one `@import './redesign/admin.css';` line was added.
- Hub counts are global totals. They are hidden for vendor-scoped admins, so these hubs never show more than the underlying screens do.

## 7. Known issues (pre-existing, not caused by this stream)
- `partner /warranty-claims` 500 and `travel /finance/wallet` 500 (R11, owned by backend-fixes).
- `/delivery/cod-settlements` returned one transient 500 during the run; it was 200 on rerun. Its table overflows at 390 px (existing page, not changed).
- Local test data: admin `finance.redesign.test@example.test` (role `finance_admin`), credentials in the git-ignored `backend/tests/admin/.auth/e2e-credentials.env` under `# Added by redesign admin-ia`.

## 8. Screenshots and scripts (scratchpad, not in repo)
`/tmp/claude-1000/-home-joe--claude-spares-spare-KHwlib/6c6e84bd-2226-4671-9b2b-5c635ecaeecd/scratchpad/admin-ia/`
- `shots/after-{super,finance}-{en,ar}-{_,_hubs_finance,_hubs_people,_hubs_reports}-{1440,390}.png`
- `shots/after-{partner,travel}-dashboard-{1440,390}.png`
- Scripts: `verify-admin.mjs`, `verify-panels.mjs`, `navdump.php`, `hubcheck.php`, `vendorcheck.php`, `vendorrender.php`, `finbefore.php`
- Outputs: `verify-after.txt`, `verify-panels.txt`, `nav-before.txt`, `nav-after.txt`, `nav-diff.txt`

Before-state evidence: menu dumps taken before any change (`nav-before.txt`, `navcheck-before.txt`) and the Phase 1 screenshots.
