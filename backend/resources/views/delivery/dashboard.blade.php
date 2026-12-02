@extends('layouts.delivery')

@section('title', __('delivery.dashboard.title'))

@section('header-right')
    <form method="POST" action="{{ route('delivery.logout') }}">
        @csrf
        <button type="submit" class="inline-flex min-h-10 items-center rounded-lg px-2 text-sm font-medium text-gray-500 hover:bg-gray-50 hover:text-red-600">{{ __('delivery.nav.logout') }}</button>
    </form>
@endsection

@section('content')

@php
    /** @var \App\Models\DeliveryAgent $agent */
    $statusChipMap = [
        'active'    => 'chip-accepted',
        'on_shift'  => 'chip-picked_up',
        'suspended' => 'chip-failed',
        'inactive'  => 'chip-assigned',
    ];
@endphp

{{-- ── Availability Toggle ─────────────────────────────────────────────────── --}}
<div class="d-card mb-4"
     x-data="{
         isAvailable: {{ auth('delivery')->user()->is_available ? 'true' : 'false' }},
         loading: false,
         toggle() {
             if (this.loading) return;
             this.loading = true;
             fetch('{{ route('delivery.availability.update') }}', {
                 method: 'PUT',
                 headers: {
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                     'Accept': 'application/json',
                 },
                 body: JSON.stringify({ is_available: !this.isAvailable }),
             })
             .then(r => r.json())
             .then(d => { if (d.success) this.isAvailable = d.is_available; })
             .finally(() => this.loading = false);
         }
     }">
    <div class="flex items-center justify-between">
        <div>
            <p class="flex items-center gap-2 text-base font-bold">
                <span class="size-2.5 shrink-0 rounded-full" :class="isAvailable ? 'bg-green-500 ring-4 ring-green-100' : 'bg-gray-400 ring-4 ring-gray-100'" aria-hidden="true"></span>
                <span x-text="isAvailable ? {{ Illuminate\Support\Js::from(__('delivery.dashboard.online')) }} : {{ Illuminate\Support\Js::from(__('delivery.dashboard.offline')) }}"></span>
            </p>
            <p class="text-sm text-gray-500 mt-0.5" x-text="isAvailable ? {{ Illuminate\Support\Js::from(__('delivery.dashboard.ready_for_assignments')) }} : {{ Illuminate\Support\Js::from(__('delivery.dashboard.not_receiving_assignments')) }}"></p>
        </div>
        <button type="button" @click="toggle()" :disabled="loading"
            class="relative flex min-h-12 min-w-16 items-center justify-center rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500" :aria-pressed="isAvailable.toString()">
            <div class="toggle-track" :class="{ 'on': isAvailable }">
                <div class="toggle-thumb"></div>
            </div>
        </button>
    </div>
</div>

{{-- ── Today Stats ─────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-3 gap-3 mb-4">
    @foreach([
        ['label' => __('delivery.dashboard.total'),     'value' => $todayAssignments->total     ?? 0, 'color' => 'text-gray-900'],
        ['label' => __('delivery.dashboard.completed'), 'value' => $todayAssignments->completed ?? 0, 'color' => 'text-green-600'],
        ['label' => __('delivery.earnings.title'),  'value' => number_format(($earningsToday ?? 0), 2), 'color' => 'text-primary-700'],
    ] as $s)
        <div class="d-card text-center">
            <p class="text-2xl font-bold tabular {{ $s['color'] }}">{{ $s['value'] }}</p>
            <p class="text-xs font-medium text-gray-500 mt-0.5">{{ $s['label'] }}</p>
        </div>
    @endforeach
</div>

{{-- ── Zone Info ────────────────────────────────────────────────────────────── --}}
@if($agent->zone)
<div class="d-card mb-4">
    <div class="flex items-center justify-between mb-3">
        <h2 class="font-bold text-sm">{{ __('delivery.zone.your_zone') }}</h2>
        <span class="text-xs text-gray-500 font-mono" dir="ltr">{{ $agent->zone->code }}</span>
    </div>
    <p class="text-lg font-black text-primary-700 mb-3">{{ $agent->zone->name }}</p>
    <div class="grid grid-cols-2 gap-3 text-sm mb-4">
        <div>
            <p class="text-gray-500 text-xs">{{ __('delivery.zone.delivery_fee') }}</p>
            <p class="font-semibold">{{ \App\Support\Money::format($agent->zone->base_delivery_fee) }} {{ $agent->zone->country?->currency_code }}</p>
        </div>
        <div>
            <p class="text-gray-500 text-xs">{{ __('delivery.zone.cod_fee') }}</p>
            <p class="font-semibold">{{ \App\Support\Money::format($agent->zone->cod_fee) }} {{ $agent->zone->country?->currency_code }}</p>
        </div>
    </div>
    @if($zoneCities->isNotEmpty())
    <div>
        <p class="d-section-title mb-2">{{ __('delivery.zone.covered_cities') }}</p>
        <div class="flex flex-wrap gap-1.5">
            @foreach($zoneCities as $city)
            <span class="bg-primary-50 text-primary-700 text-xs font-medium px-2 py-0.5 rounded-full">
                {{ app()->getLocale() === 'ar' ? $city->name_ar : $city->name_en }}
            </span>
            @endforeach
        </div>
    </div>
    @endif
</div>
@else
<div class="d-card mb-4 border-amber-200 bg-amber-50 text-sm font-medium text-amber-800">
    {{ __('delivery.zone.no_zone_assigned') }}
</div>
@endif

{{-- ── Pending Assignments ──────────────────────────────────────────────────── --}}
{{-- R10: id="map" is the target of the "Map" entry in the More sheet (dashboard#map); each delivery has an "Open in Maps" link. --}}
@if($pendingAssignments->isNotEmpty())
    <div class="mb-5 scroll-mt-20" id="map">
        <h2 class="d-section-title mb-3">{{ __('delivery.dashboard.pending_actions') }}</h2>
        <div class="space-y-3">
            @foreach($pendingAssignments as $a)
                @php
                    $chipClass = 'chip-' . $a->status->value;
                    $actionLabel = match($a->status) {
                        \App\Enums\DeliveryAssignmentStatus::Assigned  => __('delivery.assignments.accept'),
                        \App\Enums\DeliveryAssignmentStatus::Accepted  => __('delivery.dashboard.mark_picked_up'),
                        \App\Enums\DeliveryAssignmentStatus::PickedUp => __('delivery.assignments.confirm_delivery'),
                        default     => __('delivery.dashboard.view'),
                    };
                    $actionColor = match($a->status) {
                        \App\Enums\DeliveryAssignmentStatus::PickedUp => 'btn-yellow',
                        \App\Enums\DeliveryAssignmentStatus::Accepted  => 'btn-blue',
                        default     => 'btn-outline',
                    };
                @endphp
                <a href="{{ route('delivery.assignments.show', $a->id) }}" class="block d-card hover:bg-gray-50 transition-colors">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <p class="font-semibold text-base" dir="ltr">#{{ $a->subOrder?->sub_order_number ?? $a->id }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $a->subOrder?->items?->count() ?? 0 }} {{ __('delivery.assignments.items') }}
                                @if($a->assigned_at)
                                    · {{ $a->assigned_at->format('H:i') }}
                                @endif
                            </p>
                        </div>
                        <span class="chip {{ $chipClass }}">{{ __('delivery.assignments.status_' . $a->status->value) }}</span>
                    </div>
                    <div class="flex items-center gap-2 mt-3">
                        <span class="flex-1 btn-action {{ $actionColor }} text-base min-h-12">{{ $actionLabel }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
@else
    <div class="d-card text-center py-10 mb-4 scroll-mt-20" id="map">
        <span class="mx-auto mb-3 flex size-14 items-center justify-center rounded-full bg-green-50 text-green-600" aria-hidden="true">
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
        </span>
        <p class="font-semibold text-gray-800">{{ __('delivery.dashboard.no_pending_assignments') }}</p>
        <p class="text-sm text-gray-500 mt-1">{{ __('delivery.dashboard.check_back_soon') }}</p>
    </div>
@endif

{{-- ── Quick Actions ────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-2 gap-3 mb-6">
    <a href="{{ route('delivery.assignments.index') }}"
       class="d-card text-center py-5 hover:bg-gray-50 transition-colors">
        <svg class="mx-auto mb-1.5 size-7 text-green-600" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2zM16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg>
        <p class="text-sm font-semibold">{{ __('delivery.dashboard.all_orders') }}</p>
        <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.dashboard.todays_list') }}</p>
    </a>
    <a href="{{ route('delivery.earnings.index') }}"
       class="d-card text-center py-5 hover:bg-gray-50 transition-colors">
        <svg class="mx-auto mb-1.5 size-7 text-green-600" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <p class="text-sm font-semibold">{{ __('delivery.dashboard.my_earnings') }}</p>
        <p class="text-xs text-gray-500 mt-0.5">{{ __('delivery.dashboard.payouts_and_history') }}</p>
    </a>
</div>

@endsection

@push('scripts')
<script>
// Start background location tracking
@if(auth('delivery')->user()->status === \App\Enums\DeliveryAgentStatus::OnShift || auth('delivery')->user()->is_available)
    window.DeliveryLocation.start(@json(route('delivery.location.update')));
@endif
</script>
@endpush
