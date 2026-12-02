@extends('layouts.admin')

@section('title', __('admin.page_builder.title'))
@section('page-title', __('admin.page_builder.title'))

@php
    /*
     * Redesign 2026-12 (page-builder stream) — presentation only.
     * Every id / class / data-* / form name used by resources/js/admin/page-builder.js is kept
     * (see docs/design-refactor/audit/E-page-builder.md §8). New hooks are prefixed `pb-` / `data-pb-`.
     * UI-only strings live here (EN/AR) until the lead moves them into lang/*.
     */
    $isAr = app()->getLocale() === 'ar';
    $ui = $isAr ? [
        'library' => 'مكتبة الكتل',
        'library_hint' => 'انقر لإضافة كتلة أو اسحبها إلى اللوحة',
        'search' => 'ابحث عن كتلة…',
        'no_match' => 'لا توجد كتل مطابقة لبحثك.',
        'no_blocks' => 'لا توجد أنواع كتل مفعّلة لحسابك.',
        'section_card' => 'قسم (حاوية)',
        'section_card_desc' => 'جمّع الكتل في قسم بخلفية أو أعمدة.',
        'web' => 'الويب',
        'app' => 'التطبيق',
        'not_rendered' => 'غير معروض في المتجر بعد',
        'web_only' => 'يظهر على الويب فقط',
        'app_only' => 'يظهر في التطبيق فقط',
        'slider_preview' => 'معاينة الشرائح المنشورة',
        'canvas' => 'اللوحة',
        'properties' => 'الخصائص',
        'device' => 'عرض المعاينة',
        'desktop' => 'سطح المكتب',
        'tablet' => 'جهاز لوحي',
        'mobile' => 'جوال',
        'shortcuts' => 'اختصارات لوحة المفاتيح',
        'sc_save' => 'حفظ التعديلات المعلّقة الآن',
        'sc_search' => 'البحث في المكتبة',
        'sc_esc' => 'إغلاق اللوحة / النافذة',
        'sc_nav' => 'الكتلة السابقة / التالية',
        'loading' => 'جارٍ تحميل الصفحة…',
        'load_error' => 'تعذّر تحميل هذه الصفحة.',
        'load_error_hint' => 'تحقق من الاتصال ثم أعد المحاولة. لم يتم تغيير أي شيء.',
        'retry' => 'إعادة المحاولة',
        'empty_title' => 'لم يتم اختيار صفحة',
        'empty_page_title' => 'هذه الصفحة فارغة',
        'inspector_empty_title' => 'لا توجد كتلة محددة',
        'page_label' => 'الصفحة',
    ] : [
        'library' => 'Block library',
        'library_hint' => 'Click to add, or drag onto the canvas',
        'search' => 'Search blocks…',
        'no_match' => 'No blocks match your search.',
        'no_blocks' => 'No block types are enabled for your account.',
        'section_card' => 'Section (container)',
        'section_card_desc' => 'Group blocks under a section with a background or columns.',
        'web' => 'Web',
        'app' => 'App',
        'not_rendered' => 'Not on storefront yet',
        'web_only' => 'Shown on web only',
        'app_only' => 'Shown in the app only',
        'slider_preview' => 'Live slider preview',
        'canvas' => 'Canvas',
        'properties' => 'Properties',
        'device' => 'Preview width',
        'desktop' => 'Desktop',
        'tablet' => 'Tablet',
        'mobile' => 'Mobile',
        'shortcuts' => 'Keyboard shortcuts',
        'sc_save' => 'Save pending changes now',
        'sc_search' => 'Search the library',
        'sc_esc' => 'Close panel / dialog',
        'sc_nav' => 'Previous / next block',
        'loading' => 'Loading page…',
        'load_error' => 'This page could not be loaded.',
        'load_error_hint' => 'Check your connection and try again. Nothing was changed.',
        'retry' => 'Try again',
        'empty_title' => 'No page selected',
        'empty_page_title' => 'This page is empty',
        'inspector_empty_title' => 'No block selected',
        'page_label' => 'Page',
    ];

    // Display categories for the library (UI-only mapping of block_types.code; registry groups are untouched).
    $categoryDefs = [
        'layout' => ['icon' => 'view-columns', 'en' => 'Layout', 'ar' => 'التخطيط', 'codes' => ['divider']],
        'hero' => ['icon' => 'photo', 'en' => 'Hero & banners', 'ar' => 'الواجهة والبنرات', 'codes' => ['hero_slider', 'full_banner', 'ad_images_2col', 'ad_images_3col', 'ad_images_4col', 'image_slider']],
        'products' => ['icon' => 'shopping-cart', 'en' => 'Products', 'ar' => 'المنتجات', 'codes' => ['product_row', 'mega_deals', 'sponsored_grid']],
        'discovery' => ['icon' => 'tag', 'en' => 'Categories & brands', 'ar' => 'الفئات والعلامات التجارية', 'codes' => ['category_pills', 'quick_entries', 'brand_strip']],
        'offers' => ['icon' => 'bolt', 'en' => 'Promotions & offers', 'ar' => 'العروض والترويج', 'codes' => ['flash_sale', 'deal_of_day', 'countdown_deal', 'countdown_timer', 'promo_tiles']],
        'content' => ['icon' => 'document-text', 'en' => 'Content & media', 'ar' => 'المحتوى والوسائط', 'codes' => ['text_block', 'video_banner']],
        'marketing' => ['icon' => 'megaphone', 'en' => 'Marketing', 'ar' => 'التسويق', 'codes' => ['newsletter_signup', 'search_trends', 'app_download_banner']],
        'advanced' => ['icon' => 'cog-6-tooth', 'en' => 'Advanced', 'ar' => 'متقدم', 'codes' => []],
    ];
    // Which storefront clients render each type today (Next.js blocks-catalog.ts / Flutter page_builder.dart, audit E §2).
    $renderSupport = [
        'web' => ['hero_slider', 'full_banner', 'image_slider', 'mega_deals', 'product_row', 'ad_images_2col', 'ad_images_3col', 'ad_images_4col', 'promo_tiles', 'flash_sale', 'text_block', 'category_pills', 'quick_entries'],
        'app' => ['hero_slider', 'full_banner', 'image_slider', 'mega_deals', 'product_row', 'ad_images_2col', 'ad_images_3col', 'ad_images_4col', 'promo_tiles', 'flash_sale', 'deal_of_day', 'brand_strip', 'category_pills', 'search_trends', 'sponsored_grid'],
    ];

    $codeToCategory = [];
    foreach ($categoryDefs as $key => $def) {
        foreach ($def['codes'] as $c) {
            $codeToCategory[$c] = $key;
        }
    }
    $libraryCategories = array_fill_keys(array_keys($categoryDefs), []);
    foreach ($blockTypes as $group => $items) {
        foreach ($items as $type) {
            $needsPerm = $type->requires_permission;
            $allowed = ! $needsPerm || (auth('admin')->user()?->hasPermissionTo($needsPerm));
            if ($allowed) {
                $libraryCategories[$codeToCategory[$type->code] ?? 'advanced'][] = $type;
            }
        }
    }
    $libraryCount = array_sum(array_map('count', $libraryCategories));

    // Redesign UI strings (presentation only; read by resources/js/admin/page-builder-ui.js).
    $pbUi = $isAr ? [
        'status' => ['draft' => 'مسودة', 'published' => 'منشورة', 'scheduled' => 'مجدولة', 'archived' => 'مؤرشفة'],
        'saveIdle' => 'كل التغييرات محفوظة',
        'saveLiveHint' => 'هذه الصفحة منشورة: تُحفظ تعديلات الكتل وتظهر للعملاء فوراً.',
        'saveDraftHint' => 'تُحفظ التعديلات تلقائياً.',
        'savePending' => 'تغييرات غير محفوظة…',
        'saving' => 'جارٍ الحفظ…',
        'saved' => 'تم الحفظ',
        'saveFailed' => 'فشل الحفظ',
        'nothingToSave' => 'لا توجد تغييرات معلّقة — كل شيء محفوظ.',
        'groups' => ['content' => 'المحتوى', 'media' => 'الوسائط', 'layout' => 'التخطيط والعرض', 'visibility' => 'الظهور والجدولة', 'advanced' => 'متقدم'],
        'emptySection' => 'لا توجد كتل في هذا القسم بعد — اسحب كتلة إلى هنا أو أضفها من المكتبة.',
        'columns' => 'أعمدة',
        'sectionSettings' => 'إعدادات القسم',
        'configLoadFailed' => 'تعذّر تحميل إعدادات الكتلة.',
        'emptyTitle' => $ui['empty_title'],
        'emptyPageTitle' => $ui['empty_page_title'],
        'devices' => ['desktop' => $ui['desktop'], 'tablet' => $ui['tablet'], 'mobile' => $ui['mobile']],
        'deviceHidden' => 'مخفية على هذا الجهاز',
    ] : [
        'status' => ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived'],
        'saveIdle' => 'All changes saved',
        'saveLiveHint' => 'This page is published: block edits are saved and go live for customers immediately.',
        'saveDraftHint' => 'Changes are saved automatically.',
        'savePending' => 'Unsaved changes…',
        'saving' => 'Saving…',
        'saved' => 'Saved',
        'saveFailed' => 'Save failed',
        'nothingToSave' => 'No pending changes — everything is saved.',
        'groups' => ['content' => 'Content', 'media' => 'Media', 'layout' => 'Layout & display', 'visibility' => 'Visibility & schedule', 'advanced' => 'Advanced'],
        'emptySection' => 'No blocks in this section yet — drag one here or add from the library.',
        'columns' => 'columns',
        'sectionSettings' => 'Section settings',
        'configLoadFailed' => 'Failed to load config form.',
        'emptyTitle' => $ui['empty_title'],
        'emptyPageTitle' => $ui['empty_page_title'],
        'devices' => ['desktop' => $ui['desktop'], 'tablet' => $ui['tablet'], 'mobile' => $ui['mobile']],
        'deviceHidden' => 'Hidden on this device',
    ];
@endphp

@push('styles')
    <style>
        /* The page-builder takes over the main canvas — kill default padding (layout wrapper is #content). */
        #page-content { padding: 0 !important; }
        #content:has(> .pb-editor) { padding: 0 !important; }
    </style>
@endpush

@section('content')

<div class="pb-editor" id="pb-editor" data-pb-mobile-pane="canvas">

    {{-- ── Top toolbar ─────────────────────────────────────────────────────── --}}
    <header class="pb-topbar" aria-label="{{ __('admin.page_builder.title') }}">

        {{-- Page picker + page-level actions --}}
        <div class="pb-topbar-group pb-page-picker">
            <span class="pb-page-picker-icon" aria-hidden="true"><x-heroicon name="document-text" class="w-4 h-4" /></span>
            <label for="page-select" class="sr-only">{{ __('admin.page_builder.page') }}</label>
            <select id="page-select" class="pb-page-select">
                <option value="">{{ __('admin.page_builder.select_page_placeholder') }}</option>
                @foreach($pages as $p)
                    <option value="{{ $p->id }}">
                        {{ $p->name }} ({{ $p->page_type }} · {{ optional($countries->firstWhere('id', $p->country_id))->site_code ?? '—' }})
                    </option>
                @endforeach
            </select>

            <button type="button" id="edit-page-btn"
                title="{{ __('admin.page_builder.edit_page_modal.edit_page') }}"
                aria-label="{{ __('admin.page_builder.edit_page_modal.edit_page') }}"
                class="hidden pb-icon-btn">
                <x-heroicon name="pencil-square" class="w-4 h-4" />
            </button>
            <button type="button" id="copy-page-btn"
                title="{{ __('admin.page_builder.copy_to_country.button') }}"
                aria-label="{{ __('admin.page_builder.copy_to_country.button') }}"
                class="hidden pb-icon-btn">
                <x-heroicon name="document-duplicate" class="w-4 h-4" />
            </button>
            <button type="button" id="delete-page-btn"
                title="{{ __('admin.page_builder.edit_page_modal.delete_page') }}"
                aria-label="{{ __('admin.page_builder.edit_page_modal.delete_page') }}"
                class="hidden pb-icon-btn pb-icon-btn--danger">
                <x-heroicon name="trash" class="w-4 h-4" />
            </button>
        </div>

        {{-- Page status + context + save state --}}
        <div class="pb-topbar-group pb-page-meta" aria-live="polite">
            <span id="pb-status-pill" class="pb-status-pill hidden" data-status=""></span>
            <span id="page-context-badge" class="pb-context-badge"></span>
            <span id="pb-save-state" class="pb-save-state hidden" data-state="idle">
                <span class="pb-save-dot" aria-hidden="true"></span>
                <span data-pb-save-text></span>
            </span>
            <span id="save-indicator" class="pb-save-indicator"></span>
        </div>

        <div class="pb-topbar-spacer"></div>

        {{-- Device-width toggle (outline only — purely visual) --}}
        <div class="pb-topbar-group pb-device-toggle" role="group" aria-label="{{ $ui['device'] }}">
            <button type="button" class="pb-device-btn" data-pb-device="desktop" aria-pressed="true" title="{{ $ui['desktop'] }}">
                <x-heroicon name="computer-desktop" class="w-4 h-4" /><span class="sr-only">{{ $ui['desktop'] }}</span>
            </button>
            <button type="button" class="pb-device-btn" data-pb-device="tablet" aria-pressed="false" title="{{ $ui['tablet'] }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5h3m-6.75 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-15a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 4.5v15a2.25 2.25 0 0 0 2.25 2.25Z"/></svg><span class="sr-only">{{ $ui['tablet'] }}</span>
            </button>
            <button type="button" class="pb-device-btn" data-pb-device="mobile" aria-pressed="false" title="{{ $ui['mobile'] }}">
                <x-heroicon name="device-phone-mobile" class="w-4 h-4" /><span class="sr-only">{{ $ui['mobile'] }}</span>
            </button>
        </div>

        {{-- Create --}}
        <div class="pb-topbar-group">
            <button type="button" id="add-section-btn" class="pb-btn pb-btn--ghost">
                <x-heroicon name="plus" class="w-4 h-4" />
                <span>{{ __('admin.static_text.admin_page_builder_index.add_section') }}</span>
            </button>
            <button type="button" id="create-page-btn" class="pb-btn pb-btn--ghost pb-btn--brand">
                <x-heroicon name="plus" class="w-4 h-4" />
                <span>{{ __('admin.page_builder.new_page') }}</span>
            </button>
        </div>

        {{-- Publishing actions (hidden until a page is loaded) --}}
        <div id="toolbar-actions-row" class="hidden flex items-center gap-1.5 pb-topbar-group">
            <button type="button" id="version-history-btn" class="pb-btn pb-btn--ghost">
                <x-heroicon name="clock" class="w-4 h-4" />
                <span>{{ __('admin.page_builder.version_history') }}</span>
            </button>
            <a href="#" id="preview-btn" target="_blank" class="pb-btn pb-btn--ghost">
                <x-heroicon name="eye" class="w-4 h-4" />
                <span>{{ __('admin.page_builder.preview') }}</span>
            </a>
            <button type="button" id="clear-page-cache-btn" class="pb-btn pb-btn--outline">
                <x-heroicon name="arrow-path" class="w-4 h-4" />
                <span>{{ __('admin.static_text.admin_page_builder_index.clear_cache') }}</span>
            </button>
            <button type="button" id="publish-btn" class="pb-btn pb-btn--primary">
                <x-heroicon name="check-circle" class="w-4 h-4" />
                <span>{{ __('admin.page_builder.publish') }}</span>
            </button>
        </div>

        {{-- Keyboard shortcuts help --}}
        <details class="pb-shortcuts">
            <summary class="pb-icon-btn" title="{{ $ui['shortcuts'] }}">
                <x-heroicon name="information-circle" class="w-4 h-4" /><span class="sr-only">{{ $ui['shortcuts'] }}</span>
            </summary>
            <div class="pb-shortcuts-pop" role="note">
                <p class="pb-shortcuts-title">{{ $ui['shortcuts'] }}</p>
                <dl>
                    <div><dt><kbd>Ctrl</kbd>/<kbd>⌘</kbd> + <kbd>S</kbd></dt><dd>{{ $ui['sc_save'] }}</dd></div>
                    <div><dt><kbd>/</kbd></dt><dd>{{ $ui['sc_search'] }}</dd></div>
                    <div><dt><kbd>Esc</kbd></dt><dd>{{ $ui['sc_esc'] }}</dd></div>
                    <div><dt><kbd>↑</kbd> <kbd>↓</kbd></dt><dd>{{ $ui['sc_nav'] }}</dd></div>
                </dl>
            </div>
        </details>
    </header>

    {{-- Pane switcher (below lg, one pane at a time) --}}
    <nav class="pb-mobile-tabs" aria-label="{{ __('admin.page_builder.title') }}">
        <button type="button" data-pb-pane-tab="library" aria-pressed="false">{{ $ui['library'] }}</button>
        <button type="button" data-pb-pane-tab="canvas" aria-pressed="true">{{ $ui['canvas'] }}</button>
        <button type="button" data-pb-pane-tab="properties" aria-pressed="false">{{ $ui['properties'] }}</button>
    </nav>

<div class="pb-shell" data-pb-device="desktop">

    {{-- LEFT: Block library --}}
    <aside class="pb-panel pb-library" data-pb-pane="library" aria-label="{{ $ui['library'] }}">
        <div class="pb-library-head">
            <h2 class="pb-pane-title">{{ $ui['library'] }}</h2>
            <p class="pb-pane-sub">{{ $ui['library_hint'] }}</p>
            <div class="pb-search">
                <x-heroicon name="magnifying-glass" class="w-4 h-4 pb-search-icon" />
                <input type="search" id="pb-library-search" class="pb-search-input" autocomplete="off"
                       placeholder="{{ $ui['search'] }}" aria-label="{{ $ui['search'] }}" aria-keyshortcuts="/">
                <kbd class="pb-search-kbd" aria-hidden="true">/</kbd>
            </div>
        </div>

        {{-- Section container (wired to the existing #add-section-btn; not a palette source) --}}
        <div class="pb-lib-cat" data-pb-lib-cat="layout-section">
            <div class="pb-lib-section-card-wrap" data-pb-lib-item data-pb-search="{{ mb_strtolower($ui['section_card'].' '.$ui['section_card_desc'].' section layout columns') }}">
                <button type="button" class="pb-lib-section-card" data-pb-add-section>
                    <span class="pb-thumb" aria-hidden="true">
                        <svg class="pb-thumb-svg" viewBox="0 0 56 40" aria-hidden="true"><rect class="pb-t-bg" x="0.5" y="0.5" width="55" height="39" rx="6"/><rect class="pb-t-line" x="5" y="6" width="46" height="28" rx="3" fill="none" stroke-dasharray="3 2"/><rect class="pb-t-fill" x="9" y="11" width="17" height="18" rx="2"/><rect class="pb-t-fill" x="30" y="11" width="17" height="18" rx="2"/></svg>
                    </span>
                    <span class="pb-lib-text">
                        <span class="pb-lib-label">{{ $ui['section_card'] }}</span>
                        <span class="pb-lib-desc">{{ $ui['section_card_desc'] }}</span>
                    </span>
                </button>
            </div>
        </div>

        @foreach($libraryCategories as $catKey => $types)
            @continue(empty($types))
            <div class="pb-lib-cat" data-pb-lib-cat="{{ $catKey }}">
                <div class="pb-group-title">
                    <x-heroicon :name="$categoryDefs[$catKey]['icon']" class="w-3.5 h-3.5" />
                    <span>{{ $categoryDefs[$catKey][$isAr ? 'ar' : 'en'] }}</span>
                    <span class="pb-group-count" data-pb-cat-count>{{ count($types) }}</span>
                </div>
                <div class="pb-group">
                    @foreach($types as $type)
                        @php
                            $label = localized($type, 'label');
                            $description = $isAr
                                ? ($type->description_ar ?: $type->description_en)
                                : ($type->description_en ?: $type->description_ar);
                            $shortDesc = $type->code === 'category_pills'
                                ? __('admin.page_builder.category_pills_palette_hint')
                                : $description;
                            $onWeb = in_array($type->code, $renderSupport['web'], true);
                            $onApp = in_array($type->code, $renderSupport['app'], true);
                        @endphp
                        <div class="relative flex items-center pb-lib-item" data-pb-lib-item
                             data-pb-search="{{ mb_strtolower($label.' '.$type->label_en.' '.$type->label_ar.' '.$type->code.' '.$description) }}">
                            <button type="button"
                                    class="palette-btn"
                                    data-block-type="{{ $type->code }}"
                                    data-max-per-page="{{ $type->max_per_page ?? '' }}"
                                    title="{{ $label }}">
                                <span class="pb-thumb" aria-hidden="true">
                                    @include('admin.page-builder.partials.block-thumb', ['code' => $type->code])
                                </span>
                                <span class="pb-lib-text">
                                    <span class="pb-lib-label">{{ $label }}</span>
                                    @if($shortDesc)
                                        <span class="pb-lib-desc">{{ $shortDesc }}</span>
                                    @endif
                                    <span class="pb-lib-chips">
                                        @if(! $onWeb && ! $onApp)
                                            <span class="pb-chip pb-chip--warn">{{ $ui['not_rendered'] }}</span>
                                        @elseif($onWeb && ! $onApp)
                                            <span class="pb-chip">{{ $ui['web_only'] }}</span>
                                        @elseif(! $onWeb && $onApp)
                                            <span class="pb-chip">{{ $ui['app_only'] }}</span>
                                        @endif
                                        @if($type->max_per_page)
                                            <span class="pb-chip pb-chip--muted" dir="ltr">≤ {{ $type->max_per_page }}</span>
                                        @endif
                                    </span>
                                </span>
                            </button>
                            @if($description)
                                <button type="button"
                                        class="palette-info-btn"
                                        data-info-toggle
                                        aria-label="{{ __('admin.page_builder.block_info_aria') }}">
                                    <svg viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                                <div class="palette-info-popover" dir="{{ $isAr ? 'rtl' : 'ltr' }}" data-info-popover>{{ $description }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div id="pb-library-empty" class="pb-lib-empty {{ $libraryCount ? 'hidden' : '' }}" role="status">
            <x-heroicon name="magnifying-glass" class="w-6 h-6" />
            <p>{{ $libraryCount ? $ui['no_match'] : $ui['no_blocks'] }}</p>
        </div>

        @if($sliderPreviewBlocks->isNotEmpty())
            <details class="pb-lib-extra">
                <summary class="pb-group-title">
                    <x-heroicon name="photo" class="w-3.5 h-3.5" />
                    <span>{{ __('admin.page_builder.slider_preview') ?? $ui['slider_preview'] }}</span>
                    <span class="pb-group-count">{{ $sliderPreviewBlocks->count() }}</span>
                </summary>
                <div class="px-3 py-2 space-y-3">
                    <p class="text-xs text-gray-500">{{ __('admin.static_text.admin_page_builder_index.live_slides_with_resolved_images_verify') }}</p>
                    @foreach($sliderPreviewBlocks as $block)
                        <div class="border border-gray-200 rounded-lg p-2">
                            <div class="text-xs font-medium text-gray-700 mb-1">
                                {{ $block->page->name ?? 'Untitled page' }}
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @forelse($block->slides as $slide)
                                    <div class="relative">
                                        @if($slide->desktopFile)
                                            <img src="{{ $slide->desktopFile->url }}" alt="" loading="lazy" class="w-16 h-10 object-cover rounded border border-gray-200">
                                        @else
                                            <div class="w-16 h-10 rounded border border-dashed border-gray-300 flex items-center justify-center text-[10px] text-gray-400">{{ __('admin.page_builder.cf.no_image') }}</div>
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-xs text-gray-400">{{ __('admin.page_builder.cf.no_slides') }}</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </aside>

    {{-- CENTER: Canvas --}}
    <main class="pb-canvas flex flex-col" data-pb-pane="canvas" aria-label="{{ $ui['canvas'] }}">

        <div id="home-page-banner" class="hidden pb-notice"></div>

        <div class="block-canvas flex-1">
            <div class="pb-frame" data-pb-frame>
                <div class="pb-frame-bar" aria-hidden="true">
                    <span class="pb-frame-dots"><i></i><i></i><i></i></span>
                    <span class="pb-frame-url" data-pb-frame-url dir="ltr"></span>
                    <span class="pb-frame-device" data-pb-frame-device>{{ $ui['desktop'] }}</span>
                </div>
                <div class="pb-frame-body">
                    <div id="pb-canvas-loading" class="pb-canvas-loading hidden" role="status" aria-live="polite">
                        <span class="sr-only">{{ $ui['loading'] }}</span>
                        <div class="pb-skel pb-skel--section"></div>
                        <div class="pb-skel"></div>
                        <div class="pb-skel"></div>
                        <div class="pb-skel pb-skel--short"></div>
                    </div>
                    <div id="pb-canvas-error" class="pb-canvas-state hidden" role="alert">
                        <span class="pb-state-icon pb-state-icon--error"><x-heroicon name="exclamation-triangle" class="w-6 h-6" /></span>
                        <p class="pb-state-title">{{ $ui['load_error'] }}</p>
                        <p class="pb-state-hint">{{ $ui['load_error_hint'] }}</p>
                        <button type="button" class="pb-btn pb-btn--outline" data-pb-retry>
                            <x-heroicon name="arrow-path" class="w-4 h-4" /><span>{{ $ui['retry'] }}</span>
                        </button>
                    </div>
                    <div id="canvas-empty" class="pb-canvas-state">
                        <span class="pb-state-icon"><x-heroicon name="squares-2x2" class="w-7 h-7" /></span>
                        <div class="pb-state-title" data-pb-empty-title>{{ $ui['empty_title'] }}</div>
                        <p class="pb-state-hint">{!! str_replace(':new_page', '<span class="font-medium">' . __('admin.page_builder.new_page') . '</span>', __('admin.page_builder.canvas_empty_hint')) !!}</p>
                    </div>
                    <div id="sections-container"></div>
                    <div id="ungrouped-title" class="ungrouped-blocks-title hidden">{{ __('admin.page_builder.ungrouped_blocks') ?? 'Ungrouped blocks' }}</div>
                    <div id="block-canvas" class="hidden"></div>
                </div>
            </div>
        </div>
    </main>

    {{-- RIGHT: Properties panel --}}
    <aside class="pb-panel pb-inspector" data-pb-pane="properties" aria-label="{{ $ui['properties'] }}">
        <div id="config-panel" class="hidden flex-col h-full">
            <div class="pb-inspector-head">
                <span class="pb-inspector-icon" data-pb-inspector-icon aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <h3 id="config-title" class="pb-pane-title truncate">{{ __('admin.page_builder.block_settings') }}</h3>
                    <p id="config-save-status" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
                <button type="button" id="close-config-btn"
                        class="pb-icon-btn"
                        aria-label="{{ __('common.close') }}" aria-keyshortcuts="Escape">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="pb-inspector-tabs" role="tablist">
                <button type="button" data-config-tab="settings"
                        class="config-tab-btn py-2 text-xs font-medium border-b-2 border-primary-600 text-primary-700">
                    {{ __('admin.page_builder.settings') }}
                </button>
                <button type="button" data-config-tab="analytics"
                        class="config-tab-btn py-2 text-xs font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                    {{ __('admin.page_builder.analytics') }}
                </button>
            </div>
            <div id="config-form-body" data-config-tab-panel="settings" class="flex-1 overflow-y-auto p-4 space-y-4"></div>
            @include('admin.page-builder.partials.block-analytics-tab')
        </div>
        <div id="config-empty" class="pb-inspector-empty">
            <div>
                <span class="pb-state-icon"><x-heroicon name="adjustments-horizontal" class="w-6 h-6" /></span>
                <p class="pb-state-title">{{ $ui['inspector_empty_title'] }}</p>
                <p class="pb-state-hint">{{ __('admin.page_builder.select_block_hint') }}</p>
            </div>
        </div>
    </aside>
</div>
</div>

{{-- Registry icons rendered once, reused by the canvas cards (page-builder.js heroiconSvg) — decorative only --}}
<template id="pb-icon-sprites">
    @foreach($blockTypes->collapse()->pluck('icon')->filter()->unique() as $iconName)
        <span data-pb-icon="{{ $iconName }}"><x-heroicon :name="$iconName" class="w-5 h-5" /></span>
    @endforeach
</template>

@include('admin.page-builder.partials.create-page-modal')
@include('admin.page-builder.partials.edit-page-modal')
@include('admin.page-builder.partials.copy-page-modal')
@include('admin.page-builder.partials.slide-modal')
@include('admin.page-builder.partials.ad-image-modal')
@include('admin.page-builder.partials.version-drawer')
@include('admin.page-builder.partials.section-drawer')

@endsection

@push('scripts')
    <script>
        window.TRANSLATIONS = window.TRANSLATIONS || {};
        Object.assign(window.TRANSLATIONS, {
            dragToReorder: @json(__('admin.page_builder_section.drag_to_reorder')),
            blockAdded: @json(__('admin.page_builder.block_added')),
            pbImageDeleteFailed: @json(__('admin.page_builder.js.image_delete_failed')),
            pbImageSaved: @json(__('admin.page_builder.js.image_saved')),
            pbAdImagesUpdated: @json(__('admin.page_builder.js.ad_images_updated')),
            pbEditSection: @json(__('admin.page_builder.js.edit_section')),
            pbAddSection: @json(__('admin.page_builder.js.add_section')),
            pbSectionDeleted: @json(__('admin.page_builder.js.section_deleted')),
            pbSectionUpdated: @json(__('admin.page_builder.js.section_updated')),
            pbSectionAdded: @json(__('admin.page_builder.js.section_added')),
            pbCacheCleared: @json(__('admin.page_builder.js.cache_cleared')),
            pbCacheClearFailed: @json(__('admin.page_builder.js.cache_clear_failed')),
            hidden: @json(__('admin.page_builder_section.hidden')),
            scheduled: @json(__('admin.page_builder_section.scheduled')),
            edit: @json(__('common.edit')),
            delete: @json(__('common.delete')),
            loading: @json(__('admin.page_builder_section.loading')),
            loadFailed: @json(__('admin.page_builder_section.load_failed')),
            couldNotLoadPage: @json(__('admin.page_builder_section.could_not_load_page')),
            noBlocksYet: @json(__('admin.page_builder_section.no_blocks_yet')),
            savingOrder: @json(__('admin.page_builder_section.saving_order')),
            orderSaved: @json(__('admin.page_builder_section.order_saved')),
            orderSaveFailed: @json(__('admin.page_builder_section.order_save_failed')),
            couldNotSaveOrder: @json(__('admin.page_builder_section.could_not_save_order')),
            selectOrCreatePageFirst: @json(__('admin.page_builder_section.select_or_create_page_first')),
            couldNotAddBlock: @json(__('admin.page_builder_section.could_not_add_block')),
            removeBlockTitle: @json(__('admin.page_builder_section.remove_block_title')),
            removeBlockMessage: @json(__('admin.page_builder_section.remove_block_message')),
            remove: @json(__('admin.page_builder_section.remove')),
            blockRemoved: @json(__('admin.page_builder_section.block_removed')),
            couldNotRemoveBlock: @json(__('admin.page_builder_section.could_not_remove_block')),
            blockSettings: @json(__('admin.page_builder_section.block_settings')),
            analyticsImpressions: @json(__('admin.page_builder_section.analytics_impressions')),
            analyticsClicks: @json(__('admin.page_builder_section.analytics_clicks')),
            analyticsNoData: @json(__('admin.page_builder_section.analytics_no_data')),
            analyticsLoadError: @json(__('admin.page_builder_section.analytics_load_error')),
            saving: @json(__('admin.page_builder_section.saving')),
            saveFailed: @json(__('admin.page_builder_section.save_failed')),
            deleteSlideTitle: @json(__('admin.page_builder_section.delete_slide_title')),
            deleteSlideMessage: @json(__('admin.page_builder_section.delete_slide_message')),
            slideDeleted: @json(__('admin.page_builder_section.slide_deleted')),
            couldNotDeleteSlide: @json(__('admin.page_builder_section.could_not_delete_slide')),
            imageUploaded: @json(__('admin.page_builder_section.image_uploaded')),
            uploadFailed: @json(__('admin.page_builder_section.upload_failed')),
            slideSaved: @json(__('admin.page_builder_section.slide_saved')),
            couldNotSaveSlide: @json(__('admin.page_builder_section.could_not_save_slide')),
            pageCreated: @json(__('admin.page_builder_section.page_created')),
            couldNotCreatePage: @json(__('admin.page_builder_section.could_not_create_page')),
            pageUpdated: @json(__('admin.page_builder_section.page_updated')),
            couldNotUpdatePage: @json(__('admin.page_builder_section.could_not_update_page')),
            deletePageTitle: @json(__('admin.page_builder_section.delete_page_title')),
            deletePageMessage: @json(__('admin.page_builder_section.delete_page_message')),
            pageDeleted: @json(__('admin.page_builder_section.page_deleted')),
            couldNotDeletePage: @json(__('admin.page_builder_section.could_not_delete_page')),
            publishPageTitle: @json(__('admin.page_builder_section.publish_page_title')),
            publishPageMessage: @json(__('admin.page_builder_section.publish_page_message')),
            publish: @json(__('admin.page_builder_section.publish')),
            pagePublished: @json(__('admin.page_builder_section.page_published')),
            couldNotPublish: @json(__('admin.page_builder_section.could_not_publish')),
            restoreVersionTitle: @json(__('admin.page_builder_section.restore_version_title')),
            restoreVersionMessage: @json(__('admin.page_builder_section.restore_version_message')),
            restore: @json(__('admin.page_builder_section.restore')),
            versionRestored: @json(__('admin.page_builder_section.version_restored')),
            couldNotRestore: @json(__('admin.page_builder_section.could_not_restore')),
            inCountry: @json(__('admin.page_builder.in_country')),
            homePageBannerPrefix: @json(__('admin.page_builder.home_page_banner_prefix')),
            homePageBannerSuffix: @json(__('admin.page_builder.home_page_banner_suffix')),
            settings: @json(__('admin.page_builder.settings')),
        });

        // Redesign UI strings (presentation only; read by resources/js/admin/page-builder-ui.js).
        window.PB_UI = @json($pbUi);
    </script>
    <script>
        // Block palette "what does this do?" info popovers.
        document.addEventListener('DOMContentLoaded', function () {
            document.addEventListener('click', function (e) {
                const toggleBtn = e.target.closest('[data-info-toggle]');

                document.querySelectorAll('.palette-info-popover.is-open').forEach(function (popover) {
                    if (!toggleBtn || popover !== toggleBtn.nextElementSibling) {
                        popover.classList.remove('is-open');
                    }
                });

                if (!toggleBtn) return;
                e.stopPropagation();
                const popover = toggleBtn.nextElementSibling;
                if (!popover || !popover.matches('[data-info-popover]')) return;
                popover.classList.toggle('is-open');
                if (popover.classList.contains('is-open')) {
                    positionInfoPopover(toggleBtn, popover);
                }
            });

            function positionInfoPopover(toggleBtn, popover) {
                const rect = toggleBtn.getBoundingClientRect();
                let left = rect.left;
                if (left + 280 > window.innerWidth - 8) {
                    left = window.innerWidth - 288;
                }
                popover.style.top = (rect.bottom + 4) + 'px';
                popover.style.left = Math.max(8, left) + 'px';
            }

            function closeAllInfoPopovers() {
                document.querySelectorAll('.palette-info-popover.is-open').forEach(function (popover) {
                    popover.classList.remove('is-open');
                });
            }

            document.querySelectorAll('.pb-panel, .pb-canvas').forEach(function (scrollable) {
                scrollable.addEventListener('scroll', closeAllInfoPopovers);
            });
            window.addEventListener('resize', closeAllInfoPopovers);
        });
    </script>
    @vite([
        'resources/js/components/flatpickr.js',
        'resources/js/components/file-upload.js',
        'resources/js/components/select2.js',
        'resources/js/components/rich-editor.js',
        'resources/js/admin/page-builder.js',
    ])
@endpush
