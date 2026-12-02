@extends('layouts.delivery')

@section('title', __('delivery.assignments.title'))

@section('content')

    <h1 class="text-xl font-bold mb-4">{{ __('delivery.assignments.todays_orders') }}</h1>

    {{-- ── Pending / Active ─────────────────────────────────────────────────────── --}}
    @if($pending->isNotEmpty())
        <h2 class="d-section-title mb-2 text-amber-700!">{{ __('delivery.assignments.needs_action') }} ({{ $pending->count() }})</h2>
        <div class="space-y-3 mb-5">
            @foreach($pending as $a)
                @include('delivery.assignments._card', ['assignment' => $a])
            @endforeach
        </div>
    @endif

    {{-- ── Completed ────────────────────────────────────────────────────────────── --}}
    @if($completed->isNotEmpty())
        <h2 class="d-section-title mb-2 text-green-700!">{{ __('delivery.assignments.delivered_list') }} ({{ $completed->count() }})</h2>
        <div class="space-y-3 mb-5">
            @foreach($completed as $a)
                @include('delivery.assignments._card', ['assignment' => $a])
            @endforeach
        </div>
    @endif

    {{-- ── Failed ───────────────────────────────────────────────────────────────── --}}
    @if($failed->isNotEmpty())
        <h2 class="d-section-title mb-2 text-red-700!">{{ __('delivery.assignments.failed_list') }} ({{ $failed->count() }})</h2>
        <div class="space-y-3 mb-5">
            @foreach($failed as $a)
                @include('delivery.assignments._card', ['assignment' => $a])
            @endforeach
        </div>
    @endif

    @if($pending->isEmpty() && $completed->isEmpty() && $failed->isEmpty())
        <div class="d-card text-center py-14">
            <span class="mx-auto mb-3 flex size-14 items-center justify-center rounded-full bg-green-50 text-green-600" aria-hidden="true">
                <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            </span>
            <p class="font-semibold text-gray-800">{{ __('delivery.assignments.no_assignments_today') }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ __('delivery.assignments.all_caught_up') }}</p>
        </div>
    @endif

@endsection
