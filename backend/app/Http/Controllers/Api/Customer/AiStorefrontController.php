<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AssistantMessage;
use App\Services\Ai\AiStorefrontGuard;
use App\Services\Ai\Features\ImageSearchService;
use App\Services\Ai\Features\ShoppingAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Storefront AI (Next.js): feature flags, search by photo (M1-09) and the Nawy AI assistant (M2-35 A).
 * All endpoints are country-scoped (detect.country) and answer friendly localized errors (AiUnavailableException).
 */
class AiStorefrontController extends Controller
{
    public function __construct(private readonly AiStorefrontGuard $guard) {}

    /** Which AI entry points the storefront may show, for the current visitor. */
    public function features(Request $request): JsonResponse
    {
        $signedIn = auth('customer')->check();
        $out = [];
        foreach ([AiFeature::ImageSearch, AiFeature::Assistant, AiFeature::Tryon] as $feature) {
            $out[$feature->value] = [
                'enabled' => $feature->isEnabled(),
                'requires_login' => ! $feature->allowsGuests(),
                'available' => $feature->isEnabled() && ($signedIn || $feature->allowsGuests()),
            ];
        }

        return ApiResponse::success($out);
    }

    public function imageSearch(Request $request, ImageSearchService $search): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'max:8192', 'mimes:jpg,jpeg,png,webp,heic,heif'],
        ]);

        $country = $request->attributes->get('country');
        $actor = $this->guard->actor($request, $country, AiFeature::ImageSearch);

        $result = $search->search($request->file('image'), $country, app()->getLocale() === 'ar' ? 'ar' : 'en', $actor, auth('customer')->id());
        $this->guard->hit(AiFeature::ImageSearch, $actor);

        return ApiResponse::success($result);
    }

    public function imageSearchClick(Request $request, ImageSearchService $search, string $country, string $queryId): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'uuid']]);
        $search->recordClick($queryId, $data['product_id']);

        return ApiResponse::success(null);
    }

    public function assistantMessage(Request $request, ShoppingAssistantService $assistant): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:500'],
            'conversation_id' => ['nullable', 'uuid'],
        ]);

        $country = $request->attributes->get('country');
        $actor = $this->guard->actor($request, $country, AiFeature::Assistant);
        $customerId = auth('customer')->id();
        $guestKey = $customerId ? null : $this->guard->guestKey($request);

        $conversation = ! empty($data['conversation_id']) ? $assistant->findOwned($data['conversation_id'], $customerId, $guestKey) : null;

        $result = $assistant->reply($conversation, $data['text'], $country, app()->getLocale() === 'ar' ? 'ar' : 'en', $actor, $customerId, $guestKey);
        $this->guard->hit(AiFeature::Assistant, $actor);

        return ApiResponse::success($result);
    }

    public function assistantConversation(Request $request, ShoppingAssistantService $assistant, string $country, string $conversationId): JsonResponse
    {
        $customerId = auth('customer')->id();
        $conversation = $assistant->findOwned($conversationId, $customerId, $customerId ? null : $this->guard->guestKey($request));

        $messages = AssistantMessage::where('conversation_id', $conversation->id)->orderBy('created_at')->get()
            ->map(fn (AssistantMessage $m) => ['role' => $m->role, 'content' => $m->content, 'items' => $m->items ?? [], 'created_at' => $m->created_at?->toIso8601String()]);

        return ApiResponse::success(['conversation_id' => $conversation->id, 'messages' => $messages]);
    }

    public function assistantDestroy(Request $request, ShoppingAssistantService $assistant, string $country, string $conversationId): JsonResponse
    {
        $customerId = auth('customer')->id();
        $assistant->findOwned($conversationId, $customerId, $customerId ? null : $this->guard->guestKey($request))->delete();

        return ApiResponse::success(null);
    }
}
