<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFFFF">
    <title>{{ __('delivery.auth.sign_in_title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])

    <style>
        .delivery-login { display: flex; align-items: center; justify-content: center; }

        .login-card {
            width: 100%;
            max-width: 400px;
            padding: 32px 24px calc(32px + var(--safe-bottom));
        }

        .form-field {
            background: #fff;
            border: 1.5px solid #D3D6DF;
            border-radius: 14px;
            padding: 16px;
            color: #16181E;
            font-size: 16px;
            width: 100%;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
            -webkit-appearance: none;
        }

        .form-field::placeholder { color: #A3A9B8; }

        .form-field:focus { border-color: #06807F; box-shadow: 0 0 0 3px rgba(6, 128, 127, .15); }

        .btn-login {
            width: 100%;
            min-height: 56px;
            background: #06807F;
            color: #fff;
            font-size: 17px;
            font-weight: 700;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            transition: opacity 0.15s, transform 0.1s, background-color .15s;
        }

        .btn-login:hover { background: #086B6B; }
        .btn-login:active { opacity: 0.9; transform: scale(0.98); }

        .error-box {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 14px;
        }
    </style>
</head>

<body class="delivery-app delivery-login antialiased">

    <div class="login-card">

        {{-- Logo --}}
        <div class="text-center mb-10">
            <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-green-600 text-white" aria-hidden="true">
                <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
            </span>
            <div class="inline-flex items-baseline gap-1.5 mb-2">
                <span class="text-gray-900 font-extrabold text-3xl tracking-tight">Nawy</span>
                <span class="text-green-700 text-lg font-semibold">{{ __('delivery.auth.brand_name') }}</span>
            </div>
            <p class="text-gray-500 text-sm mt-1">{{ __('delivery.auth.sign_in_subtitle') }}</p>
        </div>

        {{-- Error --}}
        @if($errors->any())
            <div class="error-box mb-5">{{ $errors->first() }}</div>
        @endif

        {{-- Form --}}
        <form method="POST" action="{{ route('delivery.login.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">{{ __('delivery.auth.phone_number') }}</label>
                <input type="tel" name="phone" value="{{ old('phone') }}" class="form-field" dir="ltr"
                    placeholder="+20 XXX XXX XXXX" autocomplete="username" autofocus required>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">{{ __('delivery.auth.password') }}</label>
                <input type="password" name="password" class="form-field" placeholder="••••••••"
                    autocomplete="current-password" required>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <label class="flex min-h-11 items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="remember" value="1" class="w-5 h-5 rounded accent-primary-600">
                    <span class="text-gray-600 text-sm">{{ __('delivery.auth.keep_signed_in') }}</span>
                </label>
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-login">{{ __('delivery.auth.sign_in') }}</button>
            </div>
        </form>

        <p class="text-center text-gray-500 text-xs mt-8">
            {{ __('delivery.auth.trouble_contact_dispatcher') }}
        </p>

    </div>

</body>

</html>
