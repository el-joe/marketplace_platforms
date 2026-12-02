# M2-25 — Admin trash bin (restore within a retention period, with warnings)

| | |
|---|---|
| Requirement | M2-25 (message 2, note 25) · Task T-1101 |
| Size | L (phase 1) + M (phase 2: soft-deletes for hard-deleted entities) |
| Estimate | BE 6 · FE admin 3 · QA 2.5 · Design 1 = **12.5 dev-days** (phase 2 adds about 3–4 days, sized after open question 1) |
| Depends on | None. X-04 (category merge) sends merged categories to the trash. |

## 1. Goal and client wording
> «وجود سلة مهملات 🗑 في لوحة تحكم الادمن لاي شي يقوم بحذفه وامكانية استرجاعه حسب المدة الذي يحددها، وكتابة تنبيه اين يجد الذي استرجعه مع الحذر … لعدم حدوث أي اشكاليات مالية»

One admin page lists everything deleted from the admin panel. An item can be restored within an admin-defined retention period. Every restore tells the admin **where the item reappears**, and warns about **financial risk**. Items older than the retention period are purged automatically and safely.

## 2. Decisions already made
- The owner said: plan everything, nothing dropped. The scope (which entities) is proposed below as a whitelist with financial exclusions; the client confirms it (open question 1).

## 3. Current state (verified)
- **41 models** in `app/Models` use `SoftDeletes`, and 44 tables have `deleted_at` in `database/schema/mysql-schema.sql`. (The audit's "50" counted text matches; 41 is the verified model count.)
  - Content and config: AdminListing, AdSupportArticle, AdSupportCollection, Address, BlogCategory, BlogPost, Brand, Category, City, ClassifiedListing, Country, CustomPage, CustomerReceiver, DeliveryAgent, DeliveryZone, Faq, HelpCenterArticle, HelpCenterCategory, Language, LiveStream.
  - Marketers and vendors: MarketerAdmin, MarketerCampaign, MarketerListing.
  - Orders and catalog: Order, Page, PageBlock, PaidAdSlot, Product, ProductVariant, Review.
  - Logistics and travel: ShippingCompanySupervisor, ShippingZone, StaticPage, TravelAgency, TravelAgencyMember, TravelInclusion.
  - Vendors and vouchers: Vendor, VendorAdmin, VendorListing, VendorProductCertification, Voucher.
- Some screens already restore their own items: `admin products/{product}/restore` (`ProductController`), plus `withTrashed`/`onlyTrashed` in the BlogPost, AdSupport*, TravelInclusion, BlogCategory, AdminListing, Vendor, City and HelpCenterCategory controllers. Page/block **revisions** restore in the page builder.
- **Many admin entities are hard-deleted** (no `deleted_at`): banners, coupons, flash sales, cart card offers, shipping methods/rates, warehouses, gift-card batches and others. Today they cannot be restored at all.
- **Soft deletes do not record who deleted.** The activity log (`App\Models\Activity`, table `activity_log`, `ActivityLoggerService::log()`) exists.
- **Unique-index trap:** e.g. `categories.slug` is unique and includes trashed rows. Restoring after someone re-created the same slug or name conflicts.
- Scheduler: `routes/console.php`.

## 4. Proposed scope

| Class | Entities | Restore | Purge after retention |
|---|---|---|---|
| **Safe**: content and catalog | Category, Brand, Product (+ its variants), ProductVariant, AdminListing, Page, PageBlock, CustomPage, StaticPage, BlogPost, BlogCategory, Faq, HelpCenterArticle, HelpCenterCategory, AdSupportArticle, AdSupportCollection, TravelInclusion, LiveStream, City, DeliveryZone | `trash.restore` | Force-delete **only if nothing references it** (e.g. a product with order items is never purged; it stays soft-deleted and is marked "kept: referenced") |
| **Caution**: money or third parties | VendorListing, MarketerListing, ClassifiedListing, MarketerCampaign (budget), PaidAdSlot, Voucher (value), Review, ShippingZone (rates), VendorProductCertification, TravelAgency, staff accounts (VendorAdmin, MarketerAdmin, TravelAgencyMember, ShippingCompanySupervisor, DeliveryAgent) | `trash.restore_sensitive` + typed confirmation; restored **inactive/paused** | Never force-deleted; anonymize only if policy requires |
| **Excluded**: never via the trash | Order (financial record), Vendor (use vendor status / suspension), Country, Language (platform config), Address, CustomerReceiver (customer-owned data) | Not listed (or read-only) | Never |
| **Phase 2**: add SoftDeletes | Banner, Coupon, FlashSale, CartCardOffer, ShippingMethod, GiftCardBatch, MarketerJob, … (list confirmed by the client) | Per class above | Per class above |

## 5. User stories
- **Admin (super/ops):** I open *Trash*, filter by type, country, who deleted it and date, and search by name. I see each item's age and "days left before permanent deletion".
- **Admin:** I click Restore and see what will happen:
  - where it reappears, with a link (e.g. "Catalog → Categories → Beauty")
  - what is **not** restored automatically (e.g. the category's products stay where they are)
  - conflicts (e.g. "a category with this slug now exists; choose a new slug")
  - for caution items, a red financial-risk notice ("This voucher had a remaining value of 200 AED. It will be restored *inactive*; check its validity before activating"), with the item name typed to confirm.
- **Super admin:** I set the retention days (global, plus an optional per-type override), and can permanently delete safe items early.
- **Auditor:** every delete, restore and purge is in the activity log with the actor.

## 6. Data model (additive)
1. `trash_entries`: the index of deleted items, so the trash list is fast and records who deleted.
   - `id, trashable_type, trashable_id, label, country_id null, risk_class enum('safe','caution')`
   - `deleted_by_type, deleted_by_id, deleted_at`
   - `purge_after timestamp null`
   - `restored_at null, restored_by_id null, purged_at null`
   - `purge_skipped_reason varchar(100) null, snapshot json` (key fields at delete time)
   - indexes `(trashable_type, trashable_id)` and `(purge_after, purged_at, restored_at)`.
2. Settings:
   - `trash_retention_days` (default 30; 0 = keep forever) and `trash_retention_overrides` (json per type), in the `settings` table under category `system`, added by migration.
3. Permissions: `trash.view`, `trash.restore`, `trash.restore_sensitive`, `trash.purge`, `trash.settings`. A migration grants all to `super_admin`, and view/restore to `operations`.
4. Phase 2: per-entity `deleted_at` columns, one additive migration per table.

## 7. Backend
- `config/trash.php` is the **registry**. Each restorable model class declares:
  - label and icon
  - `risk_class`
  - `location` (closure → route and breadcrumb text for "where it reappears")
  - `restore_as` (e.g. `['status' => 'paused']` / `['is_active' => false]`)
  - `conflicts` (closure: unique keys to check, e.g. slug or code)
  - `references` (closure: true if purge must be skipped, e.g. `OrderItem::where('product_id', …)->exists()`)
  - `cascade_restore` (e.g. Product → its own variants deleted in the same batch)
  - `permission`.
- Trait `App\Models\Concerns\Trashable`, added to the whitelisted models:
  - `deleted` (soft) → create a `trash_entries` row with the actor from `Auth::guard('admin')` (or `system`) and `purge_after = now + retention`.
  - `restored` → stamp the entry.
  - `forceDeleted` → stamp `purged_at`.
  - Each event also logs via `ActivityLoggerService` (`trashed`, `restored`, `purged`).
- `App\Services\Trash\TrashService`:
  - `list(filters)`
  - `preview(entry)`: returns location, restore_as, conflicts, references, financial notes
  - `restore(entry, resolution)`: in a transaction, applies conflict resolution (new slug/name), restores, applies `restore_as`, cascades, flushes the relevant caches (e.g. `Category::flushNavCaches`, page cache), and logs
  - `purge(entry)` (safe only, references checked).
- `App\Jobs\PurgeExpiredTrashJob`: daily at 03:30 with `withoutOverlapping`, in chunks.
  - Force-deletes safe entries whose `purge_after` has passed and that have no references.
  - Otherwise it records `purge_skipped_reason`.
  - Caution entries are never force-deleted.
- Command `trash:backfill`: creates entries for rows already soft-deleted (actor unknown; `purge_after` = now + retention, so nothing is purged instantly).
- Command `trash:purge --dry-run`: reports what would be purged.
- Existing per-screen restore actions (Products, Blog, …) keep working; they now also update `trash_entries` through the trait.

## 8. APIs and routes (admin web)
- `GET admin/trash` (index + DataTable)
- `GET admin/trash/{entry}/preview`
- `POST admin/trash/{entry}/restore`
- `DELETE admin/trash/{entry}` (purge now; `trash.purge`, safe only)
- `GET/PUT admin/trash/settings`

## 9. UI (admin)
- Sidebar: *System → Trash 🗑*, with a count badge.
- List:
  - type chips; filters (country, deleted by, date range, risk)
  - columns: name, type, deleted by, deleted at, **days left** (red under 3 days), status (in trash / kept: referenced)
  - actions: Preview/Restore, Delete permanently.
- Restore modal:
  - a green "Where it reappears" box with a link
  - a grey "Not restored automatically" list
  - an amber "Conflicts" form (new slug/name)
  - a red "Financial risk" box for caution items, with a typed confirmation
  - after restore: a toast with a "Go to item" link.
- Settings: retention days plus per-type overrides.
- Delete confirmations across the admin say: "Moved to trash. Restorable for N days."
- Bilingual strings go in `lang/{ar,en}/admin.php`; feature docs go in `resources/views/admin/docs`.
- **Figma:** frames *Admin / Trash list*, *Restore modal (safe, caution, conflict)*, *Trash settings*.

## 10. Edge cases
- **Parent deleted, child restored** (e.g. a subcategory whose parent is trashed): restore is blocked until the parent is restored, or the admin picks a new parent.
- **Product restored while its category is trashed:** a warning; the product is restored inactive.
- **Restoring a staff account** whose email or phone is now used by another account → conflict; access stays disabled until reset.
- **Voucher/gift value:** restored inactive; the preview shows the remaining value and expiry. It is never auto-reissued.
- **Marketer campaign:** restored *paused*; its budget is shown. Conversions are untouched.
- **Retention changed:** recompute `purge_after` for open entries (shorter retention never purges sooner than 24 h after the change).
- **Hard-deleted entities before phase 2:** they don't appear; the delete confirmation says "permanent".
- **Purge of a model with DB cascades** (e.g. product → custom attributes): purge only after the reference check, and only for safe entities.

## 11. Acceptance criteria
1. Deleting any whitelisted item from its admin screen creates a trash entry with the actor and the days left.
2. Restore puts it back where the modal says, with caution items restored inactive or paused. Conflicts are resolved before restore. Caches are flushed, so the item shows on the storefront again if active.
3. Excluded entities (orders, vendors, countries, languages, customer addresses) never appear as restorable.
4. The daily job purges only safe, unreferenced entries past retention; others are kept with a reason.
5. Every trash action is in the activity log.
6. Permissions are enforced: view, restore, sensitive restore, purge and settings separately.

## 12. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Delete brand "Test brand" | Toast "Moved to trash (30 days)"; trash lists it, deleted by me |
| 2 | Restore it | Modal shows "Catalog → Brands"; brand is back in the list |
| 3 | Delete category X; create a new category with the same slug; restore X | Conflict form asks for a new slug; then restored |
| 4 | Delete a voucher with a balance; restore | Red notice + typed confirm; voucher restored inactive |
| 5 | Ops admin without `trash.restore_sensitive` | Caution items show Restore disabled |
| 6 | Set retention 1 day; time-travel locally; run the job | Unreferenced brand purged; product with orders shows "kept: referenced" |
| 7 | Activity log | Entries for trashed / restored / purged |
| 8 | Mobile width 768 | Table scrolls inside `.table-responsive` |

## 13. Dependencies
- None. X-04 relies on it for safe merges (the merged source category goes to trash).

## 14. Risks
- Force-delete cascades → mitigated by the reference checks, safe-only purge and dry-run.
- Adding SoftDeletes to hard-deleted models (phase 2) changes their queries (global scope). Each entity needs a review of unique indexes and of the lists that use `DB::table` (which bypass scopes).
- Backfilled entries lack the "deleted by" actor; they show "unknown".

## 15. Open questions for the client
1. Please confirm the proposed list. Which **currently permanent** deletions must become restorable in phase 2: banners, coupons, flash sales, card offers, shipping methods, warehouses, others?
2. What default **retention period** do you want (we suggest 30 days)? Should restoring money-related items (vouchers, campaigns, listings) be limited to super-admins?
