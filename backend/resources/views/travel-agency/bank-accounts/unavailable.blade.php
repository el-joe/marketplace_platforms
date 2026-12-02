{{-- R11: shown instead of a 404 while features.travel_agency_bank_accounts is off. --}}
@extends('layouts.travel-agency')

@section('title', __('travel.bank_accounts.title'))
@section('page-title', __('travel.bank_accounts.title'))

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm px-6 py-12 text-center" data-testid="bank-accounts-unavailable">
        <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-sky-50 text-sky-700" aria-hidden="true">
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z"/></svg>
        </span>
        <h1 class="text-lg font-semibold text-gray-900">{{ __('travel.bank_accounts.unavailable_title') }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ __('travel.bank_accounts.unavailable_body') }}</p>
    </div>
</div>
@endsection
