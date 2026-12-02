@extends('layouts.partner')

@section('title', __('partner.warranty_purchases.title'))
@section('page-title', __('partner.warranty_purchases.title'))

@section('content')

@php
    $statusClasses = [
        'active' => 'bg-green-100 text-green-700',
        'pending' => 'bg-yellow-100 text-yellow-700',
        'expired' => 'bg-gray-100 text-gray-500',
        'cancelled' => 'bg-red-100 text-red-700',
    ];
    $currentStatus = request('status');
@endphp

<p class="text-sm text-gray-500 mb-4">{{ __('partner.warranty_purchases.subtitle') }}</p>

{{-- Status tabs --}}
<div class="bg-white rounded-2xl border border-gray-200 mb-4">
    <div class="flex items-center overflow-x-auto">
        <a href="{{ route('partner.warranty-purchases.index') }}" @class([
            'flex-shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors',
            'border-primary-500 text-primary-600' => !$currentStatus,
            'border-transparent text-gray-500 hover:text-gray-700' => $currentStatus,
        ])>{{ __('partner.warranty_purchases.all') }} <span class="text-xs text-gray-400">({{ $statusCounts->sum() }})</span></a>

        @foreach($statuses as $st)
            <a href="{{ route('partner.warranty-purchases.index', ['status' => $st]) }}" @class([
                'flex-shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors',
                'border-primary-500 text-primary-600' => $currentStatus === $st,
                'border-transparent text-gray-500 hover:text-gray-700' => $currentStatus !== $st,
            ])>{{ __('partner.warranty_purchases.status_' . $st) }} <span class="text-xs text-gray-400">({{ $statusCounts[$st] ?? 0 }})</span></a>
        @endforeach
    </div>
</div>

<form method="GET" class="mb-4 flex gap-2">
    @if($currentStatus)
        <input type="hidden" name="status" value="{{ $currentStatus }}">
    @endif
    <input type="text" name="search" value="{{ request('search') }}" class="form-input text-sm w-64"
           placeholder="{{ __('partner.warranty_purchases.search_placeholder') }}">
    <button type="submit" class="btn btn-secondary btn-sm">{{ __('partner.warranty_purchases.search') }}</button>
</form>

@if($purchases->isEmpty())
    <div class="bg-white rounded-2xl border border-gray-200 py-16 text-center">
        <div class="text-4xl mb-3">🛡️</div>
        <h3 class="font-semibold text-gray-800 mb-1">{{ __('partner.warranty_purchases.empty') }}</h3>
        <p class="text-sm text-gray-400">{{ __('partner.warranty_purchases.empty_hint') }}</p>
    </div>
@else
    <div class="bg-white rounded-2xl border border-gray-200">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-start text-xs font-medium text-gray-500 border-b border-gray-200">
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.order') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.product') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.plan') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.customer') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.status') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.coverage') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('partner.warranty_purchases.purchased_at') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($purchases as $purchase)
                        @php
                            $snapshot = $purchase->plan_snapshot ?? [];
                            $planName = app()->getLocale() === 'ar'
                                ? ($snapshot['name_ar'] ?? $snapshot['name_en'] ?? '—')
                                : ($snapshot['name_en'] ?? $snapshot['name_ar'] ?? '—');
                            $productSnapshot = $purchase->orderItem?->product_snapshot ?? [];
                            $productName = $purchase->product
                                ? localized($purchase->product)
                                : ($productSnapshot['name'] ?? $productSnapshot['name_en'] ?? '—');
                            $nameParts = array_filter(explode(' ', trim($purchase->customer->name ?? '')));
                            $initials = $nameParts ? collect($nameParts)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('.') . '.' : '—';
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $purchase->order?->order_number ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <p class="text-gray-800">{{ $productName }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ $purchase->orderItem?->sku }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-gray-800">{{ $planName }}</p>
                                @if(!empty($snapshot['duration_months']))
                                    <p class="text-xs text-gray-400">{{ __('partner.warranty_purchases.months', ['count' => $snapshot['duration_months']]) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $initials }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClasses[$purchase->status] ?? 'bg-gray-100 text-gray-500' }}">
                                    {{ __('partner.warranty_purchases.status_' . $purchase->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">
                                {{ $purchase->coverage_starts_at?->format('Y/m/d') ?? '—' }} → {{ $purchase->coverage_ends_at?->format('Y/m/d') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">{{ vendor_tz($purchase->created_at)?->format('Y/m/d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($purchases->hasPages())
        <div class="mt-4">
            {{ $purchases->links() }}
        </div>
    @endif
@endif

@endsection
