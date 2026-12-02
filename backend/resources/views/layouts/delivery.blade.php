<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>@yield('title', __('common.delivery_title')) | Nawy</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
    window.trans = @json(__('js'));
    window.t = window.t || function (path, vars) {
        const parts = String(path).split('.');
        let cur = window.trans || {};
        for (const part of parts) {
            cur = cur == null ? undefined : cur[part];
            if (cur === undefined) return path;
        }
        if (typeof cur === 'string' && vars) {
            return cur.replace(/\{(\w+)\}/g, (_, key) => (vars[key] ?? ''));
        }
        return cur;
    };
    </script>


    @vite(['resources/css/app.css', 'resources/js/delivery/app.js'])
    @stack('head')

    {{-- Panel styles (shell, tab bar, cards, chips, toggle) live in resources/css/redesign/delivery.css, scoped under .delivery-app --}}
</head>

<body class="delivery-app antialiased">

    <div id="app-shell" x-data="deliveryApp()" @availability-changed.window="isAvailable = $event.detail.is_available">

        {{-- ── Header ─────────────────────────────────────────────────────────── --}}
        <header id="app-header">
            <div class="flex items-center justify-between gap-2 px-4 h-14">
                <div class="flex min-w-0 items-center gap-2">
                    @hasSection('header-left')
                        @yield('header-left')
                    @else
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-green-600 text-white" aria-hidden="true">
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                        </span>
                        <span class="text-lg font-bold tracking-tight text-gray-900">Nawy</span>
                        <span class="rounded-full bg-green-50 px-2 py-0.5 text-xs font-semibold text-green-700">{{ __('delivery.auth.brand_name') }}</span>
                    @endif
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @auth('delivery')
                        <x-notification-bell guard="delivery" />

                        {{-- Language Switcher (AR / EN) --}}
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                class="inline-flex min-h-10 items-center gap-1 rounded-lg border border-gray-200 px-2.5 text-xs font-semibold
                                       text-gray-700 transition-colors hover:bg-gray-50">
                                {{-- Globe icon --}}
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10
                                           5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                                </svg>
                                <span>{{ strtoupper(app()->getLocale()) }}</span>
                            </button>

                            <div x-show="open" @click.outside="open = false" x-cloak
                                 class="absolute end-0 mt-2 w-40 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg z-50">
                                {{-- English --}}
                                <form method="POST" action="{{ route('delivery.locale.switch') }}">
                                    @csrf
                                    <input type="hidden" name="locale" value="en">
                                    <button type="submit"
                                        class="flex min-h-11 w-full items-center justify-between px-3 text-start text-sm text-gray-800 transition-colors hover:bg-gray-50">
                                        <span>{{ __('delivery.nav.lang_en') }}</span>
                                        @if(app()->getLocale() === 'en')
                                            <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        @endif
                                    </button>
                                </form>
                                {{-- Arabic --}}
                                <form method="POST" action="{{ route('delivery.locale.switch') }}">
                                    @csrf
                                    <input type="hidden" name="locale" value="ar">
                                    <button type="submit"
                                        class="flex min-h-11 w-full items-center justify-between px-3 text-start text-sm text-gray-800 transition-colors hover:bg-gray-50">
                                        <span>{{ __('delivery.nav.lang_ar') }}</span>
                                        @if(app()->getLocale() === 'ar')
                                            <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        @endif
                                    </button>
                                </form>
                            </div>
                        </div>

                        @yield('header-right', '')
                    @endauth
                </div>
            </div>
        </header>

        {{-- ── COD Pending Remittance Alert ────────────────────────────────────── --}}
        @auth('delivery')
            @php
                $pendingCodSettlement = \App\Models\DeliveryAgentCodSettlement::where('agent_id', auth('delivery')->id())
                    ->where('status', 'pending')
                    ->where('net_to_remit', '>', 0)
                    ->orderByDesc('period_end')
                    ->first();
            @endphp
            @if($pendingCodSettlement)
                @php
                    $agent = auth('delivery')->user();
                    $codCurrency = $agent->country?->currency_code ?? $agent->zone?->country?->currency_code ?? 'SAR';
                    $isRtl = app()->getLocale() === 'ar';
                @endphp
                <div dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-start">
                    <a href="{{ route('delivery.cod-settlements.index') }}" class="flex items-start gap-2 text-sm font-medium leading-snug text-amber-900">
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span class="flex-1">
                            {{ __('delivery.cod.settlement_due', ['amount' => number_format($pendingCodSettlement->net_to_remit, 2) . ' ' . $codCurrency]) }}
                        </span>
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </a>
                </div>
            @endif
        @endauth

        {{-- ── Page Content ───────────────────────────────────────────────────── --}}
        <main id="page-content" class="px-4 pt-4">
            @if(session('success'))
                <div class="mb-3 flex items-start gap-2 rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-800" role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div class="mb-3 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-800" role="alert">
                    {{ session('error') ?? $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>

        {{-- ── Bottom Navigation ──────────────────────────────────────────────── --}}
        {{-- All 7 destinations kept: 4 primary tabs + "More" sheet (COD payments, Map, Profile), each one tap away. --}}
        @auth('delivery')
            @php
                $current = request()->route()->getName() ?? '';
                $navActive = fn (string $prefix, string $current): string
                    => str_starts_with($current, $prefix) ? 'active' : '';
                $moreActive = collect(['delivery.cod-settlements', 'delivery.map', 'delivery.profile'])
                    ->contains(fn (string $prefix): bool => str_starts_with($current, $prefix)) ? 'active' : '';
            @endphp
            <nav id="bottom-nav" x-data="{ more: false }" @keydown.escape.window="more = false">
                {{-- More sheet: secondary destinations, each one tap away --}}
                <div x-show="more" x-cloak x-transition.opacity class="d-more-overlay" @click="more = false" aria-hidden="true"></div>
                <div x-show="more" x-cloak x-transition class="d-more-sheet" id="delivery-more-sheet">
                    <div class="mx-auto mb-2 h-1 w-10 rounded-full bg-gray-200" aria-hidden="true"></div>
                    <a href="{{ route('delivery.cod-settlements.index') }}"
                       class="d-more-link {{ $navActive('delivery.cod-settlements', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span>{{ __('delivery.nav.cod_payments') }}</span>
                    </a>
                    <a href="{{ route('delivery.dashboard') }}#map"
                       class="d-more-link {{ $navActive('delivery.map', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-1.447-.894L15 9m0 8V9m0 0L9 7"/>
                        </svg>
                        <span>{{ __('delivery.nav.map') }}</span>
                    </a>
                    <a href="{{ route('delivery.profile.index') }}"
                       class="d-more-link {{ $navActive('delivery.profile', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>{{ __('delivery.nav.profile') }}</span>
                    </a>
                </div>

                <div class="relative flex h-16">
                    <a href="{{ route('delivery.dashboard') }}"
                       class="nav-item {{ $navActive('delivery.dashboard', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a1 1 0 01-1 1H4a1 1 0 01-1-1z"/><polyline stroke-linecap="round" stroke-linejoin="round" points="9 22 9 12 15 12 15 22"/>
                        </svg>
                        <span>{{ __('delivery.nav.home') }}</span>
                    </a>

                    <a href="{{ route('delivery.assignments.index') }}"
                       class="nav-item {{ $navActive('delivery.assignments', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/>
                        </svg>
                        <span>{{ __('delivery.nav.my_deliveries') }}</span>
                    </a>

                    <a href="{{ route('delivery.earnings.index') }}"
                       class="nav-item {{ $navActive('delivery.earnings', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ __('delivery.nav.earnings') }}</span>
                    </a>

                    <a href="{{ route('delivery.wallet.index') }}"
                       class="nav-item {{ $navActive('delivery.wallet', $current) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12V7H5a2 2 0 010-4h14v4M3 5v14a2 2 0 002 2h16v-5M18 12a2 2 0 100 4 2 2 0 000-4z"/>
                        </svg>
                        <span>{{ __('delivery.nav.wallet') }}</span>
                    </a>

                    <button type="button" class="nav-item {{ $moreActive }}" @click="more = !more"
                            :aria-expanded="more" aria-controls="delivery-more-sheet">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/>
                        </svg>
                        <span>{{ __('admin.more') }}</span>
                    </button>
                </div>
            </nav>
        @endauth

    </div>

    <script>
        function deliveryApp() {
            return {
                isAvailable: @json(auth('delivery')->user()?->is_available ?? false),
            };
        }
    </script>

    @stack('scripts')
</body>
</html>
