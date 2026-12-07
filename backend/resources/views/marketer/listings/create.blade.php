@extends('layouts.marketer')
@section('title', __('marketer.listings.create_title'))
@section('page-title', __('marketer.listings.create_title'))

@section('content')
<div class="max-w-xl" x-init="if (query.length >= 2) search()" x-data="{
    query: @js((string) request()->query('q', '')),
    searched: false,
    requestProductUrl: @js(route('marketer.product-requests.create')),
    results: [],
    selected: null,
    loading: false,
    countryId: '{{ old('country_id') }}',
    warehouseId: '{{ old('warehouse_id') }}',
    allWarehouses: {{ Js::from($fbnWarehouses->groupBy('country_id')) }},
    get filteredWarehouses() {
        return this.countryId ? (this.allWarehouses[this.countryId] ?? []) : [];
    },
    async search() {
        if (this.query.length < 2) { this.results = []; this.searched = false; return; }
        this.loading = true;
        const res = await fetch(`{{ route('marketer.listings.search-products') }}?q=${encodeURIComponent(this.query)}`);
        this.results = await res.json();
        this.loading = false;
        this.searched = true;
    },
    selectVariant(v) {
        this.selected = v;
        this.query = v.name_ar + ' — ' + v.sku;
        this.results = [];
        this.searched = false;
        document.getElementById('product_variant_id').value = v.id;
    }
}">

    <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5">
        <div>
            <h2 class="text-lg font-bold text-gray-900">{{ __('marketer.listings.create_heading') }}</h2>
            <p class="text-sm text-gray-500 mt-1">{{ __('marketer.listings.create_hint') }}</p>
        </div>

        {{-- FBN notice --}}
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm text-blue-800">
            <strong>{{ __('marketer.static_text.marketer_listings_create.note') }}</strong> {{ __('marketer.static_text.marketer_listings_create.all_your_listings_are_stored_in') }}
        </div>

        <form method="POST" action="{{ route('marketer.listings.store') }}" class="space-y-4">
            @csrf

            {{-- Product search --}}
            <div class="relative">
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.listings.product_label') }} <span class="text-red-500">*</span></label>
                <input type="text" x-model="query" @input.debounce.300ms="search()"
                       placeholder="{{ __('marketer.listings.product_search_placeholder') }}"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
                <input type="hidden" id="product_variant_id" name="product_variant_id" value="{{ old('product_variant_id') }}">

                {{-- Dropdown --}}
                <div x-show="results.length > 0" x-cloak
                     class="absolute z-20 top-full left-0 right-0 bg-white border rounded-lg shadow-lg mt-1 max-h-60 overflow-y-auto">
                    <template x-for="v in results" :key="v.id">
                        <div @click="selectVariant(v)"
                             class="px-4 py-2 hover:bg-yellow-50 cursor-pointer border-b last:border-0 text-sm">
                            <div class="font-semibold text-gray-900" x-text="v.name_ar"></div>
                            <div class="text-xs text-gray-400" x-text="'SKU: ' + v.sku + (v.variant_name ? ' | ' + v.variant_name : '')"></div>
                        </div>
                    </template>
                </div>
                @error('product_variant_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror

                {{-- Missing product → product request (search text carried over as ?q=) --}}
                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs"
                     :class="searched && !loading && results.length === 0 ? 'rounded-lg bg-yellow-50 border border-yellow-200 px-3 py-2' : ''">
                    <span class="text-gray-500">{{ __('product_requests.panel.cant_find_title') }}</span>
                    <a :href="requestProductUrl + (query.trim() && !selected ? '?q=' + encodeURIComponent(query.trim()) : '')"
                       href="{{ route('marketer.product-requests.create') }}"
                       class="font-semibold text-primary-700 hover:text-primary-800 underline underline-offset-2">{{ __('product_requests.panel.request_it') }}</a>
                </div>
            </div>

            {{-- Country --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.listings.country_label') }} <span class="text-red-500">*</span></label>
                <select name="country_id" required x-model="countryId" @change="warehouseId = ''"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
                    <option value="">{{ __('marketer.listings.choose_country') }}</option>
                    @foreach($countries as $c)
                        <option value="{{ $c->id }}" {{ old('country_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->name_ar }} ({{ $c->currency_code }})
                        </option>
                    @endforeach
                </select>
                @error('country_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- FBN Warehouse --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.static_text.marketer_listings_create.fbn_warehouse') }} <span class="text-red-500">*</span></label>
                <select name="warehouse_id" required x-model="warehouseId"
                        :disabled="!countryId || filteredWarehouses.length === 0"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 disabled:bg-gray-50 disabled:text-gray-400">
                    <option value="">
                        <template x-if="!countryId">{{ __('marketer.static_text.marketer_listings_create.select_the_country_first') }}</template>
                        <template x-if="countryId && filteredWarehouses.length === 0">{{ __('marketer.static_text.marketer_listings_create.no_fbn_warehouse_in_this_country') }}</template>
                        <template x-if="countryId && filteredWarehouses.length > 0">{{ __('marketer.static_text.marketer_listings_create.select_warehouse') }}</template>
                    </option>
                    <template x-for="w in filteredWarehouses" :key="w.id">
                        <option :value="w.id" x-text="w.name"></option>
                    </template>
                </select>
                @error('warehouse_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Price --}}
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.listings.promo_price_label') }} <span class="text-red-500">*</span></label>
                    <input type="number" step="0.001" name="price" value="{{ old('price') }}" min="1" required
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 @error('price') border-red-500 @enderror">
                    @error('price') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    @include('marketer.listings._fbn-min-accept')
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.listings.compare_price_label') }}</label>
                    <input type="number" step="0.001" name="compare_at_price" value="{{ old('compare_at_price') }}" min="1"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
                </div>
            </div>

            {{-- Condition --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.listings.condition_label') }}</label>
                <select name="condition" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm">
                    <option value="new" {{ old('condition') === 'new' ? 'selected' : '' }}>{{ __('marketer.listings.condition_new') }}</option>
                    <option value="like_new" {{ old('condition') === 'like_new' ? 'selected' : '' }}>{{ __('marketer.listings.condition_like_new') }}</option>
                    <option value="good" {{ old('condition') === 'good' ? 'selected' : '' }}>{{ __('marketer.listings.condition_good') }}</option>
                    <option value="acceptable" {{ old('condition') === 'acceptable' ? 'selected' : '' }}>{{ __('marketer.listings.condition_acceptable') }}</option>
                    <option value="refurbished" {{ old('condition') === 'refurbished' ? 'selected' : '' }}>{{ __('marketer.listings.condition_refurbished') }}</option>
                </select>
            </div>

            {{-- Condition Notes --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.static_text.marketer_listings_create.condition_notes') }}</label>
                <textarea name="condition_notes" rows="2" maxlength="500"
                          placeholder="{{ __('marketer.listing_ui.condition_placeholder') }}"
                          class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">{{ old('condition_notes') }}</textarea>
            </div>

            {{-- Vendor SKU --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.static_text.marketer_listings_create.your_sku') }} <span class="text-xs text-gray-400">{{ __('marketer.optional') }}</span></label>
                <input type="text" name="vendor_sku" value="{{ old('vendor_sku') }}" maxlength="100"
                       placeholder="{{ __('marketer.static_text.marketer_listings_create.product_code_in_your_internal_system') }}"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
            </div>

            {{-- Low Stock Threshold --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.static_text.marketer_listings_create.stock_alert_threshold') }} <span class="text-xs text-gray-400">{{ __('marketer.default_value', ['value' => 5]) }}</span></label>
                <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', 5) }}" min="0" max="9999"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500">
                <p class="text-xs text-gray-400 mt-1">{{ __('marketer.static_text.marketer_listings_create.you_will_be_notified_when_stock') }}</p>
            </div>

            <button type="submit"
                    class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 rounded-lg text-sm">
                {{ __('marketer.listings.add_button') }}
            </button>
        </form>
    </div>
</div>
@endsection
