@extends('layouts.partner')

@section('title', __('partner.dashboard.title'))
@section('page-title', __('partner.dashboard.title'))

@push('scripts')
    @vite('resources/js/partner/dashboard.js')
    @php
        $data = collect(range(6, 0))->mapWithKeys(fn($i) => [now()->subDays($i)->format('Y-m-d') => 0])
            ->merge($stats['revenue_chart']->pluck('total', 'date'))
            ->map(fn($v) => round($v, 2));

    @endphp
    <script>
        window.DASHBOARD = {
            revenueChart: @json($data),
        };
    </script>
@endpush

@section('content')
    {{-- M2-17: campaign popup on every dashboard open --}}
    @include('shared.promotions.campaign-popup', ['popupsUrl' => route('partner.campaign-popups.index')])

    {{-- SLA urgent alert --}}
    @if($stats['sla_urgent'] > 0)
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 flex flex-wrap sm:flex-nowrap items-center gap-3" role="alert">
            <span class="w-10 h-10 rounded-lg bg-red-100 text-red-600 inline-flex items-center justify-center shrink-0">
                <x-heroicon name="exclamation-triangle" class="w-5 h-5" />
            </span>
            <div class="flex-1 min-w-48">
                <p class="font-semibold text-red-800">{{ __('partner.dashboard.sla_urgent_orders', ['count' => $stats['sla_urgent']]) }}</p>
                <p class="text-sm text-red-600">{{ __('partner.dashboard.sla_urgent_message') }}</p>
            </div>
            @if(Route::has('partner.orders.index'))
                <a href="{{ route('partner.orders.index', ['sla_urgent' => 1]) }}"
                    class="btn-danger btn-sm shrink-0">
                    {{ __('partner.dashboard.view_urgent_orders') }}
                </a>
            @endif
        </div>
    @endif

    @php $currency = auth()->guard('vendor')->user()->vendor?->country?->currency_code ?? '' @endphp

    {{-- KPI Cards Row 1 --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-3 sm:mb-4">
        <x-partner-stat-card :title="__('partner.dashboard.revenue_month')" :value="number_format($stats['revenue_month'], 2)" :suffix="$currency"
            icon="banknotes" color="green" />

        <x-partner-stat-card :title="__('partner.dashboard.orders_today')" :value="$stats['orders_today']" icon="shopping-cart" color="blue" />

        <x-partner-stat-card :title="__('partner.dashboard.pending_orders')" :value="$stats['pending_orders']" icon="clock"
            :color="$stats['pending_orders'] > 0 ? 'warning' : 'gray'" :link="Route::has('partner.orders.index') ? route('partner.orders.index', ['status' => 'placed']) : null" />

        <x-partner-stat-card :title="__('partner.dashboard.pending_payout')" :value="number_format($stats['pending_payout'], 2)" :suffix="$currency"
            icon="wallet" color="primary" />
    </div>

    {{-- KPI Cards Row 2 --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <x-partner-stat-card :title="__('partner.dashboard.low_stock_products')" :value="$stats['low_stock']" icon="exclamation-triangle"
            :color="$stats['low_stock'] > 0 ? 'warning' : 'success'" :link="Route::has('partner.inventory.low-stock') ? route('partner.inventory.low-stock') : null" />

        <x-partner-stat-card :title="__('partner.dashboard.open_disputes')" :value="$stats['open_disputes']" icon="scale"
            :color="$stats['open_disputes'] > 0 ? 'danger' : 'gray'" />

        <x-partner-stat-card :title="__('partner.dashboard.store_rating')" :value="number_format($stats['rating_avg'], 1)" suffix="/ 5" icon="star"
            color="yellow" />

        <x-partner-stat-card :title="__('partner.dashboard.active_strikes')" :value="$stats['active_strikes']" icon="shield-exclamation"
            :color="$stats['active_strikes'] > 0 ? 'danger' : 'success'" />
    </div>

    {{-- Charts + Quick Actions --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

        {{-- Revenue chart (2/3) --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-900">{{ __('partner.dashboard.revenue_last_7_days') }}</h3>
                <span class="text-xs font-medium text-gray-500 bg-gray-100 rounded-full px-2 py-0.5">{{ $currency }}</span>
            </div>
            <div class="relative h-64">
                <canvas id="revenue-chart" height="200"></canvas>
            </div>
        </div>

        {{-- Quick actions (1/3) --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="text-base font-semibold text-gray-900 mb-3">{{ __('partner.dashboard.quick_actions') }}</h3>
            <div class="space-y-1">
                @if(Route::has('partner.orders.index'))
                    <a href="{{ route('partner.orders.index', ['status' => 'placed']) }}"
                        class="group flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center shrink-0">
                            <x-heroicon name="shopping-cart" class="w-5 h-5 text-primary-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800">{{ __('partner.dashboard.process_orders') }}</p>
                            <p class="text-xs text-gray-500">{{ __('partner.dashboard.new_orders_count', ['count' => $stats['pending_orders']]) }}</p>
                        </div>
                    </a>
                @endif
                @if(Route::has('partner.listings.create'))
                    <a href="{{ route('partner.listings.create') }}"
                        class="group flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center shrink-0">
                            <x-heroicon name="plus" class="w-5 h-5 text-primary-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800">{{ __('partner.dashboard.add_product') }}</p>
                            <p class="text-xs text-gray-500">{{ __('partner.dashboard.new_listing') }}</p>
                        </div>
                    </a>
                @endif
                @if(Route::has('partner.inventory.index'))
                    <a href="{{ route('partner.inventory.index') }}"
                        class="group flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center shrink-0">
                            <x-heroicon name="cube" class="w-5 h-5 text-primary-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800">{{ __('partner.dashboard.update_inventory') }}</p>
                            <p class="text-xs text-gray-500">{{ __('partner.dashboard.low_stock_count', ['count' => $stats['low_stock']]) }}</p>
                        </div>
                    </a>
                @endif
                @if(auth('vendor')->user()?->vendor?->isProductVendor() && auth('vendor')->user()?->can('marketer_campaigns.view'))
                    {{-- NW-19: shortcut to the open affiliate market (publish an offer, see who claimed it). --}}
                    <a href="{{ route('partner.offers-market.index') }}"
                        class="group flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center shrink-0">
                            <x-heroicon name="gift" class="w-5 h-5 text-primary-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800">{{ __('affiliate_pool.partner.button') }}</p>
                            <p class="text-xs text-gray-500">{{ __('affiliate_pool.partner.dashboard_hint') }}</p>
                        </div>
                    </a>
                @endif
                @if(Route::has('partner.payouts.index'))
                    <a href="{{ route('partner.payouts.index') }}"
                        class="group flex items-center gap-3 p-2.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-10 h-10 bg-primary-50 rounded-lg flex items-center justify-center shrink-0">
                            <x-heroicon name="banknotes" class="w-5 h-5 text-primary-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800">{{ __('partner.dashboard.pending_payout') }}</p>
                            <p class="text-xs text-gray-500">{{ number_format($stats['pending_payout'], 2) }} {{ $currency }}
                                {{ __('partner.dashboard.pending_amount') }}</p>
                        </div>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Recent orders --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-semibold text-gray-900">{{ __('partner.dashboard.recent_orders') }}</h3>
            @if(Route::has('partner.orders.index'))
                <a href="{{ route('partner.orders.index') }}" class="text-sm font-medium text-primary-600 hover:text-primary-700 hover:underline">
                    {{ __('partner.dashboard.view_all') }}
                </a>
            @endif
        </div>

        @if($stats['recent_orders']->isEmpty())
            <x-empty-state icon="shopping-cart" :title="__('partner.dashboard.no_orders_yet')" class="py-10" />
        @else
            <div class="table-responsive">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>{{ __('partner.dashboard.order_number') }}</th>
                            <th>{{ __('common.status') }}</th>
                            <th>{{ __('common.amount') }}</th>
                            <th>{{ __('partner.dashboard.ship_deadline') }}</th>
                            <th>{{ __('common.date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['recent_orders'] as $subOrder)
                            <tr>
                                <td>
                                    @if(Route::has('partner.orders.show'))
                                        <a href="{{ route('partner.orders.show', $subOrder->sub_order_number) }}"
                                            class="text-primary-600 hover:underline font-mono text-xs">
                                            {{ $subOrder->sub_order_number }}
                                        </a>
                                    @else
                                        <span class="font-mono text-xs text-gray-600">{{ $subOrder->sub_order_number }}</span>
                                    @endif
                                </td>
                                <td>
                                    <x-status-badge :status="$subOrder->status->value" />
                                </td>
                                <td class="pn-num font-medium text-gray-900">
                                    {{ number_format($subOrder->vendor_payout, 2) }}
                                    <span class="text-xs text-gray-400">{{ $currency }}</span>
                                </td>
                                <td>
                                    @if($subOrder->sla_ship_deadline)
                                        <span @class([
                                            'text-xs',
                                            'text-red-600 font-semibold' => now()->gt($subOrder->sla_ship_deadline),
                                            'text-orange-500 font-medium' => !now()->gt($subOrder->sla_ship_deadline) && now()->addHours(2)->gt($subOrder->sla_ship_deadline),
                                            'text-gray-500' => !now()->addHours(2)->gt($subOrder->sla_ship_deadline),
                                        ])>
                                            {{ vendor_tz($subOrder->sla_ship_deadline)?->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-gray-400 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="pn-num text-gray-500 text-xs">
                                    {{ vendor_tz($subOrder->created_at)?->format('M d, H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

@endsection