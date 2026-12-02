@php($cur = $shift->currency)
<dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
    <dt class="text-gray-500">{{ __('pos.shift.opened_at') }}</dt><dd class="font-semibold">{{ $shift->opened_at->format('Y-m-d H:i') }}</dd>
    @if($shift->closed_at)<dt class="text-gray-500">{{ __('pos.shift.closed_at') }}</dt><dd class="font-semibold">{{ $shift->closed_at->format('Y-m-d H:i') }}</dd>@endif
    <dt class="text-gray-500">{{ __('pos.shift.sales_count') }}</dt><dd class="font-semibold">{{ $report['sales_count'] }}</dd>
    <dt class="text-gray-500">{{ __('pos.shift.sales_total') }}</dt><dd class="font-semibold">{{ \App\Support\Money::format($report['sales_total']) }} {{ $cur }}</dd>
    <dt class="text-gray-500">{{ __('pos.shift.tax_total') }}</dt><dd>{{ \App\Support\Money::format($report['tax_total']) }} {{ $cur }}</dd>
    @foreach($report['by_method'] as $method => $amount)
        <dt class="text-gray-500">{{ __('pos.methods.'.$method) }}</dt><dd>{{ \App\Support\Money::format($amount) }} {{ $cur }}</dd>
    @endforeach
    <dt class="text-gray-500">{{ __('pos.shift.refunds') }}</dt><dd>{{ $report['refunds_count'] }} · {{ \App\Support\Money::format($report['refunds_total']) }} {{ $cur }}</dd>
    <dt class="text-gray-500">{{ __('pos.shift.voids') }}</dt><dd>{{ $report['voids_count'] }} · {{ \App\Support\Money::format($report['voids_total']) }} {{ $cur }}</dd>
    <dt class="text-gray-500">{{ __('pos.shift.points') }}</dt><dd>+{{ number_format($report['points_earned']) }} / −{{ number_format($report['points_redeemed']) }}</dd>
    <dt class="text-gray-500">{{ __('pos.shift.opening_cash') }}</dt><dd>{{ \App\Support\Money::format($report['opening_cash']) }} {{ $cur }}</dd>
    <dt class="text-gray-500 font-bold">{{ __('pos.shift.expected_cash') }}</dt><dd class="font-black">{{ \App\Support\Money::format($report['expected_cash']) }} {{ $cur }}</dd>
    @if($report['counted_cash'] !== null)
        <dt class="text-gray-500">{{ __('pos.shift.counted_cash') }}</dt><dd class="font-semibold">{{ \App\Support\Money::format($report['counted_cash']) }} {{ $cur }}</dd>
        <dt class="text-gray-500 font-bold">{{ __('pos.shift.variance') }}</dt>
        <dd class="font-black {{ abs($report['variance']) >= 0.01 ? 'text-[#E12413]' : 'text-[#38AE04]' }}">{{ $report['variance'] > 0 ? '+' : '' }}{{ \App\Support\Money::format($report['variance']) }} {{ $cur }}</dd>
    @endif
</dl>
