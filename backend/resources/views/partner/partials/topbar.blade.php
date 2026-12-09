@php
    $isAr = session('locale', 'ar') === 'ar';
    $vendorAdmin = auth()->guard('vendor')->user();
    $vendor = $vendorAdmin?->vendor;
    $vendorTypeLabel = $vendor?->business_type ? __('partner.profile.business_type_' . $vendor->business_type->value) : null;
@endphp

{{-- Redesign 2026-12: sticky top bar (64px) — drawer button, title/breadcrumb, search slot, language, notifications, account. --}}
<header id="topbar" class="pn-topbar">

    {{-- Mobile drawer toggle (layout.js opens body.sidebar-open) --}}
    <button type="button" id="mobile-menu-btn" class="pn-icon-btn md:hidden" aria-label="{{ __('admin.nav.open_menu') }}">
        <x-heroicon name="bars-3" class="w-5 h-5" />
    </button>

    {{-- Page title + optional breadcrumb --}}
    <div class="pn-topbar-title">
        @hasSection('breadcrumb')
            <nav class="pn-breadcrumb" aria-label="breadcrumb">@yield('breadcrumb')</nav>
        @endif
        <h2 class="pn-page-title">@yield('page-title', __('partner.dashboard.title'))</h2>
    </div>

    {{-- Search slot (pages may @section('topbar-search')) --}}
    @hasSection('topbar-search')
        <div class="pn-topbar-search hidden md:block">@yield('topbar-search')</div>
    @endif

    {{-- End actions --}}
    <div class="pn-topbar-actions">

        {{-- Language switcher --}}
        <div class="flex items-center">

            {{-- Hidden forms for each locale --}}
            <form id="form-locale-ar" method="POST" action="{{ route('partner.locale.switch') }}" class="hidden">
                @csrf
                <input type="hidden" name="locale" value="ar">
            </form>
            <form id="form-locale-en" method="POST" action="{{ route('partner.locale.switch') }}" class="hidden">
                @csrf
                <input type="hidden" name="locale" value="en">
            </form>

            {{-- Pill toggle --}}
            <div class="pn-lang" role="group">
                <button
                    type="button"
                    onclick="document.getElementById('form-locale-ar').submit()"
                    id="lang-btn-ar"
                    lang="ar"
                    @class(['pn-lang-btn', 'is-active' => $isAr])
                    @if($isAr) aria-pressed="true" @endif
                >ع</button>
                <button
                    type="button"
                    onclick="document.getElementById('form-locale-en').submit()"
                    id="lang-btn-en"
                    lang="en"
                    @class(['pn-lang-btn', 'is-active' => ! $isAr])
                    @if(! $isAr) aria-pressed="true" @endif
                >EN</button>
            </div>
        </div>

        {{-- Notifications --}}
        <x-page-help />
        <x-notification-bell guard="vendor" />

        {{-- User dropdown --}}
        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
            <button type="button" @click="open = !open" class="pn-account-btn" :aria-expanded="open.toString()">
                <span class="pn-avatar">{{ mb_substr($vendorAdmin?->name ?? 'V', 0, 1) }}</span>
                <span class="text-start hidden sm:block min-w-0">
                    <span class="block text-xs font-bold text-gray-800 truncate max-w-40">{{ $vendorAdmin?->name }}</span>
                    <span class="block text-xs text-gray-500 truncate max-w-40">{{ $vendorTypeLabel }}</span>
                </span>
                <x-heroicon name="chevron-down" class="w-3.5 h-3.5 text-gray-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
            </button>

            <div x-show="open" x-transition x-cloak class="pn-menu">
                <a href="#" class="pn-menu-item">
                    <x-heroicon name="user-circle" class="w-4 h-4 text-gray-400" />
                    {{ __('partner.nav.my_profile') }}
                </a>
                <a href="#" class="pn-menu-item">
                    <x-heroicon name="cog-6-tooth" class="w-4 h-4 text-gray-400" />
                    {{ __('partner.nav.settings') }}
                </a>
                <div class="border-t border-gray-100 my-1"></div>
                <form method="POST" action="{{ route('partner.logout') }}">
                    @csrf
                    <button type="submit" class="pn-menu-item w-full text-red-600 hover:bg-red-50">
                        <x-heroicon name="arrow-right-on-rectangle" class="w-4 h-4 rtl:-scale-x-100" />
                        {{ __('partner.nav.logout') }}
                    </button>
                </form>
            </div>
        </div>

    </div>
</header>
