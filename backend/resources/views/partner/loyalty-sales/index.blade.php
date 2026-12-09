@extends('layouts.partner')

@section('title', __('loyalty.vendor_instore.title'))
@section('page-title', __('loyalty.vendor_instore.title'))

@section('content')
    <p class="text-sm text-gray-500 max-w-3xl mb-4">{{ __('loyalty.vendor_instore.intro') }}</p>

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if(! $program?->is_enabled)
        <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3 text-sm">{{ __('loyalty.errors.disabled') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        {{-- 1. Customer --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-3">{{ __('loyalty.vendor_instore.step_customer') }}</h3>

            @if($customerCard)
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-4 text-sm space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-900">{{ $customerCard['masked_name'] }}</span>
                        @if($customerCard['verified'])
                            <span class="text-xs font-semibold text-green-700 bg-green-100 rounded-full px-2 py-0.5">{{ __('loyalty.vendor_instore.verified') }}</span>
                        @else
                            <span class="text-xs font-semibold text-amber-700 bg-amber-100 rounded-full px-2 py-0.5">{{ __('loyalty.vendor_instore.not_verified') }}</span>
                        @endif
                    </div>
                    <div class="text-gray-600" dir="ltr">{{ $customerCard['masked_phone'] }}</div>
                    @if($customerCard['tier'])
                        <div class="text-gray-600">{{ $customerCard['tier'] }} (×{{ $customerCard['tier_multiplier'] }})</div>
                    @endif
                    <div class="text-gray-900 font-medium">{{ __('loyalty.vendor_instore.balance') }}: {{ number_format($customerCard['balance'], 2) }}</div>
                </div>

                @unless($customerCard['verified'])
                    <div class="mt-3 flex flex-wrap items-end gap-2">
                        <form method="POST" action="{{ route('partner.loyalty-sales.otp.send') }}">
                            @csrf
                            <button type="submit" class="border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold px-3 py-2 rounded-xl">{{ __('loyalty.vendor_instore.send_otp') }}</button>
                        </form>
                        <form method="POST" action="{{ route('partner.loyalty-sales.otp.verify') }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required
                                   placeholder="{{ __('loyalty.vendor_instore.otp_code') }}" aria-label="{{ __('loyalty.vendor_instore.otp_code') }}"
                                   class="w-32 rounded-xl border-gray-300 text-sm" dir="ltr">
                            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-3 py-2 rounded-xl">{{ __('loyalty.vendor_instore.verify') }}</button>
                        </form>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">{{ __('loyalty.vendor_instore.otp_hint') }}</p>
                @endunless

                <form method="POST" action="{{ route('partner.loyalty-sales.clear') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-sm text-gray-500 hover:text-gray-700 underline">{{ __('loyalty.vendor_instore.change_customer') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('partner.loyalty-sales.identify') }}" class="space-y-2">
                    @csrf
                    <label for="identifier" class="block text-sm font-medium text-gray-700">{{ __('loyalty.vendor_instore.identifier') }}</label>
                    <input type="text" id="identifier" name="identifier" required autofocus autocomplete="off" dir="ltr"
                           class="w-full rounded-xl border-gray-300 text-sm" value="{{ old('identifier') }}">
                    <p class="text-xs text-gray-500">{{ __('loyalty.vendor_instore.identifier_hint') }}</p>
                    <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-4 py-2 rounded-xl">{{ __('loyalty.vendor_instore.find') }}</button>
                </form>
            @endif
        </div>

        {{-- 2. Sale --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-3">{{ __('loyalty.vendor_instore.step_sale') }}</h3>
            <form method="POST" action="{{ route('partner.loyalty-sales.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">{{ __('loyalty.vendor_instore.amount') }} ({{ $currency }})</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" required value="{{ old('amount') }}"
                           class="w-full rounded-xl border-gray-300 text-sm" dir="ltr" @disabled(! $customerCard)>
                </div>
                @if($customerCard && $program?->is_enabled)
                    <div>
                        <label for="points_to_use" class="block text-sm font-medium text-gray-700">{{ __('loyalty.vendor_instore.points_to_use') }}</label>
                        <input type="number" id="points_to_use" name="points_to_use" step="0.01" min="0" value="{{ old('points_to_use') }}"
                               class="w-full rounded-xl border-gray-300 text-sm" dir="ltr" @disabled(! $customerCard['verified'])>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ $customerCard['verified']
                                ? __('loyalty.vendor_instore.points_hint', ['min' => (float) $program->min_redeem_points, 'pct' => (float) $program->max_redeem_pct])
                                : __('loyalty.vendor_instore.points_need_verification') }}
                        </p>
                    </div>
                @endif
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">{{ __('loyalty.vendor_instore.notes') }}</label>
                    <input type="text" id="notes" name="notes" maxlength="255" value="{{ old('notes') }}" class="w-full rounded-xl border-gray-300 text-sm">
                </div>
                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold px-4 py-2 rounded-xl disabled:opacity-50" @disabled(! $customerCard)>
                    {{ __('loyalty.vendor_instore.complete') }}
                </button>
                @unless($customerCard)
                    <p class="text-xs text-gray-500">{{ __('loyalty.vendor_instore.identify_first') }}</p>
                @endunless
            </form>
        </div>
    </div>

    {{-- Sales list --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-x-auto">
        <h3 class="font-semibold text-gray-800 px-5 pt-5">{{ __('loyalty.vendor_instore.sales') }}</h3>
        @if($sales->isEmpty())
            <div class="p-10 text-center text-sm text-gray-500">{{ __('loyalty.vendor_instore.empty') }}</div>
        @else
            <table class="min-w-full text-sm mt-3">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.sale_number') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.date') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.customer') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.amount') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.points_earned') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.points_redeemed') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('loyalty.vendor_instore.credit') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($sales as $sale)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-gray-800">{{ $sale->sale_number }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $sale->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $sale->customer ? \App\Models\Customer::maskName($sale->customer->name) : '—' }}</td>
                            <td class="px-4 py-3 text-gray-800">{{ number_format($sale->total, 2) }} {{ $sale->currency }}</td>
                            <td class="px-4 py-3 text-green-700">{{ (float) $sale->points_earned ? '+'.number_format($sale->points_earned, 2) : '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">
                                @if((float) $sale->points_redeemed)
                                    {{ number_format($sale->points_redeemed, 2) }} ({{ number_format($sale->points_discount, 2) }} {{ $sale->currency }})
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                @if((float) $sale->vendor_loyalty_credit)
                                    {{ number_format($sale->vendor_loyalty_credit, 2) }} {{ $sale->currency }}
                                    <span class="block text-xs text-gray-500">{{ $sale->vendor_payout_id ? __('loyalty.vendor_instore.credit_paid') : __('loyalty.vendor_instore.credit_pending') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4">{{ $sales->links() }}</div>
        @endif
    </div>
@endsection
