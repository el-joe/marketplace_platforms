@php
    $isServer = ($code ?? 500) >= 500;
    $kind = $isServer ? '5xx' : '4xx';
    $ref = $isServer ? \Illuminate\Support\Facades\Context::get('error_ref') : null;
    $rtl = app()->getLocale() === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $code ?? 500 }} — {{ __("common.exceptions.error_page.title_{$kind}") }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #f6f7f9; color: #1d2433; font-family: system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif; }
        .card { max-width: 30rem; width: 100%; background: #fff; border: 1px solid #e4e7ec; border-radius: 1rem; padding: 2.5rem 2rem; text-align: center; box-shadow: 0 1px 3px rgb(16 24 40 / .06); }
        .icon { width: 3.5rem; height: 3.5rem; margin: 0 auto 1.25rem; border-radius: 999px; display: grid; place-items: center; background: {{ $isServer ? '#fef3f2' : '#f2f4f7' }}; color: {{ $isServer ? '#d92d20' : '#475467' }}; }
        .code { font-size: .8125rem; font-weight: 600; color: #667085; letter-spacing: .04em; }
        h1 { font-size: 1.375rem; margin: .375rem 0 .75rem; }
        p { color: #475467; line-height: 1.6; font-size: .9375rem; }
        .ref { margin-top: 1.25rem; display: inline-flex; gap: .5rem; align-items: center; padding: .5rem .875rem; border-radius: .5rem; background: #f2f4f7; font-size: .875rem; }
        .ref code { font-family: ui-monospace, Menlo, monospace; font-weight: 700; direction: ltr; user-select: all; }
        .actions { margin-top: 1.75rem; display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; }
        .btn { padding: .625rem 1.125rem; border-radius: .5rem; font-weight: 600; font-size: .875rem; text-decoration: none; border: 1px solid #d0d5dd; color: #344054; background: #fff; cursor: pointer; font-family: inherit; }
        .btn-primary { background: #1d2433; border-color: #1d2433; color: #fff; }
    </style>
</head>
<body>
<main class="card" role="main">
    <div class="icon" aria-hidden="true">
        @if ($isServer)
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
        @else
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/><path d="M8.5 11h5"/></svg>
        @endif
    </div>
    <div class="code">{{ $code ?? 500 }}</div>
    <h1>{{ __("common.exceptions.error_page.title_{$kind}") }}</h1>
    <p>{{ __("common.exceptions.error_page.body_{$kind}") }}</p>
    @if ($ref)
        <div class="ref">{{ __('common.exceptions.error_page.reference') }}: <code>{{ $ref }}</code></div>
    @endif
    <div class="actions">
        <button type="button" class="btn" onclick="history.back()">{{ __('common.exceptions.error_page.back') }}</button>
        <a class="btn btn-primary" href="/">{{ __('common.exceptions.error_page.home') }}</a>
    </div>
</main>
</body>
</html>
