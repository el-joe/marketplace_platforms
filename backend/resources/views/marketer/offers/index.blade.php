@extends('layouts.marketer')
@section('title', __('affiliate_pool.marketer.title'))
@section('page-title', __('affiliate_pool.marketer.title'))

@section('content')
<div class="space-y-4" data-offers-market>
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <p class="text-sm text-gray-600">{{ __('affiliate_pool.marketer.intro') }}</p>
        <form method="GET" action="{{ route('marketer.offers.index') }}" class="grid gap-2 md:grid-cols-6 text-sm">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('affiliate_pool.marketer.search') }}" class="md:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
            <select name="category_id" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="">{{ __('affiliate_pool.marketer.all_sections') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>{{ localized($category) }}</option>
                @endforeach
            </select>
            <select name="sort" class="border border-gray-300 rounded-lg px-3 py-2">
                @foreach(\App\Services\Marketer\AffiliatePoolService::SORTS as $sort)
                    <option value="{{ $sort }}" @selected($filters['sort'] === $sort)>{{ __('affiliate_pool.marketer.sorts.'.$sort) }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="has_samples" value="1" @checked($filters['has_samples'])> {{ __('affiliate_pool.marketer.has_samples') }}</label>
            <button class="px-4 py-2 bg-primary-600 text-white font-bold rounded-lg hover:bg-primary-700">{{ __('affiliate_pool.marketer.filter') }}</button>
        </form>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($offers as $row)
            @php $campaign = $row['campaign']; $product = $row['product']; @endphp
            <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col gap-3" data-offer-card>
                <div class="flex gap-3">
                    @if($product?->image_url)
                        <img src="{{ $product->image_url }}" alt="" class="w-20 h-20 rounded-lg object-cover bg-gray-100 shrink-0">
                    @else
                        <div class="w-20 h-20 rounded-lg bg-gray-100 shrink-0"></div>
                    @endif
                    <div class="min-w-0">
                        <h3 class="font-bold text-gray-900 line-clamp-2">{{ localized($product, 'name') }}</h3>
                        <p class="text-xs text-gray-500 mt-1">{{ $row['category_name'] }} · {{ $row['listing']->vendor?->store_name ?? $row['listing']->vendor?->name }}</p>
                        <p class="text-sm text-gray-700 mt-1">{{ \App\Support\Money::format($row['price']) }} {{ $row['currency'] }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @if($campaign->listed_in_pool)
                        <span class="rounded-full bg-yellow-100 text-yellow-900 px-2 py-0.5 font-semibold">{{ __('affiliate_pool.marketer.offer_rate', ['rate' => rtrim(rtrim(number_format((float) $campaign->offer_commission_rate, 2), '0'), '.')]) }}</span>
                    @endif
                    <span class="rounded-full bg-green-100 text-green-800 px-2 py-0.5">{{ __('affiliate_pool.marketer.you_earn', ['amount' => \App\Support\Money::format($row['commission']), 'currency' => $row['currency']]) }}</span>
                    @if($row['samples_left'] > 0)<span class="rounded-full bg-blue-100 text-blue-800 px-2 py-0.5">{{ __('affiliate_pool.marketer.samples_left', ['count' => $row['samples_left']]) }}</span>@endif
                    @if($campaign->offer_buyer_discount_value)<span class="rounded-full bg-pink-100 text-pink-800 px-2 py-0.5">{{ __('affiliate_pool.marketer.buyer_discount', ['value' => $campaign->offer_buyer_discount_type === 'percent' ? rtrim(rtrim((string) $campaign->offer_buyer_discount_value, '0'), '.').'%' : \App\Support\Money::format($campaign->offer_buyer_discount_value).' '.$row['currency']]) }}</span>@endif
                    <span class="rounded-full bg-gray-100 text-gray-700 px-2 py-0.5">{{ __('affiliate_pool.marketer.sold_30d', ['count' => $row['units_30d']]) }}</span>
                </div>
                <div class="mt-auto flex gap-2">
                    <a href="{{ route('marketer.offers.show', $campaign) }}" class="flex-1 text-center px-3 py-2 border border-gray-300 rounded-lg text-sm">{{ __('affiliate_pool.marketer.details') }}</a>
                    @if($row['joined_invitation_id'])
                        <a href="{{ route('marketer.offers.claimed', $row['joined_invitation_id']) }}" class="flex-1 text-center px-3 py-2 bg-gray-900 text-white rounded-lg text-sm">{{ __('affiliate_pool.marketer.my_link') }}</a>
                    @else
                        <form method="POST" action="{{ route('marketer.offers.claim', $campaign) }}" class="flex-1">
                            @csrf
                            <button class="w-full px-3 py-2 bg-primary-600 text-white font-bold rounded-lg text-sm hover:bg-primary-700" data-claim>{{ __('affiliate_pool.marketer.claim') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 xl:col-span-3 bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500">{{ __('affiliate_pool.marketer.empty') }}</div>
        @endforelse
    </div>

    <div>{{ $offers->links() }}</div>
</div>
@endsection
