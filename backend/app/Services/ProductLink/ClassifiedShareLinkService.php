<?php

namespace App\Services\ProductLink;

use App\Models\ClassifiedListing;
use App\Models\ShareLinkClick;
use App\Services\BrandedQrService;
use Illuminate\Support\Facades\Storage;

/**
 * M2-22: the tracked share link / barcode of a classified listing, on the storefront domain.
 *
 * Token = listing uuid (hex) + HMAC over seller + listing, so it cannot be forged or moved. The storefront page
 * /c/{token} calls GET /api/cl/{token}, which records the scan (share_link_clicks) and opens the listing.
 * Classified sales happen off-platform, so a classified barcode is tracking only (client default, Q15); the
 * per-section classified rules on the link-commission page are stored for when a money effect is decided.
 */
class ClassifiedShareLinkService
{
    public const BARCODE_VERSION = 2;

    public function __construct(private readonly BrandedQrService $qr) {}

    public function tokenFor(ClassifiedListing $listing): string
    {
        return str_replace('-', '', (string) $listing->id).$this->signature($listing);
    }

    public function resolve(string $token): ?ClassifiedListing
    {
        if (! preg_match('/^[0-9a-f]{48}$/', $token)) {
            return null;
        }

        $hex = substr($token, 0, 32);
        $id = implode('-', [substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20)]);
        $listing = ClassifiedListing::query()->find($id);

        return $listing && hash_equals($this->signature($listing), substr($token, 32)) ? $listing : null;
    }

    public function urlFor(ClassifiedListing $listing, bool $qr = false): string
    {
        $url = rtrim((string) config('app.frontend_url', config('app.url')), '/').'/c/'.$this->tokenFor($listing);

        return $qr ? $url.'?c=qr' : $url;
    }

    /** Storefront page of the listing. */
    public function destinationFor(ClassifiedListing $listing): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url')), '/').'/classified/find/'.($listing->slug ?: $listing->listing_number);
    }

    /** Write the tracked barcode PNG and point the listing at it. Idempotent. */
    public function generateBarcode(ClassifiedListing $listing): string
    {
        $path = 'classified-qr/'.$listing->listing_number.'-v'.self::BARCODE_VERSION.'.png';
        Storage::put($path, $this->qr->generate($this->urlFor($listing, true), (string) $listing->listing_number));

        $listing->forceFill(['barcode_path' => $path, 'barcode_version' => self::BARCODE_VERSION])->saveQuietly();

        return $path;
    }

    public function recordScan(ClassifiedListing $listing, ?string $sessionId, string $channel): void
    {
        ShareLinkClick::record([
            'subject_type' => 'classified_listing',
            'subject_id' => (string) $listing->id,
            'owner_type' => class_basename((string) $listing->seller_type) === 'Marketer' ? 'marketer' : 'vendor',
            'owner_id' => (string) $listing->seller_id,
            'country_id' => $listing->country_id,
            'category_type' => 'classified',
            'category_id' => $listing->classified_category_id,
            'channel' => $channel === 'qr' ? 'qr' : 'link',
        ], $sessionId);
    }

    private function signature(ClassifiedListing $listing): string
    {
        return substr(hash_hmac('sha256', 'classified-link|'.$listing->seller_id.'|'.$listing->id, (string) config('app.key')), 0, 16);
    }
}
