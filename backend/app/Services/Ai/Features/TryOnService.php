<?php

namespace App\Services\Ai\Features;

use App\Enums\AiFeature;
use App\Enums\VirtualTryonSessionStatus;
use App\Jobs\ProcessVirtualTryOnJob;
use App\Models\AdminListing;
use App\Models\Category;
use App\Models\Country;
use App\Models\VendorListing;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\TryOnPrompt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * M2-10 virtual try-on for the Next.js storefront. A listing qualifies when its category supports try-on and the
 * category's try-on type is live (setting ai_tryon_types, default glasses + watch). Photos live on the private disk,
 * expire after `tryon_retention_hours` (tryon:purge) and are moderated before any processing. Free try-ons per
 * customer per day = `ai_tryon_daily_limit`; failed try-ons do not count.
 */
class TryOnService
{
    public const CONSENT_VERSION = '2026-12-01';

    public function __construct(private readonly AiGateway $gateway) {}

    /** @return list<string> */
    public function liveTypes(): array
    {
        return array_values(array_intersect(
            array_map('trim', explode(',', (string) config('ai.tryon_types', 'glasses,watch'))),
            TryOnPrompt::TYPES,
        ));
    }

    public function listing(string $type, string $id, Country $country): VendorListing|AdminListing
    {
        $listing = $type === 'admin'
            ? AdminListing::where('country_id', $country->id)->find($id)
            : VendorListing::where('country_id', $country->id)->find($id);

        if (! $listing) {
            throw new AiUnavailableException('not_found', __('ai.errors.not_found'));
        }

        return $listing;
    }

    /** The category try-on type when this listing can be tried on now, else null. */
    public function typeFor(VendorListing|AdminListing $listing): ?string
    {
        $category = $listing->productVariant?->product?->category;
        if (! $category instanceof Category || ! $category->supports_virtual_tryon) {
            return null;
        }

        $type = $category->tryon_type ?: 'apparel';

        return in_array($type, $this->liveTypes(), true) ? $type : null;
    }

    public function remainingToday(?string $customerId, ?string $guestHash): int
    {
        $limit = max(0, (int) config('ai.limits.tryon_daily_per_customer', 3));

        $used = VirtualTryonSession::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->where('status', '!=', VirtualTryonSessionStatus::Failed->value)
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId), fn ($q) => $q->where('guest_token_hash', $guestHash))
            ->count();

        return max(0, $limit - $used);
    }

    public function start(UploadedFile $photo, VendorListing|AdminListing $listing, Country $country, AiActor $actor, ?string $customerId, ?string $guestKey): VirtualTryonSession
    {
        $type = $this->typeFor($listing);
        if ($type === null) {
            throw new AiUnavailableException('tryon_not_available', __('ai.errors.tryon_not_available'));
        }

        $guestHash = $customerId ? null : ($guestKey ? hash('sha256', $guestKey) : null);
        if ($this->remainingToday($customerId, $guestHash) <= 0) {
            throw new AiUnavailableException(AiUnavailableException::LIMIT);
        }

        // Moderation before storing anything (nudity, violence…). Rejected photos are never kept.
        $this->gateway->assertSafe(AiFeature::Tryon, null, $actor, AiWritingService::dataUrl($photo->getRealPath()));

        $path = $this->storeStripped($photo);

        $session = VirtualTryonSession::create([
            'customer_id' => $customerId,
            'guest_token_hash' => $guestHash,
            'vendor_listing_id' => $listing instanceof VendorListing ? $listing->id : null,
            'admin_listing_id' => $listing instanceof AdminListing ? $listing->id : null,
            'country_id' => $country->id,
            'customer_photo_path' => $path,
            'status' => VirtualTryonSessionStatus::Queued->value,
            'tryon_type' => $type,
            'consent_at' => now(),
            'consent_version' => self::CONSENT_VERSION,
            'expires_at' => now()->addHours(max(1, (int) setting('tryon_retention_hours', 24))),
        ]);

        ProcessVirtualTryOnJob::dispatch($session, $this->productImagePath($listing) ?? '')->onQueue('ai');

        return $session;
    }

    public function owned(string $id, ?string $customerId, ?string $guestKey): VirtualTryonSession
    {
        $session = VirtualTryonSession::find($id);
        $owned = $session && (
            ($customerId && (string) $session->customer_id === (string) $customerId)
            || (! $session->customer_id && $guestKey && $session->guest_token_hash && hash_equals($session->guest_token_hash, hash('sha256', $guestKey)))
        );

        if (! $owned) {
            throw new AiUnavailableException('not_found', __('ai.errors.not_found'));
        }

        return $session;
    }

    /** Deletes the photo and result now (customer "Delete photo"); the row stays for usage reporting. */
    public function purge(VirtualTryonSession $session): void
    {
        foreach ([$session->customer_photo_path, $session->result_image_path] as $path) {
            if ($path && str_starts_with($path, 'tryon/')) {
                Storage::disk('private')->delete($path);
            }
        }

        $session->forceFill(['customer_photo_path' => null, 'result_image_path' => null, 'purged_at' => now()])->save();
    }

    public function productImagePath(VendorListing|AdminListing $listing): ?string
    {
        $variant = $listing->productVariant;
        $image = $variant?->images()->orderByDesc('is_primary')->orderBy('position')->first()
            ?? $variant?->product?->images()->orderByDesc('is_primary')->orderBy('position')->first();

        return $image?->path;
    }

    /** Re-encodes the photo (drops EXIF/GPS), max 1536 px, on the private disk. */
    private function storeStripped(UploadedFile $photo): string
    {
        $bytes = (string) file_get_contents($photo->getRealPath());
        $image = @imagecreatefromstring($bytes);
        $path = 'tryon/uploads/'.Str::uuid().'.jpg';

        if ($image) {
            $w = imagesx($image);
            $h = imagesy($image);
            $scale = min(1, 1536 / max($w, $h));
            if ($scale < 1) {
                $resized = imagescale($image, (int) ($w * $scale), (int) ($h * $scale));
                imagedestroy($image);
                $image = $resized;
            }
            ob_start();
            imagejpeg($image, null, 90);
            imagedestroy($image);
            $bytes = (string) ob_get_clean();
        }

        Storage::disk('private')->put($path, $bytes);

        return $path;
    }
}
