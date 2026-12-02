{{-- M2-02 challenge form: $challenge (nullable), $countries (create only), $sections --}}
@php
    $c = $challenge ?? null;
    $tierRows = old('tiers', $c ? $c->tiers->map(fn ($t) => [
        'category_id' => $t->category_id, 'from_units' => $t->from_units, 'to_units' => $t->to_units,
        'commission_rate_pct' => $t->commission_rate_pct, 'per_unit_bonus_amount' => $t->per_unit_bonus_amount,
        'fixed_bonus_amount' => $t->fixed_bonus_amount, 'homepage_feature_days' => $t->homepage_feature_days,
    ])->values()->all() : [
        ['category_id' => '', 'from_units' => 1, 'to_units' => 50, 'commission_rate_pct' => 10, 'per_unit_bonus_amount' => '', 'fixed_bonus_amount' => '', 'homepage_feature_days' => ''],
        ['category_id' => '', 'from_units' => 51, 'to_units' => 150, 'commission_rate_pct' => 15, 'per_unit_bonus_amount' => 1, 'fixed_bonus_amount' => 100, 'homepage_feature_days' => ''],
        ['category_id' => '', 'from_units' => 151, 'to_units' => '', 'commission_rate_pct' => 20, 'per_unit_bonus_amount' => 2, 'fixed_bonus_amount' => '', 'homepage_feature_days' => 7],
    ]);
    $types = old('marketer_types', $c?->marketer_types ?? \App\Enums\MarketerType::values());
@endphp
<div class="grid gap-4 md:grid-cols-3 text-sm" x-data="{ scope: @js(old('category_scope_mode', $c?->category_scope_mode ?? 'all')), tiers: @js(array_values($tierRows)) }">
    @if(! $c)
        <div>
            <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.country') }}</label>
            <select name="country_id" class="form-input w-full" required>
                @foreach($countries as $country)<option value="{{ $country->id }}" @selected(old('country_id') === $country->id)>{{ localized($country) }} ({{ $country->currency_code }})</option>@endforeach
            </select>
        </div>
    @else
        <input type="hidden" name="country_id" value="{{ $c->country_id }}">
    @endif
    <div>
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.name_ar') }}</label>
        <input type="text" name="name_ar" value="{{ old('name_ar', $c?->name_ar) }}" required class="form-input w-full">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.name_en') }}</label>
        <input type="text" name="name_en" value="{{ old('name_en', $c?->name_en) }}" required class="form-input w-full" dir="ltr">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.starts_at') }}</label>
        <input type="date" name="starts_at" value="{{ old('starts_at', $c?->starts_at?->toDateString() ?? now()->toDateString()) }}" required class="form-input w-full">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.ends_at') }}</label>
        <input type="date" name="ends_at" value="{{ old('ends_at', $c?->ends_at?->toDateString() ?? now()->addDays(7)->toDateString()) }}" required class="form-input w-full">
    </div>
    <div>
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.max_award') }}</label>
        <input type="number" step="0.01" min="0" name="max_award_per_marketer" value="{{ old('max_award_per_marketer', $c?->max_award_per_marketer) }}" class="form-input w-full">
    </div>
    <div class="md:col-span-3 flex flex-wrap gap-4 text-xs">
        <span class="text-gray-500">{{ __('marketer_challenges.admin.fields.types') }}:</span>
        @foreach(\App\Enums\MarketerType::cases() as $type)
            <label class="flex items-center gap-1"><input type="checkbox" name="marketer_types[]" value="{{ $type->value }}" @checked(in_array($type->value, (array) $types, true))> {{ $type->label() }}</label>
        @endforeach
    </div>
    <div class="md:col-span-3">
        <label class="block text-xs text-gray-500 mb-1">{{ __('marketer_challenges.admin.fields.scope') }}</label>
        <select name="category_scope_mode" x-model="scope" class="form-input">
            @foreach(['all', 'selected', 'all_except'] as $mode)<option value="{{ $mode }}">{{ __('admin.marketer_jobs.scope_modes.'.$mode) }}</option>@endforeach
        </select>
        <select name="category_ids[]" multiple x-show="scope !== 'all'" x-cloak class="form-input w-full mt-2 h-32">
            @foreach($sections as $id => $label)<option value="{{ $id }}" @selected(in_array($id, (array) old('category_ids', $c?->category_ids ?? []), true))>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="md:col-span-3">
        <div class="flex items-center justify-between mb-1">
            <label class="block text-xs font-semibold text-gray-700">{{ __('marketer_challenges.admin.fields.tiers') }}</label>
            <button type="button" class="text-xs text-primary-700" @click="tiers.push({category_id: '', from_units: '', to_units: '', commission_rate_pct: '', per_unit_bonus_amount: '', fixed_bonus_amount: '', homepage_feature_days: ''})">+ {{ __('marketer_challenges.admin.add_tier') }}</button>
        </div>
        <p class="text-xs text-gray-500 mb-2">{{ __('marketer_challenges.admin.tiers_help') }}</p>
        <div class="table-responsive">
            <table class="min-w-full text-xs" data-tier-table>
                <thead class="bg-gray-50"><tr>
                    @foreach(['section', 'from', 'to', 'rate', 'per_unit', 'fixed', 'feature_days'] as $col)
                        <th class="px-2 py-1 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('marketer_challenges.admin.tier_cols.'.$col) }}</th>
                    @endforeach
                    <th></th>
                </tr></thead>
                <tbody>
                    <template x-for="(tier, i) in tiers" :key="i">
                        <tr>
                            <td class="px-1 py-1">
                                <select :name="`tiers[${i}][category_id]`" x-model="tier.category_id" class="form-input text-xs w-48">
                                    <option value="">{{ __('marketer_challenges.admin.default_tiers') }}</option>
                                    @foreach($sections as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                                </select>
                            </td>
                            <td class="px-1 py-1"><input type="number" min="1" :name="`tiers[${i}][from_units]`" x-model="tier.from_units" class="form-input text-xs w-20" required></td>
                            <td class="px-1 py-1"><input type="number" min="1" :name="`tiers[${i}][to_units]`" x-model="tier.to_units" class="form-input text-xs w-20" placeholder="∞"></td>
                            <td class="px-1 py-1"><input type="number" step="0.01" min="0" max="100" :name="`tiers[${i}][commission_rate_pct]`" x-model="tier.commission_rate_pct" class="form-input text-xs w-20"></td>
                            <td class="px-1 py-1"><input type="number" step="0.01" min="0" :name="`tiers[${i}][per_unit_bonus_amount]`" x-model="tier.per_unit_bonus_amount" class="form-input text-xs w-20"></td>
                            <td class="px-1 py-1"><input type="number" step="0.01" min="0" :name="`tiers[${i}][fixed_bonus_amount]`" x-model="tier.fixed_bonus_amount" class="form-input text-xs w-24"></td>
                            <td class="px-1 py-1"><input type="number" min="0" max="365" :name="`tiers[${i}][homepage_feature_days]`" x-model="tier.homepage_feature_days" class="form-input text-xs w-16"></td>
                            <td class="px-1 py-1"><button type="button" class="text-red-600" @click="tiers.splice(i, 1)">✕</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
