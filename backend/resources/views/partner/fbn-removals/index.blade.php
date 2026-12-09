@extends('layouts.partner')

@section('title', __('fbn_removal.partner.title'))
@section('page-title', __('fbn_removal.partner.title'))

@section('content')
    <div class="mb-4">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('fbn_removal.partner.title') }}</h2>
        <p class="text-sm text-gray-500 mt-0.5">{{ __('fbn_removal.partner.subtitle') }}</p>
    </div>


    <div class="bg-white rounded-2xl border border-gray-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500 text-start">
                    <th class="px-4 py-3 font-semibold text-start">{{ __('fbn_removal.request_number') }}</th>
                    <th class="px-4 py-3 font-semibold text-start">{{ __('fbn_removal.product') }}</th>
                    <th class="px-4 py-3 font-semibold text-start">{{ __('fbn_removal.warehouse') }}</th>
                    <th class="px-4 py-3 font-semibold text-center">{{ __('fbn_removal.quantity') }}</th>
                    <th class="px-4 py-3 font-semibold text-start">{{ __('fbn_removal.fee') }}</th>
                    <th class="px-4 py-3 font-semibold text-start">{{ __('fbn_removal.status') }}</th>
                    <th class="px-4 py-3 font-semibold text-start">{{ __('common.date') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($removals as $removal)
                    @php($product = $removal->vendorListing?->productVariant?->product)
                    <tr class="hover:bg-gray-50 align-top">
                        <td class="px-4 py-3 font-mono text-xs">{{ $removal->request_number }}</td>
                        <td class="px-4 py-3">
                            @if($removal->vendorListing)
                                <a href="{{ route('partner.listings.show', $removal->vendor_listing_id) }}" class="text-primary-600 hover:underline">{{ $product?->{'name_'.app()->getLocale()} ?: $product?->name_en }}</a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $removal->warehouse?->name }}</td>
                        <td class="px-4 py-3 text-center font-semibold">{{ $removal->quantity }}</td>
                        <td class="px-4 py-3">
                            <span class="font-medium" dir="ltr">{{ \App\Support\Money::format($removal->fee_amount) }} {{ $removal->currency }}</span>
                            <p class="text-xs text-gray-500">{{ __('fbn_removal.payment_methods.'.$removal->payment_method) }}</p>
                            @if($removal->fee_status !== 'none')
                                <p class="text-xs text-gray-500">{{ __('fbn_removal.fee_statuses.'.$removal->fee_status) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">{{ __('fbn_removal.statuses.'.$removal->status) }}</span>
                            @if($removal->rejection_reason)
                                <p class="mt-1 max-w-xs text-xs text-red-600">{{ $removal->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs">{{ vendor_tz($removal->created_at)?->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-end">
                            @if($removal->status === 'pending')
                                <form method="POST" action="{{ route('partner.fbn-removals.cancel', $removal) }}" onsubmit="return confirm(@js(__('fbn_removal.partner.cancel_confirm')))">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:underline">{{ __('fbn_removal.partner.cancel') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-gray-400">{{ __('fbn_removal.partner.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $removals->links() }}</div>
@endsection
