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
use App\Models\AiVideoGenerationJob;
use App\Models\AssistantConversation;
use App\Models\ImageSearchQuery;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiBudgetService;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Features\ProductEmbeddingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiDashboardController extends Controller
{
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

        return view('admin.ai-dashboard.index', compact(
            'imageStats', 'tryonStats', 'videoStats', 'recentFailures', 'creditSummary', 'platform'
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
}
