# M1-11 — Category scopes (General / Global / Nawy Options) + filter + sort + extra placement

| | |
|---|---|
| Requirement | M1-11 (message 1, note 11) · Task T-0901 |
| Size | L |
| Estimate | BE 4.5 · FE web 3 · FE admin 1.5 · FE mobile 1 · QA 2 · Design 1 = **13 dev-days** |
| Depends on | X-04 duplicate cleanup should run first, so scopes aren't assigned to duplicates. Unblocks M1-07 (Global tile) and enriches M1-01. |

## 1. Goal and client wording
> «لما يدرج الادمن اي فئة يحدد هل يريد يدرج الفئة في ناوي اوبشن او الفئات العامة أو في عالمي أو جميعها معًا (مع فلترة …) وترتيب الابجدي او حسب الاضافة الجدد/الأقدم»
> «عند ادراج منتجات ناوي أوبشن: الافتراضي هي تدرج ضمن فئات ناوي اوبشن … ويمكن ادراجه ايضا في الفئات العامة او عالمي … في اي فئة بالضبط»

The plan covers four things:
- Each category gets one or more **scopes**.
- The storefront can **filter** categories by scope and **sort** them A–Z, newest or oldest.
- Nawy Options products sit in Nawy Options categories by default.
- The admin can **also place** such a product in a specific General or Global category.

## 2. Decisions already made
- A category can be **Global (عالمي)**, **Nawy Options**, or **both**. General categories keep working exactly as today.
- Nawy Options = platform-owned listings (`admin_listings`, storefront mode `nawy_now`).

## 3. Current state (verified)
- `categories` (nested set `lft/rgt/depth`, `App\Models\Category`) has no scope columns. Visibility comes from `is_active`/`is_visible` plus per-country exceptions in `country_categories` (`CategoryCountryAvailabilityService`).
- A product has exactly one `products.category_id`. There is no pivot for extra categories.
- The browse queries filter on `whereIn('p.category_id', $categoryIds)` in `app/Services/Customer/ListingQueryService.php` (around lines 55, 127, 1097). The category product counts come from `RecalculateCategoryStatsJob` (`categories.product_count`).
- The nav tree is `GET categories` → `Customer\CategoryController@index` → `CategoryService::getNavTree()`, cached. `UnifiedCategoryService` orders by `sort_order` only.
- The storefront Nawy Options page `app/[locale]/(noon)/(pages-with-footer)/nawy-options` + `src/features/noon/nawy-options/*` shows **all** categories (`getCategoriesTreeService` → `/categories`). The `/category` grid page was added in X-01.
- Admin category form: `resources/views/admin/categories/_form.blade.php` + `CategoryFormService`. Admin product form: `admin/products/*`. Admin listings: `admin/admin-listings/_form.blade.php`.

## 4. User stories
- **Admin (catalog):** when I create or edit a category, I tick its scopes: General, Global, Nawy Options (any combination, at least one). Children default to the parent's scopes.
- **Admin (catalog):** when I create a product sold by Nawy (an admin listing), the category picker shows Nawy Options categories first. A toggle "Also show in General / Global" then lets me pick the exact category in that scope.
- **Customer:** on the categories page I can switch between *All / Nawy Options / General / Global* and sort *A–Z / Newest / Oldest*.
- **Customer:** a Nawy product placed in a General category also appears when I browse that General category.
- **Vendor:** I can't put my listing into a category that is Nawy-Options-only.

## 5. Data model (additive)
1. `categories`: add `in_general bool default 1`, `in_global bool default 0`, `in_nawy_options bool default 0`, and an index `(in_global, in_nawy_options)`.
   - Every existing row stays General, so there is no behaviour change.
   - Three flags (not an enum) allow "both" and the client's original "all together".
2. `product_category_placements`:
   - Columns: `id uuid, product_id fk cascade, category_id fk cascade, scope enum('general','global','nawy_options'), sort_order int default 0, created_by_admin_id null, timestamps`.
   - Keys: `unique(product_id, category_id)`, index `(category_id)`.
   - Purpose: extra placements in addition to `products.category_id`, the primary category, which stays the commission/attribute source.
3. Commission, attributes, return window and contracts keep using the **primary** category only. A placement is navigation only; it never changes money.

## 6. Backend
- `Category` model: add casts and scopes `scopeInScope($scope)`. The helper `scopes(): array` returns the flags that are set.
- `CategoryFormService` / admin `CategoryController@store|update`: validate at least one flag. A new child copies its parent's flags. Editing a parent offers "apply to all sub-categories" through a checkbox, which uses a nested-set range update.
- `CategoryService::getNavTree($country, ?string $scope, ?string $sort)`:
  - `$scope` filter: a node is kept if it has the flag, or if a descendant has it (so the path is kept).
  - `$sort`: `name` (by `name_ar` or `name_en` per request locale, under the `utf8mb4_unicode_ci` collation), `newest` (`created_at desc`) or `oldest`. The default stays `sort_order`.
  - The cache key gains scope, sort and locale.
- `ListingQueryService`: replace `whereIn('p.category_id', $ids)` with a shared helper `whereInCategories($builder, $ids)`:
  `(p.category_id IN ids OR EXISTS (select 1 from product_category_placements pcp where pcp.product_id = p.id and pcp.category_id IN ids))`.
  Use it in all 3 places plus facet counts. Add an index check (EXPLAIN on UAE data).
- `RecalculateCategoryStatsJob`: count placements too, distinct by product.
- Nawy Options defaulting:
  - Admin `ProductController@store` when "Sold by Nawy" is chosen, and `AdminListingController@store` when the product's primary category is not Nawy Options: show a non-blocking warning and suggest the extra placement.
  - Saving placements goes through `ProductPlacementService::sync(Product, array $placements)`, which only allows a category whose flag matches the placement scope.
- Vendor guard:
  - Partner listing create (`Partner\ListingController`) and product requests reject products whose primary category is Nawy-Options-only (`in_nawy_options=1 and in_general=0 and in_global=0`).
  - The vendor category pickers and `vendor_category_enrollments` exclude those categories.
- Cache flush: `Category::flushNavCaches()` already runs on save. Add a flush when placements change.

## 7. APIs
- `GET /api/customer/v1/{country}/categories?scope=all|general|global|nawy_options&sort=default|name|newest|oldest`. The response nodes gain `scopes: ["general","global"]` and `created_at`.
- `GET categories/browse`: same params.
- `GET browse/product/{id}`: unchanged URL. Results now include placed products.
- Admin: `PUT admin/products/{product}/placements` with `[{category_id, scope}]`.

## 8. UI
- **Admin category form:**
  - A "Where does this category appear?" card with 3 checkboxes, a scope badge in the tree row (`_tree_row.blade.php`) and a tree filter by scope.
  - Index page: a sort selector (A–Z / newest / oldest) to match the storefront.
- **Admin product form / admin listing form:**
  - A "Sold by Nawy" mode makes the category select list Nawy Options categories first.
  - A section "Also show in" lets the admin add up to N rows of scope + category (select2 limited to that scope).
- **Storefront:**
  - `/category` page (X-01) gets segmented tabs *All · Nawy Options · General · Global* (query param `scope`) and a sort dropdown (query param `sort`), both stored via `nuqs` in the URL.
  - `/nawy-options` calls `/categories?scope=nawy_options`, so the page finally shows only Nawy categories.
  - The header categories nav stays as-is (General plus whatever is visible).
- **customer_app:** the categories screen (`lib/features/categories`) gets the same tabs and sort.
- **Figma:** frames *Categories / scope tabs + sort (mobile, desktop, RTL)*, *Admin / category scope card*, *Admin / product extra placements*.

## 9. Edge cases
- A parent is Global but a child is General only → the child is reachable only under General, and the Global tree shows the parent with only its Global children.
- A category is in a scope but has no products in the country → hidden, as today (product_count / availability rules unchanged).
- A product placed in a category that is later soft-deleted → the placement is ignored by the query join (filter `categories.deleted_at is null`).
- A placement equal to the primary category is rejected by validation.
- A–Z sort in Arabic uses the collation; letters with hamza sort per MySQL rules, which is acceptable.
- Search results are not affected by scope, unless a scope filter is later added to search.
- Country availability (`country_categories`) still applies on top of scope.

## 10. Acceptance criteria
1. Existing categories are all General after the migration, and the storefront looks unchanged.
2. The admin can set any combination of scopes, and at least one is required.
3. `/category?scope=global` lists only Global categories (and their ancestor path). `sort=name|newest|oldest` reorders correctly in AR and EN.
4. `/nawy-options` lists only Nawy Options categories.
5. A Nawy product with an extra placement in a General category appears in that General category's grid and count.
6. A vendor cannot list a product whose primary category is Nawy-Options-only.
7. Commission on an order of a placed product still uses the primary category (verified by a feature test on `CheckoutPricingEngine`).

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin: edit "Perfumes" → tick Global + General → save | A Global badge shows in the tree |
| 2 | Create a child under it | Its checkboxes are pre-ticked like the parent |
| 3 | `/uae-ar/category` → tab Global | Only Global categories |
| 4 | Sort A–Z / Newest / Oldest (AR and EN) | Order changes accordingly; the URL keeps `?scope=&sort=` |
| 5 | Admin: product sold by Nawy, primary = a Nawy Options category, add placement General "Home" | Product visible in `/uae-ar/…/home` grid |
| 6 | `/uae-ar/nawy-options` | Only Nawy Options categories |
| 7 | Partner: try to list a product in a Nawy-only category | Blocked with a clear message |
| 8 | Mobile 375 px | Tabs scroll horizontally, no overflow |

## 12. Dependencies
- X-04 (merge duplicates first).
- M1-07 and M1-01 consume it.

## 13. Risks
- Browse query performance with `OR EXISTS`. Mitigation: indexes, EXPLAIN on live-sized data, and a UNION fallback if needed.
- Admins may be confused about primary category vs placements. Mitigation: the help text "primary = commission & attributes".

## 14. Open questions for the client
1. Is **Global (عالمي)** purely a navigation grouping the admin decides (recommended), or must it be tied to international/cross-border products (e.g. `admin_listings.is_global_shipping`)?
2. Should vendors also be allowed to request an extra placement in a Global category for their products, or is extra placement an admin-only tool for Nawy products (recommended)?
