# 02 — Information Architecture & Navigation

Principle: **one platform, one design language, role-specific doors.** Each panel keeps its own subdomain, guard, routes and permissions; only how destinations are grouped, labelled and reached changes. Every original destination stays reachable — the proof is in [03-module-consolidation-matrix.md](03-module-consolidation-matrix.md) and the per-stream mapping tables in `impl/`.

## 1. Platform map

```
                         ┌──────────── Nawy platform (one Laravel backend) ────────────┐
 Customers ── storefront (Next.js) · customer_app                                      │
 Platform staff ── admin.   (control center: everything, role-filtered)                │
 Sellers ── portal. (sign-up funnel) → partner. (merchant workspace) · partner_app       │
                    └→ pos. (in-store counter, tablet)                                 │
 Marketers/influencers ── marketer.                                                     │
 Travel agencies ── travel-agency. · travel_app                                        │
 Shipping-company supervisors ── carrier. · carrier_app                                │
 Delivery agents ── delivery. (phone-first web) · delivery_app                          │
                         └──────────────────────────────────────────────────────────────┘
 Shared engines (not merged, shared visually): Orders · Delivery assignments · Ledger/wallets/payouts ·
 Promotions · Page builder · Notifications
```

## 2. Shared navigation model (all web panels)
1. **Rail** (sidebar) = where you work. Max 2 levels: group → page. Groups ordered by frequency of use for that role: *today's work* first, *configuration* last.
2. **Top bar** = where you are and who you are: breadcrumb/title, (panel) search, language, notifications, account menu, panel switcher where it already exists ("Switch to vendor").
3. **Page header** = what you can do here: title, one primary action (teal), secondary actions, status tabs for list views.
4. **In-page tabs** for sub-areas that already exist as `?tab=` or separate routes (unchanged URLs).
5. Badges only for *to-do* counts (pending approvals, open disputes). Informational counts keep their existing logic but are styled neutral.
6. Menu search (admin `Ctrl/⌘+K`) is kept and becomes the pattern for the other long menus.

## 3. Admin sitemap (implemented — `NavigationService::applyAdminInformationArchitecture()`)
Before: 17 groups ordered historically (Catalog first, Orders 4th, Finance 13th; shipping rules under "Platform Settings"; flash sales under "Inventory"; custom pages under "Catalog"; 9 working pages with no menu path).
After: 16 groups ordered by operational priority. Items are the **same arrays** (labels, routes, params, permissions, badges); 9 orphaned pages got entries with the same permission as their route.

| # | Group | Contents (original group in brackets when moved) |
|---|---|---|
| 1 | Overview *(flat)* | Dashboard, Analytics, AI Dashboard |
| 2 | Orders & Fulfillment | Orders, Returns, Disputes, Warranty claims, **Refunds** (new entry), Packaging orders [Inventory] |
| 3 | Catalog | Products, Product requests, Platform listings, Categories, Brands, Attributes, Custom pages, **Bestsellers** (new), **Frequently bought together** (new), Warranty plans |
| 4 | Sellers | Vendors, Applications, Vendor listings, Change requests, Product certifications, Contract templates [Contracts], Contract signatures [Contracts], Acquisition commissions, My acquisition commissions [Users] |
| 5 | Warehouses & FBN | Warehouses, Transfers, Shipping surcharges, FBN inbound/marketplace/storage fees/inbound fees/minimum prices, Packaging catalog [Inventory] |
| 6 | Delivery & Shipping | Assignments, Agents, Delivery zones, Shipping companies, Carrier claims, Carrier scorecard, Shipping zones + Distance pricing, Methods, Settings, Weight slabs [Platform Settings], **International shipping rates** (new), Shipping subsidies, Vendor zone alerts [Platform Settings] |
| 7 | Finance | Payouts, Delivery payouts, Transactions, Ledger, Financial reports, Wallets, **Withdrawal requests** (new), COD settlements, **Wallet COD settlements** (new), Warranty purchases, Product-link/QR commission (kept in both places as before), Subscriptions, Plans, Invoices |
| 8 | Customers & Engagement | Customers, Support tickets [Support], Reviews [Content], Wishlists, Notifications, Newsletter [Marketing] |
| 9 | Marketing & Promotions | Flash sales [Inventory], Vendor campaign proposals [Inventory], Coupons, Coupon invitations, Vouchers, Gift cards, Cart card offers, Cart upsell, Banners, **Banner placements** (new), Ad campaigns, Nawy Ads, Paid ad bookings, Marketing fees, Nawy promotion links [Users] |
| 10 | Marketers & Affiliates | Marketers, Marketer campaigns, Campaign revenue, Challenges, Jobs, Ad packages, Product-link/QR commission [Users], Marketer settings |
| 11 | In-store & Loyalty | unchanged |
| 12 | Classifieds | Listings, Categories, Customer contracts [Contracts] |
| 13 | Travel | Packages, Bookings, Inquiries, Agencies, **Agency change requests** (new), Bookable units, Categories, Countries, Cities, Inclusions |
| 14 | Content & Storefront | Page builder, App contexts, Static pages, Blog, Blog categories, FAQs, Footer, Live streams, Help center ×2 [Support], Knowledge hub ×2, Portal content, Portal analytics |
| 15 | Platform & Access | Countries, Cities, Currencies, **Currency exchange rates** (new), Payment gateways, Document types, Admins [Users], Roles [Users], Activity log, Trash |
| 16 | Documentation | unchanged (24 entries) |
| — | Bottom links | Settings, Profile, Logout (unchanged) |

Login landing for limited admins (`firstAccessibleAdminUrl`) deliberately still walks the **original** order, so nobody lands on a different page after login. Verified: `evidence/admin-nav-preservation.txt` (every admin account, AR + EN: 0 entries missing; limited roles see exactly the same set).

## 4. Vendor (partner.) sitemap — target
Overview (Dashboard, Notifications) · **Catalog & Inventory** (Listings, Product requests, Inventory, Certifications, Warranty) · **Orders & Fulfillment** (Orders, Returns, Disputes→Support tab, FBN/warehouse shipments, Packaging) · **Promotions & Ads** (Campaigns & proposals, Flash sales, Coupons, Offers, Ads, Affiliate offers) · **Finance** (Balance & payouts, Statements, Wallet, Invoices, Subscriptions) · **In-store** (POS link where enabled) · **Store & Account** (Profile, Documents→Profile tab, Team/roles, Settings) · **Support**.
Implementation and the item-by-item mapping: `impl/partner.md`.

## 5. Marketer sitemap — target
Overview · **Campaigns & Offers** (Campaigns, Open campaigns, Affiliate pool offers, Challenges) · **Links & Tracking** (Links/QR/codes, Conversions, Reports) · **Deals & Jobs** (Influencer deals, Jobs, Conversations) · **Selling** (Listings, Inventory, Promote/bookings, Flash sales, Coupons, Classifieds) · **Earnings** (Earnings, Payouts, Wallet) · **Account & Support**. Mapping: `impl/marketer-travel.md`.

## 6. Travel agency sitemap — target (organised around the agency day)
Overview (today: new inquiries, bookings awaiting documents, departures) · **Packages** (all, drafts/pending review, bookable units) · **Inquiries & Bookings** · **Customers & Team** · **Finance & Reports** · **Agency settings** (profile, change requests, bank accounts — visibility unchanged). Mapping: `impl/marketer-travel.md`.

## 7. Supervisor (carrier.) sitemap — target
Overview (attention first: unassigned, late/SLA, agents online) · **Shipments & Assignments** · **Agents** · **COD & Settlements** · **Claims** · **Reports** (6 report tabs) · Account. Mapping: `impl/carrier-delivery.md`.

## 8. Delivery (delivery.) — phone-first
Bottom bar: Home (queue) · Active · History · Earnings · More (profile, notifications, support, …). Every original destination stays one tap away. Assignment detail: customer/pickup/drop-off cards → sticky primary action (Accept → Picked up → Deliver with OTP). Mapping: `impl/carrier-delivery.md`.

## 9. Seller portal & POS
Portal = linear funnel (Account → Business details → Documents → Contract → Review), no rail. POS = full-screen counter (Shift → Customer → Items → Payment → Receipt). Unchanged steps, restyled.

## 10. Storefront
Unchanged URL map (52 routes). Navigation improvements: keyboard-accessible mega menu, ≥11 px bottom-nav labels, celebrity stores (marketers) browsing per boutiqaat pattern, classifieds per OpenSooq pattern, "Size & fit" per boksha pattern. Details: `impl/storefront.md`.

## 11. Mobile apps
See [08-mobile-ux-spec.md](08-mobile-ux-spec.md) — minimal, purpose-driven, no dashboard replicas.
