{{--
    Client item 8: countries a vendor ships to — partner profile and admin vendor page.
    The vendor's own country is always included and cannot be unticked.
--}}
@props([
    'vendor',
    'url',
    'canEdit' => true,
])
@php
    $shipToCountries = \App\Models\Country::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'flag_emoji']);
    $selectedShipTo = old('ship_to_country_ids', $vendor->shipToCountryIds());
@endphp
<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-gray-200 shadow-sm p-6']) }} id="ship-to-countries">
    <h2 class="text-base font-semibold text-gray-800">{{ __('vendor_ship_to.section_title') }}</h2>
    <p class="mt-0.5 mb-4 text-xs text-gray-500">{{ __('vendor_ship_to.section_hint') }}</p>

    <form method="POST" action="{{ $url }}">
        @csrf
        @method('PUT')
        <fieldset @disabled(! $canEdit) class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <legend class="sr-only">{{ __('vendor_ship_to.section_title') }}</legend>
            @foreach ($shipToCountries as $shipToCountry)
                @php $isOwnCountry = $shipToCountry->id === $vendor->country_id; @endphp
                <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 {{ $isOwnCountry ? 'bg-gray-50' : '' }}">
                    <input type="checkbox" name="ship_to_country_ids[]" value="{{ $shipToCountry->id }}"
                           class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                           @checked($isOwnCountry || in_array($shipToCountry->id, $selectedShipTo, true))
                           @disabled($isOwnCountry)>
                    <span>{{ $shipToCountry->flag_emoji }} {{ app()->getLocale() === 'ar' ? ($shipToCountry->name_ar ?: $shipToCountry->name_en) : $shipToCountry->name_en }}</span>
                    @if ($isOwnCountry)
                        <span class="ms-auto text-xs text-gray-400">{{ __('vendor_ship_to.own_country') }}</span>
                    @endif
                </label>
            @endforeach
        </fieldset>
        @error('ship_to_country_ids')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        @error('ship_to_country_ids.*')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        @if ($canEdit)
            <button type="submit" class="mt-4 inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">
                {{ __('vendor_ship_to.save') }}
            </button>
        @endif
    </form>
</div>
