@extends('layouts.travel-agency')

@section('title', __('travel.packages.edit_package_title'))

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('travel-agency.packages.show', $package) }}" class="text-gray-400 hover:text-gray-600">{{ __('travel.packages.back') }}</a>
        <h1 class="text-2xl font-black text-gray-900">{{ __('travel.packages.edit_package_title') }}</h1>
    </div>

    @if(!in_array($package->status, [\App\Enums\TravelPackageStatus::Draft, \App\Enums\TravelPackageStatus::PendingReview]))
        <div class="px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">
            {{ __('travel.packages.publish_edit_notice') }}
        </div>
    @endif

    <form method="POST" action="{{ route('travel-agency.packages.update', $package) }}"
          enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @include('travel-agency.packages._form')

        <div class="flex gap-3">
            <button type="submit" class="px-6 py-3 bg-primary-600 text-white rounded-xl font-bold hover:bg-primary-700">
                {{ __('travel.packages.save_changes') }}
            </button>
            <a href="{{ route('travel-agency.packages.show', $package) }}" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-600 hover:bg-gray-50">
                {{ __('travel.packages.cancel') }}
            </a>
        </div>
    </form>
</div>
@endsection
