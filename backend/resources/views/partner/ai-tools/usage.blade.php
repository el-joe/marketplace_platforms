@extends('layouts.partner')

@section('title', __('ai.cost_share.title'))
@section('page-title', __('ai.cost_share.title'))

@section('content')
<div class="p-6 space-y-6">
    <div>
        <h1 class="text-xl font-bold text-gray-900">{{ __('ai.cost_share.title') }}</h1>
        <p class="text-sm text-gray-500 mt-0.5">{{ __('ai.cost_share.subtitle') }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border p-4">
            <p class="text-xs text-gray-500">{{ __('ai.cost_share.free_left') }}</p>
            <p class="text-2xl font-bold text-gray-900">{{ $freeLeft }} <span class="text-sm font-normal text-gray-500">/ {{ $freeMonthly }}</span></p>
        </div>
        <div class="bg-white rounded-2xl border p-4">
            <p class="text-xs text-gray-500">{{ __('ai.cost_share.paid_uses') }}</p>
            <p class="text-2xl font-bold text-gray-900">{{ $month['uses'] }}
                @if($rule['usage_cap'] > 0)<span class="text-sm font-normal text-gray-500">/ {{ $rule['usage_cap'] }}</span>@endif
            </p>
        </div>
        <div class="bg-white rounded-2xl border p-4">
            <p class="text-xs text-gray-500">{{ __('ai.cost_share.charges_month') }}</p>
            <p class="text-2xl font-bold text-gray-900">
                @forelse($month['amounts'] as $currency => $amount)
                    <span class="block">{{ \App\Support\Money::formatIn($amount, $currency) }} {{ $currency }}</span>
                @empty
                    0
                @endforelse
            </p>
        </div>
        <div class="bg-white rounded-2xl border p-4">
            <p class="text-xs text-gray-500">{{ __('ai.cost_share.spend_cap') }}</p>
            <p class="text-2xl font-bold text-gray-900">
                {{ $rule['spend_cap_usd'] > 0 ? '$'.\App\Support\Money::format($month['spend_usd']).' / $'.\App\Support\Money::format($rule['spend_cap_usd']) : __('ai.cost_share.unlimited') }}
            </p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border p-5 space-y-1 text-sm text-gray-700">
        <h2 class="font-semibold text-gray-900">{{ __('ai.cost_share.rule_title') }}</h2>
        <p>{{ __('ai.cost_share.rule_'.$rule['mode'], ['percent' => \App\Support\Money::format($rule['percent']), 'amount' => \App\Support\Money::format($rule['fixed_per_use'])]) }}</p>
        @if($rule['mode'] !== 'none')
            <p>{{ __('ai.cost_share.usage_cap_label') }}: {{ $rule['usage_cap'] > 0 ? $rule['usage_cap'] : __('ai.cost_share.unlimited') }}</p>
            <p class="text-gray-500">{{ __('ai.cost_share.payout_note') }}</p>
        @endif
    </div>

    <div class="bg-white rounded-2xl border p-5 space-y-4">
        <h2 class="font-semibold text-gray-900">{{ __('ai.cost_share.charges_title') }}</h2>
        @if($charges->isEmpty())
            <p class="text-sm text-gray-500">{{ __('ai.cost_share.no_charges') }}</p>
        @else
            <div class="table-responsive">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>{{ __('common.date') }}</th>
                            <th>{{ __('ai.cost_share.feature') }}</th>
                            <th>{{ __('ai.cost_share.basis') }}</th>
                            <th>{{ __('common.amount') }}</th>
                            <th>{{ __('common.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($charges as $charge)
                            <tr>
                                <td>{{ $charge->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ __('ai.cost_share.features.'.$charge->feature) }}</td>
                                <td>{{ $charge->mode === 'percent' ? \App\Support\Money::format($charge->rate).'%' : '$'.\App\Support\Money::format($charge->rate) }}</td>
                                <td>{{ \App\Support\Money::formatIn($charge->amount, $charge->currency) }} {{ $charge->currency }}</td>
                                <td>{{ __('ai.cost_share.status_'.$charge->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $charges->links() }}
        @endif
    </div>
</div>
@endsection
