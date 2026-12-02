# 13 — Phase 2 Report (2 Dec 2026)

**Status:** done, uncommitted (no commits, pushes or deploys). Plan and owner decisions: [12-phase-2-gap-plan.md](12-phase-2-gap-plan.md). Stream rules: [impl/STREAM-RULES-P2.md](impl/STREAM-RULES-P2.md).

## 1. What shipped
| Stream | Figma page (file `jxBNi8Fkc8AdRNRv3X0mjc`) | Code | Report |
|---|---|---|---|
| Storefront page-builder sections | 12 Storefront — Page-builder sections | 14 `sections/*.tsx` restyled + `section-styles.ts` | [impl/p2-sf-sections.md](impl/p2-sf-sections.md) |
| Storefront shop pages | 13 Storefront — Listing/PDP/Cart/Checkout | ~90 files: listing, PDP, cart, checkout, seller, gift cards, live streams, travel, Nawy Options, deals + R7, R8, R12, R13, R15, R16 | [impl/p2-sf-shop.md](impl/p2-sf-shop.md) |
| Storefront account | 14 Storefront — Account | Account shell + shared `components/account/*` on 27 routes | [impl/p2-sf-account.md](impl/p2-sf-account.md) |
| Partner + travel apps | 15a Apps — Partner & Travel | Screens + `ui_kit.dart` per app | [impl/p2-apps-partner-travel.md](impl/p2-apps-partner-travel.md) |
| Delivery + carrier apps | 15b Apps — Delivery & Carrier | Screens, sticky action bar, Open in maps | [impl/p2-apps-delivery-carrier.md](impl/p2-apps-delivery-carrier.md) |
| Admin IA | 16 Admin — Hubs | Visibility changes, R14 (additive migration), R18, Finance / People / Reports hubs | [impl/p2-admin-ia.md](impl/p2-admin-ia.md) |
| Backend fixes | — | R1 (XSS), R2–R6, R9–R11, R17, R19 | [impl/p2-backend-fixes.md](impl/p2-backend-fixes.md) |

customer_app: untouched (owner Q2), verified by `git status`.

## 2. Preservation evidence (lead)
- **Routes:** compared with `baseline/routes-after.json`. Phase 2 added 6 routes (`hubs/finance|people|reports`, `preview/page/{page}`, delivery `notifications`, partner `returns/{n}/messages`) and removed none. The 147 `api/vendor/*` routes are absent because they were merged into `api/partner` in commit `5c4594dc`, before Phase 2. The partner/payment additions in the diff come from other sessions.
- **Storefront:** combined `tsc --noEmit` clean. Home has the same 106 links and section counts before and after. Cart/checkout requests are byte-identical, checked side by side with the old code. Account pages: 108 loads with the same links and form field names.
- **Apps:** `flutter analyze` adds 0 issues in all 4 apps. Providers, repositories, routers and pubspec files are untouched.
- **Backend:** PHP lint clean on all changed files. The `public/index.php` change applies only under `php artisan serve`.
- **Admin menus:** `evidence/admin-nav-p2-admin-ia.txt`. Entries were removed only where the route denies that user.
- **Lead Chrome pass:** storefront home in Arabic at desktop width and classifieds in English at phone width render correctly, with no console errors.

## 3. Owner decisions still open
1. ~~R14 side effect~~ **Decided (owner, 2 Dec): keep it.** `finance_admin` keeps refund approve/reject through `transactions.view`.
2. ~~R14 fresh installs~~ **Done (owner, 2 Dec):** the 6 view permissions were added to `finance_admin` in `RolesAndPermissionsSeeder`. They apply only when the role is first created, so existing installs get them from the migration.
3. ~~Public docs~~ **Done (owner, 2 Dec):** `backend/public/docs/` was moved to `backend/resources/docs/internal/` (`git mv`). It is now served at `/docs/internal/*.html` on the admin domain only, behind admin login (`DocsController::internal`, route `admin.docs.internal`). The old URLs return 404 on every host, and the admin Documentation menu entry now opens the real docs index.
4. Same warranty-claims column bug on the **admin** page (`Admin\WarrantyClaimController`).
5. `/gift-cards` intermittent 500 (the backend cache returns `faqs` as an incomplete PHP object).
6. Footer payment icons (Mastercard/Visa) are database rows pointing at noon's CDN.
7. Tailwind typography plugin (the `prose` class on HTML blocks currently does nothing).
8. Account area: add Tickets to the menu, give warranty claims a detail page, move Wishlist into the account shell, protect the remaining account routes in `proxy.ts`, fix `/tickets` (no backend route), and make the orders/returns search and period filters work.
9. Apps: a confirm dialog before suspending an agent, logout moved into Profile, Cairo font bundling and a shared `nawy_ui` package (pubspec changes), the Arabic "Profile" tab label being cut off, and `fromJson` crashes when the API omits `meta`.

## 4. Not verified
- 6 page-builder section types and the new slider arrows: no local page uses them yet.
- Flutter apps on a real device: GPS pickup, camera proof and the maps launch.
- Account pages with data for returns, disputes, tickets, chats, bookings, payments and warranty claims: only their empty states were checked.

## 5. Local test data to delete later
- Draft page "ZZ PB redesign test": 20 blocks, one with a harmless XSS demo.
- Delivery assignment `01a23786-252a-7052-ba92-ca7c7a459546`.
- A `finance_admin` test admin (credentials are in the git-ignored e2e file).
- The R14 migration was run on the local DB.
