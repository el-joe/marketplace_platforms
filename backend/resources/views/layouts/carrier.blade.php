<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1E293B">
    <title>@yield('title', __('carrier.panel_title')) | {{ auth('shipping_supervisor')->user()?->company?->name ?? __('carrier.panel_title') }}</title>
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

    @vite(['resources/css/app.css', 'resources/js/portal/app.js'])
</head>
@php
    $carrierSupervisor = auth('shipping_supervisor')->user();
@endphp
<body class="carrier-shell min-h-screen bg-gray-50 text-gray-900 antialiased" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    <style>[x-cloak] { display: none !important; }</style>

    {{-- ── Sidebar (slate rail, amber identity). Drawer below lg. ── --}}
    <div x-show="menu" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" @click="menu = false" aria-hidden="true"></div>

    <aside id="carrier-sidebar"
           class="carrier-rail is-closed fixed inset-y-0 start-0 z-50 flex w-64 flex-col bg-slate-800 text-slate-300 transition-transform duration-200"
           :class="{ 'is-closed': !menu }"
           aria-label="{{ __('carrier.panel_title') }}">
        {{-- Brand / company --}}
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white" aria-hidden="true">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                </svg>
            </span>
            <div class="min-w-0 leading-tight">
                <div class="truncate text-sm font-bold text-white">{{ $carrierSupervisor?->company?->name }}</div>
                <div class="truncate text-xs text-slate-400">{{ $carrierSupervisor?->name }}</div>
            </div>
            <button type="button" class="ms-auto rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" @click="menu = false" aria-label="Menu">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation: same six destinations and permission conditions as before; grouped Operations / Team / Reports --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            {{-- Operations --}}
            <p class="carrier-nav-heading px-3 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('carrier.nav.group_operations') }}</p>
            <a href="{{ route('carrier.dashboard') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.dashboard') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.dashboard')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                <span>{{ __('carrier.nav.home') }}</span>
            </a>
            @if($carrierSupervisor?->hasPermission('view_orders'))
            <a href="{{ route('carrier.assignments.unassigned') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.assignments.unassigned') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.assignments.unassigned')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z"/></svg>
                <span>{{ __('carrier.nav.unassigned') }}</span>
            </a>
            <a href="{{ route('carrier.assignments.index') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.assignments.index') || request()->routeIs('carrier.assignments.show') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.assignments.index') || request()->routeIs('carrier.assignments.show')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                <span>{{ __('carrier.nav.assignments') }}</span>
            </a>
            @endif

            {{-- Team --}}
            <p class="carrier-nav-heading px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('carrier.nav.group_team') }}</p>
            <a href="{{ route('carrier.agents.index') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.agents.*') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.agents.*')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                <span>{{ __('carrier.nav.agents') }}</span>
            </a>
            @if($carrierSupervisor?->hasPermission('manage_agents'))
            <a href="{{ route('carrier.supervisors.index') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.supervisors.*') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.supervisors.*')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                <span>{{ __('carrier.nav.supervisors') }}</span>
            </a>
            @endif

            {{-- Reports --}}
            @if($carrierSupervisor?->hasPermission('view_reports'))
            <p class="carrier-nav-heading px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('carrier.nav.group_reports') }}</p>
            <a href="{{ route('carrier.reports.index') }}"
               class="carrier-nav-link {{ request()->routeIs('carrier.reports.*') ? 'is-active' : '' }}"
               @if(request()->routeIs('carrier.reports.*')) aria-current="page" @endif>
                <svg class="carrier-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                <span>{{ __('carrier.nav.reports') }}</span>
            </a>
            @endif
        </nav>

        <div class="border-t border-white/10 px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-amber-500/90">
            {{ __('carrier.panel_title') }}
        </div>
    </aside>

    {{-- ── Main column ── --}}
    <div class="lg:ps-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-gray-200 bg-white/95 px-4 backdrop-blur sm:px-6">
            <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-controls="carrier-sidebar"
                    class="-ms-1 rounded-lg p-2 text-gray-600 hover:bg-gray-100 lg:hidden" aria-label="Menu">
                <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="min-w-0 truncate text-sm font-semibold text-gray-700 lg:hidden">{{ $carrierSupervisor?->company?->name }}</div>

            <div class="ms-auto flex items-center gap-1 sm:gap-2">
                <x-notification-bell guard="shipping_supervisor" />

                {{-- Language switcher (AR / EN) --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm font-medium
                               text-gray-700 transition-colors hover:bg-gray-50">
                        {{-- Globe icon --}}
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10
                                   5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                        </svg>
                        <span>{{ strtoupper(app()->getLocale()) }}</span>
                        <svg class="size-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute end-0 z-50 mt-2 w-44 rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        {{-- English --}}
                        <form method="POST" action="{{ route('carrier.locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <button type="submit"
                                class="flex w-full items-center justify-between px-3 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                                <span>{{ __('carrier.nav.lang_en') }}</span>
                                @if(app()->getLocale() === 'en')
                                    <svg class="size-3.5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        </form>
                        {{-- Arabic --}}
                        <form method="POST" action="{{ route('carrier.locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="ar">
                            <button type="submit"
                                class="flex w-full items-center justify-between px-3 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                                <span>{{ __('carrier.nav.lang_ar') }}</span>
                                @if(app()->getLocale() === 'ar')
                                    <svg class="size-3.5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('carrier.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                        <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                        <span class="hidden sm:inline">{{ __('carrier.nav.logout') }}</span>
                        <span class="sr-only sm:hidden">{{ __('carrier.nav.logout') }}</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6 sm:py-8">
            {{-- Flash messages --}}
            @if(session('success'))
            <div class="mb-5 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                <svg class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif
            @if(session('error') || $errors->any())
            <div class="mb-5 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                <svg class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
