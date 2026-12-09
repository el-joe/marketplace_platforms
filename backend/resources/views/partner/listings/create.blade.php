@extends('layouts.partner')

@section('title', __('partner.listings.add_product_listing_title'))
@section('page-title', __('partner.listings.add_product_listing_title'))

@push('scripts')
    @vite(['resources/js/components/select2.js', 'resources/js/partner/listings.js'])
    <script>
        window.LISTINGS_CREATE = {
            productSearchUrl: '{{ route("partner.listings.product-search") }}',
            slugPreviewUrlTemplate: '{{ route("partner.listings.slug-preview", ["product" => "__PRODUCT__", "variant" => "__VARIANT__"]) }}',
            urlInfoUrlTemplate: '{{ route("partner.listings.variants.url-info", ["variant" => "__VARIANT__"]) }}',
            warehousesByCountryUrl: '{{ route("partner.listings.warehouses-by-country") }}',
            availableShippingMethodsUrl: '{{ route("partner.listings.available-shipping-methods") }}',
            categorySamplesUrl: '{{ route("partner.listings.category-samples") }}',
            storeUrl: '{{ route("partner.listings.store") }}',
            contractCheckUrl: '{{ route("partner.listings.contract-check") }}',
            csrf: '{{ csrf_token() }}',
            contractLabels: {
                title: @js(__('partner.contracts.inline_title')),
                signing: @js(__('partner.contracts.signing')),
                signedSubmitting: @js(__('partner.contracts.signed_submitting')),
                signerRequired: @js(__('partner.contracts.signer_required')),
                agreeRequired: @js(__('partner.contracts.agree_required')),
                signError: @js(__('partner.contracts.sign_failed')),
                signAndSubmit: @js(__('partner.contracts.sign_and_submit')),
                signOnly: @js(__('partner.contracts.sign_only')),
                signedReady: @js(__('partner.contracts.signed_ready')),
            },
        };
    </script>
@endpush

@push('scripts')
    <script>
        // M2-07: live FBN minimum price hint under the price field.
        window.addEventListener('load', () => {
            const form = document.querySelector('input[name="price"]')?.form;
            if (!form) return;
            const box = document.getElementById('fbn-min-hint');
            const text = document.getElementById('fbn-min-hint-text');
            const acceptWrap = document.getElementById('fbn-min-accept-wrap');
            const url = @json(route('partner.listings.fbn-min-price'));
            let lastKey = '';
            let timer;

            async function refresh() {
                const variant = document.getElementById('form-product-variant-id');
                const params = new URLSearchParams({
                    country_id: form.querySelector('[name="country_id"]')?.value ?? '',
                    fulfillment_model: form.querySelector('[name="fulfillment_model"]')?.value ?? '',
                    price: form.querySelector('[name="price"]')?.value || '0',
                });
                if (variant?.value) params.set('product_variant_id', variant.value);
                else if (variant?.dataset.productId) params.set('product_id', variant.dataset.productId);
                const key = params.toString();
                if (key === lastKey) return;
                lastKey = key;
                try {
                    const res = await fetch(`${url}?${key}`, { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    if (!data.applies) { box.classList.add('hidden'); acceptWrap.classList.add('hidden'); return; }
                    text.textContent = data.message;
                    box.classList.remove('hidden', 'border-red-200', 'bg-red-50', 'text-red-800', 'border-amber-200', 'bg-amber-50', 'text-amber-900', 'border-gray-200', 'bg-gray-50', 'text-gray-600');
                    const tone = !data.below ? ['border-gray-200', 'bg-gray-50', 'text-gray-600']
                        : (data.policy === 'reject' ? ['border-red-200', 'bg-red-50', 'text-red-800'] : ['border-amber-200', 'bg-amber-50', 'text-amber-900']);
                    box.classList.add(...tone);
                    const needsAccept = data.below && data.policy !== 'reject';
                    acceptWrap.classList.toggle('hidden', !needsAccept);
                    acceptWrap.classList.toggle('flex', needsAccept);
                    if (!needsAccept) acceptWrap.querySelector('input').checked = false;
                } catch (e) { /* hint only; store() enforces the rule */ }
            }

            form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 400); });
            form.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(refresh, 200); });
            setInterval(refresh, 1500); // the product picker sets the hidden variant id without an event
        });

        // Carry the search text to the product-request form, and honour ?q= (e.g. from an approved product request).
        window.addEventListener('load', () => {
            const searchInput = document.getElementById('product-search-input');
            const requestLink = document.getElementById('request-product-link');
            if (!searchInput || !requestLink) return;

            const syncRequestLink = () => {
                const query = searchInput.value.trim();
                requestLink.href = requestLink.dataset.baseUrl + (query ? '?q=' + encodeURIComponent(query) : '');
            };
            searchInput.addEventListener('input', syncRequestLink);

            const prefill = @js((string) request()->query('q', ''));
            if (prefill) {
                searchInput.value = prefill;
                searchInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    </script>
@endpush

@section('content')

    <div class="mb-4">
        <a href="{{ route('partner.listings.index') }}"
            class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 w-fit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            {{ __('partner.listings.back_to_listings') }}
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- LEFT: Step 1 — Product search --}}
        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-gray-200 p-6 sticky top-6">
                <h3 class="font-semibold text-gray-800 mb-4">{{ __('partner.listings.step1_search_product') }}</h3>
                <p class="text-xs text-gray-500 mb-4">{{ __('partner.listings.search_product_desc') }}</p>

                <div class="relative mb-4">
                    <input type="text" id="product-search-input" placeholder="{{ __('partner.listings.search_placeholder') }}"
                        autocomplete="off"
                        class="w-full border border-gray-200 rounded-xl pr-4 pl-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    <svg class="w-4 h-4 text-gray-400 absolute top-3 left-3 pointer-events-none" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                {{-- Search results --}}
                <div id="product-search-results" class="space-y-2 max-h-96 overflow-y-auto">
                    <p class="text-xs text-gray-400 text-center py-6">{{ __('partner.listings.start_typing_to_search') }}</p>
                </div>

                {{-- Missing product → product request (search text carried over as ?q=) --}}
                <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-700">{{ __('product_requests.panel.cant_find_title') }}</p>
                        <p class="text-xs text-gray-400">{{ __('product_requests.panel.cant_find_hint') }}</p>
                    </div>
                    <a id="request-product-link" href="{{ route('partner.product-requests.create') }}"
                        data-base-url="{{ route('partner.product-requests.create') }}"
                        class="shrink-0 border border-yellow-400 text-yellow-700 hover:bg-yellow-50 text-xs font-semibold px-3 py-2 rounded-xl transition-colors">
                        {{ __('product_requests.panel.request_it') }}
                    </a>
                </div>
            </div>
        </div>

        {{-- RIGHT: Step 2 — Listing form (shown after selecting a product+variant) --}}
        <div class="lg:col-span-7">

            {{-- Placeholder before selection --}}
            <div id="listing-form-placeholder"
                class="bg-white rounded-2xl border border-dashed border-gray-300 p-12 flex flex-col items-center justify-center text-center">
                <div class="w-14 h-14 bg-gray-100 rounded-xl flex items-center justify-center mb-3">
                    <svg class="w-7 h-7 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M20 7l-8-4-8 4m16 0v10l-8 4m-8-4V7m8 4v10" />
                    </svg>
                </div>
                <p class="text-gray-500 text-sm font-medium">{{ __('partner.listings.select_product_variant') }}</p>
                <p class="text-gray-400 text-xs mt-1">{{ __('partner.listings.form_will_appear') }}</p>
            </div>

            {{-- Actual form (hidden until product selected) --}}
            <div id="listing-form-container" class="hidden">
                <form id="listing-create-form" class="space-y-5">
                    {{-- Selected product info card --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-5">
                        <div id="selected-product-info" class="flex items-start gap-4">
                            <div id="selected-img"
                                class="w-14 h-14 rounded-xl border border-gray-100 bg-gray-50 overflow-hidden shrink-0 flex items-center justify-center">
                                <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M20 7l-8-4-8 4m16 0v10l-8 4m-8-4V7m8 4v10" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p id="selected-product-name" class="font-semibold text-gray-900 text-sm"></p>
                                <p id="selected-variant-name" class="text-xs text-gray-500 mt-0.5"></p>
                                <p id="selected-sku" class="text-xs font-mono text-gray-400 mt-0.5"></p>
                            </div>
                            <button type="button" id="change-product-btn"
                                class="text-xs text-blue-600 hover:underline shrink-0">{{ __('partner.listings.change') }}</button>
                        </div>
                        <input type="hidden" id="form-product-variant-id" name="product_variant_id">

                        <div id="customer-url-preview-wrap" class="hidden mt-4">
                            <label class="block text-xs font-medium text-gray-500 mb-1">{{ __('partner.listings.customer_url') ?? 'Customer URL' }}</label>
                            <p class="text-xs text-gray-400 mb-1">{{ __('partner.listings.customer_url_hint') ?? 'This is the URL customers will see for your listing.' }}</p>
                            <p class="text-xs text-gray-500 mb-1">
                                {{ __('partner.listings.attribute_summary') ?? 'Variant' }}:
                                <span id="customer-url-attribute-summary" class="font-medium text-gray-700">—</span>
                            </p>
                            <input type="text" id="customer-url-preview" readonly
                                class="w-full border border-gray-200 bg-gray-50 rounded-lg px-3 py-2 text-xs font-mono text-gray-500 focus:outline-none">
                        </div>
                    </div>

                    {{-- Pricing & Details --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                        <h4 class="font-semibold text-gray-800 text-sm mb-2">{{ __('partner.listings.step2_listing_data') }}</h4>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('common.price') }} <span
                                        class="text-red-500">*</span></label>
                                <input type="number" name="price" step="0.001" min="0.001" required
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                                    placeholder="0">
                                <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.price_decimal_hint') }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('common.country') }} <span
                                        class="text-red-500">*</span></label>
                                <select disabled
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm bg-gray-100 text-gray-500 cursor-not-allowed focus:outline-none">
                                    <option value="">{{ __('common.select') }}...</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}" {{ $country->id === $countryId ? 'selected' : '' }}>
                                            {{ $country->name_ar ?: $country->name_en }} ({{ $country->currency_code }})
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="country_id" value="{{ $countryId }}">
                            </div>
                        </div>

                        {{-- M2-07: FBN minimum price hint (and the vendor's acceptance to pay delivery when below it) --}}
                        <div id="fbn-min-hint" class="hidden rounded-xl border px-3 py-2.5 text-sm" role="status" aria-live="polite">
                            <p id="fbn-min-hint-text"></p>
                            <label id="fbn-min-accept-wrap" class="mt-2 hidden items-center gap-2 font-medium">
                                <input type="checkbox" name="fbn_below_min_accepted" value="1" class="rounded border-gray-300">
                                <span>{{ __('partner.fbn_min_price.accept_label') }}</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.condition') }} <span
                                        class="text-red-500">*</span></label>
                                <select name="condition" required
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                    @foreach($conditions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.fulfillment_model') }} <span
                                        class="text-red-500">*</span></label>
                                {{-- Client note M2-28: FBN / FBP / FBM, limited to the models the vendor has a matching
                                     warehouse for (validated again in store()); changing it reloads the warehouses. --}}
                                <select name="fulfillment_model" required
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                    @foreach($fulfillmentModels as $key => $label)
                                        <option value="{{ $key }}" {{ $key === 'fbn' ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if(count($fulfillmentModels) < 3)
                                    <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.fulfillment_model_warehouse_hint') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.vendor_sku') }}</label>
                                <input type="text" name="vendor_sku" maxlength="100"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                                    placeholder="{{ __('common.optional') }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.max_order_quantity') }}</label>
                                <input type="number" name="max_order_quantity" min="1" max="9999"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                                    placeholder="{{ __('partner.listings.no_limit_placeholder') }}">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.low_stock_threshold') }}</label>
                            <input type="number" name="low_stock_threshold" min="0" value="5"
                                class="w-32 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                            <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.low_stock_threshold_hint') }}</p>
                        </div>

                        <div>
                            <label for="preparation_days" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.preparation_days') }}</label>
                            <input type="number" id="preparation_days" name="preparation_days" min="1" max="365"
                                class="w-32 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                                placeholder="{{ __('common.optional') }}">
                            <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.preparation_days_hint') }}</p>
                            @error('preparation_days')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('common.notes') }}</label>
                            <textarea name="vendor_notes" rows="2" maxlength="1000"
                                class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30 resize-none"
                                placeholder="{{ __('partner.listings.internal_notes_placeholder') }}"></textarea>
                        </div>
                    </div>

                    {{-- Shipping & Dimensions --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4"
                        x-data="{
                            l: "", w: "", h: "", actual: 0,
                            get volumetric() { return (this.l && this.w && this.h) ? Math.ceil((this.l * this.w * this.h) / 5) : 0; },
                            get billable() { return Math.max(this.actual, this.volumetric); },
                            get weightClass() {
                                if (this.billable <= 1000) return 'خفيف / Light';
                                if (this.billable <= 5000) return 'متوسط / Medium';
                                return 'ثقيل / Heavy';
                            }
                        }">
                        <h4 class="font-semibold text-gray-800 text-sm mb-1">{{ __('partner.listings.create.shipping_dimensions_title') }}</h4>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                {{ __('partner.listings.create.product_weight_label') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="declared_weight_grams" min="1" step="1" required
                                x-model.number="actual"
                                class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                                placeholder="0">
                            <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.create.product_weight_hint') }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                {{ __('partner.listings.create.packaged_dimensions_label') }}
                            </label>
                            <div class="grid grid-cols-3 gap-3">
                                <input type="number" name="declared_length_cm" min="0.1" step="0.1" x-model.number="l"
                                    placeholder="L"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                <input type="number" name="declared_width_cm" min="0.1" step="0.1" x-model.number="w"
                                    placeholder="W"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                <input type="number" name="declared_height_cm" min="0.1" step="0.1" x-model.number="h"
                                    placeholder="H"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                            </div>
                            <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.create.volumetric_hint') }}</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-4 space-y-1.5 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">{{ __('partner.listings.create.volumetric_weight') }}</span>
                                <span class="font-medium text-gray-800" x-text="volumetric + ' g'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">{{ __('partner.listings.create.actual_weight') }}</span>
                                <span class="font-medium text-gray-800" x-text="actual + ' g'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">{{ __('partner.listings.create.billable_weight') }}</span>
                                <span class="font-bold text-gray-900" x-text="billable + ' g'"></span>
                            </div>
                            <div class="flex justify-between pt-1.5 border-t border-gray-100">
                                <span class="text-gray-500">{{ __('partner.listings.create.weight_class') }}</span>
                                <span class="font-semibold text-yellow-600" x-text="weightClass"></span>
                            </div>
                        </div>

                        <a href="{{ route('partner.tools.weight-calculator') }}" target="_blank"
                           class="text-sm text-blue-600 hover:underline">
                            📐 {{ __('partner.listings.create.open_weight_calculator') }}
                        </a>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                {{ __('partner.listings.create.handling_class_label') }} <span class="text-red-500">*</span>
                            </label>
                            <select name="handling_class" required
                                class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                <option value="standard">{{ __('partner.listings.create.handling_standard') }}</option>
                                <option value="refrigerated">{{ __('partner.listings.create.handling_refrigerated') }}</option>
                                <option value="fragile">{{ __('partner.listings.create.handling_fragile') }}</option>
                                <option value="special_tech">{{ __('partner.listings.create.handling_special_tech') }}</option>
                            </select>
                        </div>
                    </div>

                    {{-- Preferred Shipping Method --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
                        <h4 class="font-semibold text-gray-800 text-sm mb-1">{{ __('partner.listings.preferred_shipping_method') ?? 'Primary Shipping Method (optional — overrides category default)' }}</h4>
                        <select name="primary_shipping_method_id" id="primary-shipping-method-select"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                            <option value="">{{ __('partner.listings.shipping_method_default_option') ?? 'Use category default' }}</option>
                        </select>
                        <p class="text-xs text-gray-400">{{ __('partner.listings.preferred_shipping_method_hint') ?? "If not set, the category default method will be used automatically" }}</p>
                    </div>

                    {{-- Warehouse & Initial Stock --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                        <h4 class="font-semibold text-gray-800 text-sm mb-2">{{ __('partner.listings.step3_warehouse_stock') }}</h4>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.warehouse') }} <span
                                    class="text-red-500">*</span></label>
                            <select name="warehouse_id" required
                                class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                                <option value="">{{ __('partner.listings.select_warehouse_placeholder') }}</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">
                                        {{ $warehouse->name }}
                                        @if($warehouse->code) ({{ $warehouse->code }}) @endif
                                        —
                                        {{ match ($warehouse->type?->value) { 'seller_owned' => __('partner.listings.vendor_warehouse_type'), 'platform_fbn' => __('partner.listings.platform_warehouse_type'), default => $warehouse->type?->value} }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.initial_quantity') }} <span
                                    class="text-red-500">*</span></label>
                            <input type="number" name="initial_quantity" min="0" value="0" required
                                class="w-40 border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                            <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.initial_quantity_hint') }}</p>
                            <p class="text-xs text-amber-600 mt-1">{{ __('partner.listings.fbn_initial_quantity_hint') }}</p>
                        </div>
                    </div>

                    {{-- Marketer campaigns are created from the listing's Campaigns tab (after the listing exists). --}}
                    <div class="flex items-start gap-3 rounded-2xl border border-purple-200 bg-purple-50 p-4 text-sm text-purple-800" id="campaign-section">
                        <i class="fas fa-bullhorn mt-0.5"></i>
                        <span>{{ __('marketer_campaigns.wizard.listing_notice') }}</span>
                    </div>

                    {{-- Shown when the chosen product needs an individual contract (set from contract-check) --}}
                    <div id="contract-hint" class="hidden rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"></div>

                    <div id="contract-panel" class="hidden rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-4">
                        <div>
                            <h3 id="contract-panel-title" class="text-sm font-semibold text-gray-900"></h3>
                            <p class="mt-1 text-xs text-gray-600">{{ __('partner.contracts.inline_hint') }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" data-contract-lang="en" class="rounded px-3 py-1 text-xs font-medium bg-blue-600 text-white">EN</button>
                            <button type="button" data-contract-lang="ar" class="rounded px-3 py-1 text-xs font-medium bg-gray-100 text-gray-700">AR</button>
                        </div>
                        <div id="contract-body-en" dir="ltr" class="max-h-64 overflow-y-auto whitespace-pre-line rounded-lg border bg-white p-3 text-sm leading-relaxed text-gray-700"></div>
                        <div id="contract-body-ar" dir="rtl" class="hidden max-h-64 overflow-y-auto whitespace-pre-line rounded-lg border bg-white p-3 text-sm leading-relaxed text-gray-700"></div>
                        <input type="text" id="contract-signer-name" maxlength="150" placeholder="{{ __('partner.contracts.full_name_label') }}"
                               class="w-full rounded-lg border bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        <label class="flex items-start gap-2 text-sm text-gray-700">
                            <input type="checkbox" id="contract-agree" class="mt-1">
                            <span>{{ __('partner.contracts.agree_label') }}</span>
                        </label>
                        <p id="contract-error" class="hidden text-sm text-red-600"></p>
                        <button type="button" id="contract-sign-btn"
                            class="w-full rounded-lg bg-primary-600 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
                            {{ __('partner.contracts.sign_and_submit') }}
                        </button>
                    </div>

                    <div id="create-error" class="hidden text-sm text-red-600 bg-red-50 rounded-lg p-4"></div>

                    <button type="submit" id="create-submit-btn"
                        class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3 rounded-xl transition-colors text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-yellow-400">
                        {{ __('partner.listings.create_listing_button') }}
                    </button>

                </form>
            </div>
        </div>

    </div>


@endsection
