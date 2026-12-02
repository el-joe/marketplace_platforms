@extends('layouts.admin')

@section('title', __('admin.fbn_min_price.report_title'))

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('admin.fbn_min_price.report_title') }}</h1>
            <p class="mt-0.5 max-w-3xl text-sm text-gray-500">{{ __('admin.fbn_min_price.report_desc') }}</p>
        </div>
        <a href="{{ route('admin.fbn.minimum-prices.index', ['country_id' => $countryId]) }}" class="btn-secondary btn-sm">{{ __('admin.fbn_min_price.title') }}</a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <label class="text-sm text-gray-600" for="report-country">{{ __('admin.fbn_inbound_fees.country') }}</label>
        <select id="report-country" name="country_id" class="form-select text-sm" onchange="this.form.submit()">
            <option value="">{{ __('admin.fbn_inbound_fees.all') }}</option>
            @foreach($countries as $c)
                <option value="{{ $c->id }}" @selected($c->id === $countryId)>{{ $c->localized_name }}</option>
            @endforeach
        </select>
    </form>

    <x-card padding="none">
        <div class="table-responsive">
            <table class="table-base w-full text-sm">
                <thead>
                    <tr>
                        <th>{{ __('admin.fbn_section.product') }}</th>
                        <th>{{ __('admin.fbn_section.vendor') }}</th>
                        <th>{{ __('admin.fbn_inbound_fees.country') }}</th>
                        <th>{{ __('admin.fbn_min_price.price') }}</th>
                        <th>{{ __('admin.fbn_min_price.min_price') }}</th>
                        <th>{{ __('admin.fbn_min_price.policy') }}</th>
                        <th>{{ __('admin.fbn_min_price.vendor_state') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php($listing = $row['listing'])
                        <tr>
                            <td>
                                @php
                                    $isMarketer = $listing instanceof \App\Models\MarketerListing;
                                @endphp
                                <a href="{{ $isMarketer ? route('admin.marketer-listings.show', $listing) : route('admin.vendor-listings.show', $listing) }}" class="text-primary-600 hover:underline">{{ $listing->productVariant?->product?->localized_name ?? $listing->productVariant?->product?->name_en ?? $listing->id }}</a>
                            </td>
                            <td>{{ $isMarketer ? $listing->marketer?->name.' ('.__('admin.fbn_min_price.owner_marketer').')' : $listing->vendor?->store_name }}</td>
                            <td>{{ $listing->country?->localized_name }}</td>
                            <td class="font-semibold text-danger-600" dir="ltr">{{ \App\Support\Money::format($listing->price) }} {{ $listing->currency }}</td>
                            <td dir="ltr">{{ \App\Support\Money::format($row['rule']->min_price) }} {{ $row['rule']->currency }}</td>
                            <td><span class="badge {{ $row['rule']->policy === 'reject' ? 'badge-danger' : 'badge-warning' }}">{{ __('admin.fbn_min_price.policy_'.$row['rule']->policy) }}</span></td>
                            <td class="text-xs">{{ $row['accepted'] ? __('admin.fbn_min_price.vendor_pays_accepted') : __('admin.fbn_min_price.vendor_not_accepted') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-gray-400">{{ __('admin.fbn_min_price.report_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
