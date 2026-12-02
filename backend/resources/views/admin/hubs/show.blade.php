@extends('layouts.admin')

{{-- Redesign Phase 2 (stream admin-ia): read-only hub. Figma "16 Admin — Hubs".
     Every link is an existing screen, listed only when the viewer passes that route's permission
     (NavigationService::adminHubSections). Nothing on this page changes data. --}}

@section('title', __('admin_hubs.'.$hub.'.title'))

@section('content')
    @php $hubDescriptions = (array) trans('admin_hubs.descriptions'); @endphp
    <div class="admin-hub" data-hub="{{ $hub }}">
        <header class="admin-hub-header">
            <h1 class="text-2xl font-bold text-gray-900">{{ __('admin_hubs.'.$hub.'.title') }}</h1>
            <p class="text-sm text-gray-500 mt-1">
                {{ __('admin_hubs.'.$hub.'.subtitle') }} {{ __('admin_hubs.only_your_screens') }}
            </p>
        </header>

        @if(! empty($headlines))
            <div class="admin-hub-headlines">
                @foreach($headlines as $headline)
                    <x-stat-card :title="$headline['label']" :value="number_format($headline['value'])"
                        :href="route($headline['route'])" :icon="$headline['icon']" />
                @endforeach
            </div>
        @endif

        @forelse($sections as $section)
            <section class="admin-hub-section" aria-labelledby="hub-{{ $hub }}-{{ $section['key'] }}">
                <h2 id="hub-{{ $hub }}-{{ $section['key'] }}" class="admin-hub-section-title">
                    {{ __('admin_hubs.'.$hub.'.sections.'.$section['key']) }}
                </h2>
                <div class="admin-hub-grid">
                    @foreach($section['items'] as $item)
                        @php $count = $counts[$item['route']] ?? null; @endphp
                        <a href="{{ route($item['route'], $item['route_params'] ?? []) }}" class="admin-hub-tile"
                            data-hub-link="{{ $item['route'] }}">
                            <span class="admin-hub-tile-icon" aria-hidden="true">
                                <x-heroicon :name="$item['icon']" class="w-5 h-5" />
                            </span>
                            <span class="admin-hub-tile-text">
                                <span class="admin-hub-tile-title">{{ $item['label'] }}</span>
                                <span class="admin-hub-tile-desc">{{ $hubDescriptions[$item['route']] ?? '' }}</span>
                            </span>
                            @if($count)
                                <span class="admin-hub-tile-count">{{ number_format($count) }}</span>
                            @endif
                            <x-heroicon name="chevron-right" class="admin-hub-tile-chevron" />
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <x-empty-state :title="__('admin_hubs.empty')" />
        @endforelse
    </div>
@endsection
