<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('common.travel_agency_portal_title')) | {{ __('common.travel_agency_portal_title') }}</title>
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
    {{-- Redesign 2026-12: the panel chrome styles (#ta-sidebar, #ta-content, #ta-topbar, #ta-main, .nav-badge …) moved to resources/css/redesign/travel-agency.css --}}
    <style>[x-cloak] { display: none !important; }</style>
    @stack('styles')
</head>
<body class="ta-body bg-gray-50 text-gray-900 antialiased {{ app()->getLocale() === 'ar' ? 'font-cairo' : 'font-inter' }}">

    @php
        // Redesign 2026-12: grouped sidebar. Route names, routeIs() patterns and every visibility
        // condition below are identical to the previous flat list, except the Phase 2 owner-approved Team/Roles and Bank Accounts rules (see comments on those items).
        $taUser = auth()->guard('travel_agency')->user();
        $taIsAr = app()->getLocale() === 'ar';
        $taT = fn (string $en, string $ar): string => $taIsAr ? $ar : $en;
        $taCanReports = (bool) $taUser?->can('reports.view');
        $taNav = [
            [
                'label' => $taT('Overview', 'نظرة عامة'),
                'items' => [
                    ['route' => 'travel-agency.dashboard', 'active' => ['travel-agency.dashboard'], 'label' => __('travel.nav.dashboard'), 'icon' => 'squares-2x2'],
                    ['route' => 'travel-agency.performance.index', 'active' => ['travel-agency.performance.*'], 'label' => __('travel.nav.performance'), 'icon' => 'arrow-trending-up', 'show' => $taCanReports],
                ],
            ],
            [
                'label' => $taT('Inquiries & bookings', 'الاستفسارات والحجوزات'),
                'items' => [
                    ['route' => 'travel-agency.inquiries.index', 'active' => ['travel-agency.inquiries.*'], 'label' => __('travel.inquiries.interested_clients'), 'icon' => 'inbox', 'badge' => $newInquiriesCount ?? 0, 'badgeClass' => 'rose'],
                    ['route' => 'travel-agency.bookings.index', 'active' => ['travel-agency.bookings.*'], 'label' => __('travel.nav.bookings'), 'icon' => 'calendar', 'badge' => $pendingBookingsCount ?? 0],
                ],
            ],
            [
                'label' => $taT('Packages', 'الباقات'),
                'items' => [
                    ['route' => 'travel-agency.packages.index', 'active' => ['travel-agency.packages.*'], 'label' => __('travel.nav.packages'), 'icon' => 'globe-alt'],
                    ['route' => 'travel-agency.bookable-units.index', 'active' => ['travel-agency.bookable-units.*'], 'label' => __('travel.bookable_units.title'), 'icon' => 'building-storefront'],
                    ['route' => 'travel-agency.campaigns.index', 'active' => ['travel-agency.campaigns.*'], 'label' => __('travel.nav.campaigns'), 'icon' => 'megaphone', 'show' => (bool) $taUser?->can('campaigns.view')],
                ],
            ],
            [
                'label' => $taT('Team', 'الفريق'),
                'items' => [
                    // Phase 2 (owner-approved): same rule as the routes' TravelAgencyPermissionMiddleware
                    // (owner, or a member holding team.view / roles.view). Was owner-only.
                    ['route' => 'travel-agency.team.index', 'active' => ['travel-agency.team.*'], 'label' => __('travel.nav.team'), 'icon' => 'user-group', 'show' => (bool) ($taUser?->isOwner() || $taUser?->can('team.view'))],
                    ['route' => 'travel-agency.roles.index', 'active' => ['travel-agency.roles.*'], 'label' => __('travel.nav.roles'), 'icon' => 'key', 'show' => (bool) ($taUser?->isOwner() || $taUser?->can('roles.view'))],
                ],
            ],
            [
                'label' => $taT('Finance & reports', 'المالية والتقارير'),
                'items' => [
                    ['route' => 'travel-agency.finance.revenue', 'active' => ['travel-agency.finance.revenue'], 'label' => __('travel.nav.finance_revenue'), 'icon' => 'banknotes', 'show' => $taCanReports],
                    ['route' => 'travel-agency.finance.payouts', 'active' => ['travel-agency.finance.payouts'], 'label' => __('travel.nav.finance_payouts'), 'icon' => 'arrow-up-tray', 'show' => $taCanReports],
                    ['route' => 'travel-agency.finance.sales-report', 'active' => ['travel-agency.finance.sales-report'], 'label' => __('travel.nav.finance_sales_report'), 'icon' => 'table-cells', 'show' => $taCanReports],
                    ['route' => 'travel-agency.finance.wallet', 'active' => ['travel-agency.finance.wallet'], 'label' => __('travel.nav.finance_wallet'), 'icon' => 'wallet', 'show' => (bool) $taUser?->can('bank_accounts.view')],
                    ['route' => 'travel-agency.reports.revenue', 'active' => ['travel-agency.reports.revenue'], 'label' => __('travel.nav.reports_revenue'), 'icon' => 'chart-bar', 'show' => $taCanReports],
                    ['route' => 'travel-agency.reports.bookings', 'active' => ['travel-agency.reports.bookings'], 'label' => __('travel.nav.reports_bookings'), 'icon' => 'clipboard-document-list', 'show' => $taCanReports],
                    ['route' => 'travel-agency.reports.packages', 'active' => ['travel-agency.reports.packages'], 'label' => __('travel.nav.reports_packages'), 'icon' => 'star', 'show' => $taCanReports],
                ],
            ],
            [
                'label' => $taT('Settings', 'الإعدادات'),
                'items' => [
                    ['route' => 'travel-agency.profile.edit', 'active' => ['travel-agency.profile.*'], 'label' => __('travel.nav.profile'), 'icon' => 'user-circle'],
                    // Phase 2 (owner-approved): shown exactly when the page opens — feature flag on
                    // (BankAccountController aborts 404 otherwise), owner (requireOwner) and bank_accounts.view
                    // (route middleware). The dead class="hidden" is gone.
                    ['route' => 'travel-agency.bank-accounts.index', 'active' => ['travel-agency.bank-accounts.*', 'travel-agency.change-requests.*'], 'label' => __('travel.nav.bank_accounts'), 'icon' => 'lock-closed', 'show' => config('features.travel_agency_bank_accounts', false) && (bool) $taUser?->isOwner() && ((bool) $taUser?->is_owner || (bool) $taUser?->can('bank_accounts.view'))],
                    ['route' => 'travel-agency.support.index', 'active' => ['travel-agency.support.*'], 'label' => __('travel.nav.support'), 'icon' => 'information-circle', 'badge' => $openTicketsCount ?? 0, 'show' => (bool) $taUser?->can('support.view')],
                ],
            ],
        ];
    @endphp

    {{-- Sidebar: white rail, ocean identity (off-canvas drawer below lg) --}}
    <aside id="ta-sidebar">
        <div class="brand">
            <span class="brand-icon" aria-hidden="true">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="brand-name">{{ $taUser->name }}</span>
                <span class="ta-panel-chip">{{ __('common.travel_agency_portal_title') }}</span>
            </span>
            <button type="button" class="ta-icon-btn lg:hidden" onclick="toggleMobileSidebar()" aria-label="{{ __('travel.nav.toggle_menu') }}">
                <x-heroicon name="x-mark" class="w-5 h-5" />
            </button>
        </div>

        <nav id="ta-nav" aria-label="{{ __('common.travel_agency_portal_title') }}">
            @foreach($taNav as $taGroup)
                @php $taItems = array_filter($taGroup['items'], fn ($i) => $i['show'] ?? true); @endphp
                @if(count($taItems))
                <div class="ta-nav-group">
                    <div class="ta-nav-label">{{ $taGroup['label'] }}</div>
                    @foreach($taItems as $taItem)
                        @php $taActive = request()->routeIs(...$taItem['active']); @endphp
                        <a href="{{ route($taItem['route']) }}"
                            class="{{ ! empty($taItem['hidden']) ? 'hidden' : '' }} {{ $taActive ? 'active' : '' }}"
                            @if($taActive) aria-current="page" @endif>
                            <x-heroicon :name="$taItem['icon']" class="ta-nav-icon" />
                            <span class="min-w-0 flex-1 truncate">{{ $taItem['label'] }}</span>
                            @if(($taItem['badge'] ?? 0) > 0)
                                <span class="nav-badge {{ $taItem['badgeClass'] ?? '' }}">{{ $taItem['badge'] > 99 ? '99+' : $taItem['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
                @endif
            @endforeach
        </nav>

        <div class="sidebar-footer">
            @if(($taAgency ?? null)?->name && $taAgency->name !== $taUser->name)
                <div class="px-3 pb-2 text-xs text-gray-400 truncate">{{ $taAgency->name }}</div>
            @endif
            <form method="POST" action="{{ route('travel-agency.logout') }}">
                @csrf
                <button type="submit" class="ta-logout">
                    <x-heroicon name="arrow-right-on-rectangle" class="ta-nav-icon rtl:-scale-x-100" />
                    <span>{{ __('travel.nav.logout') }}</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Drawer backdrop (mobile/tablet). Clicks outside the sidebar already close it via the handler below. --}}
    <div id="ta-backdrop" aria-hidden="true"></div>

    {{-- Content --}}
    <div id="ta-content">

        <header id="ta-topbar">
            <div class="flex items-center gap-2 min-w-0">
                {{-- Mobile hamburger --}}
                <button class="lg:hidden ta-icon-btn" onclick="toggleMobileSidebar()" aria-label="{{ __('travel.nav.toggle_menu') }}">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <h2 class="text-base sm:text-lg font-bold text-gray-900 truncate">@yield('page-title', __('travel.nav.dashboard'))</h2>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <x-notification-bell guard="travel_agency" />

                {{-- Language Switcher (AR / EN) --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold
                               text-gray-600 hover:text-sky-700 hover:bg-sky-50 border border-gray-200
                               transition-colors duration-150">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10
                                   5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                        </svg>
                        <span>{{ strtoupper(app()->getLocale()) }}</span>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute end-0 mt-2 w-36 bg-white rounded-xl shadow-lg border border-gray-100 z-50 py-1 overflow-hidden">
                        <form method="POST" action="{{ route('travel-agency.locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <button type="submit"
                                class="w-full text-start px-3 py-2.5 text-sm text-gray-700 hover:bg-sky-50 hover:text-sky-700
                                       flex items-center justify-between transition-colors">
                                <span>{{ __('travel.nav.lang_en') }}</span>
                                @if(app()->getLocale() === 'en')
                                    <svg class="w-3.5 h-3.5 text-sky-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        </form>
                        <form method="POST" action="{{ route('travel-agency.locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="ar">
                            <button type="submit"
                                class="w-full text-start px-3 py-2.5 text-sm text-gray-700 hover:bg-sky-50 hover:text-sky-700
                                       flex items-center justify-between transition-colors">
                                <span>{{ __('travel.nav.lang_ar') }}</span>
                                @if(app()->getLocale() === 'ar')
                                    <svg class="w-3.5 h-3.5 text-sky-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="ta-main">
            @if(session('success'))
            <div class="mb-4 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm">
                {{ session('success') }}
            </div>
            @endif
            @if(session('error'))
            <div class="mb-4 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm">
                {{ session('error') }}
            </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleMobileSidebar() {
            document.getElementById('ta-sidebar').classList.toggle('open');
        }
        document.addEventListener('click', function (e) {
            var sidebar = document.getElementById('ta-sidebar');
            var hamburger = e.target.closest('[aria-label="{{ __('travel.nav.toggle_menu') }}"]');
            if (sidebar && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !hamburger) {
                sidebar.classList.remove('open');
            }
        });
        // Redesign 2026-12 (presentational): Escape closes the drawer; keep the active item visible in the rail.
        document.addEventListener('keydown', function (e) {
            var sidebar = document.getElementById('ta-sidebar');
            if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) sidebar.classList.remove('open');
        });
        (function () {
            var nav = document.getElementById('ta-nav');
            var active = nav && nav.querySelector('a.active');
            if (active && active.offsetTop > nav.clientHeight - 48) nav.scrollTop = active.offsetTop - nav.clientHeight / 2;
        })();
    </script>

    @stack('scripts')
</body>
</html>
