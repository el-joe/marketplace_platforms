<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiStorefrontGuard;
use App\Services\Ai\Features\TryOnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * M2-10 virtual try-on API for the Next.js product page. Signed-in customers only by default (setting
 * ai_guests_tryon). Sessions are owner-only; the result image is served through a 5-minute signed URL from the
 * private disk (never public storage). Photos expire after `tryon_retention_hours` (tryon:purge) or on "Delete photo".
 */
class AiTryOnController extends Controller
{
    public function __construct(
        private readonly AiStorefrontGuard $guard,
        private readonly TryOnService $tryOn,
    ) {}

    /** Whether the PDP shows the "Try it on" button for this listing, and how many free try-ons are left today. */
    public function availability(Request $request, string $country, string $listingType, string $listingId): JsonResponse
    {
        $countryModel = $request->attributes->get('country');
        $listing = $this->tryOn->listing($listingType, $listingId, $countryModel);
        $type = AiFeature::Tryon->isEnabled() ? $this->tryOn->typeFor($listing) : null;
        $customerId = auth('customer')->id();

        return ApiResponse::success([
            'available' => $type !== null,
            'type' => $type,
            'requires_login' => ! AiFeature::Tryon->allowsGuests(),
            'signed_in' => $customerId !== null,
            'remaining_today' => $type ? $this->tryOn->remainingToday($customerId, $customerId ? null : hash('sha256', $this->guard->guestKey($request))) : 0,
            'retention_hours' => max(1, (int) setting('tryon_retention_hours', 24)),
            'consent_version' => TryOnService::CONSENT_VERSION,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'photo' => ['required', 'file', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp,heic,heif'],
            'listing_type' => ['required', 'in:vendor,admin'],
            'listing_id' => ['required', 'uuid'],
            'consent' => ['accepted'],
        ]);

        $country = $request->attributes->get('country');
        $actor = $this->guard->actor($request, $country, AiFeature::Tryon);
        $customerId = auth('customer')->id();

        $session = $this->tryOn->start(
            $request->file('photo'),
            $this->tryOn->listing($data['listing_type'], $data['listing_id'], $country),
            $country,
            $actor,
            $customerId,
            $customerId ? null : $this->guard->guestKey($request),
        );

        return ApiResponse::success($this->shape($session), code: 201);
    }

    public function show(Request $request, string $country, string $sessionId): JsonResponse
    {
        return ApiResponse::success($this->shape($this->ownedSession($request, $sessionId)));
    }

    public function destroy(Request $request, string $country, string $sessionId): JsonResponse
    {
        $this->tryOn->purge($this->ownedSession($request, $sessionId));

        return ApiResponse::success(null);
    }

    public function feedback(Request $request, string $country, string $sessionId): JsonResponse
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'in:-1,1']]);
        $this->ownedSession($request, $sessionId)->update(['rating' => $data['rating']]);

        return ApiResponse::success(null);
    }

    /** Signed (5 min) result image from the private disk. The signature is the owner check. */
    public function image(string $country, string $sessionId): StreamedResponse
    {
        $session = VirtualTryonSession::findOrFail($sessionId);
        $path = $session->result_image_path;
        abort_unless($session->isCompleted() && $path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function ownedSession(Request $request, string $sessionId): VirtualTryonSession
    {
        $customerId = auth('customer')->id();

        return $this->tryOn->owned($sessionId, $customerId, $customerId ? null : $this->guard->guestKey($request));
    }

    /** @return array<string, mixed> */
    private function shape(VirtualTryonSession $session): array
    {
        $country = request()->route('country');

        return [
            'id' => $session->id,
            'status' => $session->status?->value,
            'type' => $session->tryon_type,
            'result_url' => $session->isCompleted() && $session->result_image_path
                ? URL::temporarySignedRoute('customer.ai.tryon.image', now()->addMinutes(5), ['country' => $country, 'sessionId' => $session->id])
                : null,
            'error' => $session->isFailed() ? __('common.tryon_failed') : null,
            'expires_at' => $session->expires_at?->toIso8601String(),
        ];
    }
}
