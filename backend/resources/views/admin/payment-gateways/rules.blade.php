@extends('layouts.admin')

@section('title', __('admin.payment_gateway_rules.title'))

@section('content')

<div class="mb-6 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-gray-900">{{ __('admin.payment_gateway_rules.title') }}</h1>
    <a href="{{ route('admin.payment-gateways.index') }}" class="text-sm text-primary-600 hover:underline">{{ __('admin.static_text.admin_payment_gateways_index.payment_gateways') }}</a>
</div>

<div class="mb-6 rounded-xl border border-primary-100 bg-primary-50/50 p-4 text-sm text-gray-700">
    <p class="mb-2">{{ __('admin.payment_gateway_rules.intro') }}</p>
    <ul class="space-y-1 list-disc ps-5">
        <li>{{ __('admin.payment_gateway_rules.help_none') }}</li>
        <li>{{ __('admin.payment_gateway_rules.help_block') }}</li>
        <li>{{ __('admin.payment_gateway_rules.help_allow') }}</li>
        <li>{{ __('admin.payment_gateway_rules.help_match') }}</li>
    </ul>
</div>

@if($canEdit)
<x-card :title="__('admin.payment_gateway_rules.add')" class="mb-6">
    <form method="POST" action="{{ route('admin.payment-gateways.rules.store') }}" class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6 items-end text-sm" data-payment-gateway-rule-form>
        @csrf
        <label class="block">
            <span class="block font-medium text-gray-700 mb-1">{{ __('admin.payment_gateway_rules.gateway') }}</span>
            <select name="payment_gateway_id" class="form-input w-full" required>
                @foreach($gateways as $gw)
                    <option value="{{ $gw->id }}" @selected(old('payment_gateway_id') === $gw->id)>{{ app()->getLocale() === 'ar' && $gw->name_ar ? $gw->name_ar : $gw->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="block font-medium text-gray-700 mb-1">{{ __('admin.payment_gateway_rules.scope') }}</span>
            <select name="scope" class="form-input w-full" required>
                @foreach($scopes as $scope)
                    <option value="{{ $scope }}" @selected(old('scope') === $scope)>{{ __('admin.payment_gateway_rules.scopes.'.$scope) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="block font-medium text-gray-700 mb-1">{{ __('admin.payment_gateway_rules.category') }}</span>
            <select name="category_id" class="form-input w-full">
                <option value="">{{ __('admin.payment_gateway_rules.any') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') === $category->id)>{{ localized($category) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="block font-medium text-gray-700 mb-1">{{ __('admin.payment_gateway_rules.country') }}</span>
            <select name="country_id" class="form-input w-full">
                <option value="">{{ __('admin.payment_gateway_rules.any') }}</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}" @selected(old('country_id') === $country->id)>{{ localized($country) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="block font-medium text-gray-700 mb-1">{{ __('admin.payment_gateway_rules.mode') }}</span>
            <select name="is_allowed" class="form-input w-full">
                <option value="0" @selected(old('is_allowed') === '0')>{{ __('admin.payment_gateway_rules.block') }}</option>
                <option value="1" @selected(old('is_allowed') === '1')>{{ __('admin.payment_gateway_rules.allow') }}</option>
            </select>
        </label>
        <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-medium">{{ __('admin.payment_gateway_rules.add') }}</button>
    </form>
    @if($errors->any())<p class="text-xs text-danger-600 mt-2">{{ $errors->first() }}</p>@endif
</x-card>
@endif

<div class="grid gap-4 lg:grid-cols-2">
    @foreach($gateways as $gw)
        <x-card :title="app()->getLocale() === 'ar' && $gw->name_ar ? $gw->name_ar : $gw->name">
            @forelse($rules->get($gw->id, collect()) as $rule)
                <div class="flex items-center justify-between gap-3 py-2 border-b border-gray-100 last:border-0 text-sm" data-payment-gateway-rule="{{ $rule->id }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs rounded-full px-2 py-0.5 {{ $rule->is_allowed ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                            {{ $rule->is_allowed ? __('admin.payment_gateway_rules.allow') : __('admin.payment_gateway_rules.block') }}
                        </span>
                        <span class="font-medium text-gray-900">{{ __('admin.payment_gateway_rules.scopes.'.$rule->scope) }}</span>
                        <span class="text-gray-500">· {{ $rule->category ? localized($rule->category) : __('admin.payment_gateway_rules.any') }}</span>
                        <span class="text-gray-500">· {{ $rule->country ? localized($rule->country) : __('admin.payment_gateway_rules.any') }}</span>
                    </div>
                    @if($canEdit)
                        <form method="POST" action="{{ route('admin.payment-gateways.rules.destroy', $rule) }}" onsubmit="return confirm(@js(__('admin.payment_gateway_rules.delete_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-danger-600 hover:underline">{{ __('admin.payment_gateway_rules.delete') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('admin.payment_gateway_rules.none') }}</p>
            @endforelse
        </x-card>
    @endforeach
</div>

@endsection
