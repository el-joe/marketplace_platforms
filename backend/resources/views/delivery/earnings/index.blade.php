@extends('layouts.delivery')

@section('title', __('delivery.earnings.title'))

@section('content')

    @php
        /** @var \App\Models\DeliveryAgent $agent */
        $pendingCents = $earnings->where('status', \App\Enums\DeliveryAgentEarningStatus::Pending)->sum('amount');
        $paidCents = $earnings->where('status', \App\Enums\DeliveryAgentEarningStatus::Paid)->sum('amount');
        $earningTypeColors = [
            'base_fee' => 'chip-accepted',
            'cod_handling' => 'chip-picked_up',
            'bonus' => 'chip-delivered',
            'tip' => 'chip-delivered',
            'deduction' => 'chip-failed',
        ];
    @endphp

    {{-- ── Cash in Hand (COD Liability) ───────────────────────────────────────── --}}
    @if($cashInHandCents > 0)
        <div class="d-card mb-4 border border-red-200 bg-red-50">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center shrink-0">
                    <span class="text-red-600"><svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg></span>
                </div>
                <div class="flex-1">
                    <p class="text-xs font-bold text-red-600 uppercase tracking-wider mb-0.5">{{ __('delivery.cod.cash_in_custody') }}</p>
                    <p class="text-2xl font-extrabold text-red-700 tabular" dir="ltr">{{ number_format($cashInHandCents, 2) }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ __('delivery.cod.must_remit') }} — {{ __('delivery.cod.must_remit_hint') }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Balance Cards ────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 gap-3 mb-5">
        <div class="d-card text-center py-5 border border-amber-200">
            <p class="text-xs font-bold text-amber-600 uppercase tracking-wider mb-1">{{ __('delivery.earnings.pending') }}</p>
            <p class="text-2xl font-extrabold text-amber-700">{{ number_format($pendingCents, 2) }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.earnings.awaiting_approval') }}</p>
        </div>
        <div class="d-card text-center py-5 border border-green-200">
            <p class="text-xs font-bold text-green-600 uppercase tracking-wider mb-1">{{ __('delivery.earnings.paid') }}</p>
            <p class="text-2xl font-extrabold text-green-700">{{ number_format($paidCents, 2) }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.earnings.total_received') }}</p>
        </div>
    </div>

    {{-- ── Recent Earnings ──────────────────────────────────────────────────────── --}}
    <h2 class="d-section-title mb-3">{{ __('delivery.earnings.earning_history') }}</h2>

    @if($earnings->isNotEmpty())
        <div class="space-y-2 mb-5">
            @foreach($earnings as $earning)
                @php
                    $chipClass = $earningTypeColors[$earning->earning_type] ?? 'chip-assigned';
                @endphp
                <div class="d-card flex items-center justify-between">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="chip {{ $chipClass }}">{{ __('delivery.earnings.' . $earning->earning_type) }}</span>
                        </div>
                        @if($earning->deliveryAssignment?->subOrder?->sub_order_number)
                            <p class="text-xs text-gray-500">#{{ $earning->deliveryAssignment->subOrder->sub_order_number }}</p>
                        @endif
                        <p class="text-xs text-gray-500">{{ $earning->created_at->format('d M Y') }}</p>
                    </div>
                    <div class="text-end ms-3 flex-shrink-0">
                        <p class="font-bold {{ $earning->earning_type === 'deduction' ? 'text-red-600' : 'text-green-600' }}">
                            {{ $earning->earning_type === 'deduction' ? '-' : '+' }}{{ number_format($earning->amount, 2) }}
                        </p>
                        <span
                            class="chip {{ $earning->status === \App\Enums\DeliveryAgentEarningStatus::Paid ? 'chip-delivered' : ($earning->status === \App\Enums\DeliveryAgentEarningStatus::Cancelled ? 'chip-failed' : 'chip-assigned') }} text-xs">
                            {{ $earning->status->label() }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($earnings->hasPages())
            <div class="flex justify-center gap-4 text-sm mb-6">
                @if($earnings->onFirstPage())
                    <span class="text-gray-400">{{ __('delivery.earnings.previous') }}</span>
                @else
                    <a href="{{ $earnings->previousPageUrl() }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700">{{ __('delivery.earnings.previous') }}</a>
                @endif
                <span class="text-gray-500">{{ __('delivery.earnings.page') }} {{ $earnings->currentPage() }}</span>
                @if($earnings->hasMorePages())
                    <a href="{{ $earnings->nextPageUrl() }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700">{{ __('delivery.earnings.next') }}</a>
                @else
                    <span class="text-gray-400">{{ __('delivery.earnings.next') }}</span>
                @endif
            </div>
        @endif
    @else
        <div class="d-card text-center py-12 mb-4">
            <span class="mx-auto mb-3 flex size-14 items-center justify-center rounded-full bg-green-50 text-green-600" aria-hidden="true"><svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/></svg></span>
            <p class="font-semibold text-gray-700">{{ __('delivery.earnings.no_earnings_yet') }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ __('delivery.earnings.complete_deliveries_to_earn') }}</p>
        </div>
    @endif

    {{-- ── Payout History ───────────────────────────────────────────────────────── --}}
    @if($payouts->isNotEmpty())
        <h2 class="d-section-title mb-3">{{ __('delivery.earnings.payout_history') }}</h2>
        <div class="space-y-2 mb-6">
            @foreach($payouts as $payout)
                @php
                    $payoutChip = match ($payout->status) {
                        \App\Enums\DeliveryAgentPayoutStatus::Paid => 'chip-delivered',
                        \App\Enums\DeliveryAgentPayoutStatus::Approved => 'chip-accepted',
                        \App\Enums\DeliveryAgentPayoutStatus::Failed => 'chip-failed',
                        default => 'chip-assigned',
                    };
                @endphp
                <div class="d-card flex items-center justify-between">
                    <div>
                        <p class="text-xs font-mono text-gray-500">{{ $payout->payout_number }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $payout->period_start }} – {{ $payout->period_end }}
                            · {{ $payout->total_deliveries }} {{ __('delivery.earnings.deliveries') }}
                        </p>
                    </div>
                    <div class="text-end ms-3 flex-shrink-0">
                        <p class="font-bold text-gray-900 tabular">{{ number_format($payout->net_amount, 2) }}</p>
                        <span class="chip {{ $payoutChip }}">{{ $payout->status->label() }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
