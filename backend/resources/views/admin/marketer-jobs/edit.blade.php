@extends('layouts.admin')
@section('title', __('admin.marketer_jobs.edit_title', ['name' => $marketerJob->name_ar]))
@section('page-title', __('admin.marketer_jobs.edit_job'))

@section('content')
@vite(['resources/js/components/select2.js'])
<div class="max-w-2xl space-y-6">

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
            <ul class="list-disc ps-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl border p-6 space-y-4">
        <h3 class="font-bold text-gray-800">{{ __('admin.marketer_jobs.job_data') }}</h3>
        <form method="POST" action="{{ route('admin.marketer-jobs.update', $marketerJob) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('admin.marketer_jobs.key') }}</label>
                <input type="text" name="key" value="{{ old('key', $marketerJob->key) }}" required dir="ltr"
                       class="border rounded-lg px-3 py-2 text-sm w-full">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('admin.marketer_jobs.name_ar') }}</label>
                <input type="text" name="name_ar" value="{{ old('name_ar', $marketerJob->name_ar) }}" required
                       class="border rounded-lg px-3 py-2 text-sm w-full">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('admin.marketer_jobs.name_en') }}</label>
                <input type="text" name="name_en" value="{{ old('name_en', $marketerJob->name_en) }}" required dir="ltr"
                       class="border rounded-lg px-3 py-2 text-sm w-full">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('admin.marketer_jobs.sort_order') }}</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $marketerJob->sort_order) }}" min="0"
                       class="border rounded-lg px-3 py-2 text-sm w-full">
            </div>
            <div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $marketerJob->is_active) ? 'checked' : '' }}>
                    {{ __('admin.marketer_jobs.active') }}
                </label>
            </div>
            <button class="px-5 py-2 bg-gray-900 text-white font-semibold rounded-lg text-sm hover:bg-gray-800">{{ __('admin.marketer_jobs.save') }}</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border p-6 space-y-4">
        <h3 class="font-bold text-gray-800">{{ __('admin.marketer_jobs.available_categories') }}</h3>
        <p class="text-xs text-gray-500">{{ __('admin.marketer_jobs.scope_hint') }}</p>
        <p class="text-xs text-gray-500">
            {{ __('admin.marketer_jobs.scope_vs_commission') }}
            <a href="{{ route('admin.marketer-settings.index') }}" class="text-blue-600 hover:underline">{{ __('admin.marketer_jobs.marketer_settings_link') }}</a>
        </p>
        <form method="POST" action="{{ route('admin.marketer-jobs.category-types.sync', $marketerJob) }}" class="space-y-5" data-testid="job-scope-form">
            @csrf
            @php
                $scopeTypes = [
                    'product' => ['label' => __('admin.marketer_jobs.type_products'), 'options' => $productCategories],
                    'classified' => ['label' => __('admin.marketer_jobs.type_classified'), 'options' => $classifiedCategories],
                    'travel' => ['label' => __('admin.marketer_jobs.type_travel'), 'options' => null],
                ];
            @endphp

            @foreach($scopeTypes as $type => $meta)
                @php
                    $currentMode = old('modes.'.$type, $scopes[$type]['mode']);
                    $currentIds = collect(old('categories.'.$type, $scopes[$type]['ids']));
                    $modeOptions = $meta['options'] === null ? ['all', 'none'] : ['all', 'selected', 'all_except', 'none'];
                @endphp
                <div class="space-y-2 border-t pt-4 first:border-t-0 first:pt-0" x-data="{ mode: @js($currentMode) }">
                    <div class="text-sm font-semibold text-gray-800">{{ $meta['label'] }}</div>
                    <div class="inline-flex flex-wrap rounded-lg border overflow-hidden text-xs" role="radiogroup">
                        @foreach($modeOptions as $mode)
                            <label class="px-3 py-1.5 cursor-pointer border-e last:border-e-0" :class="mode === '{{ $mode }}' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700'">
                                <input type="radio" class="sr-only" name="modes[{{ $type }}]" value="{{ $mode }}" x-model="mode">
                                {{ __('admin.marketer_jobs.scope_modes.'.$mode) }}
                            </label>
                        @endforeach
                    </div>
                    @if($meta['options'] !== null)
                        <div x-show="mode === 'selected' || mode === 'all_except'" x-cloak>
                            <select name="categories[{{ $type }}][]" multiple data-select2-init class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                @foreach($meta['options'] as $category)
                                    <option value="{{ $category->id }}" {{ $currentIds->contains($category->id) ? 'selected' : '' }}>
                                        {{ app()->getLocale() === 'ar' ? $category->name_ar : $category->name_en }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-400 mt-1" x-text="mode === 'selected' ? @js(__('admin.marketer_jobs.scope_selected_hint')) : @js(__('admin.marketer_jobs.scope_except_hint'))"></p>
                        </div>
                    @endif
                    @error('categories.'.$type)<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <button class="px-5 py-2 bg-gray-900 text-white font-semibold rounded-lg text-sm hover:bg-gray-800">{{ __('admin.marketer_jobs.save') }}</button>
        </form>
    </div>

    <a href="{{ route('admin.marketer-jobs.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ __('admin.marketer_jobs.back_to_list') }}</a>
</div>
@endsection
