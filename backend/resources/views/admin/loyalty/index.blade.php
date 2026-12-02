@extends('layouts.admin')
@section('title', __('loyalty.admin.nav.program'))
@section('content')
@php
    $cur = $country?->currency_code;
    $v = fn ($name, $default = null) => old($name, $program?->{$name} ?? $default);
    $num = fn ($value) => $value === null ? '' : rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
@endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('loyalty.admin.program.title') }}</h1>
        <p class="text-sm text-gray-500">{{ __('loyalty.admin.program.subtitle') }}</p>
    </div>
    <form method="GET">
        <select name="country_id" class="form-input w-56" onchange="this.form.submit()" aria-label="{{ __('loyalty.admin.reports.country') }}">
            @foreach($countries as $c)<option value="{{ $c->id }}" @selected($country?->id === $c->id)>{{ localized($c) }} ({{ $c->currency_code }})</option>@endforeach
        </select>
    </form>
</div>

@if($country)
<div x-data="{ tab: @js(request('tab', 'program')) }">
    <div class="mb-4 flex gap-1 border-b border-gray-200 text-sm">
        @foreach(['program', 'tiers', 'rules'] as $t)
            <button type="button" @click="tab = '{{ $t }}'" :class="tab === '{{ $t }}' ? 'border-b-2 border-primary-600 text-primary-700 font-semibold' : 'text-gray-500'" class="px-4 py-2">{{ __('loyalty.admin.tabs.'.$t) }}</button>
        @endforeach
    </div>

    {{-- Program --}}
    <div x-show="tab === 'program'">
        <form method="POST" action="{{ route('admin.loyalty.update', $country) }}" class="space-y-4">
            @csrf @method('PUT')
            <fieldset @disabled(! $canManage) class="grid lg:grid-cols-2 gap-4">
                <x-card :title="__('loyalty.admin.program.earn_redeem')">
                    <div class="space-y-3 text-sm">
                        <label class="flex items-center gap-2"><input type="checkbox" name="is_enabled" value="1" @checked($v('is_enabled', false))><span class="font-medium">{{ __('loyalty.admin.program.enabled') }}</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.earn_online', ['currency' => $cur]) }}</label><input name="earn_points_per_unit" type="number" step="0.0001" min="0" value="{{ $num($v('earn_points_per_unit', 0.1)) }}" class="form-input w-full" required></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.earn_instore', ['currency' => $cur]) }}</label><input name="instore_earn_points_per_unit" type="number" step="0.0001" min="0" value="{{ $num($v('instore_earn_points_per_unit', 0.1)) }}" class="form-input w-full" required></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.point_value', ['currency' => $cur]) }}</label><input name="point_value" type="number" step="0.0001" min="0" value="{{ $num($v('point_value', 0.05)) }}" class="form-input w-full" required>
                                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.program.point_value_hint', ['value' => \App\Support\Money::format(100 * (float) $v('point_value', 0.05)), 'currency' => $cur]) }}</p></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.rounding') }}</label>
                                <select name="rounding" class="form-input w-full">@foreach(\App\Models\LoyaltyProgram::ROUNDING as $r)<option value="{{ $r }}" @selected($v('rounding', 'floor') === $r)>{{ __('loyalty.admin.program.roundings.'.$r) }}</option>@endforeach</select></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.min_redeem') }}</label><input name="min_redeem_points" type="number" min="0" value="{{ $v('min_redeem_points', 500) }}" class="form-input w-full" required></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.max_redeem_pct') }}</label><input name="max_redeem_pct" type="number" min="1" max="100" value="{{ $v('max_redeem_pct', 30) }}" class="form-input w-full" required></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.expiry_months') }}</label><input name="expiry_months" type="number" min="1" max="120" value="{{ $v('expiry_months', 12) }}" class="form-input w-full"><p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.program.expiry_hint') }}</p></div>
                            <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.daily_cap') }}</label><input name="daily_earn_cap_points" type="number" min="0" step="1" value="{{ $num($v('daily_earn_cap_points')) }}" class="form-input w-full"></div>
                        </div>
                        @error('earn_points_per_unit')<p class="text-xs text-danger-600">{{ $message }}</p>@enderror
                    </div>
                </x-card>
                <x-card :title="__('loyalty.admin.program.timing_bonuses')">
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.pending_online') }}</label><input name="pending_days_online" type="number" min="0" max="365" value="{{ $v('pending_days_online', 0) }}" class="form-input w-full"><p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.program.pending_online_hint') }}</p></div>
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.pending_instore') }}</label><input name="pending_days_instore" type="number" min="0" max="365" value="{{ $v('pending_days_instore', 0) }}" class="form-input w-full"></div>
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.referral_bonus') }}</label><input name="referral_bonus" type="number" min="0" value="{{ $num($v('referral_bonus', 0)) }}" class="form-input w-full"></div>
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.referee_bonus') }}</label><input name="referee_bonus" type="number" min="0" value="{{ $num($v('referee_bonus', 0)) }}" class="form-input w-full"></div>
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.signup_bonus') }}</label><input name="signup_bonus" type="number" min="0" value="{{ $num($v('signup_bonus', 0)) }}" class="form-input w-full"></div>
                    </div>
                </x-card>
                <x-card :title="__('loyalty.admin.program.instore')" class="lg:col-span-2">
                    <div class="grid md:grid-cols-3 gap-3 text-sm">
                        <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.program.otp_above', ['currency' => $cur]) }}</label><input name="instore_otp_above_amount" type="number" min="0" step="0.01" value="{{ $num($v('instore_otp_above_amount', 1000)) }}" class="form-input w-full"><p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.program.otp_above_hint') }}</p></div>
                        <label class="flex items-center gap-2"><input type="checkbox" name="allow_vendor_stores" value="1" @checked($v('allow_vendor_stores', false))><span>{{ __('loyalty.admin.program.allow_vendor_stores') }}</span></label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="charge_commission_instore" value="1" @checked($v('charge_commission_instore', false))><span>{{ __('loyalty.admin.program.charge_commission') }}</span></label>
                    </div>
                    <p class="text-xs text-gray-500 mt-3">{{ __('loyalty.admin.program.vendor_note') }}</p>
                </x-card>
            </fieldset>
            <div class="rounded-xl border border-primary-100 bg-primary-50/50 p-4 text-sm text-gray-700">{{ __('loyalty.admin.program.example', ['currency' => $cur, 'points' => (int) floor(360 * (float) $v('instore_earn_points_per_unit', 0.1) * 1.25), 'value' => \App\Support\Money::format(2450 * (float) $v('point_value', 0.05))]) }}</div>
            @if($canManage)<div class="flex justify-end"><button class="btn btn-primary">{{ __('loyalty.admin.save') }}</button></div>@endif
        </form>
    </div>

    {{-- Tiers --}}
    <div x-show="tab === 'tiers'" x-cloak x-data="{ rows: @js($tiers->map(fn ($t) => $t->only(['id', 'code', 'name_en', 'name_ar', 'min_qualifying_points', 'earn_multiplier', 'badge_color', 'benefits_en', 'benefits_ar']))->values()) }">
        <form method="POST" action="{{ route('admin.loyalty.tiers.update', $country) }}">
            @csrf @method('PUT')
            <x-card :title="__('loyalty.admin.tiers.title')" :subtitle="__('loyalty.admin.tiers.subtitle')">
                <div class="table-responsive">
                    <table class="w-full text-sm">
                        <thead class="text-xs text-gray-500"><tr>
                            <th class="text-start p-2">{{ __('loyalty.admin.tiers.code') }}</th><th class="text-start p-2">{{ __('loyalty.admin.stores.name_ar') }}</th><th class="text-start p-2">{{ __('loyalty.admin.stores.name_en') }}</th>
                            <th class="text-start p-2">{{ __('loyalty.admin.tiers.min_points') }}</th><th class="text-start p-2">{{ __('loyalty.admin.tiers.multiplier') }}</th><th class="text-start p-2">{{ __('loyalty.admin.tiers.color') }}</th><th class="p-2">{{ __('loyalty.admin.delete') }}</th>
                        </tr></thead>
                        <tbody>
                            <template x-for="(row, i) in rows" :key="i">
                                <tr class="border-t border-gray-100">
                                    <td class="p-2"><input type="hidden" :name="`tiers[${i}][id]`" :value="row.id"><input :name="`tiers[${i}][code]`" x-model="row.code" class="form-input w-24" required></td>
                                    <td class="p-2"><input :name="`tiers[${i}][name_ar]`" x-model="row.name_ar" class="form-input w-28" required></td>
                                    <td class="p-2"><input :name="`tiers[${i}][name_en]`" x-model="row.name_en" class="form-input w-28" required></td>
                                    <td class="p-2"><input type="number" min="0" :name="`tiers[${i}][min_qualifying_points]`" x-model="row.min_qualifying_points" class="form-input w-28" required></td>
                                    <td class="p-2"><input type="number" min="1" step="0.05" :name="`tiers[${i}][earn_multiplier]`" x-model="row.earn_multiplier" class="form-input w-20" required></td>
                                    <td class="p-2"><input type="color" :name="`tiers[${i}][badge_color]`" x-model="row.badge_color" class="h-9 w-12"></td>
                                    <td class="p-2 text-center"><input type="checkbox" :name="`tiers[${i}][delete]`" value="1"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                @error('tiers.*')<p class="text-xs text-danger-600 mt-2">{{ $message }}</p>@enderror
                @if($canManage)
                <div class="flex justify-between mt-4">
                    <button type="button" class="btn btn-secondary btn-sm" @click="rows.push({id: null, code: '', name_en: '', name_ar: '', min_qualifying_points: 0, earn_multiplier: 1, badge_color: '#F8B200'})">+ {{ __('loyalty.admin.tiers.add') }}</button>
                    <button class="btn btn-primary btn-sm">{{ __('loyalty.admin.save') }}</button>
                </div>
                @endif
            </x-card>
        </form>
    </div>

    {{-- Earn rules --}}
    <div x-show="tab === 'rules'" x-cloak class="space-y-4">
        <x-card :title="__('loyalty.admin.rules.title')" :subtitle="__('loyalty.admin.rules.subtitle')" padding="none">
            <div class="table-responsive">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500"><tr>
                        <th class="px-4 py-2 text-start">{{ __('loyalty.admin.rules.name') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.rules.channel') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.rules.target') }}</th>
                        <th class="px-4 py-2 text-start">{{ __('loyalty.admin.rules.effect') }}</th><th class="px-4 py-2 text-start">{{ __('loyalty.admin.rules.period') }}</th><th class="px-4 py-2 text-center">{{ __('loyalty.admin.status') }}</th><th class="px-4 py-2"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @forelse($rules as $rule)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $rule->name }}</td>
                            <td class="px-4 py-2">{{ __('loyalty.admin.rules.channels.'.$rule->channel) }}</td>
                            <td class="px-4 py-2">{{ __('loyalty.admin.rules.targets.'.$rule->target_type) }}{{ $rule->target_id ? ': '.($targets[$rule->target_type][$rule->target_id] ?? $rule->target_id) : '' }}</td>
                            <td class="px-4 py-2">{{ $rule->multiplier ? '×'.(float) $rule->multiplier : '' }} {{ $rule->bonus_points ? '+'.(float) $rule->bonus_points : '' }} {{ $rule->min_spend ? '≥ '.\App\Support\Money::format($rule->min_spend).' '.$cur : '' }}</td>
                            <td class="px-4 py-2 text-xs">{{ $rule->starts_at?->format('Y-m-d') ?? '…' }} → {{ $rule->ends_at?->format('Y-m-d') ?? '…' }}</td>
                            <td class="px-4 py-2 text-center"><x-badge :color="$rule->is_active ? 'success' : 'gray'">{{ $rule->is_active ? __('loyalty.admin.active') : __('loyalty.admin.inactive') }}</x-badge></td>
                            <td class="px-4 py-2 text-end">
                                @if($canManage)
                                <form method="POST" action="{{ route('admin.loyalty.rules.destroy', $rule) }}" onsubmit="return confirm(@js(__('loyalty.admin.rules.delete_confirm')))">@csrf @method('DELETE')<button class="text-danger-600 text-xs hover:underline">{{ __('loyalty.admin.delete') }}</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('loyalty.admin.rules.empty') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
        @if($canManage)
        <x-card :title="__('loyalty.admin.rules.create')">
            <form method="POST" action="{{ route('admin.loyalty.rules.store', $country) }}" class="grid md:grid-cols-3 gap-3 text-sm" x-data="{ target: @js(old('target_type', 'all')) }">
                @csrf
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.name') }} *</label><input name="name" value="{{ old('name') }}" required maxlength="120" class="form-input w-full"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.channel') }}</label><select name="channel" class="form-input w-full">@foreach(\App\Models\LoyaltyEarnRule::CHANNELS as $ch)<option value="{{ $ch }}">{{ __('loyalty.admin.rules.channels.'.$ch) }}</option>@endforeach</select></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.target') }}</label><select name="target_type" x-model="target" class="form-input w-full">@foreach(\App\Models\LoyaltyEarnRule::TARGETS as $tt)<option value="{{ $tt }}">{{ __('loyalty.admin.rules.targets.'.$tt) }}</option>@endforeach</select></div>
                @foreach(['category', 'brand', 'store'] as $tt)
                    <div x-show="target === '{{ $tt }}'"><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.targets.'.$tt) }}</label>
                        <select :disabled="target !== '{{ $tt }}'" name="target_id" class="form-input w-full">@foreach($targets[$tt] as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div>
                @endforeach
                <div x-show="target === 'product'"><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.product_id') }}</label><input :disabled="target !== 'product'" name="target_id" class="form-input w-full" dir="ltr" placeholder="uuid"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.multiplier') }}</label><input name="multiplier" type="number" step="0.05" min="1" max="10" value="{{ old('multiplier') }}" class="form-input w-full" placeholder="2"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.bonus_points') }}</label><input name="bonus_points" type="number" min="0" value="{{ old('bonus_points') }}" class="form-input w-full"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.min_spend', ['currency' => $cur]) }}</label><input name="min_spend" type="number" min="0" step="0.01" value="{{ old('min_spend') }}" class="form-input w-full"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.starts_at') }}</label><input name="starts_at" type="date" value="{{ old('starts_at') }}" class="form-input w-full"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.ends_at') }}</label><input name="ends_at" type="date" value="{{ old('ends_at') }}" class="form-input w-full"></div>
                <div><label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.rules.priority') }}</label><input name="priority" type="number" min="0" value="{{ old('priority', 0) }}" class="form-input w-full"></div>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked><span>{{ __('loyalty.admin.active') }}</span></label>
                <div class="md:col-span-3">@foreach(['name', 'multiplier', 'target_id', 'ends_at'] as $f)@error($f)<p class="text-xs text-danger-600">{{ $message }}</p>@enderror @endforeach</div>
                <div class="md:col-span-3 flex justify-end"><button class="btn btn-primary btn-sm">{{ __('loyalty.admin.rules.create') }}</button></div>
            </form>
        </x-card>
        @endif
    </div>
</div>
@endif
@endsection
