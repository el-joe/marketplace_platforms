{{--
    M2-09 AI image suggestion for category tiles (admin only). Generates one square image for preview; "Use this image"
    puts it into the form's own image file input, so it is stored only when the admin saves the form as usual.
    Never used for product photos (risk of misrepresenting the item).
    <x-ai.image-suggest input="image" />
--}}
@props(['input' => 'image'])

@php
    $allowed = \App\Enums\AiFeature::Writing->isEnabled() && auth('admin')->user()?->can('ai.assist');
@endphp

@if($allowed)
<div x-data="nawyAiImage(@js(['url' => route('admin.ai.assist.images.generate'), 'input' => $input, 'needName' => __('ai.assist.need_name')]))" x-init="form = $el.closest('form') || document" {{ $attributes->merge(['class' => 'space-y-2 rounded-lg border border-violet-200 bg-violet-50/60 p-2']) }}>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="generate()" :disabled="busy" class="inline-flex items-center gap-1 rounded-lg bg-violet-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-violet-700 disabled:opacity-60">
            ✨ <span x-text="busy ? @js(__('ai.image_suggest.generating')) : @js(__('ai.image_suggest.button'))"></span>
        </button>
        <select x-model="style" class="rounded-lg border-gray-300 py-1 text-xs">
            @foreach(['lifestyle', 'flat', 'minimal'] as $style)
                <option value="{{ $style }}">{{ __('ai.image_suggest.styles.'.$style) }}</option>
            @endforeach
        </select>
    </div>
    <template x-if="image">
        <div class="space-y-2">
            <img :src="image" alt="" class="aspect-square w-full rounded-lg border object-cover">
            <button type="button" @click="use()" class="w-full rounded-lg border border-violet-300 bg-white px-2 py-1 text-xs font-medium text-violet-700 hover:bg-violet-100">{{ __('ai.image_suggest.use') }}</button>
        </div>
    </template>
    <p class="text-[11px] leading-snug text-gray-500">{{ __('ai.image_suggest.hint') }}</p>
</div>

<x-ai.script />

@once
@push('scripts')
<script>
window.nawyAiImage = function (config) {
    return {
        busy: false, image: null, mime: 'image/jpeg', style: 'lifestyle', form: null,
        async generate() {
            const nameEn = NawyAi.getValue(NawyAi.field(this.form, 'name_en'));
            const nameAr = NawyAi.getValue(NawyAi.field(this.form, 'name_ar'));
            if (!nameEn && !nameAr) { NawyAi.toast(config.needName, 'error'); return; }
            this.busy = true;
            try {
                const r = await NawyAi.call(config.url, { name_en: nameEn, name_ar: nameAr, style: this.style });
                this.image = r.image; this.mime = r.mime;
            } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = false; }
        },
        async use() {
            const input = NawyAi.field(this.form, config.input);
            if (!input || !this.image) return;
            const blob = await (await fetch(this.image)).blob();
            const ext = this.mime === 'image/webp' ? 'webp' : (this.mime === 'image/png' ? 'png' : 'jpg');
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'ai-category-image.' + ext, { type: this.mime }));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            NawyAi.toast('✓');
        },
    };
};
</script>
@endpush
@endonce
@endif
