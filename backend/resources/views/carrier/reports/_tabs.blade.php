{{-- Redesign 2026-12: the six report tabs were copy-pasted in every report view. Same links, same active patterns, one place. --}}
@php
    $reportTabs = [
        ['route' => 'carrier.reports.orders',          'active' => 'carrier.reports.orders*',          'label' => __('carrier.reports.tab_orders')],
        ['route' => 'carrier.reports.earnings',        'active' => 'carrier.reports.earnings*',        'label' => __('carrier.reports.tab_earnings')],
        ['route' => 'carrier.reports.payouts',         'active' => 'carrier.reports.payouts*',         'label' => __('carrier.reports.tab_payouts')],
        ['route' => 'carrier.reports.cod-settlements', 'active' => 'carrier.reports.cod-settlements*', 'label' => __('carrier.reports.tab_cod_settlements')],
        ['route' => 'carrier.reports.performance',     'active' => 'carrier.reports.performance*',     'label' => __('carrier.reports.tab_performance')],
        ['route' => 'carrier.reports.claims',          'active' => 'carrier.reports.claims*',          'label' => __('carrier.reports.tab_claims')],
    ];
@endphp
<nav class="carrier-tabs mb-6" aria-label="{{ __('carrier.nav.reports') }}">
    @foreach($reportTabs as $tab)
        <a href="{{ route($tab['route']) }}"
           class="carrier-tab {{ request()->routeIs($tab['active']) ? 'is-active' : '' }}"
           @if(request()->routeIs($tab['active'])) aria-current="page" @endif>
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
