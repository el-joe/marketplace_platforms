@extends('layouts.partner')

@section('title', __('affiliate_pool.partner.title'))

@section('content')
<div class="space-y-6" data-partner-offers-market>
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('affiliate_pool.partner.title') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('affiliate_pool.partner.intro') }}</p>
    </div>

    @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"><ul class="list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if($listings->isNotEmpty())
    <div class="rounded-xl border bg-white p-5">
        <form method="GET" action="{{ route('partner.offers-market.index') }}" class="mb-4">
            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.listing') }}</label>
            <select name="listing" onchange="this.form.submit()" class="form-input w-full">
                @foreach($listings as $listing)
                    <option value="{{ $listing->id }}" @selected($selected?->id === $listing->id)>{{ localized($listing->productVariant?->product, 'name') }} — {{ \App\Support\Money::format($listing->price) }} {{ $listing->currency }}</option>
                @endforeach
            </select>
        </form>
        @if($selected)
            <p class="mb-3 text-xs {{ $stock >= $minStock ? 'text-gray-500' : 'text-red-600' }}">{{ __('affiliate_pool.partner.stock', ['stock' => $stock, 'min' => $minStock]) }}</p>
            <form method="POST" action="{{ route('partner.offers-market.store') }}" class="grid gap-4 md:grid-cols-3 text-sm" x-data="{ dtype: @js(old('buyer_discount_type', 'percent')) }" data-publish-offer>
                @csrf
                <input type="hidden" name="vendor_listing_id" value="{{ $selected->id }}">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.rate') }}</label>
                    <input type="number" name="commission_rate" step="0.01" min="0.01" max="90" required class="form-input w-full"
                           value="{{ old('commission_rate', $selected->affiliate_commission_percentage ?? max($minRate, 10)) }}">
                    <p class="text-xs text-gray-400 mt-1">{{ __('affiliate_pool.partner.rate_hint', ['min' => $minRate]) }}</p>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.discount_type') }}</label>
                    <select name="buyer_discount_type" x-model="dtype" class="form-input w-full">
                        <option value="">{{ __('affiliate_pool.partner.discount_none') }}</option>
                        <option value="percent">{{ __('affiliate_pool.partner.discount_percent') }}</option>
                        <option value="amount">{{ __('affiliate_pool.partner.discount_amount') }}</option>
                    </select>
                </div>
                <div x-show="dtype !== ''">
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.discount_value') }}</label>
                    <input type="number" name="buyer_discount_value" step="0.01" min="0" class="form-input w-full" value="{{ old('buyer_discount_value', 5) }}" x-bind:disabled="dtype === ''">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.budget') }}</label>
                    <input type="number" name="max_commission_budget" step="0.01" min="0" class="form-input w-full" value="{{ old('max_commission_budget') }}">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.ends_at') }}</label>
                    <input type="date" name="ends_at" class="form-input w-full" value="{{ old('ends_at', now()->addDays(30)->toDateString()) }}">
                </div>
                <label class="flex items-center gap-2 text-xs md:mt-5"><input type="hidden" name="influencers_allowed" value="0"><input type="checkbox" name="influencers_allowed" value="1" @checked(old('influencers_allowed', true))> {{ __('affiliate_pool.partner.influencers_allowed') }}</label>
                <div class="md:col-span-3">
                    <label class="block text-xs text-gray-500 mb-1">{{ __('affiliate_pool.partner.notes') }}</label>
                    <textarea name="notes" rows="2" class="form-input w-full">{{ old('notes') }}</textarea>
                </div>
                <div class="md:col-span-3"><button class="btn btn-primary btn-sm">{{ __('affiliate_pool.partner.publish') }}</button></div>
            </form>
        @endif
    </div>
    @endif

    <div class="rounded-xl border bg-white p-5 space-y-4">
        <h2 class="text-base font-semibold text-gray-900">{{ __('affiliate_pool.partner.offers_title') }}</h2>
        @forelse($offers as $offer)
            <div class="rounded-lg border p-4 space-y-3" data-partner-offer>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-medium text-gray-900">{{ localized($offer->vendorListing?->productVariant?->product, 'name') }}</div>
                        <div class="text-xs text-gray-500">{{ (float) $offer->offer_commission_rate }}% · {{ $offer->status }} · {{ __('affiliate_pool.partner.claims') }}: {{ $offer->claims_count }}
                            @if($offer->offer_buyer_discount_value) · {{ __('affiliate_pool.marketer.buyer_discount_label') }}: {{ $offer->offer_buyer_discount_type === 'percent' ? (float) $offer->offer_buyer_discount_value.'%' : \App\Support\Money::format($offer->offer_buyer_discount_value).' '.$offer->currency }}@endif
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-gray-700 mb-1">{{ __('affiliate_pool.partner.claimers_title') }}</h3>
                    <ul class="text-xs text-gray-600 space-y-1" data-offer-claimers>
                        @forelse($offer->invitations as $claim)
                            <li class="flex flex-wrap gap-2">
                                <span class="font-medium text-gray-800">{{ $claim->marketer?->name }}</span>
                                @if($claim->referral_link)<span class="text-gray-400 break-all" dir="ltr">{{ $claim->referral_link }}</span>@endif
                                <span class="text-gray-500">· {{ __('affiliate_pool.partner.claim_sales', ['count' => (int) $claim->total_conversions]) }}</span>
                            </li>
                        @empty
                            <li class="text-gray-400">{{ __('affiliate_pool.partner.no_claimers') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-gray-700 mb-1">{{ __('affiliate_pool.partner.materials_title') }}</h3>
                    <ul class="text-xs text-gray-600 space-y-1">
                        @foreach($offer->materials as $material)
                            <li>{{ __('affiliate_pool.material_types.'.$material->type) }} — {{ $material->caption_ar ?: $material->caption_en }} @if($material->url())<a href="{{ $material->url() }}" target="_blank" class="text-primary-700 hover:underline">↗</a>@endif</li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('partner.offers-market.materials.store', $offer) }}" enctype="multipart/form-data" class="mt-2 grid gap-2 md:grid-cols-5 text-xs items-end">
                        @csrf
                        <select name="type" class="form-input">
                            @foreach(\App\Models\MarketerCampaignMaterial::TYPES as $type)<option value="{{ $type }}">{{ __('affiliate_pool.material_types.'.$type) }}</option>@endforeach
                        </select>
                        <input type="file" name="file" class="text-xs">
                        <input type="text" name="caption_ar" placeholder="{{ __('affiliate_pool.partner.caption_ar') }}" class="form-input">
                        <input type="text" name="caption_en" placeholder="{{ __('affiliate_pool.partner.caption_en') }}" class="form-input">
                        <button class="btn btn-secondary btn-sm">{{ __('affiliate_pool.partner.add_material') }}</button>
                    </form>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-gray-700 mb-1">{{ __('affiliate_pool.partner.sample_requests') }}</h3>
                    @forelse($offer->samples as $sample)
                        <div class="flex items-center justify-between gap-2 text-xs py-1">
                            <span>{{ $sample->invitation?->marketer?->name }} · {{ $sample->request_status }}</span>
                            @if($sample->request_status === 'requested')
                                <span class="flex gap-2">
                                    <form method="POST" action="{{ route('partner.offers-market.samples.decide', $sample) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="text-green-700 hover:underline">{{ __('affiliate_pool.partner.approve') }}</button></form>
                                    <form method="POST" action="{{ route('partner.offers-market.samples.decide', $sample) }}">@csrf<input type="hidden" name="decision" value="decline"><button class="text-red-600 hover:underline">{{ __('affiliate_pool.partner.decline') }}</button></form>
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">{{ __('affiliate_pool.partner.no_requests') }}</p>
                    @endforelse
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">{{ __('affiliate_pool.partner.no_offers') }}</p>
        @endforelse
    </div>
</div>
@endsection
