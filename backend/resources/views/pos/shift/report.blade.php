@extends('layouts.pos')
@section('title', __('pos.shift.z_report'))
@section('content')
<div class="max-w-xl mx-auto bg-white rounded-2xl p-6 shadow-[0_2px_12px_rgba(0,0,0,.08)]">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-black">{{ $shift->isOpen() ? __('pos.shift.x_report') : __('pos.shift.z_report') }}</h1>
        <button onclick="window.print()" class="no-print h-10 px-4 rounded-[10px] border border-primary-600 text-primary-600 font-semibold">{{ __('pos.receipt.print') }}</button>
    </div>
    <p class="text-sm text-gray-500 mb-3">{{ $shift->store->localizedName() }} · {{ $shift->staff->name }} {{ $shift->register_label ? '· '.$shift->register_label : '' }}</p>
    @include('pos.shift._report')
    <div class="no-print mt-6"><a href="{{ route('pos.shift.create') }}" class="block text-center w-full h-12 leading-[3rem] bg-primary-600 text-white font-bold rounded-[10px]">{{ __('pos.shift.open_new') }}</a></div>
</div>
@endsection
