<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessVirtualTryOnJob;
use App\Models\VendorListing;
use App\Models\VirtualTryonSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Virtual try-on. Customer photos and results are private: a session can only be read by the customer who
 * created it (or, for a guest, by the same browser session), and images are served through an owner-checked
 * route from the private disk — never as public /storage links. Photos are deleted after processing and
 * everything is purged after the `tryon_retention_hours` admin setting (see tryon:purge).
 */
class TryOnController extends Controller
{
    /** Web-session key holding the try-on session ids created by this browser. */
    private const OWNED_SESSIONS_KEY = 'tryon_session_ids';

    public function create(string $country, VendorListing $listing): View
    {
        $category = $listing->productVariant?->product?->category;

        abort_unless($category?->supports_virtual_tryon, 404);

        $productImage = $listing->productVariant?->images()->first()
            ?? $listing->productVariant?->product?->images()->first();

        $processUrl = route('tryon.process', ['country' => $country, 'listing' => $listing->id]);
        $statusUrlTemplate = route('tryon.status', ['country' => $country, 'sessionId' => '__ID__']);

        return view('storefront.tryon.create', compact('listing', 'productImage', 'processUrl', 'statusUrlTemplate'));
    }

    public function process(Request $request, string $country, VendorListing $listing): JsonResponse
    {
        $category = $listing->productVariant?->product?->category;
        abort_unless($category?->supports_virtual_tryon, 404);

        $request->validate([
            'photo' => ['required', 'image', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $photoPath = $request->file('photo')->store('tryon/uploads', 'private');

        $productImage = $listing->productVariant?->images()->first()
            ?? $listing->productVariant?->product?->images()->first();

        $session = VirtualTryonSession::create([
            'customer_id' => Auth::guard('customer')->id(),
            'vendor_listing_id' => $listing->id,
            'customer_photo_path' => $photoPath,
            'status' => 'queued',
        ]);

        $request->session()->push(self::OWNED_SESSIONS_KEY, $session->id);

        ProcessVirtualTryOnJob::dispatch($session, $productImage?->path ?? '')->onQueue('ai');

        return response()->json([
            'session_id' => $session->id,
            'status' => 'queued',
        ]);
    }

    public function status(Request $request, string $country, string $sessionId): JsonResponse
    {
        $session = $this->ownedSessionOrFail($request, $sessionId);

        return response()->json([
            'status' => $session->status?->value,
            'result_url' => $session->isCompleted() && $session->result_image_path
                ? route('tryon.result', ['country' => $country, 'sessionId' => $session->id])
                : null,
            // Provider/internal errors are logged by the job; customers only get a generic message.
            'error' => $session->isFailed() ? __('common.tryon_failed') : null,
        ]);
    }

    public function result(Request $request, string $country, string $sessionId): StreamedResponse
    {
        $session = $this->ownedSessionOrFail($request, $sessionId);

        $path = $session->result_image_path;
        abort_unless($session->isCompleted() && $path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /**
     * The session belongs to the signed-in customer who created it, or — for guest sessions only — to the
     * browser session that created it. Anything else is a 404 so session ids cannot be probed.
     */
    private function ownedSessionOrFail(Request $request, string $sessionId): VirtualTryonSession
    {
        $session = VirtualTryonSession::find($sessionId);
        abort_if($session === null, 404);

        $customerId = Auth::guard('customer')->id();
        $ownedByCustomer = $session->customer_id !== null && $customerId !== null && (string) $session->customer_id === (string) $customerId;
        $ownedByBrowser = $session->customer_id === null
            && in_array($session->id, (array) $request->session()->get(self::OWNED_SESSIONS_KEY, []), true);

        abort_unless($ownedByCustomer || $ownedByBrowser, 404);

        return $session;
    }
}
