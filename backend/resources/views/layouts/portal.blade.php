<!DOCTYPE html>
<html lang="{{ session('locale', 'ar') }}" dir="{{ session('locale', 'ar') === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth scroll-pt-[72px]">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', portal_content('layout', 'portal', 'default_title', 'Sell on Nawy', 'بيع على ناوي')) | {{ portal_content('layout', 'portal', 'title_suffix', 'Nawy for Sellers', 'ناوي للبائعين') }}</title>
    @php($metaDescription = trim(View::yieldContent('meta_description', portal_content('layout', 'portal', 'default_description', '', ''))))
    @if ($metaDescription !== '')
        {{-- yieldContent() already HTML-escapes both the section and the default --}}
        <meta name="description" content="{!! $metaDescription !!}">
    @endif

    <meta name="theme-color" content="#06807F">
    {{-- Redesign 2026-12: Cairo (Arabic) + Inter (English) from Google Fonts, applied by the [dir] rules in app.css --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @stack('head')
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
    @include('portal.partials.safari-fixes')
</head>

<body class="portal-shell bg-black text-white antialiased">

    @unless(View::hasSection('hide_nav'))
        @hasSection('nav')
            @yield('nav')
        @else
            @include('portal.partials.nav')
        @endif
    @endunless

    <main>
        @yield('content')
    </main>


    {{-- Scroll-to-top --}}
    <button id="scroll-top" class="fixed bottom-6 end-6 z-50 p-3 bg-primary-600 text-white rounded-full shadow-lg
               opacity-0 pointer-events-none transition-opacity duration-300 hover:bg-primary-700" aria-label="Scroll to top">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="m18 15-6-6-6 6" />
        </svg>
    </button>

    @stack('scripts')
</body>

</html>