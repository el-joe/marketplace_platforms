@extends('layouts.admin')

@section('title', __('admin.page_builder.title'))
@section('page-title', __('admin.page_builder.title'))

@php
    /*
     * Page Builder v2 (docs/page-builder-v2/SPEC.md §8). The three panes are rendered by
     * resources/js/admin/page-builder-v2/*; this view only provides the shell, the top bar,
     * the reused page modals / version drawer and the window.PB2 bootstrap object.
     */
    $ui = __('admin.page_builder.v2.ui');
    $routes = [
        'templates' => route('admin.page-builder.templates'),
        'structure' => route('admin.page-builder.pages.structure', ['page' => '__ID__']),
        'previewUrl' => route('admin.page-builder.pages.preview-url', ['page' => '__ID__']),
        'sectionShow' => route('admin.page-builder.sections.show', ['section' => '__ID__']),
        'sectionStore' => route('admin.page-builder.pages.sections.store', ['page' => '__ID__']),
        'reorder' => route('admin.page-builder.pages.sections.reorder', ['page' => '__ID__']),
        'sectionUpdate' => route('admin.page-builder.sections.update', ['section' => '__ID__']),
        'sectionDelete' => route('admin.page-builder.sections.delete', ['section' => '__ID__']),
        'sectionDuplicate' => route('admin.page-builder.sections.duplicate', ['section' => '__ID__']),
        'sectionToggle' => route('admin.page-builder.sections.toggle', ['section' => '__ID__']),
        'blockContent' => route('admin.page-builder.blocks.content', ['block' => '__ID__']),
        'blockRemoveExtra' => route('admin.page-builder.blocks.remove-extra-items', ['block' => '__ID__']),
        'pageReset' => route('admin.page-builder.pages.reset-default', ['page' => '__ID__']),
        'pageLoad' => route('admin.page-builder.load'),
        'pageCreate' => route('admin.page-builder.pages.create'),
        'pageUpdate' => route('admin.page-builder.pages.update', ['page' => '__ID__']),
        'pageDelete' => route('admin.page-builder.pages.delete', ['page' => '__ID__']),
        'pageCopy' => route('admin.page-builder.pages.copy-to-countries', ['page' => '__ID__']),
        'pageCopyCheck' => route('admin.page-builder.pages.copy-check', ['page' => '__ID__']),
        'pagePublish' => route('admin.page-builder.pages.publish', ['page' => '__ID__']),
        'pageClearCache' => route('admin.page-builder.pages.clear-cache', ['page' => '__ID__']),
        'pageRevisions' => route('admin.page-builder.pages.revisions', ['page' => '__ID__']),
        'revisionRestore' => route('admin.page-builder.page-revisions.restore', ['revision' => '__ID__']),
        'uploadSlide' => route('admin.page-builder.slides.upload-image'),
        'uploadAdImage' => route('admin.page-builder.ad-images.upload-image'),
        'uploadPromoTile' => route('admin.page-builder.promo-tiles.upload-image'),
        'uploadBackground' => route('admin.page-builder.sections.upload-background-image'),
        'mediaLibrary' => route('admin.media.library'),
        'searchProducts' => route('admin.page-builder.search.products'),
        'searchCategories' => route('admin.page-builder.search.categories'),
        'searchBrands' => route('admin.page-builder.search.brands'),
        'searchFlashSales' => route('admin.page-builder.search.flash-sales'),
        'searchCustomPages' => route('admin.page-builder.search.custom-pages'),
        'searchBanners' => route('admin.page-builder.search.banners'),
        'bannersIndex' => \Illuminate\Support\Facades\Route::has('admin.banners.index') ? route('admin.banners.index') : null,
    ];
    $bootstrap = [
        'canManage' => $canManage,
        'locale' => app()->getLocale(),
        'media' => [
            'max_mb' => \App\Http\Controllers\Admin\PageBuilderController::MAX_IMAGE_KB / 1024,
            'formats' => ['JPG', 'PNG', 'WEBP', 'GIF', 'AVIF'],
            'max_px' => app(\App\Services\Media\ImageOptimizer::class)->maxDimension('banner'),
        ],
        'routes' => $routes,
        'i18n' => $ui,
        'pages' => $pages->map(fn ($page) => [
            'id' => $page->id,
            'name' => $page->name,
            'page_type' => $page->page_type,
            'country_id' => $page->country_id,
            'reference_id' => $page->reference_id,
            'status' => $page->status?->value,
            'version' => (int) $page->version,
        ])->values(),
        'countries' => $countries->map(fn ($country) => [
            'id' => $country->id,
            'name' => localized($country),
            'code' => $country->site_code,
        ])->values(),
    ];
@endphp

@push('styles')
    <style>
        /* The builder takes over the content area (layout wrapper is #content). */
        #page-content { padding: 0 !important; }
        #content:has(> .pb2-app) { padding: 0 !important; }
        @unless($canManage)
        #version-drawer [data-action="restore-page-revision"] { display: none; }
        @endunless
    </style>
@endpush

@section('content')
<div class="pb2-app" id="pb2-app" data-pane="structure" data-device="desktop" @unless($canManage) data-readonly="true" @endunless>

    {{-- ── Top bar ─────────────────────────────────────────────────────────── --}}
    <header class="pb2-topbar" aria-label="{{ __('admin.page_builder.title') }}">
        <div class="pb2-topbar-group pb2-topbar-page">
            <div class="pb2-picker">
                <x-heroicon name="globe-alt" class="pb2-ico" />
                <label for="pb2-page-select" class="sr-only">{{ $ui['topbar']['page'] }}</label>
                <select id="pb2-page-select" class="pb2-picker-select">
                    <option value="">{{ $ui['topbar']['select_page'] }}</option>
                </select>
            </div>
            @if($canManage)
                <button type="button" id="pb2-new-page" class="pb2-iconbtn pb2-iconbtn--bordered" title="{{ $ui['topbar']['new_page'] }}" aria-label="{{ $ui['topbar']['new_page'] }}">
                    <x-heroicon name="plus" class="pb2-ico" />
                </button>
            @endif
            <span id="pb2-status" class="pb2-status" data-status="draft" hidden></span>
            <span id="pb2-save-state" class="pb2-savestate" data-state="saved" aria-live="polite" hidden>
                <span class="pb2-dot" aria-hidden="true"></span><span data-label>{{ $ui['topbar']['saved'] }}</span>
            </span>
        </div>

        <div class="pb2-topbar-group pb2-topbar-actions">
            <div class="pb2-seg pb2-devices" role="group" aria-label="{{ $ui['topbar']['device'] }}">
                @foreach(['desktop' => 'computer-desktop', 'tablet' => 'device-tablet', 'mobile' => 'device-phone-mobile'] as $device => $deviceIcon)
                    <button type="button" class="pb2-seg-btn" data-pb2-device="{{ $device }}" aria-pressed="{{ $device === 'desktop' ? 'true' : 'false' }}" title="{{ $ui['devices'][$device] }}">
                        @if($device === 'tablet')
                            <svg class="pb2-ico" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5h3m-6.75 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-15a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 4.5v15a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        @else
                            <x-heroicon :name="$deviceIcon" class="pb2-ico" />
                        @endif
                        <span class="sr-only">{{ $ui['devices'][$device] }}</span>
                    </button>
                @endforeach
            </div>

            <button type="button" id="pb2-preview" class="btn-secondary pb2-topbtn" data-pb2-needs-page disabled>
                <x-heroicon name="eye" class="pb2-ico" /><span>{{ $ui['topbar']['preview'] }}</span>
            </button>
            <button type="button" id="pb2-history" class="btn-secondary pb2-topbtn" data-pb2-needs-page disabled>
                <x-heroicon name="clock" class="pb2-ico" /><span>{{ $ui['topbar']['history'] }}</span>
            </button>

            @if($canManage)
                <button type="button" id="pb2-reset" class="btn-secondary pb2-topbtn pb2-topbtn--reset" hidden>
                    <x-heroicon name="arrow-path" class="pb2-ico" /><span>{{ $ui['topbar']['reset'] }}</span>
                </button>
                <button type="button" id="pb2-publish" class="btn-primary pb2-topbtn pb2-topbtn--keep" data-pb2-needs-page disabled>
                    <x-heroicon name="check-circle" class="pb2-ico" /><span data-label>{{ $ui['topbar']['publish'] }}</span>
                </button>
            @endif

            <div class="pb2-menu-wrap">
                <button type="button" id="pb2-more" class="pb2-iconbtn pb2-iconbtn--bordered" aria-haspopup="true" aria-expanded="false" aria-controls="pb2-more-menu" title="{{ $ui['topbar']['more'] }}" aria-label="{{ $ui['topbar']['more'] }}">
                    <svg class="pb2-ico" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>
                </button>
                <div id="pb2-more-menu" class="pb2-menu" role="menu" hidden>
                    @if($canManage)
                        <button type="button" role="menuitem" id="pb2-settings" data-pb2-needs-page disabled><x-heroicon name="cog-6-tooth" class="pb2-ico" />{{ $ui['topbar']['settings'] }}</button>
                        <button type="button" role="menuitem" id="pb2-copy" data-pb2-needs-page disabled><x-heroicon name="document-duplicate" class="pb2-ico" />{{ $ui['topbar']['copy'] }}</button>
                        <button type="button" role="menuitem" id="pb2-clear-cache" data-pb2-needs-page disabled><x-heroicon name="arrow-path" class="pb2-ico" />{{ $ui['topbar']['clear_cache'] }}</button>
                        <button type="button" role="menuitem" id="pb2-delete-page" class="pb2-menu-danger" data-pb2-needs-page disabled><x-heroicon name="trash" class="pb2-ico" />{{ $ui['topbar']['delete_page'] }}</button>
                    @else
                        <p class="pb2-menu-note">{{ $ui['props']['read_only'] }}</p>
                    @endif
                </div>
            </div>
        </div>
    </header>

    {{-- ── Pane tabs (below 1024px the three panes become tabs) ─────────────── --}}
    <div class="pb2-panetabs" role="tablist" aria-label="{{ __('admin.page_builder.title') }}">
        <button type="button" role="tab" class="pb2-panetab" data-pb2-pane-tab="structure" aria-controls="pb2-structure">{{ $ui['panes']['structure'] }}</button>
        <button type="button" role="tab" class="pb2-panetab" data-pb2-pane-tab="canvas" aria-controls="pb2-canvas">{{ $ui['panes']['canvas'] }}</button>
        <button type="button" role="tab" class="pb2-panetab" data-pb2-pane-tab="props" aria-controls="pb2-props">{{ $ui['panes']['properties'] }}</button>
    </div>

    {{-- ── Panes ───────────────────────────────────────────────────────────── --}}
    <div class="pb2-body">
        <aside class="pb2-pane pb2-structure" id="pb2-structure" aria-label="{{ $ui['structure']['title'] }}"></aside>
        <main class="pb2-pane pb2-canvas" id="pb2-canvas" aria-label="{{ $ui['canvas']['title'] }}"></main>
        <aside class="pb2-pane pb2-props" id="pb2-props" aria-label="{{ $ui['props']['title'] }}"></aside>
    </div>

</div>

{{-- Library modal + preview drawer are mounted here (outside the size container, against the viewport). --}}
<div id="pb2-overlays" class="pb2-overlays"></div>

@if($canManage)
    @include('admin.page-builder.partials.create-page-modal')
    @include('admin.page-builder.partials.edit-page-modal')
    @include('admin.page-builder.partials.copy-page-modal')
@endif
@include('admin.page-builder.partials.version-drawer')

@endsection

@push('scripts')
    <script>
        window.PB2 = @json($bootstrap);
    </script>
    @vite([
        'resources/js/components/flatpickr.js',
        'resources/js/components/select2.js',
        'resources/js/components/rich-editor.js',
        'resources/js/admin/page-builder-v2/index.js',
    ])
@endpush
