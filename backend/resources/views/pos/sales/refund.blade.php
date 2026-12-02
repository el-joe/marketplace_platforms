@extends('layouts.pos')
@section('title', __('pos.refund.title'))
@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,.08)] p-5"
     x-data="posRefund(@js(['url' => route('pos.sales.refund', $sale), 'quantities' => $sale->items->mapWithKeys(fn ($i) => [$i->id => 0])]))">
    <h1 class="text-lg font-black">{{ __('pos.refund.title') }} <span dir="ltr">{{ $sale->sale_number }}</span></h1>
    <p class="text-sm text-gray-500 mb-4">{{ __('pos.refund.hint') }}</p>
    <table class="w-full text-sm mb-4">
        <thead class="text-xs text-gray-500"><tr class="border-b border-gray-200"><th class="text-start py-2">{{ __('pos.sale.product') }}</th><th class="py-2">{{ __('pos.refund.sold') }}</th><th class="py-2">{{ __('pos.refund.qty') }}</th></tr></thead>
        <tbody>
        @foreach($sale->items as $item)
            <tr class="border-b border-gray-100">
                <td class="py-2">{{ $item->description }}<div class="text-xs text-gray-500">{{ \App\Support\Money::format($item->line_total) }} {{ $sale->currency }}</div></td>
                <td class="py-2 text-center">{{ $item->qty }}@if($item->refunded_qty) <span class="text-xs text-[#E12413]">(−{{ $item->refunded_qty }})</span>@endif</td>
                <td class="py-2 text-center"><input type="number" min="0" max="{{ $item->refundableQty() }}" x-model.number="quantities['{{ $item->id }}']" @disabled($item->refundableQty() === 0) class="w-20 h-10 border border-gray-200 rounded-lg text-center" dir="ltr"></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="flex gap-2 mb-3">
        @foreach(['cash', 'card'] as $method)
            <button type="button" @click="method = '{{ $method }}'" :class="method === '{{ $method }}' ? 'bg-primary-50 border-primary-600 text-primary-600' : 'border-gray-200'" class="flex-1 h-10 rounded-full border text-sm font-semibold">{{ __('pos.methods.'.$method) }}</button>
        @endforeach
    </div>
    @if($sale->points_discount > 0)<p class="text-xs text-gray-500 mb-2">{{ __('pos.refund.points_note') }}</p>@endif
    <textarea x-model="reason" rows="2" maxlength="500" placeholder="{{ __('pos.refund.reason') }}" class="w-full border border-gray-200 rounded-[10px] px-3 py-2 mb-3"></textarea>
    <p x-show="error" x-text="error" class="text-sm text-[#E12413] mb-2"></p>
    <p x-show="message" x-text="message" class="text-sm text-[#38AE04] mb-2"></p>
    <div class="grid grid-cols-2 gap-2">
        <a href="{{ route('pos.sales.index') }}" class="h-12 leading-[3rem] text-center rounded-[10px] border border-gray-200">{{ __('pos.cancel') }}</a>
        <button type="button" @click="submit()" :disabled="busy || !reason" class="h-12 rounded-[10px] bg-brand-coral disabled:opacity-50 text-white font-bold">{{ __('pos.refund.button') }}</button>
    </div>
</div>
@endsection
