<?php

namespace App\Http\Controllers\Partner\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ClassifiedInquiry;
use App\Models\ClassifiedListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClassifiedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vendorId = Auth::guard('vendor_api')->user()->vendor_id;

        $listings = ClassifiedListing::forVendors()->where('seller_id', $vendorId)
            ->with(['classifiedCategory', 'images'])
            ->withCount('inquiries')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('title_en', 'like', '%'.$request->search.'%')
                ->orWhere('title_ar', 'like', '%'.$request->search.'%')))
            ->latest()
            ->paginate(20);

        return ApiResponse::success([
            'data' => $listings->map(fn (ClassifiedListing $l) => [
                'id' => $l->id,
                'title' => $this->localized($l->title_en, $l->title_ar),
                'title_en' => $l->title_en,
                'title_ar' => $l->title_ar,
                'status' => $l->status,
                'price' => $l->price,
                'currency' => $l->currency,
                'listing_purpose' => $l->listing_purpose,
                'category' => $this->localized($l->classifiedCategory?->name_en, $l->classifiedCategory?->name_ar),
                'views_count' => $l->views_count,
                'inquiries_count' => $l->inquiries_count,
                'created_at' => $l->created_at?->toIso8601String(),
                'thumbnail' => $this->imageUrl($l),
            ]),
            'meta' => ['current_page' => $listings->currentPage(), 'last_page' => $listings->lastPage(), 'total' => $listings->total()],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $vendorId = Auth::guard('vendor_api')->user()->vendor_id;

        $listing = ClassifiedListing::where('id', $id)
            ->forVendors()->where('seller_id', $vendorId)
            ->with(['classifiedCategory', 'images'])
            ->withCount('inquiries')
            ->firstOrFail();

        return ApiResponse::success([
            'id' => $listing->id,
            'title' => $this->localized($listing->title_en, $listing->title_ar),
            'title_en' => $listing->title_en,
            'title_ar' => $listing->title_ar,
            'description' => $this->localized($listing->description_en, $listing->description_ar),
            'status' => $listing->status,
            'price' => $listing->price,
            'currency' => $listing->currency,
            'listing_purpose' => $listing->listing_purpose,
            'seller_type' => 'vendor',
            'category' => [
                'id' => $listing->classifiedCategory?->id,
                'name' => $this->localized($listing->classifiedCategory?->name_en, $listing->classifiedCategory?->name_ar),
                'name_en' => $listing->classifiedCategory?->name_en,
                'name_ar' => $listing->classifiedCategory?->name_ar,
            ],
            'images' => $listing->images->map(fn ($img) => ['url' => asset('storage/'.$img->file_path), 'order' => $img->position])->values(),
            'views_count' => $listing->views_count,
            'inquiries_count' => $listing->inquiries_count,
            'created_at' => $listing->created_at?->toIso8601String(),
        ]);
    }

    public function inquiries(string $id): JsonResponse
    {
        $vendorId = Auth::guard('vendor_api')->user()->vendor_id;

        $listing = ClassifiedListing::where('id', $id)->forVendors()->where('seller_id', $vendorId)->firstOrFail();

        $inquiries = ClassifiedInquiry::where('classified_listing_id', $listing->id)
            ->with(['customer:id,name'])
            ->latest()->paginate(20);

        return ApiResponse::success([
            'data' => $inquiries->map(fn ($i) => [
                'id' => $i->id,
                'message' => $i->message,
                'status' => $i->status,
                'customer' => $i->customer?->name,
                'created_at' => $i->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $inquiries->currentPage(), 'last_page' => $inquiries->lastPage()],
        ]);
    }

    /** Arabic text for `X-Locale: ar` requests, else English (falling back to whichever exists). */
    private function localized(?string $english, ?string $arabic): ?string
    {
        return app()->getLocale() === 'ar' ? ($arabic ?: $english) : ($english ?: $arabic);
    }

    /** Primary image (else the first one), served from the public disk like the web partner panel. */
    private function imageUrl(ClassifiedListing $listing): ?string
    {
        $image = $listing->images->firstWhere('is_primary', true) ?? $listing->images->first();

        return $image ? asset('storage/'.$image->file_path) : null;
    }
}
