@props(['label', 'icon' => null])

@php
    // Redesign 2026-12: a group starts open when one of its items is active. <x-partner-nav-item>
    // prints data-nav-active="1" from the same request()->routeIs() check that styles it as active
    // (previously this searched for the old active class string `bg-yellow-400/10`).
    $hasActiveChild = str_contains($slot->toHtml(), 'data-nav-active="1"');
    // Phase 2: <x-partner-nav-item> renders nothing for a route the staff member cannot open; a group
    // left with no links is not rendered (same rule as the admin menu's empty groups).
    $hasItems = str_contains($slot->toHtml(), 'pn-item nav-item');
@endphp

@if($hasItems)

{{-- Open/close is toggled by the `.nav-group-header` handler in resources/js/components/layout.js
     (session-only, nothing persisted); the menu search there also opens groups with matches. --}}
<div @class(['pn-group nav-group', 'is-open' => $hasActiveChild]) data-nav-search="{{ $label }}">
    <button type="button"
            class="pn-group-header nav-group-header"
            aria-expanded="{{ $hasActiveChild ? 'true' : 'false' }}">
        <span class="pn-group-label sidebar-group-label">{{ $label }}</span>
        <x-heroicon name="chevron-down" class="pn-group-chevron" />
    </button>
    <div class="pn-group-items nav-group-items">
        <div class="pn-group-items-inner">
            {{ $slot }}
        </div>
    </div>
</div>
@endif
