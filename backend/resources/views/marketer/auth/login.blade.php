<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('marketer.auth.login_page_title') }}</title>
    <link href="https://fonts.bunny.net/css?family=cairo:400,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center" style="font-family:'Cairo',sans-serif;">
<form method="POST" action="{{ route('marketer.locale.switch') }}" class="fixed top-4 end-4 z-50">
    @csrf
    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
    <button type="submit" class="px-3 py-1 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-600 hover:bg-gray-100">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</button>
</form>
    <div class="w-full max-w-md">

        <div class="text-center mb-8">
            <div class="inline-flex w-14 h-14 rounded-2xl bg-violet-700 items-center justify-center font-black text-2xl text-white mb-3">M</div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('marketer.auth.login_portal_heading') }}</h1>
            <p class="text-gray-500 text-sm mt-1">{{ __('marketer.auth.login_subtitle') }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
            @if(session('status'))
                <div class="mb-4 p-3 bg-blue-50 text-blue-700 rounded-lg text-sm">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('marketer.login.post') }}" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.auth.email_label') }}</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 @error('email') border-red-500 @enderror">
                    @error('email') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('marketer.auth.password_label') }}</label>
                    <input type="password" name="password" required
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 text-gray-600">
                        <input type="checkbox" name="remember" class="rounded">
                        {{ __('marketer.auth.remember_me') }}
                    </label>
                    <a href="{{ route('marketer.auth.forgot') }}" class="text-primary-700 hover:underline">{{ __('marketer.auth.forgot_password_link') }}</a>
                </div>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-2.5 rounded-lg text-sm transition">
                    {{ __('marketer.auth.login_button') }}
                </button>
            </form>
        </div>

        <p class="text-center text-sm text-gray-500 mt-4">
            {{ __('marketer.auth.no_account') }}
            <a href="{{ route('marketer.register') }}" class="text-primary-700 font-semibold hover:underline">{{ __('marketer.auth.register_now') }}</a>
        </p>
    </div>
</body>
</html>
