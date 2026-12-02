<?php

namespace App\Services\Promotions;

use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleTarget;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Campaign targeting (client note M2-16, PROMO-ENGINE P-2): one "all / selected / all except" pattern for the
 * campaign's categories (a parent covers its sub-categories), fulfillment models (fbm / fbn / cross_dock) and
 * vendors. Used to invite vendors, list the listings a seller may submit, auto-enrol and pull quantity offers.
 */
class CampaignScopeService
{
    public const MODES = [ScopeMatcher::ALL, ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT];

    public const FULFILLMENT_MODELS = ['fbm', 'fbn', 'cross_dock'];

    /** @var array<string, list<string>> */
    private array $vendorTargets = [];

    /** Whether a listing (vendor, admin or marketer) is inside the campaign's scope. */
    public function listingInScope(FlashSale $sale, Model $listing): bool
    {
        if ($sale->country_id && $listing->country_id && $sale->country_id !== $listing->country_id) {
            return false;
        }

        $categoryChain = ScopeMatcher::chain(Category::class, ListingRef::categoryId($listing));
        if (! ScopeMatcher::matches($this->categoryMode($sale), $this->categoryIds($sale), $categoryChain)) {
            return false;
        }

        $fulfillment = ListingRef::fulfillmentModel($listing);
        if (! ScopeMatcher::matches($sale->fulfillment_scope_mode ?: ScopeMatcher::ALL, array_values((array) $sale->eligible_fulfillment_models), [$fulfillment])) {
            return false;
        }

        return $this->vendorAllowed($sale, $listing instanceof VendorListing ? $listing->vendor_id : null);
    }

    /** Vendor scope; listings without a vendor (admin / marketer) follow "all except" (allowed) and "selected" (refused). */
    public function vendorAllowed(FlashSale $sale, ?string $vendorId): bool
    {
        $mode = $sale->vendor_scope_mode ?: ScopeMatcher::ALL;
        if ($mode === ScopeMatcher::ALL) {
            return true;
        }

        return ScopeMatcher::matches($mode, $this->targetIds($sale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE), $vendorId ? [$vendorId] : []);
    }

    /** Restrict a VendorListing / MarketerListing query to the campaign's category + fulfillment (+ vendor) scope. */
    public function constrainListingQuery(Builder $query, FlashSale $sale): Builder
    {
        $model = $query->getModel();
        $table = $model->getTable();

        if ($sale->country_id) {
            $query->where($table.'.country_id', $sale->country_id);
        }

        $categoryMode = $this->categoryMode($sale);
        if ($categoryMode !== ScopeMatcher::ALL) {
            $expanded = $this->expandCategoryIds($this->categoryIds($sale));
            $query->whereHas('productVariant.product', fn ($q) => $categoryMode === ScopeMatcher::SELECTED
                ? $q->whereIn('category_id', $expanded ?: ['__none__'])
                : $q->whereNotIn('category_id', $expanded));
        }

        $fulfillmentMode = $sale->fulfillment_scope_mode ?: ScopeMatcher::ALL;
        $models = array_values((array) $sale->eligible_fulfillment_models);
        if ($fulfillmentMode === ScopeMatcher::SELECTED) {
            $query->whereIn($table.'.fulfillment_model', $models ?: ['__none__']);
        } elseif ($fulfillmentMode === ScopeMatcher::ALL_EXCEPT && $models !== []) {
            $query->where(fn ($q) => $q->whereNotIn($table.'.fulfillment_model', $models)->orWhereNull($table.'.fulfillment_model'));
        }

        if ($model instanceof VendorListing) {
            $vendorMode = $sale->vendor_scope_mode ?: ScopeMatcher::ALL;
            $vendorIds = $this->targetIds($sale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE);
            if ($vendorMode === ScopeMatcher::SELECTED) {
                $query->whereIn($table.'.vendor_id', $vendorIds ?: ['__none__']);
            } elseif ($vendorMode === ScopeMatcher::ALL_EXCEPT && $vendorIds !== []) {
                $query->whereNotIn($table.'.vendor_id', $vendorIds);
            }
        } elseif ($model instanceof MarketerListing && ($sale->vendor_scope_mode ?: ScopeMatcher::ALL) === ScopeMatcher::SELECTED) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * Restrict a Vendor query to vendors allowed by the vendor scope that hold at least one active listing in the
     * category / fulfillment scope.
     */
    public function constrainVendorQuery(Builder $query, FlashSale $sale): Builder
    {
        $vendorMode = $sale->vendor_scope_mode ?: ScopeMatcher::ALL;
        $vendorIds = $this->targetIds($sale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE);
        if ($vendorMode === ScopeMatcher::SELECTED) {
            $query->whereIn('vendors.id', $vendorIds ?: ['__none__']);
        } elseif ($vendorMode === ScopeMatcher::ALL_EXCEPT && $vendorIds !== []) {
            $query->whereNotIn('vendors.id', $vendorIds);
        }

        $needsListingFilter = $this->categoryMode($sale) !== ScopeMatcher::ALL
            || ($sale->fulfillment_scope_mode ?: ScopeMatcher::ALL) !== ScopeMatcher::ALL;

        if ($needsListingFilter) {
            $query->whereHas('listings', function ($q) use ($sale) {
                $q->where('status', 'active');
                $this->constrainListingQuery($q, $sale);
            });
        }

        return $query;
    }

    /** @return list<string> */
    public function targetIds(FlashSale $sale, string $purpose): array
    {
        $key = $sale->id.'|'.$purpose;

        return $this->vendorTargets[$key] ??= FlashSaleTarget::where('flash_sale_id', $sale->id)
            ->where('purpose', $purpose)
            ->pluck('target_id')
            ->all();
    }

    /**
     * Replace the id list for one purpose.
     *
     * @param  list<string>  $ids
     */
    public function syncTargets(FlashSale $sale, string $purpose, string $targetType, array $ids): void
    {
        $ids = array_values(array_unique(array_filter($ids)));
        FlashSaleTarget::where('flash_sale_id', $sale->id)->where('purpose', $purpose)->whereNotIn('target_id', $ids ?: ['__none__'])->delete();
        foreach ($ids as $id) {
            FlashSaleTarget::firstOrCreate(
                ['flash_sale_id' => $sale->id, 'purpose' => $purpose, 'target_id' => $id],
                ['target_type' => $targetType]
            );
        }
        unset($this->vendorTargets[$sale->id.'|'.$purpose]);
    }

    public function categoryMode(FlashSale $sale): string
    {
        $mode = $sale->category_scope_mode ?: ScopeMatcher::ALL;

        // Legacy rows: a category list without a mode means "selected".
        if ($mode === ScopeMatcher::ALL && ! empty($sale->eligible_categories) && ! $sale->getAttribute('category_scope_mode')) {
            return ScopeMatcher::SELECTED;
        }

        return $mode;
    }

    /** @return list<string> */
    public function categoryIds(FlashSale $sale): array
    {
        return array_values(array_filter((array) $sale->eligible_categories));
    }

    /**
     * The ids plus every descendant (nested set), for SQL filters.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function expandCategoryIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $expanded = $ids;
        Category::whereIn('id', $ids)->get(['id', 'lft', 'rgt'])->each(function (Category $category) use (&$expanded) {
            $expanded = array_merge($expanded, Category::where('lft', '>', $category->lft)->where('rgt', '<', $category->rgt)->pluck('id')->all());
        });

        return array_values(array_unique($expanded));
    }
}
