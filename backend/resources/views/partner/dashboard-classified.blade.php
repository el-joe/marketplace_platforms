@extends('layouts.partner')

@section('title', __('partner.dashboard.title'))
@section('page-title', __('partner.dashboard.title'))

@section('content')

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
        <x-partner-stat-card :title="__('partner.nav.my_classifieds')" :value="$stats['total_listings']" icon="squares-plus" color="blue"
            :link="Route::has('partner.classifieds.index') ? route('partner.classifieds.index') : null" />

        <x-partner-stat-card :title="__('partner.dashboard_classified.active_listings')" :value="$stats['active_listings']" icon="check-circle" color="success" />

        <x-partner-stat-card :title="__('partner.dashboard_classified.pending_listings')" :value="$stats['pending_listings']" icon="clock"
            :color="$stats['pending_listings'] > 0 ? 'warning' : 'gray'" />

        <x-partner-stat-card :title="__('partner.dashboard_classified.paused_listings')" :value="$stats['paused_listings']" icon="exclamation-triangle" color="gray" />

        <x-partner-stat-card :title="__('partner.dashboard_classified.sold_listings')" :value="$stats['sold_listings']" icon="banknotes" color="success" />

        <x-partner-stat-card :title="__('partner.dashboard_classified.new_inquiries')" :value="$stats['new_inquiries']" icon="envelope"
            :color="$stats['new_inquiries'] > 0 ? 'warning' : 'gray'" />

        <x-partner-stat-card :title="__('partner.dashboard.store_rating')" :value="number_format($stats['rating_avg'], 1)" suffix="/ 5" icon="star" color="gray" />
    </div>

    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-semibold text-gray-900">{{ __('partner.dashboard_classified.recent_listings') }}</h3>
        </div>

        @if($stats['recent_listings']->isEmpty())
            <x-empty-state icon="squares-plus" :title="__('partner.dashboard_classified.no_listings')" class="py-10" />
        @else
            <div class="table-responsive">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>{{ __('partner.dashboard_classified.listing') }}</th>
                            <th>{{ __('partner.dashboard_classified.status') }}</th>
                            <th>{{ __('partner.dashboard_classified.created') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['recent_listings'] as $listing)
                            <tr>
                                <td>
                                    @if(Route::has('partner.classifieds.show'))
                                        <a href="{{ route('partner.classifieds.show', $listing->id) }}" class="text-primary-600 hover:underline">{{ $listing->title ?? $listing->listing_number }}</a>
                                    @else
                                        {{ $listing->title ?? $listing->listing_number }}
                                    @endif
                                </td>
                                <td>{{ $listing->status?->label() ?? '—' }}</td>
                                <td class="pn-num text-gray-500">{{ vendor_tz($listing->created_at)?->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

@endsection
