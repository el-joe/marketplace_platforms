@extends('layouts.admin')

@section('title', __('product_link.nav'))

@section('content')

<div class="mb-6">
    <h1 class="text-xl font-semibold text-gray-900">{{ __('product_link.admin.title') }}</h1>
</div>

<div class="mb-6 rounded-xl border border-primary-100 bg-primary-50/50 p-4 text-sm text-gray-700">
    <ul class="space-y-2 list-disc ps-5">
        <li>{{ __('product_link.admin.help.what') }}</li>
        <li>{{ __('product_link.admin.help.qualifying') }}</li>
        <li>{{ __('product_link.admin.help.precedence') }}</li>
        <li>{{ __('product_link.admin.help.scope') }}</li>
    </ul>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    @foreach($countries as $country)
        @php
            $rule = $rules->get($country->id);
            $errorBag = old('country_id') === $country->id ? $errors : new \Illuminate\Support\ViewErrorBag;
            $value = fn (string $field, $default) => old('country_id') === $country->id ? old($field, $default) : $default;
            $selectedModels = $value('fulfillment_models', $rule?->fulfillment_models ?? $models);
        @endphp
        <x-card :title="localized($country).' ('.$country->currency_code.')'">
            <p class="mb-3 text-xs text-gray-500" data-rule-summary="{{ $country->id }}">
                @if($rule && $rule->is_active)
                    {{ $rule->describe($country->currency_code) }} · {{ __('product_link.admin.fields.window') }}: {{ $rule->attribution_window_days }}
                @else
                    {{ __('product_link.admin.not_configured') }}
                @endif
            </p>
            <form method="POST" action="{{ route('admin.product-link-commission.update', $country) }}" class="space-y-3 text-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="country_id" value="{{ $country->id }}">
                <fieldset @disabled(! $canManage) class="space-y-3">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($value('is_active', $rule?->is_active ?? false))>
                        <span class="font-medium text-gray-700">{{ __('product_link.admin.fields.active') }}</span>
                    </label>
                    <div>
                        <span class="block font-medium text-gray-700 mb-1">{{ __('product_link.admin.fields.sale_models') }}</span>
                        <div class="flex flex-wrap gap-3">
                            @foreach($models as $model)
                                <label class="flex items-center gap-1">
                                    <input type="checkbox" name="fulfillment_models[]" value="{{ $model }}" @checked(in_array($model, (array) $selectedModels, true))>
                                    <span>{{ __('product_link.admin.models.'.$model) }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if($errorBag->has('fulfillment_models'))<p class="text-xs text-danger-600 mt-1">{{ $errorBag->first('fulfillment_models') }}</p>@endif
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-1">{{ __('product_link.admin.fields.discount_type') }}</label>
                        <select name="discount_type" class="form-input w-full">
                            @foreach($types as $type)
                                <option value="{{ $type }}" @selected($value('discount_type', $rule?->discount_type ?? 'percent') === $type)>{{ __('product_link.admin.types.'.$type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">{{ __('product_link.admin.fields.discount_percent') }}</label>
                            <input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ $value('discount_percent', $rule ? (float) $rule->discount_percent : '') }}" class="form-input w-full">
                            @if($errorBag->has('discount_percent'))<p class="text-xs text-danger-600 mt-1">{{ $errorBag->first('discount_percent') }}</p>@endif
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">{{ __('product_link.admin.fields.discount_fixed') }} ({{ $country->currency_code }})</label>
                            <input type="number" step="0.01" min="0" name="discount_fixed" value="{{ $value('discount_fixed', $rule ? (float) $rule->discount_fixed : '') }}" class="form-input w-full">
                            @if($errorBag->has('discount_fixed'))<p class="text-xs text-danger-600 mt-1">{{ $errorBag->first('discount_fixed') }}</p>@endif
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">{{ __('product_link.admin.fields.window') }}</label>
                            <input type="number" min="1" max="{{ \App\Models\ProductLinkCommissionRule::MAX_WINDOW_DAYS }}" name="attribution_window_days" value="{{ $value('attribution_window_days', $rule?->attribution_window_days ?? \App\Models\ProductLinkCommissionRule::DEFAULT_WINDOW_DAYS) }}" class="form-input w-full" required>
                            @if($errorBag->has('attribution_window_days'))<p class="text-xs text-danger-600 mt-1">{{ $errorBag->first('attribution_window_days') }}</p>@endif
                        </div>
                    </div>
                    @if($canManage)
                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('product_link.admin.save') }}</button>
                        </div>
                    @endif
                </fieldset>
            </form>
        </x-card>
    @endforeach
</div>


{{-- M2-22: rules per section (products) and per classified section (barcodes) --}}
<div class="mt-8 space-y-4" x-data="{ tab: 'product' }" data-section-rules>
    <div>
        <h2 class="text-lg font-semibold text-gray-900">{{ __('product_link.admin.sections.title') }}</h2>
        <p class="text-xs text-gray-500 mt-1">{{ __('product_link.admin.sections.help') }}</p>
    </div>
    <div class="flex gap-2 border-b">
        @foreach(['product', 'classified'] as $t)
            <button type="button" @click="tab = '{{ $t }}'" class="px-3 py-2 text-sm font-medium border-b-2 -mb-px"
                :class="tab === '{{ $t }}' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500'">{{ __('product_link.admin.sections.tab_'.$t) }}</button>
        @endforeach
    </div>

    @foreach(['product', 'classified'] as $sectionType)
        <div x-show="tab === '{{ $sectionType }}'" @if($sectionType !== 'product') x-cloak @endif class="space-y-4">
            @if($sectionType === 'classified')
                <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">{{ __('product_link.admin.sections.classified_note') }}</p>
            @endif
            @foreach($countries as $country)
                @php
                    $options = $sectionType === 'classified' ? $classifiedSections : $productSections;
                    $countryRules = ($sectionRules->get($country->id) ?? collect())->where('category_type', $sectionType);
                @endphp
                <x-card :title="localized($country).' ('.$country->currency_code.')'">
                    <div class="table-responsive">
                        <table class="min-w-full text-sm divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.sections.section') }}</th>
                                    @if($sectionType === 'product')<th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.fields.sale_models') }}</th>@endif
                                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.fields.discount_type') }}</th>
                                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.fields.window') }}</th>
                                    @if($sectionType === 'classified')<th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.sections.scans_30d') }}</th>@endif
                                    <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('product_link.admin.fields.active') }}</th>
                                    <th class="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($countryRules as $sectionRule)
                                    <tr>
                                        <td class="px-3 py-2">{{ $options[$sectionRule->category_id] ?? $sectionRule->category_id }}</td>
                                        @if($sectionType === 'product')
                                            <td class="px-3 py-2 text-xs">{{ collect($sectionRule->fulfillment_models)->map(fn ($m) => __('product_link.admin.models.'.$m))->implode(', ') }}</td>
                                        @endif
                                        <td class="px-3 py-2">{{ $sectionRule->describe($country->currency_code) }}</td>
                                        <td class="px-3 py-2">{{ $sectionRule->attribution_window_days }}</td>
                                        @if($sectionType === 'classified')
                                            <td class="px-3 py-2">{{ (int) $scans->where('country_id', $country->id)->where('category_id', $sectionRule->category_id)->sum('total') }}</td>
                                        @endif
                                        <td class="px-3 py-2">{{ $sectionRule->is_active ? __('common.yes') : __('common.no') }}</td>
                                        <td class="px-3 py-2 text-end">
                                            @if($canManage)
                                                <form method="POST" action="{{ route('admin.product-link-commission.sections.destroy', $sectionRule) }}" onsubmit="return confirm(@js(__('product_link.admin.sections.delete_confirm')))">
                                                    @csrf @method('DELETE')
                                                    <button class="text-xs text-red-600 hover:underline">{{ __('common.delete') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-xs text-gray-500">{{ __('product_link.admin.sections.none') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($sectionType === 'classified')
                        @php $countryScans = $scans->where('country_id', $country->id); @endphp
                        <p class="mt-2 text-xs text-gray-500">{{ __('product_link.admin.sections.scans_total', ['qr' => (int) $countryScans->where('channel', 'qr')->sum('total'), 'link' => (int) $countryScans->where('channel', 'link')->sum('total')]) }}</p>
                    @endif

                    @if($canManage)
                        <form method="POST" action="{{ route('admin.product-link-commission.sections.store', $country) }}" class="mt-4 grid gap-3 md:grid-cols-6 text-sm items-end border-t pt-4" x-data="{ dtype: 'percent' }">
                            @csrf
                            <input type="hidden" name="category_type" value="{{ $sectionType }}">
                            <input type="hidden" name="is_active" value="0">
                            <div class="md:col-span-2">
                                <label class="block text-xs text-gray-500 mb-1">{{ __('product_link.admin.sections.section') }}</label>
                                <select name="category_id" required class="form-input w-full">
                                    @foreach($options as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">{{ __('product_link.admin.fields.discount_type') }}</label>
                                <select name="discount_type" x-model="dtype" class="form-input w-full">
                                    @foreach($types as $type)<option value="{{ $type }}">{{ __('product_link.admin.types.'.$type) }}</option>@endforeach
                                </select>
                            </div>
                            <div x-show="dtype === 'percent' || dtype === 'both'">
                                <label class="block text-xs text-gray-500 mb-1">{{ __('product_link.admin.fields.discount_percent') }}</label>
                                <input type="number" step="0.01" min="0" max="100" name="discount_percent" class="form-input w-full">
                            </div>
                            <div x-show="dtype === 'fixed' || dtype === 'both'" x-cloak>
                                <label class="block text-xs text-gray-500 mb-1">{{ __('product_link.admin.fields.discount_fixed') }}</label>
                                <input type="number" step="0.01" min="0" name="discount_fixed" class="form-input w-full">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">{{ __('product_link.admin.fields.window') }}</label>
                                <input type="number" min="1" max="{{ \App\Models\ProductLinkCommissionRule::MAX_WINDOW_DAYS }}" name="attribution_window_days" value="{{ \App\Models\ProductLinkCommissionRule::DEFAULT_WINDOW_DAYS }}" required class="form-input w-full">
                            </div>
                            @if($sectionType === 'product')
                                <div class="md:col-span-4 flex flex-wrap gap-3">
                                    @foreach($models as $model)
                                        <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="fulfillment_models[]" value="{{ $model }}" checked> {{ __('product_link.admin.models.'.$model) }}</label>
                                    @endforeach
                                </div>
                            @else
                                @foreach($models as $model)<input type="hidden" name="fulfillment_models[]" value="{{ $model }}">@endforeach
                            @endif
                            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_active" value="1" checked> {{ __('product_link.admin.fields.active') }}</label>
                            <div><button type="submit" class="btn btn-primary btn-sm">{{ __('product_link.admin.sections.add') }}</button></div>
                        </form>
                    @endif
                </x-card>
            @endforeach
        </div>
    @endforeach
</div>

@endsection
