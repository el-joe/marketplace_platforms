@extends('layouts.admin')

@section('title', __('admin.categories.title'))

@push('styles')
    @vite(['resources/js/admin/categories.js'])
@endpush

@section('content')
    <div class="space-y-4">

        {{-- Featured has no visible effect where a country home page lacks a "Category pills" block --}}
        @if($homePagesWithoutFeaturedPills->isNotEmpty())
            <x-info-callout tone="warning"
                :title="__('admin.categories.featured_no_pills_title')"
                :href="auth('admin')->user()?->can('pages.view') ? route('admin.page-builder.index') : null"
                :link-label="__('admin.categories.featured_no_pills_link')">
                {{ __('admin.categories.featured_no_pills_body', ['countries' => $homePagesWithoutFeaturedPills->map(fn ($page) => $page->country ? localized($page->country) : '—')->unique()->implode(app()->getLocale() === 'ar' ? '، ' : ', ')]) }}
            </x-info-callout>
        @endif

        {{-- Automatic tree check: same-name siblings and slugs that do not match their category --}}
        @if($treeProblems['duplicates'] !== [] || $treeProblems['mismatched'] !== [])
            <x-info-callout tone="warning" :title="__('admin.categories.tree_check_title')">
                @if($treeProblems['duplicates'] !== [])
                    <p class="font-medium">{{ __('admin.categories.tree_check_duplicates') }}</p>
                    <ul class="list-disc ps-5 mb-2">@foreach($treeProblems['duplicates'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                @endif
                @if($treeProblems['mismatched'] !== [])
                    <p class="font-medium">{{ __('admin.categories.tree_check_mismatched') }}</p>
                    <ul class="list-disc ps-5">@foreach($treeProblems['mismatched'] as $line)<li dir="auto">{{ $line }}</li>@endforeach</ul>
                @endif
            </x-info-callout>
        @endif

        {{-- Toolbar --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            {{-- M1-11: filter the tree by scope, order it like the storefront --}}
            <form method="GET" class="flex items-center gap-2 flex-wrap" id="categories-scope-form">
                <label class="sr-only" for="categories-scope">{{ __('admin.categories.scopes.filter_label') }}</label>
                <select name="scope" id="categories-scope" class="input py-1.5 text-sm" onchange="this.form.submit()">
                    <option value="">{{ __('admin.categories.scopes.filter_all') }}</option>
                    @foreach(array_keys(\App\Models\Category::SCOPE_COLUMNS) as $scopeKey)
                        <option value="{{ $scopeKey }}" @selected($scopeFilter === $scopeKey)>{{ __('admin.categories.scopes.'.$scopeKey) }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="categories-sort">{{ __('admin.categories.scopes.sort_label') }}</label>
                <select name="sort" id="categories-sort" class="input py-1.5 text-sm" onchange="this.form.submit()">
                    <option value="">{{ __('admin.categories.scopes.sort_default') }}</option>
                    @foreach(['name', 'newest', 'oldest'] as $sortKey)
                        <option value="{{ $sortKey }}" @selected($sortOrder === $sortKey)>{{ __('admin.categories.scopes.sort_'.$sortKey) }}</option>
                    @endforeach
                </select>
            </form>
            <div class="flex items-center gap-2 ms-auto">
                <div class="relative w-64">
                    <x-heroicon name="magnifying-glass" class="w-4 h-4 absolute inset-s-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" />
                    <input type="text" id="categories-search" autocomplete="off"
                        class="w-full ps-9 pe-8 py-2 text-sm rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-100 focus:outline-none transition-colors placeholder:text-gray-400"
                        placeholder="{{ __('admin.categories.search_placeholder') }}" />
                    <button type="button" id="categories-search-clear"
                        class="hidden absolute inset-e-2 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-500 rounded p-0.5">
                        <x-heroicon name="x-mark" class="w-4 h-4" />
                    </button>
                </div>
                <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm">
                    <x-heroicon name="plus" class="w-4 h-4 mr-1" />
                    {{ __('admin.categories.new_category') }}
                </a>
            </div>
        </div>

        {{-- Tree Table --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="w-full text-sm" id="categories-table">
                    <thead>
                        <tr
                            class="bg-gray-50 border-b border-gray-200 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-2 py-3 w-8"></th>
                            <th class="px-4 py-3">{{ __('admin.category') }}</th>
                            <th class="px-4 py-3 text-end">{{ __('admin.categories.products_count') }}</th>
                            <th class="px-4 py-3 text-end">{{ __('admin.commission') }}</th>
                            <th class="px-4 py-3">{{ __('admin.categories.default_delivery') }}</th>
                            <th class="px-4 py-3">{{ __('admin.status') }}</th>
                            <th class="px-4 py-3">{{ __('admin.categories.featured') }}</th>
                            <th class="px-4 py-3">{{ __('admin.categories.footer') }}</th>
                            <th class="px-4 py-3 text-end"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($roots as $root)
                            @include('admin.categories._tree_row', ['category' => $root, 'depth' => 0, 'defaultShippingByCategory' => $defaultShippingByCategory])
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-gray-400">
                                    {{ __('admin.categories.no_categories_yet') }}
                                    <a href="{{ route('admin.categories.create') }}" class="text-primary-600 underline ml-1">{{ __('admin.categories.add_the_first_one') }}</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    @if(auth('admin')->user()?->can('categories.merge'))
        {{-- X-04: merge a duplicate category into its canonical twin (preview first, then typed confirmation) --}}
        <x-modal id="merge-category-modal" :title="__('admin.categories.merge.title')" size="lg" persistent>
            <div class="space-y-4" id="merge-category-body">
                <p class="text-sm text-gray-600" id="merge-intro"></p>
                <div>
                    <label for="merge-target" class="block text-sm font-medium text-gray-700 mb-1">{{ __('admin.categories.merge.target') }}</label>
                    <select id="merge-target" class="form-select w-full">
                        <option value="">{{ __('admin.categories.merge.target_placeholder') }}</option>
                        @foreach($mergeTargets as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="merge-preview" class="hidden space-y-3">
                    <div id="merge-blocked" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"></div>
                    <div id="merge-warnings" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        <p class="font-semibold mb-1">{{ __('admin.categories.merge.warnings') }}</p>
                        <ul class="list-disc ps-5 space-y-0.5"></ul>
                    </div>
                    <p id="merge-children" class="text-sm text-gray-700"></p>
                    <div class="table-responsive border border-gray-200 rounded-lg">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                                    <th class="px-3 py-2 text-start">{{ __('admin.categories.merge.table') }}</th>
                                    <th class="px-3 py-2 text-end">{{ __('admin.categories.merge.rows') }}</th>
                                    <th class="px-3 py-2 text-start">{{ __('admin.categories.merge.conflicts') }}</th>
                                </tr>
                            </thead>
                            <tbody id="merge-rows" class="divide-y divide-gray-100"></tbody>
                        </table>
                    </div>
                    <div id="merge-confirm-wrap">
                        <label for="merge-confirm-name" class="block text-sm font-medium text-gray-700 mb-1" id="merge-confirm-label"></label>
                        <input type="text" id="merge-confirm-name" class="form-input w-full" autocomplete="off">
                    </div>
                </div>
                <p id="merge-loading" class="hidden text-sm text-gray-500">{{ __('admin.categories.merge.loading') }}</p>
            </div>
            <x-slot:footer>
                <button type="button" class="btn btn-ghost" data-modal-close>{{ __('common.cancel') }}</button>
                <button type="button" class="btn btn-danger" id="merge-submit" disabled>{{ __('admin.categories.merge.confirm') }}</button>
            </x-slot:footer>
        </x-modal>
        <script>
            window.CATEGORY_MERGE = {
                previewUrl: @json(route('admin.categories.merge-preview', ':id')),
                mergeUrl: @json(route('admin.categories.merge', ':id')),
                i18n: {
                    intro: @json(__('admin.categories.merge.intro')),
                    confirmLabel: @json(__('admin.categories.merge.confirm_label')),
                    children: @json(__('admin.categories.merge.children')),
                    nothing: @json(__('admin.categories.merge.nothing_to_move')),
                    conflictDrop: @json(__('admin.categories.merge.conflict_drop')),
                    conflictKeep: @json(__('admin.categories.merge.conflict_keep')),
                    failed: @json(__('admin.categories.merge.failed')),
                },
            };
        </script>
    @endif

    <script>
        window.TRANSLATIONS = window.TRANSLATIONS || {};
        Object.assign(window.TRANSLATIONS, {
            commissionUpdateFailed: @json(__('admin.categories.commission_update_failed')),
            featuredBadge: @json(__('admin.categories.featured_badge')),
            addBadge: @json(__('admin.categories.add_badge')),
            markedFeatured: @json(__('admin.categories.marked_featured')),
            removedFeatured: @json(__('admin.categories.removed_featured')),
            toggleFeaturedFailed: @json(__('admin.categories.toggle_featured_failed')),
            deleteConfirmTitle: @json(__('admin.categories.delete_confirm_title')),
            deleteConfirmMessage: @json(__('admin.categories.delete_confirm_message')),
            categoryDeleted: @json(__('admin.categories.category_deleted')),
            deleteFailed: @json(__('admin.categories.delete_failed')),
        });

        window.ROUTES_CAT = {
            toggleFeatured: '{{ url('categories') }}/:id/toggle-featured',
            toggleVisible:  '{{ url('categories') }}/:id/toggle-visible',
            destroy: '{{ url('categories') }}/:id',
        };
    </script>
@endsection
