@extends('layouts.pos')
@section('title', __('pos.shift.open_title'))
@section('content')
<div class="max-w-md mx-auto bg-white rounded-2xl p-6 shadow-[0_2px_12px_rgba(0,0,0,.08)]">
    <h1 class="text-xl font-black mb-1">{{ __('pos.shift.open_title') }}</h1>
    <p class="text-sm text-gray-500 mb-4">{{ __('pos.shift.open_hint') }}</p>
    <form method="POST" action="{{ route('pos.shift.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold mb-1" for="opening_cash">{{ __('pos.shift.opening_cash') }} ({{ $posStore->country->currency_code }})</label>
            <input id="opening_cash" type="number" step="0.01" min="0" name="opening_cash" value="{{ old('opening_cash', 0) }}" required class="w-full h-12 border border-gray-200 rounded-[10px] px-4 text-lg" dir="ltr">
            @error('opening_cash')<p class="text-[#E12413] text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-semibold mb-1" for="register_label">{{ __('pos.shift.register') }}</label>
            <input id="register_label" type="text" name="register_label" value="{{ old('register_label') }}" maxlength="50" class="w-full h-12 border border-gray-200 rounded-[10px] px-4">
        </div>
        <button class="w-full h-12 bg-primary-600 text-white font-bold rounded-[10px]">{{ __('pos.shift.open_button') }}</button>
    </form>
</div>
@endsection
