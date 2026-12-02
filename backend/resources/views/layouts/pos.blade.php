<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', __('pos.title')) | {{ $posStore?->localizedName() ?? __('pos.title') }}</title>
    <meta name="theme-color" content="#11535F">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script>
    window.trans = @json(['pos' => __('pos.js')]);
    window.t = window.t || function (path, vars) {
        let cur = window.trans || {};
        for (const part of String(path).split('.')) { cur = cur == null ? undefined : cur[part]; if (cur === undefined) return path; }
        return (typeof cur === 'string' && vars) ? cur.replace(/\{(\w+)\}/g, (_, k) => (vars[k] ?? '')) : cur;
    };
    </script>
    @vite(['resources/css/app.css', 'resources/js/pos/app.js'])
    <style>[x-cloak]{display:none!important} @media print {.no-print{display:none!important}}</style>
    @stack('head')
</head>
<body class="bg-gray-100 min-h-screen text-gray-950">
    {{-- Redesign 2026-12: deep-teal POS bar; on narrow screens the nav drops to its own scrollable row. --}}
    <header class="no-print pos-header bg-primary-800 text-white">
        <div class="px-4 min-h-14 py-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <div class="flex items-center gap-3 min-w-0">
                <span class="bg-brand-yellow text-primary-800 font-black text-sm px-2 py-1 rounded-md">{{ __('pos.brand') }}</span>
                <div class="leading-tight min-w-0">
                    <div class="font-bold text-sm truncate">{{ $posStore?->localizedName() }}</div>
                    <div class="text-xs text-white/70 truncate">{{ $posStaff?->name }} · {{ $posStaff ? __('pos.roles.'.$posStaff->role) : '' }}</div>
                </div>
            </div>
            @if($posStaff ?? null)
            <nav class="pos-nav flex items-center gap-1 text-sm max-sm:w-full max-sm:overflow-x-auto">
                <a href="{{ route('pos.home') }}" @if(request()->routeIs('pos.home')) aria-current="page" @endif class="shrink-0 px-3 py-2 rounded-lg hover:bg-white/10 {{ request()->routeIs('pos.home') ? 'bg-white/15 font-bold shadow-[inset_0_-2px_0_var(--color-brand-yellow)]' : '' }}">{{ __('pos.nav.sale') }}</a>
                <a href="{{ route('pos.sales.index') }}" @if(request()->routeIs('pos.sales.*')) aria-current="page" @endif class="shrink-0 px-3 py-2 rounded-lg hover:bg-white/10 {{ request()->routeIs('pos.sales.*') ? 'bg-white/15 font-bold shadow-[inset_0_-2px_0_var(--color-brand-yellow)]' : '' }}">{{ __('pos.nav.today') }}</a>
                <a href="{{ route('pos.shift.close-form') }}" @if(request()->routeIs('pos.shift.*')) aria-current="page" @endif class="shrink-0 px-3 py-2 rounded-lg hover:bg-white/10 {{ request()->routeIs('pos.shift.*') ? 'bg-white/15 font-bold shadow-[inset_0_-2px_0_var(--color-brand-yellow)]' : '' }}">{{ __('pos.nav.shift') }}</a>
                <span class="mx-1 h-5 w-px bg-white/20 shrink-0" aria-hidden="true"></span>
                <form method="POST" action="{{ route('pos.locale.switch') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
                    <button class="px-3 py-2 rounded-lg hover:bg-white/10 font-semibold">{{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}</button>
                </form>
                <form method="POST" action="{{ route('pos.logout') }}" class="shrink-0">
                    @csrf
                    <button class="px-3 py-2 rounded-lg hover:bg-white/10 text-white/85">{{ __('pos.nav.logout') }}</button>
                </form>
            </nav>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="no-print mx-4 mt-3 rounded-lg bg-[#EFFDF2] border border-[#38AE04]/30 text-[#226b02] px-4 py-2 text-sm">{{ session('success') }}</div>
    @endif

    <main class="p-4">
        @yield('content')
    </main>
    {{-- Redesign 2026-12: masked dialog used by resources/js/pos/app.js posAsk() instead of window.prompt()
         for the void reason and the supervisor PIN (same values are sent as `reason` / `supervisor_pin`). --}}
    <template id="pos-ask-dialog"
              data-pin-title="{{ __('pos.pin.title') }}"
              data-pin-hint="{{ __('pos.pin.hint') }}"
              data-pin-confirm="{{ __('pos.pin.approve') }}"
              data-reason-confirm="{{ __('pos.sales.void') }}">
        <div class="no-print fixed inset-0 z-[70] flex items-center justify-center bg-gray-950/45 p-4" role="dialog" aria-modal="true">
            <form data-ask-form class="w-[360px] max-w-full bg-white rounded-2xl p-6 shadow-[0_20px_48px_rgba(16,24,40,.16)]">
                <h3 data-ask-title class="text-lg font-black text-gray-950"></h3>
                <p data-ask-hint class="text-sm text-gray-500 mt-1"></p>
                <input data-ask-input class="mt-3 w-full h-12 px-3 border border-gray-200 rounded-[10px] focus:outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20">
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" data-ask-cancel class="h-11 rounded-[10px] border border-gray-200 font-semibold hover:bg-gray-100">{{ __('pos.cancel') }}</button>
                    <button type="submit" data-ask-confirm class="h-11 rounded-[10px] bg-primary-800 hover:bg-primary-700 text-white font-bold"></button>
                </div>
            </form>
        </div>
    </template>

    @stack('scripts')
</body>
</html>
