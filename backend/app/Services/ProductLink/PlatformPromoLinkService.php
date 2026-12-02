<?php

namespace App\Services\ProductLink;

use App\Models\Admin;
use App\Models\PlatformPromoLink;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\BrandedQrService;
use Illuminate\Support\Str;

/**
 * M2-20: creates Nawy promotion links (store or listing) with a branded QR code. The public URL is the storefront
 * page /n/{token}, which records the click for the visitor's session and opens the store / product page.
 */
class PlatformPromoLinkService
{
    public function __construct(private readonly BrandedQrService $qr) {}

    /**
     * @param  array{subject_type: string, subject_id: string, label: string, channel: string, starts_at?: ?string, ends_at?: ?string}  $data
     */
    public function create(array $data, Admin $admin): PlatformPromoLink
    {
        [$vendorId, $countryId] = match ($data['subject_type']) {
            PlatformPromoLink::SUBJECT_LISTING => (function () use ($data) {
                $listing = VendorListing::findOrFail($data['subject_id']);

                return [(string) $listing->vendor_id, (string) $listing->country_id];
            })(),
            default => (function () use ($data) {
                $vendor = Vendor::findOrFail($data['subject_id']);

                return [(string) $vendor->id, (string) $vendor->country_id];
            })(),
        };

        do {
            $token = Str::lower(Str::random(12));
        } while (PlatformPromoLink::where('token', $token)->exists());

        $link = PlatformPromoLink::create([
            'country_id' => $countryId,
            'subject_type' => $data['subject_type'],
            'subject_id' => $data['subject_id'],
            'vendor_id' => $vendorId,
            'label' => $data['label'],
            'channel' => $data['channel'],
            'token' => $token,
            'created_by_admin_id' => $admin->id,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => true,
        ]);

        try {
            $link->update(['qr_code_path' => $this->qr->generateAndStore($this->urlFor($link, true), $link->label, 'qr/nawy-promo/'.$link->token.'.png')]);
        } catch (\Throwable $e) {
            report($e);
        }

        return $link;
    }

    public function urlFor(PlatformPromoLink $link, bool $qr = false): string
    {
        $url = rtrim((string) config('app.frontend_url', config('app.url')), '/').'/n/'.$link->token;

        return $qr ? $url.'?c=qr' : $url;
    }

    /** Storefront page the link opens: the product (that vendor's offer) or the vendor store. */
    public function destinationFor(PlatformPromoLink $link): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        if ($link->subject_type === PlatformPromoLink::SUBJECT_LISTING) {
            return $base.'/products/'.$link->subject_id;
        }

        return $link->vendor_id ? $base.'/seller/'.$link->vendor_id : $base;
    }
}
