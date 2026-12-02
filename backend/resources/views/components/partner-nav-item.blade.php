@props([
    'route',
    'icon'  => 'squares-2x2',
    'label' => '',
    'badge' => null,
    // Redesign 2026-12: optional extra route patterns that also highlight this item
    // (e.g. 'partner.orders.*' so the order detail page keeps "My Orders" active).
    // Presentation only: the link target is always route($route).
    'match' => null,
])

@php
    $isActive = request()->routeIs($route) || ($match && request()->routeIs(...(array) $match));
    $href = Route::has($route) ? route($route) : '#';
    // Phase 2 (owner-approved visibility change): a staff member who would be refused by the route's own
    // vendor.can middleware no longer sees the link (VendorPermissionMiddleware redirected them back).
    $canOpen = ! Route::has($route) || app(\App\Services\NavigationService::class)->vendorCanOpenRoute($route);
@endphp

@if($canOpen)

{{-- Redesign 2026-12: classes `nav-item nav-subitem` + data-nav-search feed the menu search in
     resources/js/components/layout.js; data-nav-active is what <x-partner-nav-group> checks to auto-open. --}}
<a href="{{ $href }}"
   title="{{ $label }}"
   data-nav-search="{{ $label }} {{ $route }}"
   @if($isActive) data-nav-active="1" aria-current="page" @endif
   @class([
       'pn-item nav-item nav-subitem',
       'is-active' => $isActive,
   ])>
    <x-heroicon :name="$icon" class="pn-item-icon" />
    <span class="pn-item-label sidebar-label">{{ $label }}</span>
    @if($badge)
        <span class="pn-item-badge sidebar-badge">{{ $badge }}</span>
    @endif
</a>
@endif
