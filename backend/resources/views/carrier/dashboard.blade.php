@extends('layouts.carrier')

@section('title', __('carrier.nav.home'))

@section('content')

@php
    $dashSupervisor = auth('shipping_supervisor')->user();
    // Literal class maps (Tailwind 4 cannot see interpolated class names). Same hues as before.
    $kpiValueColor = ['gray' => 'text-gray-700', 'emerald' => 'text-emerald-600', 'amber' => 'text-amber-600', 'blue' => 'text-blue-600', 'indigo' => 'text-indigo-600'];
@endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">{{ __('carrier.dashboard.welcome', ['name' => $dashSupervisor->name]) }}</h1>
        <p class="mt-0.5 text-sm text-gray-500">{{ $company->name }} — {{ __('carrier.dashboard.last_update') }}: <span dir="ltr">{{ now()->format('H:i') }}</span></p>
    </div>
    {{-- Ops shortcuts: same destinations and permission conditions as the sidebar --}}
    <div class="flex flex-wrap gap-2">
        @if($dashSupervisor->hasPermission('view_orders'))
        <a href="{{ route('carrier.assignments.unassigned') }}" class="btn-primary">
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z"/></svg>
            {{ __('carrier.nav.unassigned') }}
        </a>
        @endif
        @if($dashSupervisor->hasPermission('view_reports'))
        <a href="{{ route('carrier.reports.performance') }}" class="btn-secondary">{{ __('carrier.reports.tab_performance') }}</a>
        @endif
    </div>
</div>

{{-- Stats, ordered by what needs attention first --}}
<div class="mb-8 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
    @foreach([
        ['label' => __('carrier.dashboard.pending'),         'value' => $stats['pending'],         'color' => 'amber',   'attention' => $stats['pending'] > 0],
        ['label' => __('carrier.dashboard.in_progress'),     'value' => $stats['in_progress'],     'color' => 'blue',    'attention' => false],
        ['label' => __('carrier.dashboard.delivered_today'), 'value' => $stats['delivered_today'], 'color' => 'indigo',  'attention' => false],
        ['label' => __('carrier.dashboard.active_agents'),   'value' => $stats['active_agents'],   'color' => 'emerald', 'attention' => false],
        ['label' => __('carrier.dashboard.total_agents'),    'value' => $stats['total_agents'],    'color' => 'gray',    'attention' => false],
    ] as $stat)
    <div class="carrier-kpi {{ $stat['attention'] ? 'carrier-kpi-attention' : '' }} {{ $loop->first ? 'col-span-2 lg:col-span-1' : '' }}">
        <div class="flex items-center gap-2 text-xs font-medium text-gray-500">
            @if($stat['attention'])<span class="size-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>@endif
            <span>{{ $stat['label'] }}</span>
        </div>
        <div class="mt-1.5 text-3xl font-bold tabular-nums {{ $kpiValueColor[$stat['color']] }}">{{ $stat['value'] }}</div>
    </div>
    @endforeach
</div>

{{-- Recent Assignments --}}
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-base font-semibold text-gray-900">{{ __('carrier.dashboard.recent_assignments') }}</h2>
        @if(auth('shipping_supervisor')->user()->hasPermission('view_orders'))
        <a href="{{ route('carrier.assignments.index') }}" class="text-sm font-medium text-primary-700 hover:underline">{{ __('carrier.dashboard.view_all') }}</a>
        @endif
    </div>

    @if($recentAssignments->isEmpty())
    <div class="px-6 py-10 text-center text-gray-400 text-sm">{{ __('carrier.dashboard.no_assignments_yet') }}</div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('carrier.dashboard.order_number') }}</th>
                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('carrier.dashboard.agent') }}</th>
                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('carrier.dashboard.status') }}</th>
                    <th class="px-4 py-2.5 text-start font-semibold">{{ __('carrier.dashboard.assigned_date') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($recentAssignments as $a)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ substr($a->id, 0, 8) }}…</td>
                    <td class="px-4 py-2.5 font-medium text-gray-900">{{ $a->agent?->name ?? '—' }}</td>
                    <td class="px-4 py-2.5">
                        @php
                            $colors = ['assigned'=>'amber','accepted'=>'blue','picked_up'=>'purple','delivered'=>'emerald','failed'=>'red'];
                            $labels = [
                                'assigned'  => __('carrier.assignments.status_assigned'),
                                'accepted'  => __('carrier.assignments.status_accepted'),
                                'picked_up' => __('carrier.assignments.status_picked_up'),
                                'delivered' => __('carrier.assignments.status_delivered'),
                                'failed'    => __('carrier.assignments.status_failed'),
                                'cancelled' => __('carrier.assignments.status_cancelled'),
                            ];
                            $c = $colors[$a->status->value] ?? 'gray';
                        @endphp
                        @include('carrier.partials._badge', ['tone' => $c, 'label' => $labels[$a->status->value] ?? $a->status->value, 'class' => ''])
                    </td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $a->assigned_at?->format('Y-m-d H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@endsection
