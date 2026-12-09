<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Jobs\StampPromoVideoJob;
use App\Models\VendorListing;
use App\Services\ProductLink\PromoMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Client item 7: "promo media with my code" on the vendor listing page — product images / videos stamped with the
 * vendor's own share-link QR, so social-media sales are attributed to (and commission-free for) the vendor.
 */
class ListingPromoMediaController extends Controller
{
    public function __construct(private readonly PromoMediaService $promoMedia) {}

    public function images(VendorListing $listing): BinaryFileResponse
    {
        $this->authorise($listing);

        return response()
            ->download($this->promoMedia->imagesZip($listing), 'promo-images-'.$listing->id.'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function stampVideo(VendorListing $listing, string $video): RedirectResponse
    {
        $this->authorise($listing);
        $media = $this->promoMedia->media($listing)->first(fn ($m) => (string) $m->id === $video && PromoMediaService::isVideo($m));
        abort_unless($media, 404);

        if (! PromoMediaService::ffmpegAvailable()) {
            return back()->with('error', __('product_link.promo.no_ffmpeg'));
        }

        $path = $this->promoMedia->stampedVideoPath($listing, $media);
        // One run per file; the flag also drives the "processing" state on the listing page.
        if (Cache::add(PromoMediaService::processingKey($path), true, now()->addMinutes(30))) {
            StampPromoVideoJob::dispatch((string) $listing->id, (string) $media->id);
        }

        return back()->with('success', __('product_link.promo.video_queued'));
    }

    private function authorise(VendorListing $listing): void
    {
        abort_unless($listing->vendor_id === Auth::guard('vendor')->user()->vendor_id, 403);
    }
}
