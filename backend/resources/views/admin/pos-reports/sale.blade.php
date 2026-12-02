@extends('layouts.admin')
@section('title', $sale->sale_number)
@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-gray-900" dir="ltr">{{ $sale->sale_number }}</h1>
    <a href="{{ route('admin.pos-reports.index') }}" class="btn btn-secondary btn-sm">{{ __('loyalty.admin.back') }}</a>
</div>
<div class="grid lg:grid-cols-3 gap-4">
    <x-card :title="__('pos.sale.items')" class="lg:col-span-2" padding="none">
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-100">
            @foreach($sale->items as $item)
                <tr>
                    <td class="px-4 py-2">{{ $item->description }} @if($item->is_manual)<x-badge color="warning">{{ __('pos.sale.manual') }}</x-badge>@endif<div class="text-xs text-gray-500">{{ $item->sku }}</div></td>
                    <td class="px-4 py-2 text-center">{{ $item->qty }}@if($item->refunded_qty) <span class="text-danger-600">(−{{ $item->refunded_qty }})</span>@endif</td>
                    <td class="px-4 py-2 text-end">{{ \App\Support\Money::format($item->unit_price) }}</td>
                    <td class="px-4 py-2 text-end font-semibold">{{ \App\Support\Money::format($item->line_total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-card>
    <x-card :title="__('loyalty.admin.reports.details')">
        <dl class="text-sm space-y-2">
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('loyalty.admin.reports.store') }}</dt><dd>{{ $sale->store->localizedName() }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sales.cashier') }}</dt><dd>{{ $sale->staff?->name }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sale.customer') }}</dt><dd>@if($sale->customer)<a href="{{ route('admin.customers.loyalty', $sale->customer) }}" class="text-primary-600 hover:underline">{{ $sale->customer->name }}</a> <span class="text-xs text-gray-500">({{ __('loyalty.admin.reports.via.'.$sale->customer_identified_via) }})</span>@else — @endif</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sales.status') }}</dt><dd>{{ __('pos.sale_statuses.'.$sale->status) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sale.total') }}</dt><dd class="font-semibold">{{ \App\Support\Money::format($sale->total) }} {{ $sale->currency }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sale.vat_included') }}</dt><dd>{{ \App\Support\Money::format($sale->tax_total) }}</dd></div>
            @foreach($sale->payments as $payment)
                <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.methods.'.$payment->method) }}</dt><dd>{{ \App\Support\Money::format($payment->amount) }} {{ $payment->reference && $payment->method === 'card' ? '('.$payment->reference.')' : '' }}</dd></div>
            @endforeach
            <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sales.points') }}</dt><dd>+{{ number_format($sale->points_earned) }} / −{{ number_format($sale->points_redeemed) }}</dd></div>
            @if($sale->void_reason)<div><dt class="text-gray-500">{{ __('loyalty.admin.reports.note') }}</dt><dd>{{ $sale->void_reason }}</dd></div>@endif
            @foreach($sale->refunds as $refund)
                <div class="flex justify-between"><dt class="text-gray-500">{{ $refund->refund_number }}</dt><dd>−{{ \App\Support\Money::format($refund->amount) }} ({{ $refund->reason }})</dd></div>
            @endforeach
        </dl>
    </x-card>
</div>
@endsection
