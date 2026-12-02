@extends('layouts.marketer')
@section('title', __('affiliate_pool.marketer.claimed_title'))
@section('page-title', __('affiliate_pool.marketer.claimed_title'))

@section('content')
@php
    $campaign = $invitation->campaign;
    $product = $campaign?->vendorListing?->productVariant?->product;
    $title = $product ? localized($product, 'name') : localized($campaign?->classifiedListing, 'title');
    $share = $invitation->referral_link.($code ? ' — '.__('affiliate_pool.marketer.code_label').': '.$code->code : '');
@endphp
<div class="space-y-4 max-w-2xl" x-data="{ copied: '' }" data-claimed>
    @if(session('success'))<div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-3 text-sm">{{ session('success') }}</div>@endif
    <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
        <h2 class="text-lg font-bold text-gray-900">{{ $title }}</h2>
        <div>
            <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.marketer.link_label') }}</label>
            <div class="flex gap-2">
                <input type="text" readonly value="{{ $invitation->referral_link }}" dir="ltr" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm" data-referral-link>
                <button type="button" class="px-3 py-2 border rounded-lg text-sm" @click="navigator.clipboard.writeText(@js($invitation->referral_link)); copied = 'link'">
                    <span x-text="copied === 'link' ? @js(__('affiliate_pool.marketer.copied')) : @js(__('affiliate_pool.marketer.copy'))"></span>
                </button>
            </div>
        </div>
        @if($code)
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.marketer.code_label') }}</label>
                <div class="flex gap-2 items-center">
                    <span class="font-mono text-lg font-bold tracking-wider" data-claim-code>{{ $code->code }}</span>
                    <button type="button" class="px-3 py-1.5 border rounded-lg text-sm" @click="navigator.clipboard.writeText(@js($code->code)); copied = 'code'">
                        <span x-text="copied === 'code' ? @js(__('affiliate_pool.marketer.copied')) : @js(__('affiliate_pool.marketer.copy'))"></span>
                    </button>
                </div>
                <p class="text-xs text-gray-500 mt-1">{{ $code->coupon_id ? __('affiliate_pool.marketer.code_hint_discount') : __('affiliate_pool.marketer.code_hint') }}</p>
            </div>
        @endif
        @if($qrUrl)
            <div>
                <label class="block text-xs text-gray-500 mb-1">QR</label>
                <img src="{{ $qrUrl }}" alt="QR" class="w-40 h-40 border rounded">
                <a href="{{ $qrUrl }}" download class="text-sm text-primary-700 hover:underline">{{ __('affiliate_pool.marketer.download') }}</a>
            </div>
        @endif
        <a href="https://wa.me/?text={{ urlencode($share) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg text-sm">{{ __('affiliate_pool.marketer.share_whatsapp') }}</a>
        @if($sample)
            <p class="text-sm text-gray-600">{{ __('affiliate_pool.marketer.sample_status.'.$sample->request_status) }}</p>
        @endif
    </div>
    <a href="{{ route('marketer.offers.index') }}" class="text-sm text-gray-500">&larr; {{ __('affiliate_pool.marketer.title') }}</a>
</div>
@endsection
