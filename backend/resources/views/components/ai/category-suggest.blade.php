{{--
    M2-35 B suggested category: reads name_en / name_ar / description_en from the closest form, asks the AI for the
    best matching category (picked from real categories only) and fills the category select on "Use this category".
    <x-ai.category-suggest panel="admin" target="category_id" />
--}}
@props(['panel' => 'admin', 'target' => 'category_id'])

@php
    $routePrefix = ['admin' => 'admin.ai.assist', 'partner' => 'partner.ai-assist', 'marketer' => 'marketer.ai-assist', 'travel' => 'travel-agency.ai-assist'][$panel] ?? 'admin.ai.assist';
    $allowed = \App\Enums\AiFeature::Categorise->isEnabled() && ($panel !== 'admin' || auth('admin')->user()?->can('ai.assist'));
@endphp

@if($allowed)
<div x-data="nawyAiCategory(@js(['url' => route($routePrefix.'.categorise'), 'target' => $target, 'needName' => __('ai.assist.need_name'), 'none' => __('ai.categorise.none'), 'confidence' => __('ai.categorise.confidence', ['percent' => '__P__'])]))" x-init="form = $el.closest('form') || document" {{ $attributes->merge(['class' => 'mt-1']) }}>
    <button type="button" @click="suggest()" :disabled="busy" class="inline-flex items-center gap-1 text-xs font-medium text-violet-700 hover:text-violet-900 disabled:opacity-60">
        ✨ <span x-text="busy ? '…' : @js(__('ai.categorise.suggest'))"></span>
    </button>
    <div x-show="result" x-cloak class="mt-2 rounded-lg border border-violet-200 bg-violet-50 p-2 text-xs">
        <template x-if="result && result.suggestion">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-gray-800">{{ __('ai.categorise.title') }}:</span>
                    <span x-text="result.suggestion.path"></span>
                    <span class="rounded-full bg-white px-2 text-violet-700" x-text="confidenceText(result.suggestion.confidence)"></span>
                    <button type="button" @click="apply(result.suggestion)" class="rounded bg-violet-600 px-2 py-0.5 text-white hover:bg-violet-700">{{ __('ai.categorise.apply') }}</button>
                </div>
                <div x-show="result.alternatives.length" class="flex flex-wrap items-center gap-2 text-gray-600">
                    <span>{{ __('ai.categorise.alternatives') }}:</span>
                    <template x-for="alt in result.alternatives" :key="alt.id">
                        <button type="button" @click="apply(alt)" class="rounded border border-violet-200 bg-white px-2 py-0.5 hover:bg-violet-100" x-text="alt.path"></button>
                    </template>
                </div>
            </div>
        </template>
        <template x-if="result && !result.suggestion"><span x-text="none"></span></template>
    </div>
</div>

<x-ai.script />

@once
@push('scripts')
<script>
window.nawyAiCategory = function (config) {
    return {
        busy: false, result: null, form: null, none: config.none,
        confidenceText(p) { return config.confidence.replace('__P__', p); },
        async suggest() {
            const nameEn = NawyAi.getValue(NawyAi.field(this.form, 'name_en'));
            const nameAr = NawyAi.getValue(NawyAi.field(this.form, 'name_ar'));
            if (!nameEn && !nameAr) { NawyAi.toast(config.needName, 'error'); return; }
            this.busy = true;
            try {
                this.result = await NawyAi.call(config.url, { name_en: nameEn, name_ar: nameAr, description: NawyAi.getValue(NawyAi.field(this.form, 'description_en')) || NawyAi.getValue(NawyAi.field(this.form, 'description_ar')) });
            } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = false; }
        },
        apply(cat) {
            NawyAi.setSelect(NawyAi.field(this.form, config.target), cat.id, cat.path);
            NawyAi.toast('✓ ' + cat.path);
        },
    };
};
</script>
@endpush
@endonce
@endif
