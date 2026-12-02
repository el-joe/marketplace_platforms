<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('pos.auth.title') }}</title>
    <meta name="theme-color" content="#11535F">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-primary-800 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6 text-white">
            <div class="inline-flex items-center justify-center bg-brand-yellow text-primary-800 font-black text-xl px-4 py-2 rounded-xl mb-3">{{ __('pos.brand') }}</div>
            <h1 class="text-2xl font-black">{{ __('pos.auth.title') }}</h1>
            <p class="text-white/80 text-sm mt-1">{{ __('pos.auth.subtitle') }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <form method="POST" action="{{ route('pos.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold mb-1" for="phone">{{ __('pos.auth.phone') }}</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autofocus dir="ltr" placeholder="+9715XXXXXXXX"
                           class="w-full h-12 border border-gray-200 rounded-[10px] px-4 text-base focus:outline-none focus:ring-2 focus:ring-primary-600">
                    @error('phone')<p class="text-[#E12413] text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1" for="password">{{ __('pos.auth.password') }}</label>
                    <input id="password" type="password" name="password" required
                           class="w-full h-12 border border-gray-200 rounded-[10px] px-4 text-base focus:outline-none focus:ring-2 focus:ring-primary-600">
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-primary-600"> {{ __('pos.auth.remember') }}
                </label>
                <button type="submit" class="w-full h-12 bg-primary-600 hover:bg-primary-800 text-white font-bold rounded-[10px] text-base">{{ __('pos.auth.submit') }}</button>
            </form>
        </div>
        <form method="POST" action="{{ route('pos.locale.switch') }}" class="text-center mt-4">
            @csrf
            <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
            <button class="text-white/90 text-sm underline">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</button>
        </form>
    </div>
</body>
</html>
