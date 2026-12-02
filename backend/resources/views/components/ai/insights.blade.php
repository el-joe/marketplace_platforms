{{--
    M2-35 D AI sales insights card (seller performance page, marketer reports, admin analytics).
    Loads the latest saved insights; "Generate" builds new ones from the last 30 days of aggregates.
    <x-ai.insights :url="route('partner.ai-assist.insights')" />
--}}
@props(['url'])

@if(\App\Enums\AiFeature::Insights->isEnabled())
<div x-data="nawyAiInsights(@js(['url' => $url]))" x-init="load()" {{ $attributes->merge(['class' => 'rounded-2xl border border-violet-200 bg-white p-5']) }}>
    <div class="mb-3 flex items-center justify-between gap-2">
        <div>
            <h2 class="font-semibold text-gray-900">✨ {{ __('ai.insights.title') }}</h2>
            <p class="text-xs text-gray-500">{{ __('ai.insights.period', ['days' => 30]) }} <span x-show="generatedAt" x-text="'· ' + generatedAt"></span></p>
        </div>
        <button type="button" @click="generate()" :disabled="busy" class="rounded-lg bg-violet-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-violet-700 disabled:opacity-60">
            <span x-text="busy ? '…' : (items.length ? @js(__('ai.insights.refresh')) : @js(__('ai.insights.generate')))"></span>
        </button>
    </div>
    <p x-show="!items.length && !busy" class="text-sm text-gray-500">{{ __('ai.insights.empty') }}</p>
    <ul class="space-y-3">
        <template x-for="(item, i) in items" :key="i">
            <li class="rounded-lg bg-violet-50 p-3">
                <p class="text-sm font-semibold text-gray-900" x-text="item.title"></p>
                <p class="mt-0.5 text-sm text-gray-700" x-text="item.detail"></p>
                <p class="mt-1 text-xs font-medium text-violet-700" x-text="'→ ' + item.action"></p>
            </li>
        </template>
    </ul>
</div>

<x-ai.script />

@once
@push('scripts')
<script>
window.nawyAiInsights = function (config) {
    return {
        busy: false, items: [], generatedAt: null,
        async load() {
            try { const r = await NawyAi.call(config.url, null, 'GET'); if (r.insight) { this.items = r.insight.insights || []; this.generatedAt = r.insight.generated_at; } } catch (e) { /* silent */ }
        },
        async generate() {
            this.busy = true;
            try { const r = await NawyAi.call(config.url, {}); this.items = r.insights || []; this.generatedAt = r.generated_at; } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = false; }
        },
    };
};
</script>
@endpush
@endonce
@endif
