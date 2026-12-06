@extends('layouts.admin')

@section('title', __('admin.vendor_listings.edit_title'))

@push('styles')
    @vite(['resources/js/components/select2.js'])
@endpush

@section('content')
<div class="p-6">
    @include('shared.promotions.admin-lock-banner', ['lockListing' => $listing])
    <form method="POST" action="{{ route('admin.vendor-listings.update', $listing) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.vendor-listings._form', ['listing' => $listing])
    </form>

    @include('admin.vendor-listings._ships_to', [
        'listing' => $listing,
        'shipsToCountries' => $shipsToCountries,
        'selectedDestinationIds' => $selectedDestinationIds,
    ])
</div>
@endsection
