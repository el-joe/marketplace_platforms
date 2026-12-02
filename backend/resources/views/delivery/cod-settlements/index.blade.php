@extends('layouts.delivery')

@section('title', __('delivery.cod.my_cod_payments'))

@section('content')

@php
    /** @var \App\Models\DeliveryAgent $agent */
    $currency = $agent->country?->currency_code
        ?? $agent->zone?->country?->currency_code
        ?? 'AED';

    $statusChipMap = [
        'pending'  => ['class' => 'chip-cod-pending',  'label' => __('delivery.cod.status_pending')],
        'settled'  => ['class' => 'chip-cod-settled',  'label' => __('delivery.cod.status_settled')],
        'disputed' => ['class' => 'chip-cod-disputed', 'label' => __('delivery.cod.status_disputed')],
    ];

    function codAmount(int $amount, string $currency = 'SAR'): string {
        return number_format($amount, 2) . ' ' . $currency;
    }
@endphp

<style>
    /* .chip-cod-* colours moved to resources/css/redesign/delivery.css (light palette, same class names) */

    [dir="rtl"] { direction: rtl; text-align: right; }

    .settlement-row { cursor: pointer; }
    .delivery-rows  { display: none; }
    .delivery-rows.open { display: table-row-group; }
</style>

<div dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-5">

    {{-- ── Page Title ───────────────────────────────────────────────────────── --}}
    <div class="flex items-center gap-3 mb-1">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-green-50 text-green-600"><svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg></span>
        <div>
            <h1 class="text-lg font-bold">{{ __('delivery.cod.my_cod_payments') }}</h1>
            <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.cod.settlements_subtitle') }}</p>
        </div>
    </div>

    {{-- ── Current Period Summary ───────────────────────────────────────────── --}}
    <div class="d-card space-y-3">
        <div class="flex items-center justify-between">
            <p class="text-sm font-bold text-gray-700">{{ __('delivery.cod.current_period_today') }}</p>
            <span class="chip chip-cod-pending text-xs">{{ __('delivery.cod.status_pending') }}</span>
        </div>

        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-gray-50 rounded-xl p-3">
                <p class="text-base font-bold text-gray-900">{{ codAmount($currentCodTotal, $currency) }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.cod.total_collected') }}</p>
            </div>
            <div class="bg-gray-50 rounded-xl p-3">
                <p class="text-base font-bold text-green-600">{{ codAmount($currentEarningsTotal, $currency) }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.cod.earned_fees') }}</p>
            </div>
            <div class="bg-gray-50 rounded-xl p-3">
                <p class="text-base font-bold {{ $currentNetOwed > 0 ? 'text-amber-600' : 'text-gray-500' }}">
                    {{ codAmount($currentNetOwed, $currency) }}
                </p>
                <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.cod.net_owed') }}</p>
            </div>
        </div>

        @if($currentPeriodAssignments->isNotEmpty())
            <div class="border-t border-gray-100 pt-3">
                <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('delivery.cod.deliveries_today') }}</p>
                <div class="space-y-2">
                    @foreach($currentPeriodAssignments as $a)
                        <div class="flex items-center justify-between text-sm bg-gray-50 rounded-lg px-3 py-2">
                            <div>
                                <p class="font-semibold">#{{ $a->subOrder?->sub_order_number ?? $a->id }}</p>
                                <p class="text-xs text-gray-500">{{ $a->delivered_at?->format('H:i') }}</p>
                            </div>
                            <p class="font-bold text-amber-700">{{ codAmount($a->cod_amount_collected, $currency) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-center text-xs text-gray-500 py-2">{{ __('delivery.cod.no_cod_deliveries_today') }}</p>
        @endif
    </div>

    {{-- ── Settlements History ──────────────────────────────────────────────── --}}
    <div>
        <h2 class="d-section-title mb-3">{{ __('delivery.cod.settlements_history') }}</h2>

        @forelse($settlements as $settlement)
            @php
                $chip = $statusChipMap[$settlement->status->value] ?? ['class' => 'chip-cod-pending', 'label' => $settlement->status->label()];
            @endphp

            <div class="d-card mb-3" x-data="{ open: false }">

                {{-- Settlement header row --}}
                <button type="button"
                        class="w-full flex items-start justify-between gap-2 text-start"
                        @click="open = !open">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="chip {{ $chip['class'] }} text-xs">{{ $chip['label'] }}</span>
                            <span class="text-xs text-gray-500">
                                {{ $settlement->period_start->format('Y/m/d') }}
                                —
                                {{ $settlement->period_end->format('Y/m/d') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center mt-3">
                            <div>
                                <p class="text-sm font-bold text-gray-900">{{ codAmount($settlement->total_cod_collected, $currency) }}</p>
                                <p class="text-xs text-gray-500">{{ __('delivery.cod.total_collected') }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-green-600">{{ codAmount($settlement->total_earnings_owed, $currency) }}</p>
                                <p class="text-xs text-gray-500">{{ __('delivery.cod.earned_fees') }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-bold {{ $settlement->net_to_remit > 0 ? 'text-amber-600' : 'text-gray-500' }}">
                                    {{ codAmount($settlement->net_to_remit, $currency) }}
                                </p>
                                <p class="text-xs text-gray-500">{{ __('delivery.cod.net_owed') }}</p>
                            </div>
                        </div>
                    </div>

                    <svg class="w-4 h-4 text-gray-500 flex-shrink-0 mt-1 transition-transform duration-200"
                         :class="{ 'rotate-180': open }"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>

                {{-- Delivery breakdown --}}
                <div x-show="open" x-collapse class="border-t border-gray-100 mt-3 pt-3 space-y-2">
                    <p class="text-xs font-semibold text-gray-500 mb-2">{{ __('delivery.cod.settlements_included') }}</p>

                    @forelse($settlement->assignments as $a)
                        <div class="flex items-center justify-between text-sm bg-gray-50 rounded-lg px-3 py-2">
                            <div>
                                <p class="font-semibold">#{{ $a->subOrder?->sub_order_number ?? $a->id }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ $a->delivered_at?->format('Y/m/d H:i') ?? '—' }}
                                </p>
                            </div>
                            <p class="font-bold text-amber-700">
                                {{ codAmount($a->cod_amount_collected ?? 0, $currency) }}
                            </p>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 text-center py-2">{{ __('delivery.cod.no_linked_deliveries') }}</p>
                    @endforelse

                    @if($settlement->status === \App\Enums\DeliveryAgentCodSettlementStatus::Pending && $settlement->net_to_remit > 0)
                        <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-xs leading-relaxed">
                            {{ __('delivery.cod.please_remit') }}
                            <span class="font-bold">{{ codAmount($settlement->net_to_remit, $currency) }}</span>
                            {{ __('delivery.cod.to_supervisor') }}
                        </div>
                    @endif
                </div>

            </div>
        @empty
            <div class="d-card text-center py-10">
                <span class="mx-auto mb-3 flex size-14 items-center justify-center rounded-full bg-green-50 text-green-600" aria-hidden="true"><svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08M15.75 18H5.625c-.621 0-1.125-.504-1.125-1.125V8.25c0-.621.504-1.125 1.125-1.125H8.25m7.5 10.875V9.375c0-.621-.504-1.125-1.125-1.125H8.25"/></svg></span>
                <p class="font-semibold text-gray-700">{{ __('delivery.cod.no_settlements_yet') }}</p>
                <p class="text-sm text-gray-500 mt-1">{{ __('delivery.cod.settlements_will_appear_here') }}</p>
            </div>
        @endforelse

        {{ $settlements->links() }}
    </div>

</div>

@endsection
