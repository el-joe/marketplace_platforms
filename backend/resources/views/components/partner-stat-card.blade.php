@props([
    'title' => '',
    'value' => '0',
    'suffix' => null,
    'icon' => 'squares-2x2',
    'color' => 'gray',   // green | blue | warning | danger | success | primary | yellow | gray
    'link' => null,
])
@php
    $colorMap = [
        'green' => ['bg' => 'bg-green-50', 'icon' => 'bg-green-100 text-green-600', 'text' => 'text-green-700'],
        'blue' => ['bg' => 'bg-blue-50', 'icon' => 'bg-blue-100 text-blue-600', 'text' => 'text-blue-700'],
        'warning' => ['bg' => 'bg-yellow-50', 'icon' => 'bg-yellow-100 text-yellow-600', 'text' => 'text-yellow-700'],
        'danger' => ['bg' => 'bg-red-50', 'icon' => 'bg-red-100 text-red-600', 'text' => 'text-red-700'],
        'success' => ['bg' => 'bg-green-50', 'icon' => 'bg-green-100 text-green-600', 'text' => 'text-green-700'],
        'primary' => ['bg' => 'bg-primary-50', 'icon' => 'bg-primary-50 text-primary-600', 'text' => 'text-primary-700'],
        'yellow' => ['bg' => 'bg-yellow-50', 'icon' => 'bg-yellow-100 text-yellow-600', 'text' => 'text-yellow-700'],
        'gray' => ['bg' => 'bg-gray-50', 'icon' => 'bg-gray-100 text-gray-500', 'text' => 'text-gray-700'],
    ];
    $c = $colorMap[$color] ?? $colorMap['gray'];
    $tag = $link ? 'a' : 'div';
@endphp

{{-- Redesign 2026-12: KPI card per the design system (white surface, 14px radius, label → value, icon chip at the end). --}}
<{{ $tag }} @if($link) href="{{ $link }}" @endif
    {{ $attributes->merge(['class' => 'group bg-white rounded-xl border border-gray-200 p-4 sm:p-5 flex items-start gap-3 ' . ($link ? 'hover:border-primary-300 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-primary-500 transition-all' : '')]) }}>

    <div class="min-w-0 flex-1">
        <p class="text-xs sm:text-[13px] font-medium text-gray-500 leading-5 line-clamp-2">{{ $title }}</p>
        <p class="mt-1 text-xl sm:text-2xl font-bold text-gray-900 leading-tight tabular-nums break-words">
            {{ $value }}
            @if($suffix)
                <span class="text-xs sm:text-sm font-medium text-gray-500">{{ $suffix }}</span>
            @endif
        </p>
    </div>

    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg {{ $c['icon'] }} flex items-center justify-center shrink-0">
        <x-heroicon :name="$icon" class="w-4 h-4 sm:w-5 sm:h-5" />
    </div>

</{{ $tag }}>
