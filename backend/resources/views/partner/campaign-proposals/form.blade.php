@extends('layouts.partner')

@section('title', __('promotions.proposals.new'))
@section('page-title', __('promotions.proposals.new'))

@section('content')
@php
    $items = old('items', $proposal->exists ? $proposal->items->map(fn ($i) => [
        'vendor_listing_id' => $i->vendor_listing_id,
        'proposed_discount_type' => $i->proposed_discount_type ?? 'percent',
        'proposed_discount_value' => $i->proposed_discount_value !== null ? (float) $i->proposed_discount_value : '',
        'max_quantity' => $i->max_quantity,
    ])->values()->all() : []);
@endphp
<div class="px-4 py-6 sm:px-6 lg:px-8 max-w-4xl"
     x-data="{
        step: 1,
        type: @js(old('campaign_type', $proposal->campaign_type)),
        feeModel: @js(old('fee_model', $proposal->fee_model)),
        needsBanner: @js((bool) old('needs_banner', $proposal->needs_banner)),
        listings: @js($listings),
        items: @js($items),
        addItem() { this.items.push({ vendor_listing_id: '', proposed_discount_type: 'percent', proposed_discount_value: '', max_quantity: '' }) },
        priceOf(item) {
            const l = this.listings.find(x => x.id === item.vendor_listing_id);
            if (!l || !item.proposed_discount_value) return '';
            const d = item.proposed_discount_type === 'amount' ? parseFloat(item.proposed_discount_value) : l.price * parseFloat(item.proposed_discount_value) / 100;
            return `${l.price} → ${Math.max(0, (l.price - d)).toFixed(2)} ${l.currency}`;
        },
     }">
    <a href="{{ route('partner.campaign-proposals.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← {{ __('promotions.proposals.title') }}</a>
    <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ $proposal->exists ? $proposal->title : __('promotions.proposals.new') }}</h1>
    <p class="mt-1 text-sm text-gray-500">{{ __('promotions.proposals.intro') }}</p>

    @if(session('success'))<div class="mt-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800" data-testid="proposal-errors">
            <ul class="list-disc ps-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Steps --}}
    <ol class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
        @foreach(['step_type', 'step_products', 'step_fee', 'step_review'] as $i => $label)
            <li><button type="button" @click="step = {{ $i + 1 }}" class="w-full rounded-lg border px-3 py-2 text-start"
                :class="step === {{ $i + 1 }} ? 'border-primary-500 bg-primary-50 text-primary-700 font-semibold' : 'border-gray-200 text-gray-500'">{{ $i + 1 }}. {{ __('promotions.proposals.'.$label) }}</button></li>
        @endforeach
    </ol>

    <form method="POST" action="{{ $proposal->exists ? route('partner.campaign-proposals.update', $proposal) : route('partner.campaign-proposals.store') }}" class="mt-4 rounded-xl border border-gray-200 bg-white p-5 space-y-5">
        @csrf
        @if($proposal->exists) @method('PUT') @endif

        {{-- Step 1 --}}
        <div x-show="step === 1" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_title') }}</label>
                <input type="text" name="title" value="{{ old('title', $proposal->title) }}" maxlength="200" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_type') }}</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach(['price_discount', 'quantity_bundle', 'both'] as $type)
                        <label class="flex items-start gap-2 rounded-lg border p-3 text-sm cursor-pointer" :class="type === '{{ $type }}' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'">
                            <input type="radio" name="campaign_type" value="{{ $type }}" x-model="type" class="mt-0.5">
                            <span><span class="font-medium block">{{ __('promotions.admin.type_'.$type) }}</span><span class="text-xs text-gray-500">{{ __('promotions.admin.type_'.$type.'_hint') }}</span></span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_start') }}</label>
                    <input type="datetime-local" name="proposed_start_at" value="{{ old('proposed_start_at', $proposal->proposed_start_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_days') }}</label>
                    <input type="number" min="1" max="90" name="proposed_days" value="{{ old('proposed_days', $proposal->proposed_days ?? 7) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
        </div>

        {{-- Step 2 --}}
        <div x-show="step === 2" class="space-y-3">
            <template x-for="(item, i) in items" :key="i">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end border-b border-gray-100 pb-3">
                    <div class="sm:col-span-5">
                        <label class="block text-xs text-gray-500">{{ __('promotions.proposals.field_product') }}</label>
                        <select :name="`items[${i}][vendor_listing_id]`" x-model="item.vendor_listing_id" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="">—</option>
                            <template x-for="l in listings" :key="l.id"><option :value="l.id" x-text="`${l.name} — ${l.price} ${l.currency}`" :selected="l.id === item.vendor_listing_id"></option></template>
                        </select>
                    </div>
                    <div class="sm:col-span-2" x-show="type !== 'quantity_bundle'">
                        <label class="block text-xs text-gray-500">{{ __('promotions.proposals.field_discount_type') }}</label>
                        <select :name="`items[${i}][proposed_discount_type]`" x-model="item.proposed_discount_type" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="percent">%</option>
                            <option value="amount">{{ $currency }}</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2" x-show="type !== 'quantity_bundle'">
                        <label class="block text-xs text-gray-500">{{ __('promotions.proposals.field_discount_value') }}</label>
                        <input type="number" step="0.01" min="0" :name="`items[${i}][proposed_discount_value]`" x-model="item.proposed_discount_value" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-gray-500">{{ __('promotions.proposals.field_max_qty') }}</label>
                        <input type="number" min="1" :name="`items[${i}][max_quantity]`" x-model="item.max_quantity" class="w-full rounded-lg border-gray-300 text-sm">
                    </div>
                    <button type="button" class="sm:col-span-1 text-xs text-red-600" @click="items.splice(i, 1)">{{ __('promotions.quantity_offer.remove') }}</button>
                    <p class="sm:col-span-12 text-xs text-gray-500" x-text="priceOf(item)"></p>
                </div>
            </template>
            <button type="button" class="rounded-lg border border-gray-300 px-3 py-2 text-sm" @click="addItem()" data-testid="proposal-add-product">+ {{ __('promotions.proposals.add_product') }}</button>
            <p class="text-xs text-gray-500" x-show="type !== 'price_discount'">{{ __('promotions.quantity_offer.intro') }}</p>
        </div>

        {{-- Step 3 --}}
        <div x-show="step === 3" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_fee_model') }}</label>
                <select name="fee_model" x-model="feeModel" class="w-full sm:w-80 rounded-lg border-gray-300 text-sm">
                    <option value="fixed">{{ __('promotions.proposals.fee_fixed') }}</option>
                    <option value="percent_of_sales">{{ __('promotions.proposals.fee_percent_of_sales') }}</option>
                    <option value="both">{{ __('promotions.proposals.fee_both') }}</option>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-show="feeModel !== 'percent_of_sales'">
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_fee_fixed') }} ({{ $currency }})</label>
                    <input type="number" step="0.01" min="0" name="fee_fixed_amount" value="{{ old('fee_fixed_amount', $proposal->fee_fixed_amount !== null ? (float) $proposal->fee_fixed_amount : '') }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div x-show="feeModel !== 'fixed'">
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_fee_percent') }} (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="fee_percent" value="{{ old('fee_percent', $proposal->fee_percent !== null ? (float) $proposal->fee_percent : '') }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="needs_banner" value="0">
                <input type="checkbox" name="needs_banner" value="1" x-model="needsBanner"> {{ __('promotions.proposals.field_needs_banner') }}
            </label>
            <div x-show="needsBanner" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_banner_pricing') }}</label>
                    <select name="banner_pricing_model" class="w-full rounded-lg border-gray-300 text-sm">
                        @foreach(['fixed_daily', 'fixed_weekly', 'fixed_monthly', 'cpm', 'cpc'] as $model)
                            <option value="{{ $model }}" @selected(old('banner_pricing_model', $proposal->banner_pricing_model) === $model)>{{ __('ads.pricing_models.'.$model) !== 'ads.pricing_models.'.$model ? __('ads.pricing_models.'.$model) : strtoupper(str_replace('_', ' ', $model)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_banner_period') }}</label>
                    <select name="banner_period" class="w-full rounded-lg border-gray-300 text-sm">
                        @foreach(['campaign', 'weekly', 'monthly'] as $period)
                            <option value="{{ $period }}" @selected(old('banner_period', $proposal->banner_period) === $period)>{{ __('promotions.proposals.period_'.$period) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_banner_slot') }}</label>
                    <select name="paid_ad_slot_id" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">—</option>
                        @foreach($slots as $slot)
                            <option value="{{ $slot->id }}" @selected(old('paid_ad_slot_id', $proposal->paid_ad_slot_id) === $slot->id)>{{ app()->getLocale() === 'ar' && $slot->name_ar ? $slot->name_ar : $slot->name }} ({{ is_object($slot->pricing_model) ? $slot->pricing_model->value : $slot->pricing_model }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_banner_placement') }}</label>
                    <input type="text" name="banner_placement" maxlength="255" value="{{ old('banner_placement', $proposal->banner_placement) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
        </div>

        {{-- Step 4 --}}
        <div x-show="step === 4" class="space-y-3">
            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('promotions.proposals.field_notes') }}</label>
            <textarea name="notes" rows="4" maxlength="3000" class="w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $proposal->notes) }}</textarea>
            <p class="text-xs text-gray-500"><span x-text="items.length"></span> {{ __('promotions.proposals.field_products') }} · <span x-text="@js(collect(['price_discount', 'quantity_bundle', 'both'])->mapWithKeys(fn ($type) => [$type => __('promotions.admin.type_'.$type)]))[type] ?? type"></span></p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-100">
            <div class="flex gap-2">
                <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" x-show="step > 1" @click="step--">{{ __('promotions.proposals.back') }}</button>
                <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" x-show="step < 4" @click="step++" data-testid="proposal-next">{{ __('promotions.proposals.next') }}</button>
            </div>
            <div class="flex gap-2">
                <button type="submit" name="action" value="draft" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" data-testid="proposal-save-draft">{{ __('promotions.proposals.save_draft') }}</button>
                <button type="submit" name="action" value="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white" data-testid="proposal-submit">{{ __('promotions.proposals.submit') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
