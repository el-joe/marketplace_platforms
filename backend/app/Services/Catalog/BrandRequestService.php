<?php

namespace App\Services\Catalog;

use App\Enums\BrandRequestStatus;
use App\Models\Admin;
use App\Models\Brand;
use App\Models\BrandRequest;
use App\Models\VendorAdmin;
use App\Notifications\BrandRequestReviewed;
use App\Services\BrandService;
use App\Services\Media\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lifecycle of vendor requests to add a brand: submit, approve (create or link a Brand), reject.
 */
class BrandRequestService
{
    /** Admin sidebar badge cache key (see NavigationService). */
    public const NAV_BADGE_CACHE_KEY = 'nav.badge.pending_brand_requests';

    public function __construct(private readonly BrandService $brandService) {}

    /**
     * @param  array{name_en: string, name_ar: string, website?: ?string, notes?: ?string}  $data
     */
    public function submit(array $data, VendorAdmin $user, ?UploadedFile $logo): BrandRequest
    {
        $brandRequest = new BrandRequest;
        $brandRequest->id = (string) Str::uuid();

        $logoPath = $logo
            ? app(ImageOptimizer::class)->storeUpload($logo, BrandRequest::LOGO_DIRECTORY.'/'.$brandRequest->id, 'brand')->path
            : null;

        try {
            $brandRequest->fill([
                'vendor_id' => $user->vendor_id,
                'name_en' => trim($data['name_en']),
                'name_ar' => trim($data['name_ar']),
                'logo_path' => $logoPath,
                'website' => $data['website'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => BrandRequestStatus::Pending,
            ])->save();
        } catch (\Throwable $e) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $e;
        }

        Cache::forget(self::NAV_BADGE_CACHE_KEY);

        return $brandRequest;
    }

    /**
     * Approve: link an existing brand with the same name, otherwise create one
     * (same slug logic and logo storage as Admin\BrandController::store).
     *
     * @throws ValidationException when the request is no longer pending
     */
    public function approve(BrandRequest $brandRequest, Admin $admin): Brand
    {
        $brand = DB::transaction(function () use ($brandRequest, $admin): Brand {
            $locked = $this->lockPending($brandRequest);

            $brand = Brand::query()
                ->where('name_en', $locked->name_en)
                ->orWhere('name_ar', $locked->name_ar)
                ->first();

            if (! $brand) {
                $brand = $this->brandService->create([
                    'name_en' => $locked->name_en,
                    'name_ar' => $locked->name_ar,
                    'website_url' => $locked->linkableWebsite(),
                ]);
                $this->copyLogo($locked, $brand);
            }

            $locked->update([
                'status' => BrandRequestStatus::Approved,
                'brand_id' => $brand->id,
                'rejection_reason' => null,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
            ]);
            $brandRequest->setRawAttributes($locked->getAttributes(), true);

            return $brand;
        });

        Cache::forget(self::NAV_BADGE_CACHE_KEY);
        $this->notifyVendor($brandRequest);

        return $brand;
    }

    /**
     * @throws ValidationException when the request is no longer pending
     */
    public function reject(BrandRequest $brandRequest, Admin $admin, string $reason): void
    {
        DB::transaction(function () use ($brandRequest, $admin, $reason): void {
            $locked = $this->lockPending($brandRequest);
            $locked->update([
                'status' => BrandRequestStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
            ]);
            $brandRequest->setRawAttributes($locked->getAttributes(), true);
        });

        Cache::forget(self::NAV_BADGE_CACHE_KEY);
        $this->notifyVendor($brandRequest);
    }

    /**
     * Copy the request logo into the brand's own folder so deleting the brand logo
     * later never removes the request's file.
     */
    private function copyLogo(BrandRequest $brandRequest, Brand $brand): void
    {
        $disk = Storage::disk('public');

        if (! $brandRequest->logo_path || ! $disk->exists($brandRequest->logo_path)) {
            return;
        }

        $target = 'brands/'.$brand->id.'/logo_'.Str::random(8).'.'.pathinfo($brandRequest->logo_path, PATHINFO_EXTENSION);

        if ($disk->copy($brandRequest->logo_path, $target)) {
            $brand->update(['logo_media_id' => $target]);
        }
    }

    private function notifyVendor(BrandRequest $brandRequest): void
    {
        $recipients = $brandRequest->vendor?->vendorAdmins()->where('is_active', true)->get() ?? collect();

        foreach ($recipients as $vendorAdmin) {
            $vendorAdmin->notify(new BrandRequestReviewed($brandRequest, 'vendor.'.$vendorAdmin->getKey()));
        }
    }

    private function lockPending(BrandRequest $brandRequest): BrandRequest
    {
        $locked = BrandRequest::query()->lockForUpdate()->findOrFail($brandRequest->id);

        if (! $locked->isPending()) {
            throw ValidationException::withMessages(['brand_request' => __('brand_requests.messages.not_pending')]);
        }

        return $locked;
    }
}
