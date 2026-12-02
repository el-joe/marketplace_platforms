<?php

namespace App\Services\Promotions;

use App\Enums\FlashSaleStatus;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use App\Models\WarehouseInventory;
use App\Services\ActivityLoggerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Campaign lock (client note M2-15, PROMO-ENGINE P-8): while a campaign with lock_listings is live, the seller
 * (vendor or marketer, web or API) cannot change a listing that is in it — price, status, fulfillment, quantity
 * offers, promo consent — and can only increase its stock. Admins can still edit; their edits are logged.
 */
class CampaignLockService
{
    /** Submission statuses that keep a listing inside a live campaign. */
    public const LOCKING_SUBMISSION_STATUSES = ['approved', 'live', 'active', 'sold_out'];

    /** @var array<string, FlashSale|false> */
    private array $cache = [];

    /** The live campaign locking $listing, or null. */
    public function lockingCampaign(Model $listing): ?FlashSale
    {
        $type = ListingRef::typeOf($listing);
        $key = $type.':'.$listing->getKey();

        if (! array_key_exists($key, $this->cache)) {
            $column = match ($type) {
                ListingRef::ADMIN => 'admin_listing_id',
                ListingRef::MARKETER => 'marketer_listing_id',
                default => 'vendor_listing_id',
            };

            $submission = FlashSaleSubmission::query()
                ->where($column, $listing->getKey())
                ->whereIn('status', self::LOCKING_SUBMISSION_STATUSES)
                ->whereHas('flashSale', fn ($q) => $q->where('status', FlashSaleStatus::Live->value)
                    ->where('lock_listings', true)
                    ->where(fn ($w) => $w->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', now()))
                    ->where(fn ($w) => $w->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', now())))
                ->with('flashSale')
                ->first();

            $this->cache[$key] = $submission?->flashSale ?? false;
        }

        return $this->cache[$key] ?: null;
    }

    public function isLocked(Model $listing): bool
    {
        return $this->lockingCampaign($listing) !== null;
    }

    /** The request is made by a seller (vendor / marketer panel or app) and not by an admin. */
    public function sellerActorPresent(): bool
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return false;
        }

        if ($this->guardCheck('admin')) {
            return false;
        }

        foreach (['vendor', 'vendor_api', 'marketer', 'marketer_api'] as $guard) {
            if ($this->guardCheck($guard)) {
                return true;
            }
        }

        return false;
    }

    public function adminActorPresent(): bool
    {
        return $this->guardCheck('admin');
    }

    /** Throws a 422 with the campaign name and end date when a seller edits a locked listing. */
    public function assertSellerMayEdit(Model $listing, string $field = 'campaign_lock'): void
    {
        if (! $this->sellerActorPresent()) {
            return;
        }

        $campaign = $this->lockingCampaign($listing);
        if ($campaign !== null) {
            throw ValidationException::withMessages([$field => $this->message($campaign)]);
        }
    }

    /** Only stock increases are allowed on a locked listing (seller side). */
    public function assertStockChange(Model $listing, int $delta, string $field = 'adjustment'): void
    {
        if ($delta >= 0 || ! $this->sellerActorPresent()) {
            return;
        }

        $campaign = $this->lockingCampaign($listing);
        if ($campaign !== null) {
            throw ValidationException::withMessages([$field => __('promotions.lock.stock_decrease_blocked', [
                'campaign' => localized($campaign),
                'date' => $campaign->sale_ends_at?->format('Y-m-d H:i'),
            ])]);
        }
    }

    /** Same rule for a warehouse inventory row (resolves its vendor / admin / marketer listing). */
    public function assertInventoryChange(WarehouseInventory $row, int $delta, string $field = 'adjustment'): void
    {
        if ($delta >= 0 || ! $this->sellerActorPresent()) {
            return;
        }

        $listing = match (true) {
            $row->vendor_listing_id !== null => VendorListing::find($row->vendor_listing_id),
            ($row->marketer_listing_id ?? null) !== null => MarketerListing::find($row->marketer_listing_id),
            default => null,
        };

        if ($listing !== null) {
            $this->assertStockChange($listing, $delta, $field);
        }
    }

    public function message(FlashSale $campaign): string
    {
        return __('promotions.lock.edit_blocked', [
            'campaign' => localized($campaign),
            'date' => $campaign->sale_ends_at?->format('Y-m-d H:i'),
        ]);
    }

    /** Write the activity-log line for an admin edit on a locked listing (A6). */
    public function logAdminOverride(Model $listing, array $changes): void
    {
        $campaign = $this->lockingCampaign($listing);
        if ($campaign === null) {
            return;
        }

        app(ActivityLoggerService::class)->log(
            description: 'Listing edited during live campaign '.$campaign->name_en,
            subject: $listing,
            causer: auth('admin')->user(),
            properties: ['flash_sale_id' => $campaign->id, 'changes' => $changes],
            logName: 'campaigns',
            event: 'campaign_lock_override',
        );
    }

    public function flush(): void
    {
        $this->cache = [];
    }

    private function guardCheck(string $guard): bool
    {
        try {
            return auth()->guard($guard)->check();
        } catch (\Throwable) {
            return false;
        }
    }
}
