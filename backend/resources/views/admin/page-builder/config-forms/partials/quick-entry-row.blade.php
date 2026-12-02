{{-- One quick-entry tile (M1-07). $i = index (or "__IDX__" in the template), $item = saved tile, $unavailable = keys hidden in this country. --}}
@php
    $item = $item ?? [];
    $key = $item['key'] ?? 'custom';
    $isCustom = $key === 'custom';
    $isVisible = filter_var($item['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
@endphp
<div class="quick-entry-row p-3 border border-gray-200 rounded-lg bg-gray-50 space-y-2" data-key="{{ $key }}">
    <input type="hidden" name="items[{{ $i }}][key]" value="{{ $key }}">
    <div class="flex items-center justify-between gap-2">
        <span class="text-sm font-semibold text-gray-800">
            {{ $isCustom ? __('admin.page_builder.quick_entries.custom') : __('admin.page_builder.quick_entries.keys.'.$key) }}
        </span>
        <div class="flex items-center gap-1">
            <label class="flex items-center gap-1 text-xs text-gray-700 me-2">
                <input type="checkbox" name="items[{{ $i }}][is_visible]" value="1" @checked($isVisible) class="rounded border-gray-300 text-primary-600">
                {{ __('admin.page_builder.quick_entries.show') }}
            </label>
            <button type="button" class="qe-move-up text-xs px-1.5 py-0.5 rounded border border-gray-200 bg-white" title="{{ __('admin.page_builder.quick_entries.move_up') }}" aria-label="{{ __('admin.page_builder.quick_entries.move_up') }}">↑</button>
            <button type="button" class="qe-move-down text-xs px-1.5 py-0.5 rounded border border-gray-200 bg-white" title="{{ __('admin.page_builder.quick_entries.move_down') }}" aria-label="{{ __('admin.page_builder.quick_entries.move_down') }}">↓</button>
            @if($isCustom)
                <button type="button" class="qe-remove text-xs text-rose-500 ms-1">{{ __('admin.page_builder.quick_entries.remove') }}</button>
            @endif
        </div>
    </div>
    @if(! $isCustom && in_array($key, $unavailable ?? [], true))
        <p class="text-xs text-amber-700">⚠ {{ __('admin.page_builder.quick_entries.unavailable') }}</p>
    @endif
    <div class="grid grid-cols-2 gap-2">
        <input type="text" name="items[{{ $i }}][title_en]" value="{{ $item['title_en'] ?? '' }}" maxlength="60" dir="ltr"
            placeholder="{{ __('admin.page_builder.quick_entries.title_en') }}" class="w-full text-sm border border-gray-300 rounded px-2 py-1">
        <input type="text" name="items[{{ $i }}][title_ar]" value="{{ $item['title_ar'] ?? '' }}" maxlength="60" dir="rtl"
            placeholder="{{ __('admin.page_builder.quick_entries.title_ar') }}" class="w-full text-sm border border-gray-300 rounded px-2 py-1">
    </div>
    <x-form.media-field context="promo-tiles"
        :locales="['en', 'ar']" name-pattern="items[{{ $i }}][image_url_{locale}]"
        :values="['en' => $item['image_url_en'] ?? '', 'ar' => $item['image_url_ar'] ?? '']" aspect="aspect-square" />
    @if($isCustom)
        <input type="text" name="items[{{ $i }}][link_url]" value="{{ $item['link_url'] ?? '' }}" maxlength="500" dir="ltr"
            placeholder="{{ __('admin.page_builder.quick_entries.link_url') }}" class="w-full text-sm border border-gray-300 rounded px-2 py-1">
    @else
        <input type="text" name="items[{{ $i }}][link_override]" value="{{ $item['link_override'] ?? '' }}" maxlength="500" dir="ltr"
            placeholder="{{ __('admin.page_builder.quick_entries.link_override') }}" class="w-full text-sm border border-gray-300 rounded px-2 py-1">
    @endif
</div>
