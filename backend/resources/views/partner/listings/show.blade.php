@extends('layouts.partner')

@php
    $product = $listing->productVariant->product;
    $variant = $listing->productVariant;
    $category = $product->category;
    $primaryImg = $product->images->where('is_primary', true)->first()
        ?? $product->images->first();

    $statusMap = [
        \App\Enums\VendorListingStatus::Active->value => ['bg-green-100 text-green-700', __('partner.listings.show.statuses.active')],
        \App\Enums\VendorListingStatus::Paused->value => ['bg-gray-100 text-gray-600', __('partner.listings.show.statuses.paused')],
        \App\Enums\VendorListingStatus::PendingReview->value => ['bg-yellow-100 text-yellow-700', __('partner.listings.show.statuses.pending_review')],
        \App\Enums\VendorListingStatus::Draft->value => ['bg-gray-100 text-gray-500', __('partner.listings.show.statuses.draft')],
        \App\Enums\VendorListingStatus::Rejected->value => ['bg-red-100 text-red-700', __('partner.listings.show.statuses.rejected')],
        \App\Enums\VendorListingStatus::OutOfStock->value => ['bg-red-50 text-red-500', __('partner.listings.show.statuses.out_of_stock')],
        \App\Enums\VendorListingStatus::Archived->value => ['bg-gray-100 text-gray-400', __('partner.listings.show.statuses.archived')],
    ];
    [$statusClass, $statusLabel] = $statusMap[$listing->status->value] ?? ['bg-gray-100 text-gray-600', $listing->status->value];

    $fulfillmentKey = $listing->fulfillment_model instanceof \BackedEnum ? $listing->fulfillment_model->value : $listing->fulfillment_model;
    $fulfillmentLabels = [
        'fbm' => __('partner.listings.show.fulfillment_labels.fbm'),
        'fbn' => __('partner.listings.show.fulfillment_labels.fbn'),
        'cross_dock' => __('partner.listings.show.fulfillment_labels.cross_dock'),
    ];
    $conditionLabels = [
        'new' => __('partner.listings.show.condition_labels.new'),
        'like_new' => __('partner.listings.show.condition_labels.like_new'),
        'good' => __('partner.listings.show.condition_labels.good'),
        'acceptable' => __('partner.listings.show.condition_labels.acceptable'),
        'refurbished' => __('partner.listings.show.condition_labels.refurbished'),
    ];
    $movementTypeLabels = [
        \App\Enums\InventoryMovementType::Inbound->value => ['text-green-600', __('partner.listings.show.movement_types.inbound')],
        \App\Enums\InventoryMovementType::Outbound->value => ['text-red-600', __('partner.listings.show.movement_types.outbound')],
        \App\Enums\InventoryMovementType::Adjustment->value => ['text-blue-600', __('partner.listings.show.movement_types.adjustment')],
        \App\Enums\InventoryMovementType::Reservation->value => ['text-purple-600', __('partner.listings.show.movement_types.reservation')],
        \App\Enums\InventoryMovementType::Release->value => ['text-teal-600', __('partner.listings.show.movement_types.reservation_release')],
        \App\Enums\InventoryMovementType::Damage->value => ['text-orange-600', __('partner.listings.show.movement_types.damage')],
        \App\Enums\InventoryMovementType::ReturnMovement->value => ['text-yellow-600', __('partner.listings.show.movement_types.return')],
        \App\Enums\InventoryMovementType::Transfer->value => ['text-indigo-600', __('partner.listings.show.movement_types.transfer')],
    ];
@endphp

@section('title', $product->name_ar ?: $product->name_en)
@section('page-title', __('partner.listings.show.page_title'))

@push('scripts')
    @vite('resources/js/partner/listings.js')
    <script>
        window.LISTING_DETAIL = {
            listingId: '{{ $listing->id }}',
            currentStatus: '{{ $listing->status?->value }}',
            currentPrice: '{{ $listing->price }}',
            updatePriceUrl: '{{ route('partner.listings.update-price', $listing->id) }}',
            updateShippingUrl: '{{ route('partner.listings.update-shipping', $listing->id) }}',
            currentShippingMethodId: '{{ $listing->primary_shipping_method_id }}',
            toggleStatusUrl: '{{ route('partner.listings.toggle-status', $listing->id) }}',
            adjustStockUrl: '{{ route('partner.listings.adjust-stock', $listing->id) }}',
            toggleCoversDeliveryUrl: '{{ route('partner.listings.toggle-covers-delivery', $listing->id) }}',
            updateDimensionsUrl: '{{ route('partner.listings.update-dimensions', $listing->id) }}',
            shippingPreviewUrl: '{{ route('partner.listings.shipping-preview', $listing->id) }}',
            clearCacheUrl: '{{ route('partner.listings.clear-cache', $listing->id) }}',
            toggleCustomAttributesUrl: '{{ route('partner.listings.products.toggle-custom-attributes', $product->id) }}',
            customAttributesUrl: '{{ route('partner.listings.custom-attributes.index', $product->id) }}',
            storeCustomAttributeUrl: '{{ route('partner.listings.custom-attributes.store', $product->id) }}',
            deleteCustomAttributeBaseUrl: '{{ route('partner.listings.custom-attributes.index', $product->id) }}',
            productId: '{{ $product->id }}',
            hasCustomAttributes: {{ $product->has_custom_attributes ? 'true' : 'false' }},
            updateSizeGuideUrl: '{{ route('partner.listings.size-guide.update', $listing->id) }}',
            sizeGuideId: @js($listing->size_guide_id),
            csrf: '{{ csrf_token() }}',
        };
    </script>
@endpush

@section('content')

    {{-- Back link --}}
    <div class="mb-4">
        <a href="{{ route('partner.listings.index') }}"
            class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 w-fit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            {{ __('partner.listings.show.back_to_listings') }}
        </a>
    </div>

    {{-- Promotions engine: lock banner (M2-15), Nawy promotions opt-in (M2-12), quantity offers (M2-03) --}}
    @include('shared.promotions.listing-card', [
        'promoListing' => $listing,
        'consentUrl' => route('partner.listings.promo-consent.update', $listing),
        'offersUrl' => route('partner.listings.quantity-offers.update', $listing),
    ])

    {{-- WS12 #24: the vendor's own product link / QR code --}}
    <details class="bg-white rounded-xl border border-gray-200 mb-4" data-product-link>
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-800">{{ __('product_link.partner.button') }}</summary>
        <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row gap-4">
            <img src="{{ $productLink['qr'] }}" alt="QR" class="w-40 h-40 border border-gray-100 rounded-lg shrink-0">
            <div class="space-y-3 text-sm text-gray-700 min-w-0">
                <h3 class="font-semibold text-gray-900">{{ __('product_link.partner.title') }}</h3>
                <p>{{ __('product_link.partner.intro') }}</p>
                <p class="text-xs text-gray-500">
                    @if($productLink['rule'] && $productLink['rule']->appliesTo($fulfillmentKey))
                        {{ __('product_link.partner.rule_active', ['discount' => $productLink['rule']->describe($listing->country?->currency_code), 'days' => $productLink['rule']->attribution_window_days]) }}
                    @else
                        {{ __('product_link.partner.rule_inactive') }}
                    @endif
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" readonly value="{{ $productLink['url'] }}" dir="ltr" class="form-input text-xs flex-1 min-w-0" data-product-link-url>
                    <button type="button" class="px-3 py-2 rounded-lg bg-primary-600 text-white text-xs font-medium"
                        onclick="navigator.clipboard?.writeText(this.closest('[data-product-link]').querySelector('[data-product-link-url]').value).then(() => window.Toast?.success(@js(__('product_link.partner.copied'))))">{{ __('product_link.partner.copy') }}</button>
                    <a href="{{ $productLink['qr'] }}" download="product-qr-{{ $listing->id }}.svg" class="px-3 py-2 rounded-lg border border-gray-200 text-xs font-medium">{{ __('product_link.partner.download_qr') }}</a>
                </div>

                {{-- Client item 7: product images / videos stamped with this QR --}}
                <div class="pt-3 border-t border-gray-100 space-y-2" data-promo-media>
                    <h4 class="font-semibold text-gray-900">{{ __('product_link.promo.title') }}</h4>
                    <p class="text-xs text-gray-500">{{ __('product_link.promo.intro') }}</p>
                    <a href="{{ route('partner.listings.promo-media.images', $listing) }}" class="inline-block px-3 py-2 rounded-lg bg-primary-600 text-white text-xs font-medium" data-promo-images-download>{{ __('product_link.promo.download_images') }}</a>
                    <p class="text-xs text-gray-500">{{ __('product_link.promo.end_card_hint') }}</p>
                    @if(! empty($productLink['videos']))
                        <p class="text-xs font-medium text-gray-700">{{ __('product_link.promo.videos') }}</p>
                        @unless($productLink['ffmpeg'])
                            <p class="text-xs text-amber-700">{{ __('product_link.promo.no_ffmpeg') }}</p>
                        @endunless
                        <ul class="space-y-1 text-xs">
                            @foreach($productLink['videos'] as $video)
                                <li class="flex flex-wrap items-center gap-2" data-promo-video="{{ $video['id'] }}">
                                    <span>{{ $video['name'] }}</span>
                                    @if($video['status'] === 'ready')
                                        <a href="{{ $video['url'] }}" download class="text-primary-600 hover:underline">{{ __('product_link.promo.download_video') }}</a>
                                    @elseif($video['status'] === 'processing')
                                        <span class="text-gray-500">{{ __('product_link.promo.processing') }}</span>
                                    @elseif($productLink['ffmpeg'])
                                        <form method="POST" action="{{ route('partner.listings.promo-media.videos.stamp', [$listing, $video['id']]) }}">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 rounded border border-gray-200 font-medium">{{ __('product_link.promo.prepare_video') }}</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </details>

    <details class="bg-white rounded-xl border border-gray-200 mb-4">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-800">{{ __('partner.promo_badges_title') }}</summary>
        <form method="POST" action="{{ route('partner.listings.promo-badges.update', $listing) }}" class="p-4 border-t border-gray-100 space-y-4">
            @csrf
            @method('PUT')
            @include('shared.promo-badges-editor', [
                'badges' => $listing->promoBadges,
                'title' => __('partner.promo_badges_title'),
                'hint' => __('partner.promo_badges_hint'),
            ])
            <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium">{{ __('partner.promo_badges_save') }}</button>
        </form>
    </details>

    <div x-data="{ tab: '{{ request('tab', 'details') }}' }" x-init="if (location.hash === '#marketer_campaign') tab = 'marketer_campaign'">

    {{-- Tab nav --}}
    <div class="border-b border-gray-200 mb-6">
        <nav class="-mb-px flex gap-x-6 overflow-x-auto">
            @foreach ([
                'details' => __('partner.listings.show.tab_details'),
                'marketer_campaign' => __('partner.listings.show.tab_marketer_campaign'),
            ] as $tabKey => $tabLabel)
                <button type="button"
                    @click="tab = '{{ $tabKey }}'"
                    :class="tab === '{{ $tabKey }}' ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap border-b-2 py-3 px-1 text-sm font-medium transition-colors">
                    {{ $tabLabel }}
                </button>
            @endforeach
        </nav>
    </div>

    <div x-show="tab === 'details'" x-cloak>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- ── LEFT COLUMN ── --}}
        <div class="lg:col-span-8 space-y-6">

            {{-- Product Info Card --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6">
                <div class="flex items-start gap-5">
                    <div
                        class="w-20 h-20 rounded-xl border border-gray-100 bg-gray-50 overflow-hidden shrink-0 flex items-center justify-center">
                        @if($primaryImg)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk($primaryImg->disk)->url($primaryImg->path) }}"
                                alt="{{ $product->name_en }}" class="w-full h-full object-cover">
                        @else
                            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M20 7l-8-4-8 4m16 0v10l-8 4m-8-4V7m8 4v10" />
                            </svg>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-bold text-gray-900 text-lg leading-snug">
                                    {{ $product->name_ar ?: $product->name_en }}
                                </h2>
                                @if($product->name_ar && $product->name_en)
                                    <p class="text-sm text-gray-500">{{ $product->name_en }}</p>
                                @endif
                                @if($category)
                                    <p class="text-xs text-gray-400 mt-1">{{ $category->name_ar ?? $category->name_en }}</p>
                                @endif
                            </div>
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $statusClass }} shrink-0">
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-4 text-sm text-gray-600">
                            <div>
                                <span class="text-xs text-gray-400 block">{{ __('partner.listings.show.variant') }}</span>
                                <span class="font-medium">{{ $variant->variant_name ?: __('partner.inventory.default_variant') }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-400 block">SKU</span>
                                <span class="font-mono text-xs">{{ $variant->sku }}</span>
                            </div>
                            @if($listing->vendor_sku)
                                <div>
                                    <span class="text-xs text-gray-400 block">{{ __('partner.listings.show.your_sku') }}</span>
                                    <span class="font-mono text-xs">{{ $listing->vendor_sku }}</span>
                                </div>
                            @endif
                        </div>

                        @php $customerUrl = "/products/{$variant->id}/{$listing->id}"; @endphp
                        <div class="mt-3 bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <span class="text-xs text-gray-400 block mb-1">{{ __('partner.listings.customer_url') ?? 'Customer URL' }}</span>
                            <p class="text-xs text-gray-400 mb-1">{{ __('partner.listings.customer_url_hint') ?? 'This is the URL customers will see for your listing.' }}</p>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $customerUrl }}"
                                    class="flex-1 border border-gray-200 bg-white rounded-lg px-3 py-1.5 text-xs font-mono text-gray-600 focus:outline-none">
                                <button type="button" class="js-copy px-3 py-1.5 text-xs font-medium text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-100"
                                        data-value="{{ $customerUrl }}">
                                    {{ __('partner.listings.copy_url') ?? 'Copy URL' }}
                                </button>
                            </div>
                        </div>

                        {{-- Product QR Code --}}
                        @if($product->qr_code_path)
                        <div class="mt-3 flex items-center gap-4 bg-gray-50 border border-gray-200 rounded-lg p-3">
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($product->qr_code_path) }}"
                                 alt="{{ __('partner.static_text.partner_listings_show.product_qr') }}"
                                 class="w-20 h-20 rounded-lg border border-gray-200 shrink-0 object-contain">
                            <div class="space-y-2">
                                <p class="text-xs text-gray-500">{{ __('partner.listings.qr_hint') ?? 'Scan to open this product on the storefront.' }}</p>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($product->qr_code_path) }}"
                                       download="product-{{ $product->slug }}-qr.png"
                                       class="text-xs px-3 py-1.5 bg-gray-800 text-white rounded-lg hover:bg-gray-900 font-medium">
                                        {{ __('partner.listings.download_qr') ?? 'Download QR' }}
                                    </a>
                                    <a href="https://wa.me/?text={{ urlencode(rtrim(config('app.frontend_url', url('')), '/') . '/products/' . $product->slug) }}" target="_blank"
                                       class="text-xs px-3 py-1.5 bg-green-500 text-white rounded-lg hover:bg-green-600 font-medium">
                                        WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Listing Details --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6">
                <h3 class="font-semibold text-gray-800 mb-4">{{ __('partner.listings.show.details_title') }}</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-5 text-sm">
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.price') }}</span>
                        <span id="display-price" class="font-bold text-gray-900 text-lg">
                            {{ \App\Support\Money::formatIn($listing->price, $listing->currency) }}
                        </span>
                        <span class="text-xs text-gray-500 mr-1">{{ $listing->currency }}</span>
                        @if($listing->fbn_below_min)
                            {{-- M2-07 --}}
                            <span class="mt-1 block w-fit rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800" title="{{ \App\Support\Money::format($listing->fbn_min_price_snapshot) }} {{ $listing->currency }}">{{ __('partner.fbn_min_price.badge') }}</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.condition') }}</span>
                        <span class="font-medium">{{ $conditionLabels[$listing->condition] ?? $listing->condition }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.fulfillment_model') }}</span>
                        <span
                            class="font-medium">{{ $fulfillmentLabels[$fulfillmentKey] ?? $fulfillmentKey }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.total_sold') }}</span>
                        <span class="font-medium">{{ number_format($listing->total_sold) }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.avg_rating') }}</span>
                        <span
                            class="font-medium">{{ $listing->rating_avg ? number_format($listing->rating_avg, 1) . ' ★' : '—' }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.alert_threshold') }}</span>
                        <span class="font-medium">{{ $listing->low_stock_threshold }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.shipping_method') }}</span>
                        @if($listing->primaryShippingMethod)
                            <span id="display-shipping-method"
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold"
                                style="background-color: {{ $listing->primaryShippingMethod->badge_color_hex ?? '#eef2ff' }}22; color: {{ $listing->primaryShippingMethod->badge_color_hex ?? '#4f46e5' }};">
                                {{ $listing->primaryShippingMethod->badge_label_en ?? $listing->primaryShippingMethod->name }}
                            </span>
                        @else
                            <span id="display-shipping-method" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                {{ __('partner.listings.show.category_default') ?? 'Category default' }}{{ $defaultShippingMethod ? ' — ' . $defaultShippingMethod->name : '' }}
                            </span>
                        @endif
                    </div>
                </div>

                @if($listing->global_system_type === \App\Enums\GlobalSystemType::MerchantFbp)
                    <div class="mt-4 pt-4 border-t border-gray-50">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" id="vendor-covers-delivery-toggle" @checked($listing->vendor_covers_delivery)
                                class="mt-1 rounded border-gray-300 text-yellow-500 focus:ring-primary-500/30">
                            <span class="text-sm text-gray-700">
                                {{ __('partner.listings.show.cover_delivery_label') }}
                            </span>
                        </label>
                    </div>
                @endif

                @if($listing->vendor_notes)
                    <div class="mt-4 pt-4 border-t border-gray-50">
                        <span class="text-xs text-gray-400 block mb-1">{{ __('partner.listings.show.your_notes') }}</span>
                        <p class="text-sm text-gray-700">{{ $listing->vendor_notes }}</p>
                    </div>
                @endif

                @if($listing->rejection_reason)
                    <div class="mt-4 bg-red-50 border border-red-200 rounded-xl p-4">
                        <p class="text-xs font-semibold text-red-700 mb-1">{{ __('partner.listings.show.rejection_reason') }}</p>
                        <p class="text-sm text-red-800">{{ $listing->rejection_reason }}</p>
                    </div>
                @endif
            </div>

            {{-- Shipping & Dimensions --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800">{{ __('partner.listings.show.shipping_and_dimensions') }}</h3>
                    <button id="btn-update-dimensions"
                        class="text-xs text-blue-600 hover:underline">{{ __('partner.listings.show.edit') }}</button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-5 text-sm">
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.weight_label') }}</span>
                        <span id="display-declared-weight" class="font-medium">{{ $listing->declared_weight_grams ?? '—' }} g</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.dimensions_cm_label') }}</span>
                        <span id="display-declared-dimensions" class="font-medium">
                            {{ $listing->declared_length_cm ?? '—' }} × {{ $listing->declared_width_cm ?? '—' }} × {{ $listing->declared_height_cm ?? '—' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.weight_class_label') }}</span>
                        <span id="display-weight-class" class="font-medium">{{ ['light' => __('partner.listings.show.weight_classes.light'), 'medium' => __('partner.listings.show.weight_classes.medium'), 'heavy' => __('partner.listings.show.weight_classes.heavy')][$listing->weight_class] ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block mb-0.5">{{ __('partner.listings.show.handling_class_label') }}</span>
                        <span id="display-handling-class" class="font-medium">
                            {{ ['standard' => __('partner.listings.show.handling_classes.standard'), 'refrigerated' => __('partner.listings.show.handling_classes.refrigerated'), 'fragile' => __('partner.listings.show.handling_classes.fragile'), 'special_tech' => __('partner.listings.show.handling_classes.special_tech')][$listing->handling_class] ?? '—' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Inventory per Warehouse --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6">
                <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20 7l-8-4-8 4m16 0v10l-8 4m-8-4V7m8 4v10" />
                    </svg>
                    {{ __('partner.listings.show.inventory_by_warehouse') }}
                </h3>

                @if($listing->warehouseInventories->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-6">{{ __('partner.listings.show.no_inventory') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-gray-500 border-b border-gray-100">
                                    <th class="text-start py-2 font-medium">{{ __('partner.listings.show.warehouse') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.available_for_sale') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.on_hand') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.reserved') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.inbound') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.damaged') }}</th>
                                    <th class="py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($listing->warehouseInventories as $inv)
                                    @php
                                        $available = $inv->quantity_on_hand - $inv->quantity_reserved;
                                        $stockCls = $available <= 0 ? 'text-red-600 font-bold'
                                            : ($available <= $listing->low_stock_threshold ? 'text-orange-500 font-semibold' : 'text-gray-900');
                                    @endphp
                                    <tr>
                                        <td class="py-3">
                                            <p class="font-medium text-gray-800">{{ $inv->warehouse->name }}</p>
                                            @if($inv->bin_location)
                                                <p class="text-xs text-gray-400 font-mono">{{ $inv->bin_location }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3 text-center">
                                            <span class="{{ $stockCls }} text-base font-bold"
                                                id="avail-{{ $inv->id }}">{{ $available }}</span>
                                        </td>
                                        <td class="py-3 text-center text-gray-700" id="onhand-{{ $inv->id }}">
                                            {{ $inv->quantity_on_hand }}</td>
                                        <td class="py-3 text-center text-gray-500">{{ $inv->quantity_reserved }}</td>
                                        <td class="py-3 text-center text-blue-500">{{ $inv->quantity_inbound ?? 0 }}</td>
                                        <td class="py-3 text-center text-red-400">{{ $inv->quantity_damaged ?? 0 }}</td>
                                        <td class="py-3 text-right">
                                            @if (! $listing->vendorControlsStock($inv->warehouse))
                                                <span class="inline-flex items-center gap-1 text-xs text-gray-500" title="{{ __('partner.listings.fbn_stock_locked') }}">
                                                    <x-heroicon name="lock-closed" class="w-3.5 h-3.5" />{{ __('partner.listings.fbn_stock_managed') }}
                                                </span>
                                                @if ($inv->warehouse->type === \App\Enums\WarehouseType::PlatformFbn && $available > 0)
                                                    <a href="{{ route('partner.fbn-removals.create', ['inventory' => $inv->id]) }}"
                                                        class="ms-2 inline-block text-xs bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 px-3 py-1 rounded-lg transition-colors">
                                                        {{ __('fbn_removal.partner.request_button') }}
                                                    </a>
                                                @endif
                                            @else
                                            <button type="button"
                                                class="btn-adjust-stock text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1 rounded-lg transition-colors"
                                                data-inv-id="{{ $inv->id }}" data-warehouse="{{ $inv->warehouse->name }}"
                                                data-on-hand="{{ $inv->quantity_on_hand }}">
                                                {{ __('partner.listings.show.adjust_stock') }}
                                            </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Stock History --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-800">{{ __('partner.listings.show.stock_history') }}</h3>
                    <a href="{{ route('partner.inventory.movements', $listing->id) }}"
                        class="text-xs text-blue-600 hover:underline">{{ __('partner.listings.show.view_all') }}</a>
                </div>

                @if($movements->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-4">{{ __('partner.listings.show.no_movements') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-gray-400 border-b border-gray-50">
                                    <th class="text-start py-2 font-medium">{{ __('partner.listings.show.movement_type') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.quantity') }}</th>
                                    <th class="py-2 text-center font-medium">{{ __('partner.listings.show.after') }}</th>
                                    <th class="text-start py-2 font-medium">{{ __('partner.listings.show.reason') }}</th>
                                    <th class="text-start py-2 font-medium">{{ __('partner.listings.show.date') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($movements as $mov)
                                    @php
                                        [$movCls, $movLabel] = $movementTypeLabels[$mov->movement_type->value]
                                            ?? ['text-gray-600', $mov->movement_type->value];
                                        $deltaSign = $mov->quantity_delta > 0 ? '+' : '';
                                    @endphp
                                    <tr>
                                        <td class="py-2">
                                            <span class="{{ $movCls }} font-medium">{{ $movLabel }}</span>
                                        </td>
                                        <td
                                            class="py-2 text-center {{ $mov->quantity_delta > 0 ? 'text-green-600' : 'text-red-600' }} font-semibold">
                                            {{ $deltaSign }}{{ $mov->quantity_delta }}
                                        </td>
                                        <td class="py-2 text-center text-gray-600">{{ $mov->quantity_after }}</td>
                                        <td class="py-2 text-gray-600">{{ $mov->reason ?? '—' }}</td>
                                        <td class="py-2 text-gray-400">{{ vendor_tz($mov->created_at)?->format('M d, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        {{-- ── RIGHT SIDEBAR ── --}}
        <div class="lg:col-span-4 space-y-4">

            {{-- Quick Stats --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5">
                <h4 class="font-semibold text-gray-800 text-sm mb-3">{{ __('partner.listings.show.total_inventory') }}</h4>
                @php
                    $totalOnHand = $listing->warehouseInventories->sum('quantity_on_hand');
                    $totalReserved = $listing->warehouseInventories->sum('quantity_reserved');
                    $totalAvail = $totalOnHand - $totalReserved;
                    $totalInbound = $listing->warehouseInventories->sum('quantity_inbound');
                @endphp
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">{{ __('partner.listings.show.available_for_sale') }}</span>
                        <span @class(['font-bold', 'text-red-600' => $totalAvail <= 0, 'text-orange-500' => $totalAvail > 0 && $totalAvail <= $listing->low_stock_threshold, 'text-gray-900' => $totalAvail > $listing->low_stock_threshold])>
                            {{ $totalAvail }}
                        </span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>{{ __('partner.listings.show.on_hand') }}</span>
                        <span>{{ $totalOnHand }}</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>{{ __('partner.listings.show.reserved') }}</span>
                        <span>{{ $totalReserved }}</span>
                    </div>
                    @if($totalInbound > 0)
                        <div class="flex justify-between text-sm text-blue-600">
                            <span>{{ __('partner.listings.show.incoming_soon') }}</span>
                            <span>{{ $totalInbound }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            <div class="bg-white rounded-2xl border border-gray-200 p-5">
                <h4 class="font-semibold text-gray-800 text-sm mb-3">{{ __('partner.listings.show.actions') }}</h4>
                <div class="space-y-2">

                    {{-- Edit Listing --}}
                    <a href="{{ route('partner.listings.edit', $listing->id) }}"
                        class="block w-full text-center border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        {{ __('partner.static_text.partner_listings_show.edit_listing') }}
                    </a>

                    {{-- Update Price --}}
                    <button id="btn-update-price"
                        class="w-full bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        {{ __('partner.listings.show.update_price') }}
                    </button>

                    {{-- Update Shipping Method --}}
                    <button id="btn-update-shipping"
                        class="w-full border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        {{ $listing->primary_shipping_method_id ? __('partner.listings.show.update_shipping') : __('partner.listings.show.set_shipping') }}
                    </button>

                    {{-- Toggle Status --}}
                    @if(in_array($listing->status, [\App\Enums\VendorListingStatus::Active, \App\Enums\VendorListingStatus::Paused]))
                        <button id="btn-toggle-status"
                            class="w-full {{ $listing->status === \App\Enums\VendorListingStatus::Active ? 'border border-gray-200 hover:bg-gray-50 text-gray-700' : 'bg-green-600 hover:bg-green-700 text-white' }} text-sm font-semibold py-2.5 rounded-xl transition-colors">
                            {{ $listing->status === \App\Enums\VendorListingStatus::Active ? __('partner.listings.show.deactivate') : __('partner.listings.show.activate_listing') }}
                        </button>
                    @endif

                    {{-- Inventory movements link --}}
                    <a href="{{ route('partner.inventory.movements', $listing->id) }}"
                        class="w-full block text-center border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        {{ __('partner.listings.show.movements_history') }}
                    </a>

                    {{-- Clear Cache --}}
                    <button type="button"
                        onclick="
                            fetch(window.LISTING_DETAIL.clearCacheUrl, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': window.LISTING_DETAIL.csrf,
                                    'Accept': 'application/json'
                                }
                            })
                            .then(r => r.json())
                            .then(d => {
                                const msg = document.createElement('div');
                                msg.className = 'fixed top-4 right-4 z-50 bg-green-600 text-white px-4 py-2 rounded-lg text-sm shadow-lg';
                                msg.textContent = '✅ ' + d.message;
                                document.body.appendChild(msg);
                                setTimeout(() => msg.remove(), 4000);
                            })
                            .catch(() => alert('Failed to clear cache.'));
                        "
                        class="w-full inline-flex items-center justify-center gap-1.5 border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold py-2.5 rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        {{ __('partner.listings.show.refresh_live_data') }}
                    </button>

                </div>
            </div>

        </div>

    </div>
    </div>

    {{-- Marketer Campaign tab --}}
    <div x-show="tab === 'marketer_campaign'" x-cloak>
        @include('partner.listings.partials.marketer-campaign-tab')
    </div>

    </div>

    {{-- Adjust Stock Modal --}}
    <div id="adjust-stock-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/50">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-gray-900 text-sm">{{ __('partner.listings.show.adjust_modal_title') }}</h3>
                    <p id="adjust-warehouse-name" class="text-xs text-gray-400"></p>
                </div>
                <button id="adjust-modal-close" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="adjust-form" class="p-5 space-y-4">
                <input type="hidden" id="adjust-inv-id" name="warehouse_inventory_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('partner.listings.show.current_stock') }}</label>
                    <p id="adjust-current-qty" class="text-2xl font-bold text-gray-900"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.inventory.adjustment_label') }} <span
                            class="text-xs text-gray-400">{{ __('partner.listings.show.adjustment_hint') }}</span></label>
                    <input type="number" name="adjustment" required
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30"
                        placeholder="{{ __('partner.inventory.adjustment_placeholder') }}">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.inventory.reason_label') }} <span
                            class="text-red-500">*</span></label>
                    <select name="reason" required
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        <option value="">{{ __('partner.inventory.select_reason') }}</option>
                        <option value="received_stock">{{ __('partner.inventory.reasons.received_stock') }}</option>
                        <option value="damaged_goods">{{ __('partner.inventory.reasons.damaged_goods') }}</option>
                        <option value="inventory_count">{{ __('partner.inventory.reasons.inventory_count') }}</option>
                        <option value="returned_to_vendor">{{ __('partner.inventory.reasons.returned_to_vendor') }}</option>
                        <option value="transfer">{{ __('partner.inventory.reasons.transfer') }}</option>
                        <option value="other">{{ __('partner.inventory.reasons.other') }}</option>
                    </select>
                </div>
                <div id="adjust-error" class="hidden text-sm text-red-600 bg-red-50 rounded-lg p-3"></div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 bg-gray-900 hover:bg-gray-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors">
                        {{ __('partner.listings.show.confirm_adjustment') }}
                    </button>
                    <button type="button" id="adjust-cancel-btn"
                        class="flex-1 border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-2.5 rounded-xl text-sm transition-colors">
                        {{ __('partner.listings.show.cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Update Price Modal --}}
    <div id="update-price-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/50">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 text-sm">{{ __('partner.listings.show.update_price_title') }}</h3>
                <button id="price-modal-close-detail" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="price-update-form" class="p-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.show.new_price') }}</label>
                    <input type="number" id="new-price-input" name="price" step="0.001" min="1"
                        value="{{ $listing->price }}"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                </div>
                {{-- M2-07: acceptance to pay delivery when the new price is below the FBN minimum (vendor-pays policy) --}}
                <label class="flex items-start gap-2 text-xs text-gray-600">
                    <input type="checkbox" id="price-fbn-accept" name="fbn_below_min_accepted" value="1" class="mt-0.5 rounded border-gray-300" @checked($listing->fbn_below_min)>
                    <span>{{ __('partner.fbn_min_price.accept_label') }}</span>
                </label>
                <div id="price-update-error" class="hidden text-sm text-red-600 bg-red-50 rounded-lg p-3"></div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors">{{ __('partner.listings.show.save') }}</button>
                    <button type="button" id="price-close-btn"
                        class="flex-1 border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-2.5 rounded-xl text-sm transition-colors">{{ __('partner.listings.show.cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Update Shipping Method Modal --}}
    <div id="update-shipping-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/50">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 text-sm">{{ __('partner.listings.show.update_shipping_title') }}</h3>
                <button id="shipping-modal-close" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="shipping-update-form" class="p-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.show.shipping_method') }}</label>
                    <select id="shipping-method-select" name="primary_shipping_method_id"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        @forelse($availableShippingMethods as $method)
                            <option value="{{ $method->id }}" @selected($listing->primary_shipping_method_id === $method->id)>{{ $method->name }}</option>
                        @empty
                            <option value="">{{ __('partner.listings.show.no_shipping_methods') }}</option>
                        @endforelse
                    </select>
                </div>
                <div id="shipping-update-error" class="hidden text-sm text-red-600 bg-red-50 rounded-lg p-3"></div>
                <div class="flex gap-2">
                    <button type="submit" @disabled($availableShippingMethods->isEmpty())
                        class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed">{{ __('partner.listings.show.save') }}</button>
                    <button type="button" id="shipping-close-btn"
                        class="flex-1 border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-2.5 rounded-xl text-sm transition-colors">{{ __('partner.listings.show.cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Update Shipping & Dimensions Modal --}}
    <div id="update-dimensions-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/50">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 text-sm">{{ __('partner.listings.show.dimensions_modal.title') }}</h3>
                <button id="dimensions-modal-close" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="dimensions-update-form" class="p-5 space-y-4"
                x-data="{
                    l: {{ (float) ($listing->declared_length_cm ?? 0) }},
                    w: {{ (float) ($listing->declared_width_cm ?? 0) }},
                    h: {{ (float) ($listing->declared_height_cm ?? 0) }},
                    actual: {{ (int) ($listing->declared_weight_grams ?? 0) }},
                    get volumetric() { return (this.l && this.w && this.h) ? Math.ceil((this.l * this.w * this.h) / 5) : 0; },
                    get billable() { return Math.max(this.actual, this.volumetric); },
                    get weightClass() {
                        if (this.billable <= 1000) return '{{ __('partner.listings.show.weight_classes.light') }}';
                        if (this.billable <= 5000) return '{{ __('partner.listings.show.weight_classes.medium') }}';
                        return '{{ __('partner.listings.show.weight_classes.heavy') }}';
                    }
                }">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.show.dimensions_modal.product_weight_grams') }}</label>
                    <input type="number" name="declared_weight_grams" min="1" step="1" required x-model.number="actual"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.show.dimensions_modal.packaged_dimensions_cm') }}</label>
                    <div class="grid grid-cols-3 gap-3">
                        <input type="number" name="declared_length_cm" min="0.1" step="0.1" x-model.number="l" placeholder="L"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        <input type="number" name="declared_width_cm" min="0.1" step="0.1" x-model.number="w" placeholder="W"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        <input type="number" name="declared_height_cm" min="0.1" step="0.1" x-model.number="h" placeholder="H"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    </div>
                    <p class="text-xs text-gray-400 mt-1">{{ __('partner.listings.show.dimensions_modal.volumetric_formula_hint') }}</p>
                </div>

                <div class="bg-gray-50 rounded-xl p-4 space-y-1.5 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">{{ __('partner.listings.show.dimensions_modal.volumetric') }}</span><span x-text="volumetric + ' g'"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">{{ __('partner.listings.show.dimensions_modal.actual') }}</span><span x-text="actual + ' g'"></span></div>
                    <div class="flex justify-between font-bold"><span class="text-gray-500 font-normal">{{ __('partner.listings.show.dimensions_modal.billable') }}</span><span x-text="billable + ' g'"></span></div>
                    <div class="flex justify-between pt-1.5 border-t border-gray-100"><span class="text-gray-500">{{ __('partner.listings.show.dimensions_modal.class') }}</span><span class="font-semibold text-yellow-600" x-text="weightClass"></span></div>
                </div>

                <a href="{{ route('partner.tools.weight-calculator') }}" target="_blank"
                   class="text-sm text-blue-600 hover:underline">
                    {{ __('partner.listings.show.dimensions_modal.open_weight_calculator') }}
                </a>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('partner.listings.show.dimensions_modal.handling_class') }}</label>
                    <select name="handling_class"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        <option value="standard" @selected($listing->handling_class === 'standard')>{{ __('partner.listings.show.dimensions_modal.handling_options.standard') }}</option>
                        <option value="refrigerated" @selected($listing->handling_class === 'refrigerated')>{{ __('partner.listings.show.dimensions_modal.handling_options.refrigerated') }}</option>
                        <option value="fragile" @selected($listing->handling_class === 'fragile')>{{ __('partner.listings.show.dimensions_modal.handling_options.fragile') }}</option>
                        <option value="special_tech" @selected($listing->handling_class === 'special_tech')>{{ __('partner.listings.show.dimensions_modal.handling_options.special_tech') }}</option>
                    </select>
                </div>

                <div id="dimensions-update-error" class="hidden text-sm text-red-600 bg-red-50 rounded-lg p-3"></div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-colors">{{ __('partner.listings.show.save') }}</button>
                    <button type="button" id="dimensions-close-btn"
                        class="flex-1 border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold py-2.5 rounded-xl text-sm transition-colors">{{ __('partner.listings.show.cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Custom Attributes Card --}}
    <div class="bg-white rounded-2xl border border-gray-200 p-5 mt-4"
         x-data="customAttributeManager()"
         x-init="init()">

        <div class="flex items-center justify-between mb-4">
            <div>
                <h4 class="font-semibold text-gray-800 text-sm">
                    {{ __('partner.listings.custom_attributes.title') }}
                </h4>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ __('partner.listings.custom_attributes.description') }}
                </p>
            </div>

            <button @click="toggleEnabled()" type="button"
                    class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 focus:outline-none flex-shrink-0"
                    :class="enabled ? 'bg-primary-600' : 'bg-gray-200'">
                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                      :class="enabled ? 'translate-x-6' : 'translate-x-1'"></span>
            </button>
        </div>

        <div x-show="enabled" x-cloak class="space-y-2">

            <template x-for="attr in attributes" :key="attr.id">
                <div class="flex items-center gap-3 bg-gray-50 rounded-xl px-3 py-2">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-800">
                            <span x-text="attr.label"></span>
                            <span class="text-xs text-gray-400" x-show="attr.unit" x-text="'(' + attr.unit + ')'"></span>
                        </p>
                        <p class="text-xs text-gray-400">
                            <span x-text="typeLabels[attr.type] ?? attr.type"></span>
                            <span x-show="attr.type === 'select' && attr.options.length" x-text="': ' + attr.options.join(' · ')"></span>
                        </p>
                    </div>
                    <span x-show="attr.is_required"
                          class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full">
                        {{ __('partner.listings.custom_attributes.required') }}
                    </span>
                    <button type="button" @click="deleteAttribute(attr.id)"
                            class="text-gray-400 hover:text-red-500 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </template>

            <p x-show="attributes.length === 0" class="text-xs text-gray-400 text-center py-4">
                {{ __('partner.listings.custom_attributes.empty') }}
            </p>

            {{-- One-click body measurement presets --}}
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <span class="text-xs text-gray-500">{{ __('partner.listings.custom_attributes.presets') }}:</span>
                @foreach(array_keys(\App\Models\ProductCustomAttribute::PRESETS) as $preset)
                    <button type="button" @click="addPreset('{{ $preset }}')" :disabled="saving"
                            class="text-xs border border-gray-200 hover:border-primary-400 hover:text-primary-700 rounded-full px-3 py-1 disabled:opacity-50">
                        + {{ __('partner.listings.custom_attributes.preset_names.'.$preset) }}
                    </button>
                @endforeach
            </div>

            <div class="border-t border-gray-100 pt-3 mt-3" x-show="showForm" x-cloak>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            {{ __('partner.listings.custom_attributes.label') }}
                        </label>
                        <input type="text" x-model="newAttr.label"
                               placeholder="{{ __('partner.listings.custom_attributes.label_placeholder') }}"
                               class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                        <input type="text" x-model="newAttr.label_ar" dir="rtl"
                               placeholder="{{ __('partner.listings.custom_attributes.label_ar_placeholder') }}"
                               class="mt-1 w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            {{ __('partner.listings.custom_attributes.type') }}
                        </label>
                        <select x-model="newAttr.type"
                                class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                            @foreach(\App\Models\ProductCustomAttribute::TYPES as $type)
                                <option value="{{ $type }}">{{ __('partner.listings.custom_attributes.types.'.$type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            {{ __('partner.listings.custom_attributes.unit') }}
                        </label>
                        <input type="text" x-model="newAttr.unit"
                               placeholder="{{ __('partner.listings.custom_attributes.unit_placeholder') }}"
                               class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500">
                    </div>
                </div>
                <div x-show="newAttr.type === 'select'" class="mb-2">
                    <label class="block text-xs font-medium text-gray-600 mb-1">
                        {{ __('partner.listings.custom_attributes.options') }}
                    </label>
                    <textarea x-model="newAttr.optionsText" rows="3"
                              placeholder="{{ __('partner.listings.custom_attributes.options_placeholder') }}"
                              class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-primary-500"></textarea>
                </div>
                <p x-show="error" x-text="error" class="text-xs text-red-600 mb-2"></p>
                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" x-model="newAttr.is_required" class="rounded">
                        {{ __('partner.listings.custom_attributes.mark_required') }}
                    </label>
                    <div class="flex gap-2 ms-auto">
                        <button type="button" @click="showForm = false; resetForm()"
                                class="border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold px-4 py-2 rounded-xl transition-colors">
                            {{ __('common.cancel') }}
                        </button>
                        <button type="button" @click="saveAttribute()"
                                :disabled="!newAttr.label.trim() || saving"
                                class="bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors">
                            <span x-show="!saving">{{ __('common.save') }}</span>
                            <span x-show="saving">...</span>
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" x-show="!showForm" @click="showForm = true"
                    class="flex items-center gap-2 text-sm text-primary-600 hover:text-primary-700 font-medium mt-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                {{ __('partner.listings.custom_attributes.add') }}
            </button>

            {{-- Size guide (per listing, vendor-owned) --}}
            <div class="border-t border-gray-100 pt-4 mt-4">
                <label class="block text-sm font-semibold text-gray-800">{{ __('partner.listings.custom_attributes.size_guide') }}</label>
                <p class="text-xs text-gray-500 mb-2">{{ __('partner.listings.custom_attributes.size_guide_hint') }}</p>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <select x-model="sizeGuideId" @change="saveSizeGuide()"
                            class="text-sm border border-gray-200 rounded-lg px-3 py-2 sm:w-72 focus:outline-none focus:ring-1 focus:ring-primary-500">
                        <option value="">{{ __('partner.listings.custom_attributes.no_size_guide') }}</option>
                        @foreach($sizeGuides as $sizeGuide)
                            <option value="{{ $sizeGuide->id }}">{{ $sizeGuide->name }}</option>
                        @endforeach
                    </select>
                    <a href="{{ $sizeGuides->isEmpty() ? route('partner.size-guides.create', ['template' => 1]) : route('partner.size-guides.index') }}"
                       class="text-sm text-primary-600 hover:text-primary-700 font-medium">
                        {{ $sizeGuides->isEmpty() ? __('partner.listings.custom_attributes.create_size_guide') : __('partner.listings.custom_attributes.manage_size_guides') }}
                    </a>
                    <span x-show="sizeGuideSaved" x-transition class="text-xs text-green-600">{{ __('partner.listings.custom_attributes.size_guide_saved') }}</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        function customAttributeManager() {
            const jsonHeaders = {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.LISTING_DETAIL.csrf,
            };

            return {
                enabled: window.LISTING_DETAIL.hasCustomAttributes,
                attributes: [],
                showForm: false,
                saving: false,
                error: '',
                typeLabels: @js(__('partner.listings.custom_attributes.types')),
                newAttr: { label: '', label_ar: '', type: 'text', unit: '', optionsText: '', is_required: false },
                sizeGuideId: window.LISTING_DETAIL.sizeGuideId ?? '',
                sizeGuideSaved: false,

                init() {
                    if (this.enabled) this.load();
                },

                async load() {
                    const res = await fetch(window.LISTING_DETAIL.customAttributesUrl, { headers: jsonHeaders });
                    const data = await res.json();
                    this.attributes = data.data ?? [];
                },

                async toggleEnabled() {
                    const res = await fetch(window.LISTING_DETAIL.toggleCustomAttributesUrl, { method: 'POST', headers: jsonHeaders });
                    const data = await res.json();
                    this.enabled = data.data?.has_custom_attributes ?? !this.enabled;
                    if (this.enabled) this.load();
                },

                async create(payload) {
                    this.saving = true;
                    this.error = '';
                    try {
                        const res = await fetch(window.LISTING_DETAIL.storeCustomAttributeUrl, {
                            method: 'POST',
                            headers: jsonHeaders,
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.error = Object.values(data.errors ?? {}).flat()[0] ?? @js(__('partner.listings.custom_attributes.save_failed'));
                            return false;
                        }
                        this.attributes.push(data.data);
                        return true;
                    } finally {
                        this.saving = false;
                    }
                },

                async saveAttribute() {
                    if (!this.newAttr.label.trim()) return;
                    const payload = {
                        label: this.newAttr.label.trim(),
                        label_ar: (this.newAttr.label_ar || '').trim() || null,
                        type: this.newAttr.type,
                        unit: this.newAttr.unit || null,
                        is_required: this.newAttr.is_required,
                    };
                    if (this.newAttr.type === 'select') {
                        payload.options = this.newAttr.optionsText.split('\n').map((o) => o.trim()).filter(Boolean);
                    }
                    if (await this.create(payload)) {
                        this.showForm = false;
                        this.resetForm();
                    }
                },

                addPreset(preset) {
                    this.create({ preset, is_required: true });
                },

                async deleteAttribute(id) {
                    if (!confirm(@js(__('partner.listings.custom_attributes.delete_confirm')))) return;
                    const url = window.LISTING_DETAIL.deleteCustomAttributeBaseUrl + '/' + id;
                    await fetch(url, { method: 'DELETE', headers: jsonHeaders });
                    this.attributes = this.attributes.filter(a => a.id !== id);
                },

                async saveSizeGuide() {
                    const res = await fetch(window.LISTING_DETAIL.updateSizeGuideUrl, {
                        method: 'PUT',
                        headers: jsonHeaders,
                        body: JSON.stringify({ size_guide_id: this.sizeGuideId || null }),
                    });
                    if (res.ok) {
                        this.sizeGuideSaved = true;
                        setTimeout(() => (this.sizeGuideSaved = false), 2000);
                    }
                },

                resetForm() {
                    this.newAttr = { label: '', label_ar: '', type: 'text', unit: '', optionsText: '', is_required: false };
                    this.error = '';
                }
            };
        }
    </script>

@endsection