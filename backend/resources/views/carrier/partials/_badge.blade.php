{{--
    Redesign 2026-12: status chip with a literal class map so Tailwind 4 can see every class
    (the views used to interpolate `bg-{{ $c }}-100 text-{{ $c }}-700`). Same colours as before.
    @param string $tone   amber|blue|indigo|purple|emerald|red|gray
    @param string $label
    @param string $class  optional extra classes (e.g. capitalize)
    @param string $size   'sm' (default, table cells) or 'md' (page header)
--}}
@php
    $toneClasses = [
        'amber'   => ['bg-amber-100 text-amber-700',     'bg-amber-500'],
        'blue'    => ['bg-blue-100 text-blue-700',       'bg-blue-500'],
        'indigo'  => ['bg-indigo-100 text-indigo-700',   'bg-indigo-500'],
        'purple'  => ['bg-purple-100 text-purple-700',   'bg-purple-500'],
        'emerald' => ['bg-emerald-100 text-emerald-700', 'bg-emerald-500'],
        'red'     => ['bg-red-100 text-red-700',         'bg-red-500'],
        'gray'    => ['bg-gray-100 text-gray-700',       'bg-gray-400'],
    ];
    [$toneBadge, $toneDot] = $toneClasses[$tone ?? 'gray'] ?? $toneClasses['gray'];
    $toneSize = ($size ?? 'sm') === 'md' ? 'px-3 py-1 text-sm' : 'px-2 py-0.5 text-xs';
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full {{ $toneSize }} font-medium whitespace-nowrap {{ $toneBadge }} {{ $class ?? '' }}"><span class="size-1.5 shrink-0 rounded-full {{ $toneDot }}" aria-hidden="true"></span>{{ $label }}</span>
