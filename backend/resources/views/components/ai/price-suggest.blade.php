{{--
    M2-35 C smart price suggestion (advisory, statistics over comparable listings in the same country/currency).
    Reads the price / cost price inputs of the closest form; never changes the price itself.
    <x-ai.price-suggest panel="partner" :product-id="$product->id" :country-id="$countryId" price-field="price" cost-field="cost_price" />
--}}
@props(['panel' => 'partner', 'productId' => null, 'countryId' => null, 'countryField' => 'country_id', 'priceField' => 'price', 'costField' => 'cost_price'])

@php
    $routePrefix = ['admin' => 'admin.ai.assist', 'partner' => 'partner.ai-assist', 'marketer' => 'marketer.ai-assist', 'travel' => 'travel-agency.ai-assist'][$panel] ?? 'partner.ai-assist';
    $allowed = \App\Enums\AiFeature::Pricing->isEnabled() && ($panel !== 'admin' || auth('admin')->user()?->can('ai.assist'));
@endphp

@if($allowed && $productId)
<div x-data="nawyAiPrice(@js(['url' => route($routePrefix.'.pricing'), 'productId' => $productId, 'countryId' => $countryId, 'countryField' => $countryField, 'priceField' => $priceField, 'costField' => $costField]))" x-init="form = $el.closest('form') || document" {{ $attributes->merge(['class' => 'mt-2']) }}>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="suggest()" :disabled="busy" class="inline-flex items-center gap-1 rounded-lg border border-violet-300 bg-white px-2.5 py-1 text-xs font-medium text-violet-700 hover:bg-violet-50 disabled:opacity-60">
            ✨ <span x-text="busy ? '…' : @js(__('ai.pricing.suggest'))"></span>
        </button>
        <select x-model="goal" class="rounded-lg border-gray-300 py-1 text-xs">
            <option value="volume">{{ __('ai.pricing.goal_volume') }}</option>
            <option value="margin">{{ __('ai.pricing.goal_margin') }}</option>
        </select>
    </div>
    <div x-show="result" x-cloak class="mt-2 space-y-1 rounded-lg border border-violet-200 bg-violet-50 p-3 text-xs text-gray-700">
        <p class="font-semibold text-gray-900">{{ __('ai.pricing.title') }}</p>
        <p x-text="result?.message?.summary"></p>
        <p x-show="result?.message?.suggested" class="font-semibold text-violet-800" x-text="result?.message?.suggested"></p>
        <p x-show="result?.message?.position" x-text="result?.message?.position"></p>
        <p x-show="result?.message?.comparables" class="text-gray-500" x-text="result?.message?.comparables"></p>
        <p x-show="result?.message?.floor" class="text-amber-700" x-text="result?.message?.floor"></p>
        <div x-show="result?.enough_data" class="flex items-center gap-2 pt-1">
            <button type="button" @click="use(result.suggested_min)" class="rounded border border-violet-300 bg-white px-2 py-0.5 hover:bg-violet-100" x-text="result?.suggested_min"></button>
            <button type="button" @click="use(result.suggested_max)" class="rounded border border-violet-300 bg-white px-2 py-0.5 hover:bg-violet-100" x-text="result?.suggested_max"></button>
            <span class="text-gray-500">{{ __('ai.pricing.floor_note') }}</span>
        </div>
        <p class="text-gray-400">{{ __('ai.pricing.advisory') }}</p>
    </div>
</div>

<x-ai.script />

@once
@push('scripts')
<script>
window.nawyAiPrice = function (config) {
    return {
        busy: false, result: null, form: null, goal: 'volume',
        num(name) { const v = NawyAi.getValue(NawyAi.field(this.form, name)); return v === '' ? null : parseFloat(v); },
        async suggest() {
            const country = config.countryId || (NawyAi.field(this.form, config.countryField) || {}).value;
            this.busy = true;
            try {
                const fulfillment = NawyAi.field(this.form, 'fulfillment_model');
                this.result = await NawyAi.call(config.url, { product_id: config.productId, country_id: country, price: this.num(config.priceField), cost_price: this.num(config.costField), goal: this.goal, fulfillment_model: fulfillment ? fulfillment.value : null });
            } catch (e) { NawyAi.toast(e.message, 'error'); } finally { this.busy = false; }
        },
        use(value) {
            const el = NawyAi.field(this.form, config.priceField);
            if (el) { el.value = value; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); NawyAi.markReview(el, '✓'); }
        },
    };
};
</script>
@endpush
@endonce
@endif
