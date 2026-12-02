@extends('layouts.admin')

@section('title', __('admin.cart_upsell.title'))

@push('styles')
    @vite(['resources/js/components/select2.js'])
@endpush

@section('content')
<div class="space-y-4" id="cart-upsell-page"
     data-store-url="{{ route('admin.cart-upsell.items.store') }}"
     data-reorder-url="{{ route('admin.cart-upsell.reorder') }}"
     data-item-url="{{ route('admin.cart-upsell.items.update', ':id') }}"
     data-country="{{ $country?->id }}">

    <p class="text-sm text-gray-600 max-w-4xl">{{ __('admin.cart_upsell.intro') }}</p>

    @if(! $country)
        <x-empty-state :title="__('admin.cart_upsell.no_countries')" />
    @else
        {{-- Country tabs --}}
        <div class="flex gap-2 overflow-x-auto pb-1">
            @foreach($countries as $tab)
                <a href="{{ route('admin.cart-upsell.index', ['country' => $tab->id]) }}"
                   class="whitespace-nowrap rounded-full border px-3 py-1.5 text-sm font-medium {{ $tab->id === $country->id ? 'bg-primary-600 border-primary-600 text-white' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                    {{ localized($tab) }}
                </a>
            @endforeach
        </div>

        {{-- Settings --}}
        <form method="POST" action="{{ route('admin.cart-upsell.settings', $country->id) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-base font-semibold text-gray-900">{{ __('admin.cart_upsell.settings') }}</h2>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="hidden" name="is_enabled" value="0">
                <input type="checkbox" name="is_enabled" value="1" class="rounded border-gray-300" @checked($setting->is_enabled ?? true) @disabled(! $canManage)>
                {{ __('admin.cart_upsell.enabled') }}
            </label>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-form.input name="title_en" :label="__('admin.cart_upsell.title_en')" :value="$setting->title_en" dir="ltr" maxlength="120" :placeholder="__('admin.cart_upsell.title_placeholder')" />
                <x-form.input name="title_ar" :label="__('admin.cart_upsell.title_ar')" :value="$setting->title_ar" dir="rtl" maxlength="120" />
                <x-form.input name="subtitle_en" :label="__('admin.cart_upsell.subtitle_en')" :value="$setting->subtitle_en" dir="ltr" maxlength="200" />
                <x-form.input name="subtitle_ar" :label="__('admin.cart_upsell.subtitle_ar')" :value="$setting->subtitle_ar" dir="rtl" maxlength="200" />
                <x-form.input name="max_items" type="number" min="1" max="24" :label="__('admin.cart_upsell.max_items')" :value="$setting->max_items ?? 12" />
            </div>
            @if($canManage)
                <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.cart_upsell.save_settings') }}</button>
            @endif
        </form>

        {{-- Products --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            <div class="flex items-end justify-between gap-3 flex-wrap">
                <h2 class="text-base font-semibold text-gray-900">{{ __('admin.cart_upsell.products') }}</h2>
                @if($canManage)
                    <div class="w-full md:w-[28rem]">
                        <x-form.async-select name="upsell_listing" :label="__('admin.cart_upsell.add_products')"
                            :search-url="route('admin.cart-upsell.search-listings', ['country_id' => $country->id])"
                            :placeholder="__('admin.cart_upsell.search_placeholder')" :min-length="0" />
                    </div>
                @endif
            </div>
            <p class="text-xs text-gray-500">{{ __('admin.cart_upsell.stats_hint') }}</p>

            @if($items->isEmpty())
                <p class="text-sm text-gray-500 py-6 text-center">{{ __('admin.cart_upsell.empty') }}</p>
            @else
                <div class="table-responsive">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase text-start">
                                <th class="px-3 py-2"></th>
                                <th class="px-3 py-2 text-start">{{ __('admin.cart_upsell.product') }}</th>
                                <th class="px-3 py-2 text-end">{{ __('admin.cart_upsell.price') }}</th>
                                <th class="px-3 py-2 text-end">{{ __('admin.cart_upsell.stock') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('admin.cart_upsell.window') }}</th>
                                <th class="px-3 py-2 text-start">{{ __('admin.cart_upsell.badge') }}</th>
                                <th class="px-3 py-2">{{ __('admin.cart_upsell.active') }}</th>
                                <th class="px-3 py-2 text-end">{{ __('admin.cart_upsell.adds') }}</th>
                                <th class="px-3 py-2 text-end">{{ __('admin.cart_upsell.orders') }}</th>
                                <th class="px-3 py-2 text-end">{{ __('admin.cart_upsell.revenue') }}</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100" id="cart-upsell-rows">
                            @foreach($items as $item)
                                @php
                                    $listing = $item->adminListing;
                                    $product = $listing?->productVariant?->product;
                                    $stock = (int) ($listing?->warehouseInventories?->sum('quantity_available') ?? 0);
                                    $available = $listing && ! $listing->trashed() && $listing->status?->value === 'active' && $stock > 0;
                                    $image = $product?->images?->sortBy('position')->first()?->url ?? null;
                                    $stat = $stats[$item->admin_listing_id] ?? ['adds' => 0, 'orders' => 0, 'revenue' => 0];
                                @endphp
                                <tr data-id="{{ $item->id }}" class="align-top">
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        @if($canManage)
                                            <button type="button" class="upsell-up btn btn-ghost btn-xs" aria-label="{{ __('admin.cart_upsell.move_up') }}">↑</button>
                                            <button type="button" class="upsell-down btn btn-ghost btn-xs" aria-label="{{ __('admin.cart_upsell.move_down') }}">↓</button>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 min-w-56">
                                        <div class="flex items-center gap-2">
                                            @if($image)
                                                <img src="{{ $image }}" alt="" class="w-10 h-10 rounded object-cover border border-gray-100">
                                            @endif
                                            <div>
                                                <div class="font-medium text-gray-900">{{ $product ? localized($product) : '—' }}</div>
                                                @unless($available)
                                                    <div class="text-xs text-amber-700">{{ __('admin.cart_upsell.unavailable') }}</div>
                                                @endunless
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap">{{ $listing?->price }} {{ $listing?->currency }}</td>
                                    <td class="px-3 py-2 text-end">{{ $stock }}</td>
                                    <td class="px-3 py-2">
                                        <input type="datetime-local" class="upsell-starts input text-xs py-1 w-44" value="{{ admin_input_value($item->starts_at, 'Y-m-d\TH:i') }}" @disabled(! $canManage)>
                                        <input type="datetime-local" class="upsell-ends input text-xs py-1 w-44 mt-1" value="{{ admin_input_value($item->ends_at, 'Y-m-d\TH:i') }}" @disabled(! $canManage)>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="text" class="upsell-badge-en input text-xs py-1 w-28" maxlength="40" dir="ltr" value="{{ $item->badge_en }}" @disabled(! $canManage)>
                                        <input type="text" class="upsell-badge-ar input text-xs py-1 w-28 mt-1" maxlength="40" dir="rtl" value="{{ $item->badge_ar }}" @disabled(! $canManage)>
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <input type="checkbox" class="upsell-active rounded border-gray-300" @checked($item->is_active) @disabled(! $canManage)>
                                    </td>
                                    <td class="px-3 py-2 text-end">{{ $stat['adds'] }}</td>
                                    <td class="px-3 py-2 text-end">{{ $stat['orders'] }}</td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap">{{ number_format($stat['revenue'], 2) }}</td>
                                    <td class="px-3 py-2 text-end whitespace-nowrap">
                                        @if($canManage)
                                            <button type="button" class="upsell-save btn btn-ghost btn-xs">{{ __('admin.cart_upsell.save') }}</button>
                                            <button type="button" class="upsell-remove btn btn-ghost btn-xs text-red-600">{{ __('admin.cart_upsell.remove') }}</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const page = document.getElementById('cart-upsell-page');
    if (!page) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const send = (url, method, body) => fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: body ? JSON.stringify(body) : undefined,
    }).then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            window.Toast?.error(first || data.message || 'Error');
            throw new Error('failed');
        }
        if (data.message) window.Toast?.success(data.message);
        return data;
    });
    const itemUrl = id => page.dataset.itemUrl.replace(':id', id);

    // Add: picking a listing in the async select adds it at the end of the strip.
    const picker = window.jQuery ? window.jQuery('#upsell_listing') : null;
    picker?.on('change', function () {
        const id = picker.val();
        if (!id) return;
        send(page.dataset.storeUrl, 'POST', { country_id: page.dataset.country, admin_listing_id: id })
            .then(() => window.location.reload()).catch(() => {});
    });

    const rows = document.getElementById('cart-upsell-rows');
    rows?.addEventListener('click', function (e) {
        const row = e.target.closest('tr[data-id]');
        if (!row) return;
        const id = row.dataset.id;
        const reorder = () => send(page.dataset.reorderUrl, 'POST', {
            country_id: page.dataset.country,
            ids: Array.from(rows.querySelectorAll('tr[data-id]')).map(r => r.dataset.id),
        }).catch(() => {});

        if (e.target.closest('.upsell-up') && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
            reorder();
        } else if (e.target.closest('.upsell-down') && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
            reorder();
        } else if (e.target.closest('.upsell-save')) {
            send(itemUrl(id), 'PUT', {
                is_active: row.querySelector('.upsell-active').checked,
                starts_at: row.querySelector('.upsell-starts').value || null,
                ends_at: row.querySelector('.upsell-ends').value || null,
                badge_en: row.querySelector('.upsell-badge-en').value || null,
                badge_ar: row.querySelector('.upsell-badge-ar').value || null,
            }).catch(() => {});
        } else if (e.target.closest('.upsell-remove')) {
            send(itemUrl(id), 'DELETE').then(() => row.remove()).catch(() => {});
        }
    });
});
</script>
@endsection
