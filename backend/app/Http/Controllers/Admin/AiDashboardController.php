<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiFeature;
use App\Enums\AiFeatureCreditOwnerType;
use App\Enums\AiImageEnhancementJobStatus;
use App\Enums\AiVideoGenerationJobStatus;
use App\Enums\VirtualTryonSessionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\IndexProductEmbeddingJob;
use App\Models\AiFeatureCredit;
use App\Models\AiImageEnhancementJob;
use App\Models\AiModelPrice;
use App\Models\AiUsageEvent;
use App\Models\AiVendorCharge;
use App\Models\AiVideoGenerationJob;
use App\Models\AssistantConversation;
use App\Models\Category;
use App\Models\ImageSearchQuery;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Models\Setting;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiBudgetService;
use App\Services\Ai\AiVendorCostShareService;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Features\ProductEmbeddingService;
use App\Services\Ai\TryOnPrompt;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiDashboardController extends Controller
{
    /**
     * QA NW-26/27: the storefront AI switches and limits, editable on /ai as well as Settings → Integrations
     * (same rows; tryon_retention_hours lives in the `customers` category).
     */
    public const STOREFRONT_SETTINGS = [
        'ai_feature_tryon', 'ai_guests_tryon', 'ai_tryon_daily_limit', 'tryon_retention_hours', 'ai_model_image_edit',
        'ai_feature_assistant', 'ai_guests_assistant', 'ai_assistant_daily_limit', 'ai_model_assistant',
    ];

    public function index(): View
    {
        $imageStats = [
            'queued' => AiImageEnhancementJob::where('status', AiImageEnhancementJobStatus::Queued)->count(),
            'processing' => AiImageEnhancementJob::where('status', AiImageEnhancementJobStatus::Processing)->count(),
            'completed' => AiImageEnhancementJob::where('status', AiImageEnhancementJobStatus::Completed)->count(),
            'failed' => AiImageEnhancementJob::where('status', AiImageEnhancementJobStatus::Failed)->count(),
        ];

        $tryonStats = [
            'queued' => VirtualTryonSession::where('status', VirtualTryonSessionStatus::Queued)->count(),
            'processing' => VirtualTryonSession::where('status', VirtualTryonSessionStatus::Processing)->count(),
            'completed' => VirtualTryonSession::where('status', VirtualTryonSessionStatus::Completed)->count(),
            'failed' => VirtualTryonSession::where('status', VirtualTryonSessionStatus::Failed)->count(),
        ];

        $videoStats = [
            'queued' => AiVideoGenerationJob::where('status', AiVideoGenerationJobStatus::Queued)->count(),
            'processing' => AiVideoGenerationJob::where('status', AiVideoGenerationJobStatus::Processing)->count(),
            'completed' => AiVideoGenerationJob::where('status', AiVideoGenerationJobStatus::Completed)->count(),
            'failed' => AiVideoGenerationJob::where('status', AiVideoGenerationJobStatus::Failed)->count(),
        ];

        $recentFailures = collect()
            ->merge(AiImageEnhancementJob::where('status', AiImageEnhancementJobStatus::Failed)->latest()->limit(5)->get()->map(fn ($j) => ['type' => 'image_enhancement', 'id' => $j->id, 'error' => $j->error_message, 'at' => $j->updated_at]))
            ->merge(VirtualTryonSession::where('status', VirtualTryonSessionStatus::Failed)->latest()->limit(5)->get()->map(fn ($j) => ['type' => 'virtual_tryon', 'id' => $j->id, 'error' => $j->error_message, 'at' => $j->updated_at]))
            ->merge(AiVideoGenerationJob::where('status', AiVideoGenerationJobStatus::Failed)->latest()->limit(5)->get()->map(fn ($j) => ['type' => 'video_generation', 'id' => $j->id, 'error' => $j->error_message, 'at' => $j->updated_at]))
            ->sortByDesc('at')
            ->take(10)
            ->values();

        $creditSummary = AiFeatureCredit::query()
            ->selectRaw('feature, SUM(credits_remaining) as total_remaining, SUM(credits_used_total) as total_used')
            ->groupBy('feature')
            ->get()
            ->keyBy('feature');

        $platform = $this->platformOverview();

        $liveTypes = array_map('trim', explode(',', (string) config('ai.tryon_types', 'glasses,watch')));
        $categoryCounts = Category::where('supports_virtual_tryon', true)
            ->selectRaw("COALESCE(tryon_type, 'apparel') as type, COUNT(*) as total")->groupBy('type')->pluck('total', 'type');
        $tryonTypes = collect(TryOnPrompt::TYPES)->map(fn (string $type) => [
            'type' => $type,
            'live' => in_array($type, $liveTypes, true),
            'categories' => (int) ($categoryCounts[$type] ?? 0),
        ]);

        $storefrontSettings = Setting::whereIn('key', self::STOREFRONT_SETTINGS)->get()
            ->sortBy(fn (Setting $setting) => array_search($setting->key, self::STOREFRONT_SETTINGS, true))->values();

        // Item 20: AI charges per vendor per month (last 3 months).
        $vendorCharges = AiVendorCharge::query()->with('vendor:id,name,store_name')
            ->where('created_at', '>=', now()->subMonths(2)->startOfMonth())
            ->selectRaw("vendor_id, DATE_FORMAT(created_at, '%Y-%m') as month, currency, COUNT(*) as uses, SUM(amount) as amount, SUM(cost_usd_micros) as cost_micros, SUM(status = 'invoiced') as invoiced")
            ->groupBy('vendor_id', 'month', 'currency')
            ->orderByDesc('month')->orderByDesc('amount')
            ->limit(200)->get();
        $costShareRule = app(AiVendorCostShareService::class)->rule();

        return view('admin.ai-dashboard.index', compact(
            'imageStats', 'tryonStats', 'videoStats', 'recentFailures', 'creditSummary', 'platform', 'tryonTypes', 'storefrontSettings',
            'vendorCharges', 'costShareRule'
        ));
    }

    /**
     * AI-00 control centre data: provider/key state, monthly spend vs budget, usage per feature, recent calls,
     * search-by-photo coverage, assistant needs without results and the editable model price list.
     *
     * @return array<string, mixed>
     */
    private function platformOverview(): array
    {
        $monthStart = now()->startOfMonth();
        $byFeature = AiUsageEvent::query()->where('created_at', '>=', $monthStart)
            ->selectRaw("feature, COUNT(*) as calls, SUM(cost_usd_micros) as cost, SUM(input_tokens) as tokens_in, SUM(output_tokens + image_output_tokens) as tokens_out, SUM(status IN ('error','blocked')) as problems")
            ->groupBy('feature')->get()->keyBy('feature');

        $activeProducts = Product::where('status', 'active')->count();
        $indexed = ProductEmbedding::query()->whereIn('product_id', Product::where('status', 'active')->select('id'))->count();

        return [
            'provider' => (string) config('services.ai_provider', 'mock'),
            'key_set' => trim((string) config('ai.openai.api_key', '')) !== '',
            'enabled' => (bool) config('ai.enabled', true),
            'budget' => app(AiBudgetService::class)->summary(),
            'calls' => (int) $byFeature->sum('calls'),
            'problems' => (int) $byFeature->sum('problems'),
            'by_feature' => collect(AiFeature::cases())->map(fn (AiFeature $f) => [
                'feature' => $f,
                'enabled' => $f->isEnabled(),
                'calls' => (int) ($byFeature[$f->value]->calls ?? 0),
                'cost' => round(((int) ($byFeature[$f->value]->cost ?? 0)) / 1_000_000, 4),
                'tokens_in' => (int) ($byFeature[$f->value]->tokens_in ?? 0),
                'tokens_out' => (int) ($byFeature[$f->value]->tokens_out ?? 0),
            ]),
            'recent' => AiUsageEvent::latest('created_at')->limit(15)->get(),
            'coverage' => ['indexed' => $indexed, 'total' => $activeProducts, 'percent' => $activeProducts > 0 ? (int) round(100 * $indexed / $activeProducts) : 0],
            'image_searches' => ImageSearchQuery::where('created_at', '>=', $monthStart)->count(),
            'zero_image_searches' => ImageSearchQuery::where('result_count', 0)->latest()->limit(8)->get(['query_text_en', 'query_text_ar', 'created_at']),
            'conversations' => AssistantConversation::where('created_at', '>=', $monthStart)->count(),
            'zero_needs' => AssistantConversation::where('had_zero_results', true)->whereNotNull('last_intent')->latest('last_message_at')->limit(8)->get(['last_intent', 'last_message_at']),
            'prices' => AiModelPrice::orderBy('model')->get(),
        ];
    }

    /** Queues vector indexing for active products that have none yet (search by photo / assistant / categories). */
    public function backfillEmbeddings(ProductEmbeddingService $embeddings): RedirectResponse
    {
        try {
            $embeddings->indexCategories();
        } catch (AiUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        $count = 0;
        Product::where('status', 'active')->whereDoesntHave('aiEmbedding')->select('id')->chunkById(200, function ($products) use (&$count) {
            foreach ($products as $product) {
                IndexProductEmbeddingJob::dispatch($product->id);
                $count++;
            }
        });

        return back()->with('success', __('ai.dashboard.backfill_queued', ['count' => $count]));
    }

    /** Editable USD-per-1M-token price list used to compute the cost of every AI call. */
    public function updatePrices(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*.input_per_m' => ['required', 'numeric', 'min:0', 'max:10000'],
            'prices.*.cached_input_per_m' => ['required', 'numeric', 'min:0', 'max:10000'],
            'prices.*.output_per_m' => ['required', 'numeric', 'min:0', 'max:10000'],
            'prices.*.image_input_per_m' => ['required', 'numeric', 'min:0', 'max:10000'],
            'prices.*.image_output_per_m' => ['required', 'numeric', 'min:0', 'max:10000'],
            'new_model' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9.\-]+$/'],
        ]);

        foreach ($data['prices'] as $id => $row) {
            AiModelPrice::whereKey($id)->update($row);
        }
        if (! empty($data['new_model'])) {
            AiModelPrice::firstOrCreate(['model' => $data['new_model']]);
        }
        Cache::forget('ai:model_prices');

        return back()->with('success', __('ai.dashboard.prices_saved'));
    }

    public function allocateCredits(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'owner_type' => ['required', Rule::enum(AiFeatureCreditOwnerType::class)],
            'owner_id' => ['required', 'uuid'],
            'feature' => ['required', 'in:image_enhancement,virtual_tryon,video_generation,ai_writing'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000'],
            'reset_at' => ['nullable', 'date'],
        ]);

        $credit = AiFeatureCredit::balanceFor(
            $validated['owner_type'],
            $validated['owner_id'],
            $validated['feature']
        );

        $credit->topUp($validated['amount']);

        if (! empty($validated['reset_at'])) {
            $credit->update(['reset_at' => $validated['reset_at']]);
        }

        return back()->with('success', __('admin.ai_dashboard_section.credits_added', [
            'amount' => $validated['amount'],
            'feature' => $validated['feature'],
        ]));
    }

    /** Which try-on types (category groups) are live on the storefront — setting ai_tryon_types. */
    public function updateTryonTypes(Request $request, SettingsService $settingsService): RedirectResponse
    {
        $data = $request->validate([
            'types' => ['array'],
            'types.*' => [Rule::in(TryOnPrompt::TYPES)],
        ]);

        $settingsService->saveGroup('integrations', ['ai_tryon_types' => implode(',', array_values(array_unique($data['types'] ?? [])))], auth('admin')->user());

        return back()->with('success', __('ai.dashboard.tryon_types_saved'));
    }

    /** Saves the storefront AI settings card (same validation/storage as Admin → Settings). */
    public function updateStorefrontSettings(Request $request, SettingsService $settingsService): JsonResponse
    {
        $data = array_intersect_key((array) $request->input('settings', []), array_flip(self::STOREFRONT_SETTINGS));
        $categories = Setting::whereIn('key', array_keys($data))->get()->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->category instanceof \BackedEnum ? $setting->category->value : (string) $setting->category]);

        $grouped = [];
        foreach ($data as $key => $value) {
            if ($categories->has($key)) {
                $grouped[$categories[$key]][$key] = $value;
            }
        }

        $errors = [];
        foreach ($grouped as $category => $values) {
            $errors += $settingsService->validateGroup($category, $values);
        }
        if ($errors !== []) {
            return response()->json(['message' => __('admin.service_credentials.invalid'), 'errors' => $errors], 422);
        }

        foreach ($grouped as $category => $values) {
            $settingsService->saveGroup($category, $values, auth('admin')->user());
        }

        return response()->json(['message' => __('admin.service_credentials.saved')]);
    }
}
