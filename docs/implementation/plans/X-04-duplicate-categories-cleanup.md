# X-04 — Duplicate categories cleanup (merge tool + manual procedure)

| | |
|---|---|
| Finding | X-04 (tester, not the client) · Task T-0905 |
| Size | S (manual) / M (merge tool) |
| Estimate | Manual procedure: 0.5 day admin work. Merge tool: BE 2 · FE 0.5 · QA 1 = **3.5 dev-days** (+0.5 day admin data work) |
| Depends on | Should run **before** M1-11 (category scopes). The merge tool uses M2-25 (trash) if available, and plain soft-delete otherwise. |

## 1. Goal and finding
> «أسماء فئات مكررة في قائمة المتجر: «الجمال والعطور» مرتين، «المنزل» و«المنزل والمعيشة»، «البقالة» و«البقالة والطعام»، «الألعاب» مرتين»

Remove duplicate or near-duplicate categories from the storefront menu without losing products, commissions, links or SEO.

## 2. Decisions already made
- Treat it as data cleanup first (REQUIREMENTS-ANALYSIS). The owner permits local data work; production changes are done by the admin.

## 3. Current state (verified)
- `categories` is a nested set (`lft/rgt/depth`) with soft deletes, a unique `slug`, `is_active/is_visible`, and per-country exceptions in `country_categories`. Old slugs can redirect through the `slugs` table (`sluggable_type/id`, unique `slug_url`).
- **No merge or bulk "move products to category" action exists.** `Admin\ProductController@bulkAction` supports only delete/publish/archive/feature.
- Tables referencing a category (all must be repointed on merge):
  - `products.category_id`, `category_attributes`, `category_commission_tiers`, `category_shipping_methods`, `commissions`, `country_categories`, `coupons.category_id`, `custom_page_category_map`, `page_block_categories`, `paid_ad_slots`, `ad_campaign_category_targets`
  - `marketer_category_commissions`, `marketer_commission_country_settings`, `marketer_commission_rules` (+ json `excluded_category_ids`), `marketer_campaign_category_rules`, `marketer_job_categories`, `marketer_marketer_job_category`
  - `product_bestseller_rankings`, `product_country_buybox`, `tax_rules`, `warranty_plans`, `vendor_category_enrollments.product_category_id`, `vendor_contracts.product_category_id`, `customer_special_requests`, `marketing_fee_category_settings`
  - `countries.cod_supermall_category_id`, `marketer_profiles.broker_category_id`
  - historical rows such as `order_items.commission_category_id`, which must **not** be changed
  - plus `product_category_placements` once M1-11 exists.

## 4. Procedure A: manual, zero code (immediate)
1. Export the category tree (admin categories index) and list each duplicate pair with its product count per country.
2. For each pair, choose the **canonical** category, normally the one with more products, the correct commission and the better slug.
3. **Hide** the duplicate: set `is_visible=0`. Do not delete yet. The menu is clean immediately with no data risk.
4. Move the duplicate's products to the canonical category: edit each product's category (fine for small counts).
5. Compare commission %, attributes and the return window on both. Copy any missing settings to the canonical category.
6. When the duplicate has 0 products and no children, delete it (it goes to the trash), and add its slug to the `slugs` table pointing at the canonical category, so old links redirect.

Procedure A is fine if each duplicate has only a few products.

## 5. Procedure B: merge tool (recommended, reusable)
### User story
**Admin (catalog):** I pick a *source* category and a *target* category, see a dry-run of everything that will move, confirm, and the source disappears with its links redirected.

### Backend
- `App\Services\Catalog\CategoryMergeService`. Its `preview(source, target)` returns counts per table, conflicts and warnings:
  - different commission rates
  - target is a descendant of the source (forbidden)
  - different country availability
  - attributes missing on the target
- `merge(source, target, options)` runs in one DB transaction, locked:
  - Move the children: re-parent the source's direct children under the target (nested-set `appendToNode`, then `Category::fixTree()` scoped).
  - Repoint the foreign keys listed in section 3, **except historical financial rows** (`order_items.commission_category_id`, `commissions` rows already calculated).
  - For pivots with unique keys (`category_attributes`, `country_categories`, `vendor_category_enrollments`, `marketer_*_category*`, `category_shipping_methods`, `page_block_categories`), the target's row wins. Duplicates from the source are dropped and reported.
  - Update the JSON lists (`marketer_commission_rules.excluded_category_ids`).
  - Add a slug redirect: insert the source slug(s) into `slugs` pointing to the target.
  - Soft-delete the source. A trash entry is created when M2-25 is live; its preview says "merged into X; restore not recommended".
  - Recalculate counts by dispatching `RecalculateCategoryStatsJob` and flushing the nav caches (`Category::flushNavCaches()`).
  - Write an activity log entry with the full preview payload.
- Permission: `categories.merge` (migration grant to `super_admin`, `catalog`).
- Command `catalog:find-duplicate-categories`: normalizes names (AR/EN, removes "&/و", case, spaces) and lists candidate pairs with product counts. It is report-only.

### UI (admin)
- On `admin/categories` (index and tree rows), add a "Merge into…" action: a modal with the target select, the preview table (rows per table, conflicts in amber), and the typed category name to confirm.
- Figma: frame *Admin / Merge categories modal*.

## 6. Edge cases
- The source has children with the same names as the target's children → the preview flags a nested duplicate; merge those afterwards, recursively, one level at a time.
- The target is inactive in some countries where the source was active → a warning. The `country_categories` rows of the target win, so the admin reviews availability after the merge.
- A different commission rate → the target's rate applies to future orders only (a warning shown). Past orders are untouched.
- Slug collision in `slugs` (the source slug is already a redirect) → it is updated to point to the target.

## 7. Acceptance criteria
1. After cleanup, the storefront menu (`/categories` nav tree) shows each of the 4 reported names once, in AR and EN, for every country.
2. All products of the merged categories are reachable in the canonical category, and the product counts are correct.
3. Old category URLs redirect (301) to the canonical category.
4. No historical order or commission row is modified.
5. The merge is logged and needs the `categories.merge` permission.

## 8. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Run `catalog:find-duplicate-categories` locally | The 4 reported pairs are listed |
| 2 | Admin: merge "Toys (2)" into "Toys", preview | Counts per table shown |
| 3 | Confirm | Source gone from the tree; products under "Toys" |
| 4 | Open the old URL `/uae-ar/…/toys-2` | Redirects to `/…/toys` |
| 5 | Storefront menu AR/EN | One "الألعاب" / "Toys" |
| 6 | Check an old order containing a toy | Commission category unchanged |
| 7 | Try to merge a parent into its own child | Blocked |

## 9. Dependencies
- Run before M1-11.
- M2-25 is optional (for the trash entry).

## 10. Risks
- Wrong canonical choice → mitigated by the preview, by hiding before merging (Procedure A steps 1–3), and by the activity-log payload for manual rollback.

## 11. Open questions for the client
1. For «المنزل» vs «المنزل والمعيشة» and «البقالة» vs «البقالة والطعام»: are these the **same** category (merge) or intentionally different (rename to make the difference clear)?
