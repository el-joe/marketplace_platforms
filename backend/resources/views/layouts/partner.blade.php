<!DOCTYPE html>
<html lang="{{ session('locale', 'ar') }}" dir="{{ session('locale', 'ar') === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('common.partner_dashboard_title')) | {{ __('common.partner_brand_title') }}</title>

    <meta name="theme-color" content="#06807F">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
    window.__formErrors = {{ Js::from($errors->getMessages()) }};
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


    @vite(['resources/css/app.css', 'resources/js/partner/app.js'])
    @stack('head')
    @stack('styles')
    <style>[x-cloak]{display:none!important}</style>
</head>

<body class="partner-shell antialiased">

    {{-- Payout hold warning banner --}}
    @if(auth()->guard('vendor')->user()?->vendor?->payout_hold_active)
        <div class="pn-hold-banner">
            {{ __('common.partner_payout_hold_banner') }}
        </div>
    @endif

    {{-- Redesign 2026-12: white rail (264 / 72 collapsed, off-canvas < 768px) + sticky top bar; main column scrolls. --}}
    <div class="pn-app">

        @include('partner.partials.sidebar')

        {{-- Main content --}}
        <div class="pn-main">
            @include('partner.partials.topbar')

            <main class="pn-content">
                <div class="pn-content-inner">
                    @if(session('success'))
                        <div class="pn-flash pn-flash-success" role="status">
                            <x-heroicon name="check-circle" class="w-5 h-5 shrink-0" />
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="pn-flash pn-flash-error" role="alert">
                            <x-heroicon name="exclamation-triangle" class="w-5 h-5 shrink-0" />
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>

    </div>

    @stack('scripts')
</body>

</html>