@extends('layouts.admin')
@section('title', __('loyalty.admin.customer.title'))
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('loyalty.admin.customer.title') }} — {{ $customer->name }}</h1>
        <p class="text-sm text-gray-500" dir="ltr">{{ $summary['member_number'] ?? '' }}</p>
    </div>
    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-secondary btn-sm">{{ __('loyalty.admin.back') }}</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
    <x-stat-card :title="__('loyalty.card.balance')" :value="number_format($summary['balance'] ?? 0, 2)" />
    <x-stat-card :title="__('loyalty.card.pending')" :value="number_format($summary['pending'] ?? 0, 2)" />
    <x-stat-card :title="__('loyalty.card.value')" :value="\App\Support\Money::format($summary['balance_value'] ?? 0).' '.($summary['currency'] ?? '')" />
    <x-stat-card :title="__('loyalty.card.tier')" :value="$summary['tier']['name'] ?? '—'" />
    <x-stat-card :title="__('loyalty.card.qualifying')" :value="number_format($summary['qualifying_points'] ?? 0)" />
</div>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2">
        <x-card :title="__('loyalty.admin.customer.history')" padding="none">
            <div class="px-4 pt-3 flex flex-wrap gap-2 text-xs">
                @foreach(\App\Services\Loyalty\LoyaltyAccountService::FILTERS as $f)
                    <a href="{{ request()->fullUrlWithQuery(['filter' => $f, 'page' => null]) }}" class="px-3 py-1 rounded-full border {{ $filter === $f ? 'border-primary-600 text-primary-700 bg-primary-50' : 'border-gray-200 text-gray-600' }}">{{ __('loyalty.filters.'.$f) }}</a>
                @endforeach
            </div>
            <div class="table-responsive mt-2">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                        <th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.date') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.customer.movement') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.reports.reference') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.customer.points') }}</th><th class="px-4 py-2 text-end">{{ __('loyalty.admin.customer.balance_after') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.customer.expires') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @forelse($transactions as $txn)
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $txn->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-2">{{ __('loyalty.types.'.$txn->type) }} <span class="text-xs text-gray-500">· {{ __('loyalty.channels.'.$txn->channel) }}{{ $txn->store ? ' · '.$txn->store->localizedName() : '' }}</span> @if($txn->status !== 'available')<x-badge color="warning">{{ __('loyalty.statuses.'.$txn->status) }}</x-badge>@endif</td>
                            <td class="px-4 py-2 text-xs text-gray-600">{{ $txn->note }}</td>
                            <td class="px-4 py-2 text-end font-semibold {{ $txn->points >= 0 ? 'text-success-600' : 'text-danger-600' }}">{{ $txn->points >= 0 ? '+' : '' }}{{ number_format($txn->points, 2) }}</td>
                            <td class="px-4 py-2 text-end">{{ number_format($txn->balance_after, 2) }}</td>
                            <td class="px-4 py-2 text-xs">{{ $txn->points > 0 ? $txn->expires_at?->format('Y-m-d') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('loyalty.card.no_history') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
        <div class="mt-3">{{ $transactions->links() }}</div>
    </div>
    <div class="space-y-4">
        @if($canAdjust)
        <x-card :title="__('loyalty.admin.customer.adjust')">
            <form method="POST" action="{{ route('admin.customers.loyalty.adjust', $customer) }}" class="space-y-3 text-sm">
                @csrf
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.customer.adjustment') }}</label><input name="adjustment" type="number" step="1" required class="form-input w-full" placeholder="+100 / -50" dir="ltr">@error('adjustment')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.customer.reason') }}</label><textarea name="reason" required maxlength="500" rows="2" class="form-input w-full"></textarea>@error('reason')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary btn-sm w-full">{{ __('loyalty.admin.customer.apply') }}</button>
            </form>
        </x-card>
        @endif
        <x-card :title="__('loyalty.admin.customer.store_purchases')" padding="none">
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                @forelse($sales as $sale)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('admin.pos-reports.sale', $sale) }}" class="text-primary-600 hover:underline" dir="ltr">{{ $sale->sale_number }}</a><div class="text-xs text-gray-500">{{ $sale->store?->localizedName() }} · {{ $sale->created_at->format('Y-m-d') }}</div></td>
                        <td class="px-4 py-2 text-end whitespace-nowrap">{{ \App\Support\Money::format($sale->total) }} {{ $sale->currency }}</td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-center text-gray-500">—</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
</div>
@endsection
