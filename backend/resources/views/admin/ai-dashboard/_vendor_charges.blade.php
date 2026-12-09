{{-- Item 20: seller AI cost share — charges per vendor per month (last 3 months) --}}
<div class="bg-white rounded-2xl border p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-gray-700">{{ __('ai.cost_share.admin_title') }}</h2>
        <a href="{{ route('admin.settings.index') }}#integrations" class="text-xs font-medium text-primary-600 hover:underline">{{ __('ai.dashboard.settings_link') }} →</a>
    </div>
    <p class="text-sm text-gray-600">
        {{ __('ai.cost_share.rule_'.$costShareRule['mode'], ['percent' => \App\Support\Money::format($costShareRule['percent']), 'amount' => \App\Support\Money::format($costShareRule['fixed_per_use'])]) }}
        · {{ __('ai.cost_share.usage_cap_label') }}: {{ $costShareRule['usage_cap'] ?: __('ai.cost_share.unlimited') }}
        · {{ __('ai.cost_share.spend_cap') }}: {{ $costShareRule['spend_cap_usd'] > 0 ? '$'.\App\Support\Money::format($costShareRule['spend_cap_usd']) : __('ai.cost_share.unlimited') }}
    </p>
    @if($vendorCharges->isEmpty())
        <p class="text-sm text-gray-500">{{ __('ai.cost_share.no_charges') }}</p>
    @else
        <div class="table-responsive">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-start text-gray-500 border-b">
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.month') }}</th>
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.vendor') }}</th>
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.paid_uses') }}</th>
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.ai_cost_usd') }}</th>
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.charged') }}</th>
                        <th class="pb-2 font-medium text-start">{{ __('ai.cost_share.status_invoiced') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($vendorCharges as $row)
                        <tr>
                            <td class="py-2">{{ $row->month }}</td>
                            <td class="py-2">{{ $row->vendor?->store_name ?: $row->vendor?->name ?: $row->vendor_id }}</td>
                            <td class="py-2">{{ $row->uses }}</td>
                            <td class="py-2">${{ \App\Support\Money::format(((int) $row->cost_micros) / 1_000_000) }}</td>
                            <td class="py-2 font-semibold">{{ \App\Support\Money::formatIn($row->amount, $row->currency) }} {{ $row->currency }}</td>
                            <td class="py-2 text-gray-500">{{ (int) $row->invoiced }} / {{ $row->uses }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
