@extends('layouts.pos')
@section('title', __('pos.shift.close_title'))
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-2xl p-6 shadow-[0_2px_12px_rgba(0,0,0,.08)]">
    <h1 class="text-xl font-black mb-4">{{ __('pos.shift.x_report') }}</h1>
    @include('pos.shift._report')
    <form method="POST" action="{{ route('pos.shift.close') }}" class="mt-6 space-y-4 border-t border-gray-200 pt-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold mb-1" for="counted_cash">{{ __('pos.shift.counted_cash') }} ({{ $shift->currency }})</label>
            <input id="counted_cash" type="number" step="0.01" min="0" name="counted_cash" required class="w-full h-12 border border-gray-200 rounded-[10px] px-4 text-lg" dir="ltr">
            @error('counted_cash')<p class="text-[#E12413] text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-semibold mb-1" for="close_note">{{ __('pos.shift.note') }}</label>
            <textarea id="close_note" name="close_note" rows="2" maxlength="500" class="w-full border border-gray-200 rounded-[10px] px-4 py-2"></textarea>
        </div>
        <button class="w-full h-12 bg-[#E12413] text-white font-bold rounded-[10px]" onclick="return confirm(@js(__('pos.shift.close_confirm')))">{{ __('pos.shift.close_button') }}</button>
    </form>
</div>
@endsection
