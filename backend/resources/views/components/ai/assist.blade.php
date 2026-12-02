{{--
    M2-09 AI writing + Arabic ↔ English translation toolbar for any bilingual form.
    Fields are found by name inside the closest <form>: "{field}_en" / "{field}_ar" (e.g. name_en, description_ar).
    Nothing is saved by the AI: suggestions are shown for review, accepted values only fill the inputs.

    <x-ai.assist panel="admin" subject="product" :subject-id="$product?->id" :fields="['name','short_desc','description','seo_title','seo_description']" />
--}}
@props([
    'panel' => 'admin',
    'subject' => 'product',
    'subjectId' => null,
    'fields' => ['name', 'short_desc', 'description', 'seo_title', 'seo_description'],
    'contextFields' => ['category_id', 'brand_id'],
])

@php
    $routePrefix = ['admin' => 'admin.ai.assist', 'partner' => 'partner.ai-assist', 'marketer' => 'marketer.ai-assist', 'travel' => 'travel-agency.ai-assist'][$panel] ?? 'admin.ai.assist';
    $writeOn = \App\Enums\AiFeature::Writing->isEnabled();
    $translateOn = \App\Enums\AiFeature::Translate->isEnabled();
    $allowed = $panel !== 'admin' || auth('admin')->user()?->can('ai.assist');

    $config = [
        'urls' => [
            'write' => route($routePrefix.'.write'),
            'translate' => route($routePrefix.'.translate'),
            'resolve' => route($routePrefix.'.resolve', ['suggestion' => '__ID__']),
            'status' => route($routePrefix.'.status'),
        ],
        'subject' => $subject,
        'subjectId' => $subjectId,
        'fields' => array_values($fields),
        'contextFields' => array_values($contextFields),
        'showCredits' => $panel !== 'admin',
        'i18n' => [
            'review' => __('ai.assist.review_note'),
            'applied' => __('ai.assist.applied'),
            'needName' => __('ai.assist.need_name'),
            'nothing' => __('ai.assist.nothing_to_translate'),
            'credits' => __('ai.assist.credits_left', ['count' => '__N__']),
        ],
        'labels' => collect($fields)->mapWithKeys(fn ($f) => [$f => __('ai.assist.fields.'.$f)])->all(),
    ];
@endphp

@if(($writeOn || $translateOn) && $allowed)
<div x-data="nawyAiAssist(@js($config))" x-init="setup($el)" {{ $attributes->merge(['class' => 'min-w-0 max-w-full rounded-xl border border-violet-200 bg-violet-50/60 px-3 py-2']) }}>
    <div class="flex min-w-0 flex-wrap items-center gap-2">
        <span class="inline-flex items-center gap-1 text-xs font-semibold text-violet-700">✨ {{ __('ai.assist.toolbar') }}</span>

        @if($writeOn)
        <select x-model="tone" class="rounded-lg border-violet-200 py-1 text-xs" aria-label="{{ __('ai.assist.tone') }}">
            <option value="marketing">{{ __('ai.assist.tone_marketing') }}</option>
            <option value="formal">{{ __('ai.assist.tone_formal') }}</option>
            <option value="short">{{ __('ai.assist.tone_short') }}</option>
        </select>
        <button type="button" @click="write()" :disabled="busy" title="{{ __('ai.assist.write_hint') }}"
            class="inline-flex items-center gap-1 rounded-lg bg-violet-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-violet-700 disabled:opacity-60">
            <span x-show="busy !== 'write'">✨ {{ __('ai.assist.write') }}</span>
            <span x-show="busy === 'write'" x-cloak>{{ __('ai.assist.generating') }}</span>
        </button>
        @endif

        @if($translateOn)
        <button type="button" @click="translate('ar','en')" :disabled="busy"
            class="rounded-lg border border-violet-300 bg-white px-3 py-1.5 text-xs font-medium text-violet-700 hover:bg-violet-100 disabled:opacity-60">
            <span x-show="busy !== 'ar-en'">{{ __('ai.assist.translate_to_en') }}</span>
            <span x-show="busy === 'ar-en'" x-cloak>{{ __('ai.assist.translating') }}</span>
        </button>
        <button type="button" @click="translate('en','ar')" :disabled="busy"
            class="rounded-lg border border-violet-300 bg-white px-3 py-1.5 text-xs font-medium text-violet-700 hover:bg-violet-100 disabled:opacity-60">
            <span x-show="busy !== 'en-ar'">{{ __('ai.assist.translate_to_ar') }}</span>
            <span x-show="busy === 'en-ar'" x-cloak>{{ __('ai.assist.translating') }}</span>
        </button>
        <label class="inline-flex items-center gap-1 text-xs text-gray-600">
            <input type="checkbox" x-model="onlyEmpty" class="rounded border-gray-300 text-violet-600"> {{ __('ai.assist.translate_empty') }}
        </label>
        @endif

        <span x-show="credits !== null" x-cloak class="ms-auto rounded-full bg-white px-2 py-0.5 text-xs text-violet-700" x-text="creditsText()"></span>
    </div>

    {{-- Suggestions drawer --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex justify-end bg-black/30" @keydown.escape.window="open = false" @click.self="open = false">
        <div class="flex h-full w-full max-w-2xl flex-col bg-white shadow-xl">
            <div class="flex items-center justify-between border-b px-5 py-3">
                <h3 class="font-semibold text-gray-900">✨ {{ __('ai.assist.suggestions') }}</h3>
                <button type="button" @click="open = false" class="text-sm text-gray-500 hover:text-gray-800">{{ __('ai.assist.close') }}</button>
            </div>
            <p class="border-b bg-amber-50 px-5 py-2 text-xs text-amber-800">{{ __('ai.assist.write_hint') }}</p>
            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-4">
                <template x-for="row in rows" :key="row.key">
                    <div class="rounded-lg border p-3" :class="row.done ? 'border-green-300 bg-green-50' : 'border-gray-200'">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-gray-700" x-text="row.label"></span>
                            <div class="flex gap-2">
                                <button type="button" @click="accept(row)" class="rounded bg-violet-600 px-2 py-0.5 text-xs text-white hover:bg-violet-700" x-show="!row.done">{{ __('ai.assist.accept') }}</button>
                                <button type="button" @click="discard(row)" class="rounded border px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-50" x-show="!row.done">{{ __('ai.assist.discard') }}</button>
                                <span x-show="row.done" class="text-xs text-green-700">✓</span>
                            </div>
                        </div>
                        <textarea x-model="row.value" :dir="row.locale === 'ar' ? 'rtl' : 'ltr'" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                    </div>
                </template>
            </div>
            <div class="flex items-center justify-end gap-2 border-t px-5 py-3">
                <button type="button" @click="write()" :disabled="busy" class="rounded-lg border px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">{{ __('ai.assist.regenerate') }}</button>
                <button type="button" @click="acceptAll()" class="rounded-lg bg-violet-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-violet-700">{{ __('ai.assist.accept_all') }}</button>
            </div>
        </div>
    </div>
</div>

<x-ai.script />

@once
@push('scripts')
<script>
window.nawyAiAssist = function (config) {
    return {
        tone: 'marketing', busy: null, open: false, rows: [], credits: null, onlyEmpty: true, form: null,
        setup(el) {
            this.form = el.closest('form') || document;
            if (config.showCredits) {
                NawyAi.call(config.urls.status, null, 'GET').then((r) => { this.credits = r.credits_left; }).catch(() => {});
            }
        },
        creditsText() { return config.i18n.credits.replace('__N__', this.credits); },
        context() {
            const ctx = {};
            ['name', 'title', 'subtitle', 'short_desc', 'description', 'excerpt', 'body'].forEach((f) => ['en', 'ar'].forEach((l) => {
                const v = NawyAi.getValue(NawyAi.field(this.form, f + '_' + l));
                if (v) ctx[f + '_' + l] = v.slice(0, 3000);
            }));
            config.contextFields.forEach((f) => { const el = NawyAi.field(this.form, f); if (el && el.value) ctx[f] = el.value; });
            return ctx;
        },
        async write() {
            const ctx = this.context();
            if (!ctx.name_en && !ctx.name_ar && !ctx.title_en && !ctx.title_ar) { NawyAi.toast(config.i18n.needName, 'error'); return; }
            this.busy = 'write';
            try {
                const r = await NawyAi.call(config.urls.write, { subject_type: config.subject, subject_id: config.subjectId, fields: config.fields, context: ctx, tone: this.tone });
                // Bilingual inputs ({field}_en / {field}_ar); a single-language input ({field}, e.g. seo_title) gets the page-language text.
                const pageLocale = document.documentElement.lang === 'ar' ? 'ar' : 'en';
                this.rows = Object.entries(r.values).map(([key, value]) => {
                    const base = key.replace(/_(en|ar)$/, '');
                    const locale = key.endsWith('_ar') ? 'ar' : 'en';
                    let target = key;
                    if (!NawyAi.field(this.form, key)) {
                        if (locale !== pageLocale || !NawyAi.field(this.form, base)) return null;
                        target = base;
                    }
                    return { key: target, value, original: value, locale, done: false, id: r.suggestion_ids[key],
                        label: (config.labels[base] || base) + (target === base ? '' : (locale === 'ar' ? ' (AR)' : ' (EN)')) };
                }).filter(Boolean);
                if (r.credits_left !== undefined) this.credits = r.credits_left;
                this.open = true;
            } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = null; }
        },
        accept(row) {
            NawyAi.setValue(NawyAi.field(this.form, row.key), row.value, config.i18n.review);
            row.done = true;
            this.resolve(row, row.value === row.original ? 'accepted' : 'edited');
        },
        discard(row) { row.done = true; this.resolve(row, 'discarded'); },
        acceptAll() { this.rows.filter((r) => !r.done).forEach((r) => this.accept(r)); this.open = false; NawyAi.toast(config.i18n.applied); },
        resolve(row, status) {
            if (!row.id) return;
            NawyAi.call(config.urls.resolve.replace('__ID__', row.id), { status, final_text: status === 'discarded' ? null : row.value }).catch(() => {});
        },
        async translate(from, to) {
            const texts = {};
            const fields = Array.from(new Set(config.fields.concat(['name', 'title'])));
            fields.forEach((f) => {
                const src = NawyAi.field(this.form, f + '_' + from);
                const dst = NawyAi.field(this.form, f + '_' + to);
                const value = NawyAi.getValue(src);
                if (value && dst && (!this.onlyEmpty || !NawyAi.getValue(dst))) texts[f] = value;
            });
            if (!Object.keys(texts).length) { NawyAi.toast(config.i18n.nothing, 'error'); return; }
            this.busy = from + '-' + to;
            try {
                const brand = NawyAi.field(this.form, 'brand_id');
                const keep = brand && brand.selectedOptions && brand.selectedOptions[0] ? [brand.selectedOptions[0].textContent.trim()].filter(Boolean) : [];
                const r = await NawyAi.call(config.urls.translate, { texts, from, to, keep });
                Object.entries(r.translations).forEach(([f, value]) => NawyAi.setValue(NawyAi.field(this.form, f + '_' + to), value, config.i18n.review));
                if (r.credits_left !== undefined) this.credits = r.credits_left;
                NawyAi.toast(config.i18n.applied);
            } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = null; }
        },
    };
};
</script>
@endpush
@endonce
@endif
