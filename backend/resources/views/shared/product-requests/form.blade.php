{{--
    "Request a new product" form, shared by the partner and marketer panels.
    Client item 14: renders the admin product form (admin.products._form) in panel mode, so vendors
    and marketers fill the same fields (names, descriptions, category → subcategory, brand, images,
    variants, specifications, highlights, SEO). The admin still reviews and approves the request.

    Expects: $panel ('partner'|'marketer'), $categoryTree, $brands, $countries, $defaultCountryId,
             $prefill (array), and when editing: $productRequest, $prefillImages, $prefillVariants,
             $highlights, $specifications (see HandlesPanelProductRequests).
--}}
@php
    $routePrefix = $panel . '.product-requests.';
    $editing = isset($productRequest);
@endphp

@push('styles')
@vite([
    'resources/js/shared/panel-product-form.js',
    'resources/js/components/rich-editor.js',
    'resources/js/components/file-upload.js',
    'resources/js/components/select2.js',
    'resources/js/admin/products.js',
])
@endpush

<div>
    <div class="mb-4">
        <a href="{{ $editing ? route($routePrefix . 'show', $productRequest->id) : route($routePrefix . 'index') }}" class="text-sm text-gray-500 hover:text-gray-700 inline-flex items-center gap-1">
            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            {{ __('product_requests.panel.back_to_list') }}
        </a>
    </div>

    <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-4 mb-5 flex items-start gap-3">
        <svg class="w-5 h-5 text-yellow-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="text-sm text-yellow-900">
            <p>{{ $editing ? __('product_requests.panel.edit_intro', ['number' => $productRequest->request_number]) : __('product_requests.panel.create_intro') }}</p>
            <p class="text-xs text-yellow-700 mt-1">{{ __('product_requests.panel.required_note') }}</p>
            @if($editing && $productRequest->rejection_reason)
                <p class="text-xs text-red-700 mt-1">{{ __('product_requests.panel.rejection_reason') }}: {{ $productRequest->rejection_reason }}</p>
            @endif
        </div>
    </div>

    <form
        id="product-form"
        method="POST"
        action="{{ $editing ? route($routePrefix . 'update', $productRequest->id) : route($routePrefix . 'store') }}"
        data-validate-url="{{ route($routePrefix . 'validate', $editing ? ['productRequest' => $productRequest->id] : []) }}"
        enctype="multipart/form-data"
        novalidate
    >
        @csrf
        @if($editing)
            @method('PUT')
        @endif
        @include('admin.products._form', [
            'mode' => 'create',
            'panel' => $panel,
            'prefill' => $prefill ?? [],
            'prefillImages' => $prefillImages ?? [],
            'prefillVariants' => $prefillVariants ?? [],
            'highlights' => $highlights ?? [],
            'specifications' => $specifications ?? [],
        ])
    </form>
</div>
