<?php

namespace App\Http\Controllers\Ai;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Models\AiInsight;
use App\Models\Brand;
use App\Models\Country;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\VendorListing;
use App\Services\Ai\AiCreditService;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Features\AiCatalogService;
use App\Services\Ai\Features\AiWritingService;
use App\Services\Ai\Features\CategorySuggestionService;
use App\Services\Ai\Features\PricingSuggestionService;
use App\Services\Ai\Features\SalesInsightsService;
use App\Services\Fbn\FbnMinimumPriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/**
 * AI helpers shared by every panel form (M2-09 writing / translation / image review, M2-35 category + price
 * suggestions and sales insights). Mounted on admin, partner and marketer routes with a route default `ai_panel`.
 * Sellers and marketers spend monthly AI credits (setting ai_free_monthly_writing_credits); admins do not.
 * Nothing here writes catalog data: the browser shows suggestions, the user accepts and saves the form.
 */
class AiAssistController extends Controller
{
    public function __construct(
        private readonly AiGateway $gateway,
        private readonly AiWritingService $writing,
        private readonly AiCreditService $credits,
    ) {}

    public function status(Request $request): JsonResponse
    {
        [$actor, $owner] = $this->actor($request);

        return response()->json([
            'enabled' => (bool) config('ai.enabled', true),
            'features' => collect(AiFeature::cases())->mapWithKeys(fn (AiFeature $f) => [$f->value => $f->isEnabled()]),
            'credits_left' => $owner ? $this->credits->remaining(...$owner) : null,
        ]);
    }

    public function write(Request $request, AiCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', 'string', 'in:product,category,brand,blog_post,banner,product_request,listing,package'],
            'subject_id' => ['nullable', 'string', 'max:36'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['string', 'in:'.implode(',', array_keys(AiWritingService::FIELD_LIMITS))],
            'context' => ['nullable', 'array'],
            'context.*' => ['nullable', 'string', 'max:6000'],
            'tone' => ['nullable', 'in:marketing,formal,short'],
        ]);

        [$actor, $owner] = $this->actor($request);
        $context = $this->context((array) ($data['context'] ?? []), $catalog);

        if (trim(($context['name_en'] ?? '').($context['name_ar'] ?? '').($context['title_en'] ?? '').($context['title_ar'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => __('ai.assist.need_name')], 422);
        }

        return $this->withCredits($owner, function () use ($data, $context, $actor) {
            $this->assertSafeFreeText($actor, $context);

            return $this->writing->write($data['subject_type'], $data['subject_id'] ?? null, $data['fields'], $context, $data['tone'] ?? 'marketing', $actor);
        });
    }

    public function translate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'texts' => ['required', 'array', 'min:1', 'max:20'],
            'texts.*' => ['nullable', 'string', 'max:10000'],
            'from' => ['required', 'in:ar,en'],
            'to' => ['required', 'in:ar,en', 'different:from'],
            'keep' => ['nullable', 'array', 'max:10'],
            'keep.*' => ['string', 'max:100'],
        ]);

        $texts = array_filter($data['texts'], fn ($t) => trim((string) $t) !== '');
        if ($texts === []) {
            return response()->json(['success' => false, 'message' => __('ai.assist.nothing_to_translate')], 422);
        }

        [$actor, $owner] = $this->actor($request);

        return $this->withCredits($owner, fn () => $this->writing->translate($texts, $data['from'], $data['to'], $actor, $data['keep'] ?? []), chargeWhen: fn ($result) => ! $result['cached']);
    }

    public function improve(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:8000'],
            'locale' => ['required', 'in:ar,en'],
            'tone' => ['nullable', 'in:marketing,formal,short'],
            'max' => ['nullable', 'integer', 'min:20', 'max:8000'],
        ]);

        [$actor, $owner] = $this->actor($request);

        return $this->withCredits($owner, fn () => ['text' => $this->writing->improve($data['text'], $data['locale'], $data['tone'] ?? 'marketing', $actor, (int) ($data['max'] ?? 4000))]);
    }

    public function reviewImages(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image_ids' => ['nullable', 'array', 'max:4'],
            'image_ids.*' => ['uuid'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['file', 'image', 'max:8192'],
        ]);

        [$actor, $owner] = $this->actor($request);

        $paths = [];
        foreach (ProductImage::whereIn('id', $data['image_ids'] ?? [])->get() as $image) {
            $this->authorizeProduct($request, $image->product_id ?? $image->productVariant?->product_id);
            $path = Storage::disk($image->disk ?: 'public')->path($image->path);
            if (is_file($path)) {
                $paths[$image->id] = $path;
            }
        }
        foreach ($request->file('images', []) as $i => $file) {
            $paths['upload-'.$i] = $file->getRealPath();
        }

        if ($paths === []) {
            return response()->json(['success' => false, 'message' => __('ai.errors.not_found')], 422);
        }

        return $this->withCredits($owner, fn () => ['results' => $this->writing->reviewImages($paths, $actor, app()->getLocale() === 'ar' ? 'ar' : 'en')]);
    }

    /** M2-09 category art suggestion: one generated 1:1 image, returned for preview (saved only via the form). */
    public function generateImage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'style' => ['nullable', 'in:lifestyle,flat,minimal'],
        ]);

        if (trim(($data['name_en'] ?? '').($data['name_ar'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => __('ai.assist.need_name')], 422);
        }

        [$actor] = $this->actor($request);

        // Image generation is the costliest assist call: 20 per admin per hour (own counter, not the shared throttle).
        if (RateLimiter::tooManyAttempts('ai-image:'.$actor->key(), 20)) {
            return (new AiUnavailableException(AiUnavailableException::LIMIT))->render();
        }
        RateLimiter::hit('ai-image:'.$actor->key(), 3600);

        $name = trim((string) ($data['name_en'] ?? '')) ?: (string) $data['name_ar'];
        $style = match ($data['style'] ?? 'lifestyle') {
            'flat' => 'clean flat-lay of typical products of this category on a light neutral background',
            'minimal' => 'minimal studio composition with one or two typical products, soft shadow, plain pastel background',
            default => 'bright lifestyle scene showing typical products of this category, natural light',
        };

        return $this->respond(function () use ($actor, $name, $style) {
            $result = $this->gateway->generateImage(AiFeature::Writing,
                "Square category tile image for an online store category named \"{$name}\": {$style}. "
                .'No text, no letters, no logos, no brand names, no watermarks, no people\'s faces. Photorealistic, high quality, centred subject with margin around it.',
                $actor);

            $mime = str_starts_with((string) $result->data, 'RIFF') ? 'image/webp' : (str_starts_with((string) $result->data, "\x89PNG") ? 'image/png' : 'image/jpeg');

            return ['image' => 'data:'.$mime.';base64,'.base64_encode((string) $result->data), 'mime' => $mime];
        });
    }

    public function categorise(Request $request, CategorySuggestionService $categories): JsonResponse
    {
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:6000'],
        ]);

        if (trim(($data['name_en'] ?? '').($data['name_ar'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => __('ai.assist.need_name')], 422);
        }

        [$actor] = $this->actor($request);

        return $this->respond(fn () => $categories->suggest($data['name_en'] ?? null, $data['name_ar'] ?? null, $data['description'] ?? null, $actor, app()->getLocale() === 'ar' ? 'ar' : 'en'));
    }

    public function pricing(Request $request, PricingSuggestionService $pricing): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:products,id'],
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'goal' => ['nullable', 'in:volume,margin'],
            'fulfillment_model' => ['nullable', 'string', 'max:20'],
        ]);

        $vendorId = $this->panel($request) === 'partner' ? Auth::guard('vendor')->user()?->vendor_id : null;

        return $this->respond(function () use ($pricing, $data, $vendorId) {
            $product = Product::findOrFail($data['product_id']);
            // M2-07: FBN listings may not be priced under the category's FBN minimum price.
            $fbnMinimum = app(FbnMinimumPriceService::class)->evaluate($data['country_id'], $product->category_id, $data['fulfillment_model'] ?? null, (float) ($data['price'] ?? 0));

            $result = $pricing->suggest(
                $product,
                Country::findOrFail($data['country_id']),
                isset($data['price']) ? (float) $data['price'] : null,
                isset($data['cost_price']) ? (float) $data['cost_price'] : null,
                $data['goal'] ?? 'volume',
                $vendorId,
                $fbnMinimum['applies'] ? $fbnMinimum['min_price'] : null,
            );

            return $result + ['message' => $this->pricingMessage($result, isset($data['price']) ? (float) $data['price'] : null)];
        });
    }

    public function insights(Request $request, SalesInsightsService $insights): JsonResponse
    {
        [$actor] = $this->actor($request);
        [$ownerType, $ownerId] = $this->insightOwner($request);
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        if ($request->isMethod('post')) {
            return $this->respond(fn () => $this->insightShape($insights->generate($ownerType, $ownerId, $locale, $actor)));
        }

        $latest = $insights->latest($ownerType, $ownerId, $locale);

        return response()->json(['success' => true, 'enabled' => AiFeature::Insights->isEnabled(), 'insight' => $latest ? $this->insightShape($latest) : null]);
    }

    public function resolve(Request $request, string $suggestion): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:accepted,edited,discarded'],
            'final_text' => ['nullable', 'string', 'max:10000'],
        ]);

        [$actor] = $this->actor($request);
        $this->writing->resolve($suggestion, $data['status'], $data['final_text'] ?? null, $actor);

        return response()->json(['success' => true]);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────

    private function panel(Request $request): string
    {
        $name = (string) $request->route()?->getName();

        return match (true) {
            str_starts_with($name, 'partner.') => 'partner',
            str_starts_with($name, 'marketer.') => 'marketer',
            str_starts_with($name, 'travel-agency.') => 'travel',
            default => 'admin',
        };
    }

    /** @return array{0: AiActor, 1: array{0: string, 1: string}|null} actor + credit owner [type, id] (null = no credits) */
    private function actor(Request $request): array
    {
        return match ($this->panel($request)) {
            'partner' => (function () {
                $vendor = Auth::guard('vendor')->user()?->vendor;

                return [AiActor::vendor($vendor), $vendor ? ['vendor', (string) $vendor->id] : null];
            })(),
            'marketer' => (function () {
                $marketer = Auth::guard('marketer')->user()?->marketer; // guard user is a MarketerAdmin

                return [AiActor::marketer($marketer), $marketer ? ['marketer', (string) $marketer->id] : null];
            })(),
            'travel' => (function () {
                $agency = Auth::guard('travel_agency')->user()?->travelAgency; // guard user is a TravelAgencyMember

                return [AiActor::travelAgency($agency), $agency ? ['travel_agency', (string) $agency->id] : null];
            })(),
            default => [AiActor::admin(Auth::guard('admin')->user()), null],
        };
    }

    /** @return array{0: string, 1: ?string} */
    private function insightOwner(Request $request): array
    {
        return match ($this->panel($request)) {
            'partner' => ['vendor', (string) Auth::guard('vendor')->user()?->vendor_id],
            'marketer' => ['marketer', (string) Auth::guard('marketer')->user()?->marketer_id],
            default => ['admin', null],
        };
    }

    /** Vendors may only reference their own products (via one of their listings). */
    private function authorizeProduct(Request $request, ?string $productId): void
    {
        if ($this->panel($request) !== 'partner' || ! $productId) {
            return;
        }

        $vendorId = Auth::guard('vendor')->user()?->vendor_id;
        $owns = VendorListing::where('vendor_id', $vendorId)->whereHas('productVariant', fn ($q) => $q->where('product_id', $productId))->exists();
        abort_unless($owns, 403);
    }

    /** Adds category path and brand names to the form context (ids → readable names). */
    private function context(array $context, AiCatalogService $catalog): array
    {
        if (! empty($context['category_id'])) {
            $context['category_en'] = $catalog->categoryPath($context['category_id'], 'en');
            $context['category_ar'] = $catalog->categoryPath($context['category_id'], 'ar');
        }
        if (! empty($context['brand_id']) && ($brand = Brand::find($context['brand_id']))) {
            $context['brand'] = $brand->name_en;
        }
        unset($context['category_id'], $context['brand_id']);

        return array_map(fn ($v) => is_string($v) ? mb_substr(strip_tags($v), 0, 3000) : $v, $context);
    }

    /** Free text a seller/marketer typed for the AI (e.g. "notes") is moderated first. */
    private function assertSafeFreeText(AiActor $actor, array $context): void
    {
        if ($actor->type !== 'admin' && ! empty($context['notes'])) {
            $this->gateway->assertSafe(AiFeature::Writing, (string) $context['notes'], $actor);
        }
    }

    /**
     * Runs $call with credit check before and debit after success (sellers / marketers only).
     *
     * @param  array{0: string, 1: string}|null  $owner
     */
    private function withCredits(?array $owner, callable $call, ?callable $chargeWhen = null): JsonResponse
    {
        return $this->respond(function () use ($owner, $call, $chargeWhen) {
            if ($owner) {
                $this->credits->ensureAvailable(...$owner);
            }

            $meteredBefore = AiGateway::meteredMicros();
            $result = $call();

            if ($owner && ($chargeWhen === null || $chargeWhen($result))) {
                $result['credits_left'] = $this->credits->debit(...$owner, costUsdMicros: AiGateway::meteredMicros() - $meteredBefore);
            } elseif ($owner) {
                $result['credits_left'] = $this->credits->remaining(...$owner);
            }

            return $result;
        });
    }

    private function respond(callable $call): JsonResponse
    {
        try {
            return response()->json(['success' => true] + $call());
        } catch (AiUnavailableException $e) {
            return $e->render();
        }
    }

    private function pricingMessage(array $result, ?float $price): array
    {
        if (! $result['enough_data']) {
            return ['summary' => __('ai.pricing.not_enough_data')];
        }

        $fmt = fn ($v) => number_format((float) $v, 2);
        $lines = [
            'summary' => __('ai.pricing.range', ['country' => $result['country'], 'min' => $fmt($result['p25']), 'max' => $fmt($result['p75']), 'currency' => $result['currency'], 'median' => $fmt($result['median'])]),
            'suggested' => __('ai.pricing.suggested', ['min' => $fmt($result['suggested_min']), 'max' => $fmt($result['suggested_max']), 'currency' => $result['currency']]),
            'comparables' => __('ai.pricing.comparables', ['count' => $result['count']]),
            'advisory' => __('ai.pricing.advisory'),
        ];

        if (! empty($result['floor'])) {
            $lines['floor'] = __('ai.pricing.floor', ['floor' => $fmt($result['floor']), 'currency' => $result['currency']]);
        }

        if ($price !== null && $price > 0 && $result['position_percent'] !== null) {
            $lines['position'] = $result['position_percent'] >= 50
                ? __('ai.pricing.position_above', ['percent' => $result['position_percent']])
                : __('ai.pricing.position_below', ['percent' => 100 - $result['position_percent']]);
        }

        return $lines;
    }

    private function insightShape(AiInsight $insight): array
    {
        return [
            'insights' => $insight->insights,
            'period_start' => $insight->period_start?->toDateString(),
            'period_end' => $insight->period_end?->toDateString(),
            'generated_at' => $insight->created_at?->diffForHumans(),
        ];
    }
}
