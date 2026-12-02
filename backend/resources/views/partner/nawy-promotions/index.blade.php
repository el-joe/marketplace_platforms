@extends('layouts.partner')

@section('title', __('platform_promo.partner.title'))

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('platform_promo.partner.title') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('platform_promo.partner.intro') }}</p>
    </div>

    <div class="rounded-xl border bg-white p-4">
        <h2 class="mb-2 text-sm font-semibold text-gray-800">{{ __('platform_promo.partner.fee_rules') }}</h2>
        @forelse($feeRules as $rule)
            <p class="text-sm text-gray-700">{{ $rule->category ? localized($rule->category) : __('platform_promo.admin.country_default') }}: {{ $rule->describe($vendor->country?->currency_code) }}</p>
        @empty
            <p class="text-sm text-gray-500">{{ __('platform_promo.partner.no_fee') }}</p>
        @endforelse
    </div>

    <div class="rounded-xl border bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm" data-nawy-promotions>
            <thead class="bg-gray-50">
                <tr>
                    @foreach(['label', 'subject', 'channel', 'clicks', 'orders', 'sales', 'fee', 'status'] as $col)
                        <th class="px-3 py-2 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('platform_promo.admin.cols.'.$col) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($links as $link)
                    @php $s = $stats->get($link->id); $cur = $link->country?->currency_code; @endphp
                    <tr>
                        <td class="px-3 py-2">{{ $link->label }}</td>
                        <td class="px-3 py-2">{{ __('platform_promo.admin.subjects.'.$link->subject_type) }}: {{ $link->subjectTitle() }}</td>
                        <td class="px-3 py-2">{{ __('platform_promo.admin.channels.'.$link->channel) }}</td>
                        <td class="px-3 py-2">{{ (int) $link->clicks_count }}</td>
                        <td class="px-3 py-2">{{ (int) ($s->orders ?? 0) }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($s->sales ?? 0) }} {{ $cur }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($s->fee ?? 0) }} {{ $cur }}</td>
                        <td class="px-3 py-2">{{ $link->isLive() ? __('platform_promo.admin.live') : __('platform_promo.admin.inactive') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-gray-500">{{ __('platform_promo.partner.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
