@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('pos.receipt.title') }} {{ $sale->sale_number }}</title>
    <style>
        body{font-family:'Cairo',Tahoma,sans-serif;background:#F3F4F8;margin:0;color:#0E0E0E}
        .paper{width:80mm;max-width:100%;margin:16px auto;background:#fff;padding:12px 10px;font-size:12px;box-sizing:border-box}
        .c{text-align:center}.b{font-weight:700}.muted{color:#7E859B}.row{display:flex;justify-content:space-between;gap:8px}
        hr{border:0;border-top:1px dashed #999;margin:8px 0} table{width:100%;border-collapse:collapse} td{padding:2px 0;vertical-align:top}
        .end{text-align:end}.big{font-size:16px}.void{color:#E12413;border:2px solid #E12413;padding:2px 6px;display:inline-block;margin-top:4px}
        .actions{width:80mm;max-width:100%;margin:0 auto 16px;display:flex;gap:8px}.actions a,.actions button{flex:1;height:40px;border-radius:10px;border:1px solid #06807F;background:#fff;color:#06807F;font-weight:700;text-align:center;line-height:40px;text-decoration:none;font-family:inherit;cursor:pointer}
        @media print{body{background:#fff}.paper{margin:0;width:80mm}.actions{display:none}@page{size:80mm auto;margin:0}}
    </style>
</head>
<body>
<div class="paper">
    <div class="c b big">{{ __('pos.brand') }} — {{ $sale->store->localizedName() }}</div>
    @if($sale->store->receiptText('header'))<div class="c">{{ $sale->store->receiptText('header') }}</div>@endif
    @if($sale->store->address_text)<div class="c muted">{{ $sale->store->address_text }}</div>@endif
    @if($sale->store->tax_registration_no)<div class="c muted">{{ __('pos.receipt.trn') }}: {{ $sale->store->tax_registration_no }}</div>@endif
    <hr>
    <div class="row"><span>{{ __('pos.receipt.number') }}</span><span class="b" dir="ltr">{{ $sale->sale_number }}</span></div>
    <div class="row"><span>{{ __('pos.receipt.date') }}</span><span dir="ltr">{{ $sale->created_at->timezone($sale->store->timezone ?: ($sale->store->country->timezone ?? config('app.timezone')))->format('Y-m-d H:i') }}</span></div>
    @unless($public)<div class="row"><span>{{ __('pos.sales.cashier') }}</span><span>{{ $sale->staff?->name }}</span></div>@endunless
    @if($sale->customer_id && ! $public && $sale->customer)<div class="row"><span>{{ __('pos.sale.customer') }}</span><span>{{ \App\Models\Customer::maskName($sale->customer->name) }}</span></div>@endif
    @if($sale->status === 'voided')<div class="c"><span class="void">{{ __('pos.sale_statuses.voided') }}</span></div>@endif
    <hr>
    <table>
        @foreach($sale->items as $item)
        <tr><td colspan="2">{{ $item->description }}</td></tr>
        <tr><td class="muted">{{ $item->qty }} × {{ \App\Support\Money::format($item->unit_price) }}@if($item->refunded_qty) ({{ __('pos.receipt.refunded_qty', ['qty' => $item->refunded_qty]) }})@endif</td><td class="end">{{ \App\Support\Money::format($item->line_total) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <div class="row"><span>{{ __('pos.sale.subtotal') }}</span><span>{{ \App\Support\Money::format($sale->subtotal) }}</span></div>
    @if($sale->discount_total > 0)<div class="row"><span>{{ __('pos.receipt.discount') }}</span><span>−{{ \App\Support\Money::format($sale->discount_total) }}</span></div>@endif
    @if($sale->points_discount > 0)<div class="row"><span>{{ __('pos.sale.points_discount') }} ({{ number_format($sale->points_redeemed) }})</span><span>−{{ \App\Support\Money::format($sale->points_discount) }}</span></div>@endif
    <div class="row b big"><span>{{ __('pos.sale.total') }}</span><span>{{ \App\Support\Money::format($sale->total) }} {{ $sale->currency }}</span></div>
    <div class="row muted"><span>{{ __('pos.sale.vat_included') }}</span><span>{{ \App\Support\Money::format($sale->tax_total) }}</span></div>
    <hr>
    @foreach($sale->payments as $payment)
        <div class="row"><span>{{ __('pos.methods.'.$payment->method) }}@if($payment->method === 'card' && $payment->reference) ({{ $payment->reference }})@endif</span><span>{{ \App\Support\Money::format($payment->amount) }}</span></div>
        @if($payment->method === 'cash' && $payment->tendered && $payment->tendered > $payment->amount)
            <div class="row muted"><span>{{ __('pos.receipt.tendered') }} / {{ __('pos.sale.change') }}</span><span>{{ \App\Support\Money::format($payment->tendered) }} / {{ \App\Support\Money::format($payment->tendered - $payment->amount) }}</span></div>
        @endif
    @endforeach
    @if($sale->points_earned > 0)<hr><div class="c b">{{ __('pos.receipt.points_earned', ['points' => number_format($sale->points_earned)]) }}</div>@endif
    @foreach($sale->refunds as $refund)
        <hr><div class="row"><span>{{ __('pos.refund.label') }} {{ $refund->refund_number }}</span><span>−{{ \App\Support\Money::format($refund->amount) }}</span></div>
    @endforeach
    @if($sale->store->receiptText('footer'))<hr><div class="c">{{ $sale->store->receiptText('footer') }}</div>@endif
    <div class="c muted" style="margin-top:6px">{{ __('pos.receipt.thanks') }}</div>
</div>
<div class="actions">
    <button type="button" onclick="window.print()">{{ __('pos.receipt.print') }}</button>
    @unless($public)<a href="{{ route('pos.home') }}">{{ __('pos.sale.new_sale') }}</a>@endunless
</div>
</body>
</html>
