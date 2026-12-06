@extends('layouts.marketer')
@section('title', __('affiliate_pool.classified.title'))
@section('page-title', __('affiliate_pool.classified.title'))

@section('content')
<div class="space-y-4" data-classified-opportunities>
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <p class="text-sm text-gray-600">{{ __('affiliate_pool.classified.intro') }}</p>
        <form method="GET" action="{{ route('marketer.offers.classifieds') }}" class="grid gap-2 md:grid-cols-5 text-sm">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('affiliate_pool.marketer.search') }}" class="md:col-span-2 border border-gray-300 rounded-lg px-3 py-2">
            <select name="category_id" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="">{{ __('affiliate_pool.marketer.all_sections') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>{{ $category->parent_id ? '— ' : '' }}{{ localized($category) }}</option>
                @endforeach
            </select>
            <select name="sort" class="border border-gray-300 rounded-lg px-3 py-2">
                @foreach(['commission', 'best_selling', 'demand', 'newest', 'category'] as $sort)
                    <option value="{{ $sort }}" @selected($filters['sort'] === $sort)>{{ __('affiliate_pool.classified.sorts.'.$sort) }}</option>
                @endforeach
            </select>
            <button class="px-4 py-2 bg-primary-600 text-white font-bold rounded-lg hover:bg-primary-700">{{ __('affiliate_pool.marketer.filter') }}</button>
        </form>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 text-sm">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
        <table class="min-w-full text-sm divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    @foreach(['item', 'section', 'price', 'commission', 'demand', 'action'] as $col)
                        <th class="px-3 py-2 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('affiliate_pool.classified.cols.'.$col) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($items as $row)
                    <tr data-classified-row>
                        <td class="px-3 py-2">
                            <div class="font-medium text-gray-900">{{ localized($row['listing'], 'title') }}</div>
                            <div class="text-xs text-gray-500">{{ $row['listing']->listing_number }}</div>
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $row['section'] }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($row['price']) }} {{ $row['currency'] }}
                            @if($row['listing']->price_negotiable)<span class="text-xs text-gray-400">({{ __('affiliate_pool.classified.estimate') }})</span>@endif</td>
                        <td class="px-3 py-2 whitespace-nowrap font-semibold text-green-700">{{ \App\Support\Money::format($row['commission']) }} {{ $row['currency'] }}
                            @if($row['commission'] <= 0)<div class="text-xs font-normal text-gray-400">{{ __('affiliate_pool.classified.no_rule') }}</div>@endif</td>
                        <td class="px-3 py-2 text-xs">{{ __('affiliate_pool.classified.demand_value', ['inquiries' => $row['inquiries_30d'], 'views' => (int) $row['listing']->views_count]) }}</td>
                        <td class="px-3 py-2">
                            @if($row['invitation_id'])
                                <a href="{{ route('marketer.offers.claimed', $row['invitation_id']) }}" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs">{{ __('affiliate_pool.marketer.my_link') }}</a>
                            @elseif($row['joinable'])
                                <form method="POST" action="{{ route('marketer.offers.claim', $row['campaign']) }}">
                                    @csrf
                                    <button class="px-3 py-1.5 bg-primary-600 text-white font-bold rounded-lg text-xs hover:bg-primary-700">{{ __('affiliate_pool.classified.join') }}</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">{{ __('affiliate_pool.classified.not_joinable') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-gray-500">{{ __('affiliate_pool.classified.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $items->links() }}</div>
</div>
@endsection
