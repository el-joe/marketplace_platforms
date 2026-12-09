@extends('layouts.admin')

@section('title', __('admin.classified_listings.edit_title', ['number' => $listing->listing_number]))

@section('content')
<div class="p-6 space-y-6 max-w-3xl mx-auto">

    <div class="flex items-center gap-2">
        <a href="{{ route('admin.classifieds.listings.show', $listing) }}" class="text-gray-400 hover:text-gray-600">
            <x-heroicon name="arrow-left" class="w-5 h-5" />
        </a>
        <h1 class="text-xl font-bold text-gray-900">{{ __('admin.classified_listings.edit_title', ['number' => $listing->listing_number]) }}</h1>
    </div>

    <form method="POST" action="{{ route('admin.classifieds.listings.update', $listing) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('admin.classified_listings.content_heading') }}</h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ __('admin.classified_listings.translate_hint') }}</p>
            </div>
            <div class="px-5 py-5 space-y-4">
                <x-ai.assist panel="admin" subject="listing" :subject-id="$listing->id" :fields="['title', 'description']" :context-fields="[]" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="title_en" class="block text-xs font-medium text-gray-700 mb-1">{{ __('admin.classifieds.title_en_short') }} <span class="text-red-500">*</span></label>
                        <input type="text" id="title_en" name="title_en" value="{{ old('title_en', $listing->title_en) }}" maxlength="255" dir="ltr" required
                               class="input w-full @error('title_en') border-red-400 @enderror">
                        @error('title_en') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="title_ar" class="block text-xs font-medium text-gray-700 mb-1">{{ __('admin.classifieds.title_ar_short') }} <span class="text-red-500">*</span></label>
                        <input type="text" id="title_ar" name="title_ar" value="{{ old('title_ar', $listing->title_ar) }}" maxlength="255" dir="rtl" required
                               class="input w-full @error('title_ar') border-red-400 @enderror">
                        @error('title_ar') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="description_en" class="block text-xs font-medium text-gray-700 mb-1">{{ __('admin.classified_listings.description_en') }}</label>
                        <textarea id="description_en" name="description_en" rows="8" dir="ltr"
                                  class="input w-full @error('description_en') border-red-400 @enderror">{{ old('description_en', $listing->description_en) }}</textarea>
                        @error('description_en') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="description_ar" class="block text-xs font-medium text-gray-700 mb-1">{{ __('admin.classified_listings.description_ar') }}</label>
                        <textarea id="description_ar" name="description_ar" rows="8" dir="rtl"
                                  class="input w-full @error('description_ar') border-red-400 @enderror">{{ old('description_ar', $listing->description_ar) }}</textarea>
                        @error('description_ar') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('common.category') }}</h2>
            </div>
            <div class="px-5 py-5">
                <label for="classified_category_id" class="block text-xs font-medium text-gray-700 mb-1">{{ __('common.category') }} <span class="text-red-500">*</span></label>
                <select id="classified_category_id" name="classified_category_id" required
                        class="input w-full @error('classified_category_id') border-red-400 @enderror">
                    @foreach($categories as $category)
                        <option value="{{ $category['id'] }}" @selected(old('classified_category_id', $listing->classified_category_id) === $category['id'])>{{ $category['label'] }}</option>
                    @endforeach
                </select>
                @error('classified_category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.classifieds.listings.show', $listing) }}" class="px-4 py-2 border border-gray-300 rounded-lg text-sm">{{ __('common.cancel') }}</a>
            <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">{{ __('common.save') }}</button>
        </div>
    </form>
</div>
@endsection
