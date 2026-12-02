@extends('layouts.admin')

@section('title', $link->label)

@section('content')
@php $cur = $link->country?->currency_code; @endphp
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.platform-promo-links.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ __('platform_promo.nav') }}</a>
        <h1 class="mt-1 text-xl font-semibold text-gray-900">{{ $link->label }}</h1>
        <p class="text-sm text-gray-500">{{ __('platform_promo.admin.subjects.'.$link->subject_type) }}: {{ $link->subjectTitle() }} · {{ localized($link->country) }} · {{ __('platform_promo.admin.channels.'.$link->channel) }}</p>
    </div>
    @if($canManage)
        <form method="POST" action="{{ route('admin.platform-promo-links.toggle', $link) }}">
            @csrf
            <button class="btn btn-sm {{ $link->is_active ? 'btn-secondary' : 'btn-primary' }}">{{ $link->is_active ? __('platform_promo.admin.deactivate') : __('platform_promo.admin.activate') }}</button>
        </form>
    @endif
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <x-card :title="__('platform_promo.admin.share_title')">
        <div class="space-y-3 text-sm" x-data="{ copied: false }">
            <input type="text" readonly value="{{ $url }}" class="form-input w-full text-xs" dir="ltr" data-promo-url>
            <button type="button" class="btn btn-secondary btn-sm" @click="navigator.clipboard.writeText(@js($url)); copied = true">
                <span x-show="!copied">{{ __('platform_promo.admin.copy') }}</span><span x-show="copied" x-cloak>{{ __('platform_promo.admin.copied') }}</span>
            </button>
            @if($qrUrl)
                <img src="{{ $qrUrl }}" alt="QR" class="w-48 h-48 border rounded">
                <a href="{{ route('admin.platform-promo-links.qr', $link) }}" class="text-primary-700 hover:underline text-sm">{{ __('platform_promo.admin.download_qr') }}</a>
            @endif
            <p class="text-xs text-gray-500">{{ $link->isLive() ? __('platform_promo.admin.live') : __('platform_promo.admin.inactive') }}
                @if($link->ends_at) · {{ __('platform_promo.admin.fields.ends_at') }}: {{ $link->ends_at->toDateString() }} @endif</p>
        </div>
    </x-card>

    <x-card :title="__('platform_promo.admin.stats_title')" class="lg:col-span-2">
        <dl class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm" data-promo-stats>
            <div><dt class="text-gray-500 text-xs">{{ __('platform_promo.admin.cols.clicks') }}</dt><dd class="text-lg font-semibold">{{ (int) $clicksByChannel->sum() }}</dd>
                <dd class="text-xs text-gray-500">QR {{ (int) ($clicksByChannel['qr'] ?? 0) }} · {{ __('platform_promo.admin.link') }} {{ (int) ($clicksByChannel['link'] ?? 0) }}</dd></div>
            <div><dt class="text-gray-500 text-xs">{{ __('platform_promo.admin.cols.orders') }}</dt><dd class="text-lg font-semibold">{{ $stats['orders'] ?? 0 }}</dd></div>
            <div><dt class="text-gray-500 text-xs">{{ __('platform_promo.admin.cols.units') }}</dt><dd class="text-lg font-semibold">{{ $stats['units'] ?? 0 }}</dd></div>
            <div><dt class="text-gray-500 text-xs">{{ __('platform_promo.admin.cols.sales') }}</dt><dd class="text-lg font-semibold">{{ \App\Support\Money::format($stats['sales'] ?? 0) }} {{ $cur }}</dd></div>
            <div><dt class="text-gray-500 text-xs">{{ __('platform_promo.admin.cols.fee') }}</dt><dd class="text-lg font-semibold">{{ \App\Support\Money::format($stats['fee'] ?? 0) }} {{ $cur }}</dd></div>
        </dl>

        <div class="table-responsive mt-4">
            <table class="min-w-full text-sm divide-y divide-gray-200">
                <thead class="bg-gray-50"><tr>
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.order') }}</th>
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.product') }}</th>
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.units') }}</th>
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.sales') }}</th>
                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.fee') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $item)
                        <tr>
                            <td class="px-3 py-2">{{ $item->order?->order_number }}</td>
                            <td class="px-3 py-2">{{ localized($item->productVariant?->product, 'name') }}</td>
                            <td class="px-3 py-2">{{ $item->quantity }}</td>
                            <td class="px-3 py-2">{{ \App\Support\Money::format($item->line_subtotal) }} {{ $item->order?->currency }}</td>
                            <td class="px-3 py-2">{{ \App\Support\Money::format($item->platform_promotion_fee) }} {{ $item->order?->currency }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-xs text-gray-500">{{ __('platform_promo.admin.no_orders') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@endsection
