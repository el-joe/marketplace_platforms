@extends('layouts.pos')
@section('title', __('pos.nav.today'))
@section('content')
<div class="bg-white rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,.08)] p-4">
    <div class="flex items-center justify-between mb-3">
        <h1 class="text-lg font-black">{{ __('pos.sales.today_title') }}</h1>
        <a href="{{ route('pos.home') }}" class="h-10 px-4 leading-10 rounded-[10px] bg-primary-600 text-white text-sm font-bold">{{ __('pos.sale.new_sale') }}</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-500">
                <tr class="border-b border-gray-200">
                    <th class="text-start py-2">{{ __('pos.sales.number') }}</th>
                    <th class="text-start py-2">{{ __('pos.sales.time') }}</th>
                    <th class="text-start py-2">{{ __('pos.sales.cashier') }}</th>
                    <th class="text-start py-2">{{ __('pos.sale.customer') }}</th>
                    <th class="text-end py-2">{{ __('pos.sale.total') }}</th>
                    <th class="text-center py-2">{{ __('pos.sales.points') }}</th>
                    <th class="text-center py-2">{{ __('pos.sales.status') }}</th>
                    <th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($sales as $sale)
                <tr class="border-b border-gray-100" x-data="posSaleActions(@js(['void' => route('pos.sales.void', $sale), 'sendReceipt' => route('pos.sales.send-receipt', $sale)]))">
                    <td class="py-3 font-semibold" dir="ltr">{{ $sale->sale_number }}</td>
                    <td class="py-3">{{ $sale->created_at->format('H:i') }}</td>
                    <td class="py-3">{{ $sale->staff?->name }}</td>
                    <td class="py-3">{{ $sale->customer ? \App\Models\Customer::maskName($sale->customer->name) : '—' }}</td>
                    <td class="py-3 text-end font-bold whitespace-nowrap">{{ \App\Support\Money::format($sale->total) }} {{ $sale->currency }}</td>
                    <td class="py-3 text-center whitespace-nowrap">@if($sale->points_earned > 0)<span class="text-[#38AE04]">+{{ number_format($sale->points_earned) }}</span>@endif @if($sale->points_redeemed > 0)<span class="text-[#E12413]">−{{ number_format($sale->points_redeemed) }}</span>@endif</td>
                    <td class="py-3 text-center"><span class="text-xs px-2 py-0.5 rounded-full {{ $sale->status === 'completed' ? 'bg-[#EFFDF2] text-[#226b02]' : ($sale->status === 'voided' ? 'bg-red-50 text-[#E12413]' : 'bg-[#FFF4EC] text-[#973414]') }}">{{ __('pos.sale_statuses.'.$sale->status) }}</span></td>
                    <td class="py-3">
                        <div class="flex gap-1 justify-end flex-wrap">
                            <a href="{{ route('pos.sales.receipt', $sale) }}" class="h-9 px-3 leading-9 rounded-lg border border-gray-200 text-xs">{{ __('pos.receipt.view') }}</a>
                            @if($sale->customer_id)<button type="button" :disabled="busy" @click="sendReceipt()" class="h-9 px-3 rounded-lg border border-gray-200 text-xs">{{ __('pos.receipt.send') }}</button>@endif
                            @if(in_array($sale->status, ['completed', 'partially_refunded']))<a href="{{ route('pos.sales.refund-form', $sale) }}" class="h-9 px-3 leading-9 rounded-lg border border-brand-coral text-brand-coral text-xs">{{ __('pos.refund.button') }}</a>@endif
                            @if($sale->status === 'completed' && $shift && $sale->store_shift_id === $shift->id)<button type="button" :disabled="busy" @click="voidSale()" class="h-9 px-3 rounded-lg border border-[#E12413] text-[#E12413] text-xs">{{ __('pos.sales.void') }}</button>@endif
                        </div>
                        <p x-show="message" x-text="message" class="text-xs text-primary-600 mt-1 text-end"></p>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-gray-500">{{ __('pos.sales.none') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $sales->links() }}</div>
</div>
@endsection
