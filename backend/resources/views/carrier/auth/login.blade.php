<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1E293B">
    <title>{{ __('carrier.auth.login_title') }} | {{ __('carrier.auth.title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="carrier-shell min-h-screen bg-gray-50 text-gray-900 antialiased">

    <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        {{-- Identity panel (slate + amber), desktop only --}}
        <div class="relative hidden overflow-hidden bg-slate-800 p-10 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-amber-600" aria-hidden="true">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                </span>
                <span class="text-lg font-bold">Nawy</span>
            </div>
            <div>
                <p class="text-3xl font-bold leading-tight">{{ __('carrier.auth.title') }}</p>
                <p class="mt-2 max-w-sm text-slate-300">{{ __('carrier.auth.subtitle') }}</p>
            </div>
            <div class="h-1 w-16 rounded-full bg-amber-500" aria-hidden="true"></div>
        </div>

        {{-- Form --}}
        <div class="flex items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:text-start">
                    <span class="mb-4 inline-flex size-12 items-center justify-center rounded-xl bg-slate-800 text-amber-500 lg:hidden" aria-hidden="true">
                        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                    </span>
                    <h1 class="text-2xl font-bold text-gray-900">{{ __('carrier.auth.title') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">{{ __('carrier.auth.subtitle') }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8">
                    <form method="POST" action="{{ route('carrier.login.post') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label class="form-label">{{ __('carrier.common.email') }}</label>
                            <input type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"
                                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30 @error('email') border-red-400 @enderror">
                            @error('email')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">{{ __('carrier.common.password') }}</label>
                            <input type="password" name="password" required
                                   class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="remember" id="remember" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <label for="remember" class="text-sm text-gray-600">{{ __('carrier.auth.remember_me') }}</label>
                        </div>

                        <button type="submit" class="btn-primary w-full py-2.5">
                            {{ __('carrier.auth.submit') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
