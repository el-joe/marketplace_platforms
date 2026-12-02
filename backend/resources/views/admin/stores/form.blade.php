@extends('layouts.admin')
@section('title', $store->exists ? __('loyalty.admin.stores.edit') : __('loyalty.admin.stores.create'))
@section('content')
@php($field = fn ($name) => old($name, $store->{$name}))
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-gray-900">{{ $store->exists ? __('loyalty.admin.stores.edit').' — '.$store->code : __('loyalty.admin.stores.create') }}</h1>
    <a href="{{ route('admin.stores.index') }}" class="btn btn-secondary btn-sm">{{ __('loyalty.admin.back') }}</a>
</div>
<form method="POST" action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}" class="space-y-6" x-data="{ country: @js($field('country_id')) }">
    @csrf
    @if($store->exists) @method('PUT') @endif
    <x-card :title="__('loyalty.admin.stores.details')">
        <div class="grid md:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.reports.country') }} *</label>
                <select name="country_id" x-model="country" class="form-input w-full" required>
                    <option value="">—</option>
                    @foreach($countries as $country)<option value="{{ $country->id }}">{{ localized($country) }} ({{ $country->currency_code }})</option>@endforeach
                </select>
                @error('country_id')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.code') }} *</label>
                <input name="code" value="{{ $field('code') }}" maxlength="20" required class="form-input w-full font-mono uppercase" placeholder="UAE01">
                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.stores.code_hint') }}</p>
                @error('code')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.name_ar') }} *</label>
                <input name="name_ar" value="{{ $field('name_ar') }}" required maxlength="150" class="form-input w-full" dir="rtl">
                @error('name_ar')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.name_en') }} *</label>
                <input name="name_en" value="{{ $field('name_en') }}" required maxlength="150" class="form-input w-full" dir="ltr">
                @error('name_en')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.city') }}</label>
                <select name="city_id" class="form-input w-full">
                    <option value="">—</option>
                    @foreach($cities as $city)<option value="{{ $city->id }}" x-show="country === '{{ $city->country_id }}'" @selected($field('city_id') === $city->id)>{{ localized($city) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.phone') }}</label>
                <input name="phone" value="{{ $field('phone') }}" maxlength="30" class="form-input w-full" dir="ltr">
            </div>
            <div class="md:col-span-2">
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.address') }}</label>
                <input name="address_text" value="{{ $field('address_text') }}" maxlength="500" class="form-input w-full">
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.latitude') }}</label>
                <input name="latitude" type="number" step="0.0000001" value="{{ $field('latitude') }}" class="form-input w-full" dir="ltr">
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.longitude') }}</label>
                <input name="longitude" type="number" step="0.0000001" value="{{ $field('longitude') }}" class="form-input w-full" dir="ltr">
            </div>
        </div>
    </x-card>
    <x-card :title="__('loyalty.admin.stores.stock_and_receipt')">
        <div class="grid md:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.warehouse') }}</label>
                <select name="warehouse_id" class="form-input w-full">
                    <option value="">{{ __('loyalty.admin.stores.no_warehouse') }}</option>
                    @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" x-show="country === '{{ $warehouse->country_id }}'" @selected($field('warehouse_id') === $warehouse->id)>{{ $warehouse->name }} ({{ $warehouse->code }})</option>@endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.stores.warehouse_hint') }}</p>
                @error('warehouse_id')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.timezone') }}</label>
                <input name="timezone" value="{{ $field('timezone') }}" placeholder="Asia/Dubai" class="form-input w-full" dir="ltr">
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.trn') }}</label>
                <input name="tax_registration_no" value="{{ $field('tax_registration_no') }}" maxlength="50" class="form-input w-full" dir="ltr">
            </div>
            <div></div>
            @foreach(['receipt_header_ar', 'receipt_header_en', 'receipt_footer_ar', 'receipt_footer_en'] as $name)
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.stores.'.$name) }}</label>
                <input name="{{ $name }}" value="{{ $field($name) }}" maxlength="500" class="form-input w-full" dir="{{ str_ends_with($name, '_ar') ? 'rtl' : 'ltr' }}">
            </div>
            @endforeach
            <label class="flex items-center gap-2 md:col-span-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $store->is_active))>
                <span class="font-medium text-gray-700">{{ __('loyalty.admin.stores.is_active') }}</span>
            </label>
        </div>
    </x-card>
    <div class="flex justify-end"><button class="btn btn-primary">{{ __('loyalty.admin.save') }}</button></div>
</form>
@endsection
