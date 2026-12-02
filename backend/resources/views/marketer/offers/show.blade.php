@extends('layouts.marketer')
@section('title', __('affiliate_pool.marketer.offer_title'))
@section('page-title', __('affiliate_pool.marketer.offer_title'))

@section('content')
@php
    $product = $campaign->vendorListing?->productVariant?->product;
    $title = $product ? localized($product, 'name') : localized($campaign->classifiedListing, 'title');
@endphp
<div class="space-y-4 max-w-3xl">
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ $errors->first() }}</div>
    @endif
    <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
        <h2 class="text-lg font-bold text-gray-900">{{ $title }}</h2>
        <dl class="grid grid-cols-2 gap-3 text-sm">
            @if($campaign->listed_in_pool)
                <div><dt class="text-gray-500 text-xs">{{ __('affiliate_pool.marketer.rate') }}</dt><dd class="font-semibold">{{ (float) $campaign->offer_commission_rate }}%</dd></div>
            @endif
            <div><dt class="text-gray-500 text-xs">{{ __('affiliate_pool.marketer.expected') }}</dt><dd class="font-semibold text-green-700">{{ \App\Support\Money::format($commission->net) }} {{ $campaign->currency }}</dd></div>
            @if($campaign->offer_buyer_discount_value)
                <div><dt class="text-gray-500 text-xs">{{ __('affiliate_pool.marketer.buyer_discount_label') }}</dt><dd>{{ $campaign->offer_buyer_discount_type === 'percent' ? (float) $campaign->offer_buyer_discount_value.'%' : \App\Support\Money::format($campaign->offer_buyer_discount_value).' '.$campaign->currency }}</dd></div>
            @endif
            <div><dt class="text-gray-500 text-xs">{{ __('affiliate_pool.marketer.samples') }}</dt><dd>{{ $samplesLeft }}</dd></div>
            @if($campaign->ends_at)<div><dt class="text-gray-500 text-xs">{{ __('affiliate_pool.marketer.ends') }}</dt><dd>{{ $campaign->ends_at->toDateString() }}</dd></div>@endif
        </dl>
        @if($campaign->notes)<p class="text-sm text-gray-600 whitespace-pre-line">{{ $campaign->notes }}</p>@endif
    </div>

    @if($campaign->materials->isNotEmpty())
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-3">{{ __('affiliate_pool.marketer.materials') }}</h3>
            <ul class="space-y-2 text-sm">
                @foreach($campaign->materials as $material)
                    <li class="flex items-center justify-between gap-3">
                        <span>{{ __('affiliate_pool.material_types.'.$material->type) }} — {{ app()->getLocale() === 'ar' ? ($material->caption_ar ?: $material->caption_en) : ($material->caption_en ?: $material->caption_ar) }}</span>
                        @if($material->path)<a href="{{ route('marketer.offers.materials.download', [$campaign, $material]) }}" class="text-primary-700 hover:underline">{{ __('affiliate_pool.marketer.download') }}</a>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 p-5">
        @if($invitation)
            <a href="{{ route('marketer.offers.claimed', $invitation) }}" class="inline-block px-4 py-2 bg-gray-900 text-white rounded-lg text-sm">{{ __('affiliate_pool.marketer.my_link') }}</a>
        @elseif(! $stockOk)
            <p class="text-sm text-amber-700">{{ __('affiliate_pool.errors.offer_paused') }}</p>
        @else
            <form method="POST" action="{{ route('marketer.offers.claim', $campaign) }}" class="space-y-3">
                @csrf
                @if($samplesLeft > 0)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="request_sample" value="1"> {{ __('affiliate_pool.marketer.request_sample') }}</label>
                @endif
                <button class="px-5 py-2 bg-primary-600 text-white font-bold rounded-lg text-sm hover:bg-primary-700" data-claim>{{ __('affiliate_pool.marketer.claim') }}</button>
            </form>
        @endif
    </div>
</div>
@endsection
