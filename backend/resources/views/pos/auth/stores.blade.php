@extends('layouts.pos')
@section('title', __('pos.stores.title'))
@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-xl font-black mb-4">{{ __('pos.stores.title') }}</h1>
    @if($stores->isEmpty())
        <div class="bg-white rounded-2xl p-6 text-gray-500">{{ __('pos.stores.none') }}</div>
    @endif
    <div class="grid sm:grid-cols-2 gap-3">
        @foreach($stores as $store)
        <form method="POST" action="{{ route('pos.stores.choose') }}">
            @csrf
            <input type="hidden" name="store_id" value="{{ $store->id }}">
            <button class="w-full text-start bg-white rounded-2xl p-5 shadow-[0_2px_12px_rgba(0,0,0,.08)] hover:ring-2 hover:ring-primary-600">
                <div class="font-bold text-lg">{{ $store->localizedName() }}</div>
                <div class="text-sm text-gray-500">{{ $store->code }} · {{ localized($store->country) }}</div>
            </button>
        </form>
        @endforeach
    </div>
</div>
@endsection
