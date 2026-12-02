@extends('layouts.admin')
@section('title', __('loyalty.admin.nav.reports'))
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-semibold text-gray-900">{{ __('loyalty.admin.reports.title') }}</h1>
    <x-export-dropdown />
</div>
<div class="mb-4 flex gap-1 border-b border-gray-200 text-sm">
    @foreach(\App\Http\Controllers\Admin\PosReportController::TABS as $t)
        <a href="{{ request()->fullUrlWithQuery(['tab' => $t, 'page' => null]) }}" class="px-4 py-2 {{ $tab === $t ? 'border-b-2 border-primary-600 text-primary-700 font-semibold' : 'text-gray-500' }}">{{ __('loyalty.admin.reports.tabs.'.$t) }}</a>
    @endforeach
</div>
@if($tab !== 'liability')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2 text-sm">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div><label class="block text-xs text-gray-500">{{ __('loyalty.admin.reports.from') }}</label><input type="date" name="from" value="{{ $filters['from']->toDateString() }}" class="form-input"></div>
    <div><label class="block text-xs text-gray-500">{{ __('loyalty.admin.reports.to') }}</label><input type="date" name="to" value="{{ $filters['to']->toDateString() }}" class="form-input"></div>
    <select name="country_id" class="form-input w-44"><option value="">{{ __('loyalty.admin.all_countries') }}</option>@foreach($countries as $c)<option value="{{ $c->id }}" @selected($filters['country_id'] === $c->id)>{{ localized($c) }}</option>@endforeach</select>
    <select name="store_id" class="form-input w-52"><option value="">{{ __('loyalty.admin.all_stores') }}</option>@foreach($stores as $s)<option value="{{ $s->id }}" @selected($filters['store_id'] === $s->id)>{{ $s->code }} — {{ $s->localizedName() }}</option>@endforeach</select>
    <button class="btn btn-secondary btn-sm">{{ __('loyalty.admin.filter') }}</button>
</form>
@endif

@if($tab === 'sales')
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <x-stat-card :title="__('loyalty.admin.reports.sales_count')" :value="number_format($summary['totals']['sales_count'])" />
        <x-stat-card :title="__('loyalty.admin.reports.sales_total')" :value="\App\Support\Money::format($summary['totals']['sales_total'])" />
        <x-stat-card :title="__('loyalty.admin.reports.refunds_total')" :value="\App\Support\Money::format($summary['totals']['refunds_total'])" />
        <x-stat-card :title="__('loyalty.admin.reports.identified')" :value="$summary['totals']['identified_pct'].'%'" />
    </div>
    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        @foreach(['by_store' => ['name' => 'store', 'cols' => ['sales', 'total', 'points']], 'by_cashier' => ['name' => 'cashier', 'cols' => ['sales', 'total']], 'by_method' => ['name' => 'method', 'cols' => ['payments', 'total']]] as $key => $meta)
        <x-card :title="__('loyalty.admin.reports.'.$key)" padding="none">
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                @forelse($summary[$key] as $row)
                    <tr>
                        <td class="px-4 py-2">{{ match($key) { 'by_store' => $row->code.' — '.(app()->getLocale() === 'ar' ? $row->name_ar : $row->name_en), 'by_cashier' => $row->name, default => __('pos.methods.'.$row->method) } }}</td>
                        <td class="px-4 py-2 text-end">{{ $row->sales ?? $row->payments }}</td>
                        <td class="px-4 py-2 text-end whitespace-nowrap">{{ \App\Support\Money::format($row->total) }} {{ $row->currency }}</td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-center text-gray-500">—</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-card>
        @endforeach
    </div>
    <x-card :title="__('loyalty.admin.reports.sales_list')" padding="none">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                    <th class="px-4 py-2 text-start">{{ __('pos.sales.number') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.date') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.store') }}</th><th class="px-4 py-2 text-start">{{ __('pos.sales.cashier') }}</th><th class="px-4 py-2 text-start">{{ __('pos.sale.customer') }}</th><th class="px-4 py-2 text-end">{{ __('pos.sale.total') }}</th><th class="px-4 py-2 text-center">{{ __('pos.sales.points') }}</th><th class="px-4 py-2 text-center">{{ __('pos.sales.status') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($sales as $sale)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('admin.pos-reports.sale', $sale) }}" class="text-primary-600 hover:underline" dir="ltr">{{ $sale->sale_number }}</a></td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $sale->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-2">{{ $sale->store?->code }}</td>
                        <td class="px-4 py-2">{{ $sale->staff?->name }}</td>
                        <td class="px-4 py-2">@if($sale->customer)<a href="{{ route('admin.customers.loyalty', $sale->customer_id) }}" class="text-primary-600 hover:underline">{{ $sale->customer->name }}</a>@else — @endif</td>
                        <td class="px-4 py-2 text-end whitespace-nowrap">{{ \App\Support\Money::format($sale->total) }} {{ $sale->currency }}</td>
                        <td class="px-4 py-2 text-center whitespace-nowrap">@if($sale->points_earned > 0)<span class="text-success-600">+{{ number_format($sale->points_earned) }}</span>@endif @if($sale->points_redeemed > 0)<span class="text-danger-600">−{{ number_format($sale->points_redeemed) }}</span>@endif</td>
                        <td class="px-4 py-2 text-center">{{ __('pos.sale_statuses.'.$sale->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('loyalty.admin.reports.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $sales->links() }}</div>
@elseif($tab === 'shifts')
    <x-card padding="none">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                    <th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.store') }}</th><th class="px-4 py-2 text-start">{{ __('pos.sales.cashier') }}</th><th class="px-4 py-2 text-start">{{ __('pos.shift.opened_at') }}</th><th class="px-4 py-2 text-start">{{ __('pos.shift.closed_at') }}</th><th class="px-4 py-2 text-end">{{ __('pos.shift.opening_cash') }}</th><th class="px-4 py-2 text-end">{{ __('pos.shift.expected_cash') }}</th><th class="px-4 py-2 text-end">{{ __('pos.shift.counted_cash') }}</th><th class="px-4 py-2 text-end">{{ __('pos.shift.variance') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($shiftRows as $shift)
                    <tr>
                        <td class="px-4 py-2">{{ $shift->store?->code }}</td>
                        <td class="px-4 py-2">{{ $shift->staff?->name }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $shift->opened_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ $shift->closed_at?->format('Y-m-d H:i') ?? __('loyalty.admin.reports.open') }}</td>
                        <td class="px-4 py-2 text-end">{{ \App\Support\Money::format($shift->opening_cash) }}</td>
                        <td class="px-4 py-2 text-end">{{ \App\Support\Money::format($shift->expected_cash ?? $shiftService->expectedCash($shift)) }}</td>
                        <td class="px-4 py-2 text-end">{{ $shift->counted_cash !== null ? \App\Support\Money::format($shift->counted_cash) : '—' }}</td>
                        <td class="px-4 py-2 text-end font-semibold {{ $shift->variance !== null && abs((float) $shift->variance) >= 0.01 ? 'text-danger-600' : '' }}">{{ $shift->variance !== null ? \App\Support\Money::format($shift->variance).' '.$shift->currency : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('loyalty.admin.reports.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
    <div class="mt-4">{{ $shiftRows->links() }}</div>
@elseif($tab === 'liability')
    <p class="mb-3 text-sm text-gray-500">{{ __('loyalty.admin.reports.liability_hint') }}</p>
    <x-card padding="none">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                    <th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.country') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.members') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.outstanding_points') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.point_value') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.liability') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.pending_points') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.expiring_30d') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.earned_30d') }} / {{ __('loyalty.admin.reports.redeemed_30d') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.reports.negative') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach($liability as $row)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ localized($row['country']) }} @unless($row['enabled'])<x-badge>{{ __('loyalty.admin.inactive') }}</x-badge>@endunless</td>
                        <td class="px-4 py-2 text-end">{{ number_format($row['members']) }}</td>
                        <td class="px-4 py-2 text-end">{{ number_format($row['outstanding_points'], 2) }}</td>
                        <td class="px-4 py-2 text-end">{{ (float) $row['point_value'] }} {{ $row['currency'] }}</td>
                        <td class="px-4 py-2 text-end font-semibold whitespace-nowrap">{{ \App\Support\Money::format($row['liability']) }} {{ $row['currency'] }}</td>
                        <td class="px-4 py-2 text-end">{{ number_format($row['pending_points'], 2) }}</td>
                        <td class="px-4 py-2 text-end">{{ number_format($row['expiring_30d'], 2) }}</td>
                        <td class="px-4 py-2 text-end">{{ number_format($row['earned_30d']) }} / {{ number_format($row['redeemed_30d']) }}</td>
                        <td class="px-4 py-2 text-end {{ $row['negative_balances'] < 0 ? 'text-danger-600' : '' }}">{{ number_format($row['negative_balances'], 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@else
    <x-card padding="none">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                    <th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.kind') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.date') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.store') }}</th><th class="px-4 py-2 text-start">{{ __('pos.sales.cashier') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.reference') }}</th><th class="px-4 py-2 text-end">{{ __('pos.sale.total') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.note') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($exceptions as $row)
                    <tr>
                        <td class="px-4 py-2"><x-badge :color="in_array($row['kind'], ['void', 'frequent_customer']) ? 'danger' : 'warning'">{{ __('loyalty.admin.reports.kinds.'.$row['kind']) }}</x-badge></td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ optional($row['at'])->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-2">{{ $row['store'] }}</td>
                        <td class="px-4 py-2">{{ $row['staff'] ?? '—' }}</td>
                        <td class="px-4 py-2" dir="ltr">{{ $row['reference'] }}</td>
                        <td class="px-4 py-2 text-end whitespace-nowrap">{{ \App\Support\Money::format($row['amount']) }} {{ $row['currency'] }}</td>
                        <td class="px-4 py-2 text-gray-600">{{ $row['note'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('loyalty.admin.reports.no_exceptions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endif
@endsection
