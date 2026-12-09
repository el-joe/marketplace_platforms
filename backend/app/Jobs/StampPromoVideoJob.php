<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Models\VendorListing;
use App\Services\ProductLink\PromoMediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Client item 7: overlays the vendor's share-link QR on one product video (ffmpeg), see PromoMediaService. */
class StampPromoVideoJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 960;

    public function __construct(public readonly string $listingId, public readonly string $videoId) {}

    public function handle(PromoMediaService $promoMedia): void
    {
        $listing = VendorListing::find($this->listingId);
        $video = ProductImage::find($this->videoId);
        if ($listing && $video) {
            $promoMedia->stampVideo($listing, $video);
        }
    }

    public function failed(?Throwable $e): void
    {
        $listing = VendorListing::find($this->listingId);
        $video = ProductImage::find($this->videoId);
        if ($listing && $video) {
            Cache::forget(PromoMediaService::processingKey(app(PromoMediaService::class)->stampedVideoPath($listing, $video)));
        }
    }
}
