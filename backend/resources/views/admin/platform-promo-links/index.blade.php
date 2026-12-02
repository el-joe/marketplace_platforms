@extends('layouts.admin')

@section('title', __('platform_promo.nav'))

@push('scripts')
    @vite('resources/js/components/select2.js')
@endpush

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-semibold text-gray-900">{{ __('platform_promo.admin.title') }}</h1>
    <p class="mt-1 text-sm text-gray-500">{{ __('platform_promo.admin.subtitle') }}</p>
</div>

<div class="mb-6 rounded-xl border border-primary-100 bg-primary-50/50 p-4 text-sm text-gray-700">
    <ul class="space-y-2 list-disc ps-5">
        <li>{{ __('platform_promo.admin.help.what') }}</li>
        <li>{{ __('platform_promo.admin.help.precedence') }}</li>
        <li>{{ __('platform_promo.admin.help.fee') }}</li>
    </ul>
</div>

@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        <ul class="list-disc ps-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div x-data="{ tab: @js($tab) }">
    <div class="mb-4 flex gap-2 border-b">
        @foreach(['links', 'fees'] as $t)
            <button type="button" @click="tab = '{{ $t }}'" class="px-3 py-2 text-sm font-medium border-b-2 -mb-px"
                :class="tab === '{{ $t }}' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500'">{{ __('platform_promo.admin.tabs.'.$t) }}</button>
        @endforeach
    </div>

    {{-- Links --}}
    <div x-show="tab === 'links'" class="space-y-6">
        @if($canManage)
            <x-card :title="__('platform_promo.admin.create_title')">
                <form method="POST" action="{{ route('admin.platform-promo-links.store') }}" class="grid gap-4 md:grid-cols-3 text-sm" x-data="{ type: @js(old('subject_type', 'vendor')) }" data-create-promo-link>
                    @csrf
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.subject_type') }}</label>
                        <select name="subject_type" x-model="type" class="form-input w-full">
                            <option value="vendor">{{ __('platform_promo.admin.subjects.vendor') }}</option>
                            <option value="vendor_listing">{{ __('platform_promo.admin.subjects.vendor_listing') }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2" x-show="type === 'vendor'">
                        <x-form.async-select name="subject_id" :label="__('platform_promo.admin.fields.vendor')" :placeholder="__('platform_promo.admin.fields.search')"
                            :search-url="route('admin.platform-promo-links.subjects.search', ['type' => 'vendor'])" :min-length="0" />
                    </div>
                    <div class="md:col-span-2" x-show="type === 'vendor_listing'" x-cloak>
                        <x-form.async-select name="subject_listing_id" :label="__('platform_promo.admin.fields.listing')" :placeholder="__('platform_promo.admin.fields.search')"
                            :search-url="route('admin.platform-promo-links.subjects.search', ['type' => 'vendor_listing'])" :min-length="0" />
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.label') }}</label>
                        <input type="text" name="label" value="{{ old('label') }}" required maxlength="150" class="form-input w-full" placeholder="{{ __('platform_promo.admin.fields.label_placeholder') }}">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.channel') }}</label>
                        <select name="channel" class="form-input w-full">
                            @foreach(\App\Models\PlatformPromoLink::CHANNELS as $channel)
                                <option value="{{ $channel }}" @selected(old('channel') === $channel)>{{ __('platform_promo.admin.channels.'.$channel) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.starts_at') }}</label>
                            <input type="date" name="starts_at" value="{{ old('starts_at') }}" class="form-input w-full">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.ends_at') }}</label>
                            <input type="date" name="ends_at" value="{{ old('ends_at') }}" class="form-input w-full">
                        </div>
                    </div>
                    <div class="md:col-span-3"><button type="submit" class="btn btn-primary btn-sm">{{ __('platform_promo.admin.create') }}</button></div>
                </form>
            </x-card>
        @endif

        <x-card :title="__('platform_promo.admin.list_title')">
            <div class="table-responsive">
                <table class="min-w-full divide-y divide-gray-200 text-sm" data-promo-links-table>
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach(['label', 'subject', 'country', 'channel', 'clicks', 'orders', 'sales', 'fee', 'status'] as $col)
                                <th class="px-3 py-2 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('platform_promo.admin.cols.'.$col) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($links as $link)
                            @php $s = $stats->get($link->id, ['orders' => 0, 'sales' => 0, 'fee' => 0]); $cur = $link->country?->currency_code; @endphp
                            <tr>
                                <td class="px-3 py-2"><a href="{{ route('admin.platform-promo-links.show', $link) }}" class="font-medium text-primary-700 hover:underline">{{ $link->label }}</a></td>
                                <td class="px-3 py-2">{{ __('platform_promo.admin.subjects.'.$link->subject_type) }}: {{ $link->subjectTitle() }}</td>
                                <td class="px-3 py-2">{{ localized($link->country) }}</td>
                                <td class="px-3 py-2">{{ __('platform_promo.admin.channels.'.$link->channel) }}</td>
                                <td class="px-3 py-2">{{ (int) $link->clicks_count }}</td>
                                <td class="px-3 py-2">{{ $s['orders'] }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($s['sales']) }} {{ $cur }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($s['fee']) }} {{ $cur }}</td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs {{ $link->isLive() ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">{{ $link->isLive() ? __('platform_promo.admin.live') : __('platform_promo.admin.inactive') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-3 py-6 text-center text-gray-500">{{ __('platform_promo.admin.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $links->links() }}</div>
        </x-card>
    </div>

    {{-- Fee rules per country x section --}}
    <div x-show="tab === 'fees'" x-cloak class="space-y-4" data-promo-fee-rules>
        <p class="text-xs text-gray-500">{{ __('platform_promo.admin.fees_help') }}</p>
        @foreach($countries as $country)
            @php $countryRules = $feeRules->get($country->id) ?? collect(); @endphp
            <x-card :title="localized($country).' ('.$country->currency_code.')'">
                <div class="table-responsive">
                    <table class="min-w-full text-sm divide-y divide-gray-200">
                        <thead class="bg-gray-50"><tr>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.section') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.fee_rule') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('platform_promo.admin.cols.status') }}</th>
                            <th class="px-3 py-2"></th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($countryRules->sortBy(fn ($r) => $r->category_id ? ($sections[$r->category_id] ?? 'z') : '') as $rule)
                                <tr>
                                    <td class="px-3 py-2">{{ $rule->category_id ? ($sections[$rule->category_id] ?? $rule->category_id) : __('platform_promo.admin.country_default') }}</td>
                                    <td class="px-3 py-2">{{ $rule->describe($country->currency_code) }}</td>
                                    <td class="px-3 py-2">{{ $rule->is_active ? __('common.yes') : __('common.no') }}</td>
                                    <td class="px-3 py-2 text-end">
                                        @if($canManageFees)
                                            <form method="POST" action="{{ route('admin.platform-promo-links.fees.destroy', $rule) }}" onsubmit="return confirm(@js(__('platform_promo.admin.fee_delete_confirm')))">
                                                @csrf @method('DELETE')
                                                <button class="text-xs text-red-600 hover:underline">{{ __('common.delete') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-center text-xs text-gray-500">{{ __('platform_promo.admin.no_fee') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($canManageFees)
                    <form method="POST" action="{{ route('admin.platform-promo-links.fees.store', $country) }}" class="mt-4 grid gap-3 md:grid-cols-6 items-end border-t pt-4 text-sm" x-data="{ ftype: 'percent' }">
                        @csrf
                        <input type="hidden" name="is_active" value="0">
                        <div class="md:col-span-2">
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.cols.section') }}</label>
                            <select name="category_id" class="form-input w-full">
                                <option value="">{{ __('platform_promo.admin.country_default') }}</option>
                                @foreach($sections as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.fee_type') }}</label>
                            <select name="fee_type" x-model="ftype" class="form-input w-full">
                                @foreach(\App\Models\PlatformPromotionFeeRule::TYPES as $type)<option value="{{ $type }}">{{ __('platform_promo.admin.fee_types.'.$type) }}</option>@endforeach
                            </select>
                        </div>
                        <div x-show="ftype !== 'fixed'">
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.fee_percent') }}</label>
                            <input type="number" name="fee_percent" step="0.01" min="0" max="100" class="form-input w-full">
                        </div>
                        <div x-show="ftype !== 'percent'" x-cloak>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('platform_promo.admin.fields.fee_fixed') }} ({{ $country->currency_code }})</label>
                            <input type="number" name="fee_fixed" step="0.01" min="0" class="form-input w-full">
                        </div>
                        <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_active" value="1" checked> {{ __('platform_promo.admin.fields.active') }}</label>
                        <div><button type="submit" class="btn btn-primary btn-sm">{{ __('platform_promo.admin.fee_save') }}</button></div>
                    </form>
                @endif
            </x-card>
        @endforeach
    </div>
</div>
@endsection
