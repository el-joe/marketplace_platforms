@extends('layouts.admin')
@section('title', __('loyalty.admin.nav.stores'))
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('loyalty.admin.stores.title') }}</h1>
        <p class="text-sm text-gray-500">{{ __('loyalty.admin.stores.subtitle') }}</p>
    </div>
    @if($canManage)<a href="{{ route('admin.stores.create') }}" class="btn btn-primary btn-sm">+ {{ __('loyalty.admin.stores.create') }}</a>@endif
</div>
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('loyalty.admin.search') }}" class="form-input w-56">
    <select name="country_id" class="form-input w-48" onchange="this.form.submit()">
        <option value="">{{ __('loyalty.admin.all_countries') }}</option>
        @foreach($countries as $country)<option value="{{ $country->id }}" @selected(request('country_id') === $country->id)>{{ localized($country) }}</option>@endforeach
    </select>
    <button class="btn btn-secondary btn-sm">{{ __('loyalty.admin.filter') }}</button>
</form>
<x-card padding="none">
    <div class="table-responsive">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500">
                <tr>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.stores.code') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.stores.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.reports.country') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.stores.warehouse') }}</th>
                    <th class="px-4 py-3 text-center">{{ __('loyalty.admin.stores.staff_count') }}</th>
                    <th class="px-4 py-3 text-end">{{ __('loyalty.admin.stores.today') }}</th>
                    <th class="px-4 py-3 text-center">{{ __('loyalty.admin.status') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($stores as $store)
                @php($today = $todaySales->get($store->id))
                <tr>
                    <td class="px-4 py-3 font-mono">{{ $store->code }}</td>
                    <td class="px-4 py-3 font-medium">{{ $store->localizedName() }}<div class="text-xs text-gray-500">{{ $store->address_text }}</div></td>
                    <td class="px-4 py-3">{{ localized($store->country) }}</td>
                    <td class="px-4 py-3">{{ $store->warehouse?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-center">{{ $store->staff_count }}</td>
                    <td class="px-4 py-3 text-end whitespace-nowrap">{{ (int) ($today->c ?? 0) }} · {{ \App\Support\Money::format($today->t ?? 0) }} {{ $store->country?->currency_code }}</td>
                    <td class="px-4 py-3 text-center"><x-badge :color="$store->is_active ? 'success' : 'gray'">{{ $store->is_active ? __('loyalty.admin.active') : __('loyalty.admin.inactive') }}</x-badge></td>
                    <td class="px-4 py-3 text-end whitespace-nowrap">
                        <a href="{{ route('admin.pos-reports.index', ['store_id' => $store->id]) }}" class="text-primary-600 hover:underline text-xs me-2">{{ __('loyalty.admin.nav.reports') }}</a>
                        @if($canManage)<a href="{{ route('admin.stores.edit', $store) }}" class="text-primary-600 hover:underline text-xs">{{ __('loyalty.admin.edit') }}</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-gray-500">{{ __('loyalty.admin.stores.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-card>
<div class="mt-4">{{ $stores->links() }}</div>
@endsection
