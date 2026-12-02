@extends('layouts.admin')

@section('title', __('admin.fbn_min_price.title'))

@section('content')
    @php
        $canManage = auth('admin')->user()?->can('fbn_min_price.manage');
        $form = $editing;
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('admin.fbn_min_price.title') }}</h1>
            <p class="mt-0.5 max-w-3xl text-sm text-gray-500">{{ __('admin.fbn_min_price.desc') }}</p>
        </div>
        <a href="{{ route('admin.fbn.minimum-prices.report', ['country_id' => $countryId]) }}" class="btn-secondary btn-sm">
            {{ __('admin.fbn_min_price.report_title') }}
            @if($belowCount > 0)<span class="badge badge-danger ms-1">{{ $belowCount }}</span>@endif
        </a>
    </div>

    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <label class="text-sm text-gray-600" for="country-switch">{{ __('admin.fbn_inbound_fees.country') }}</label>
        <select id="country-switch" name="country_id" class="form-select text-sm" onchange="this.form.submit()">
            @foreach($countries as $c)
                <option value="{{ $c->id }}" @selected($c->id === $countryId)>{{ $c->localized_name }} ({{ $c->currency_code }})</option>
            @endforeach
        </select>
        <noscript><button class="btn-secondary btn-sm">{{ __('admin.fbn_inbound_fees.filter') }}</button></noscript>
    </form>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-card padding="none">
                <div class="table-responsive">
                    <table class="table-base w-full text-sm">
                        <thead>
                            <tr>
                                <th>{{ __('admin.fbn_min_price.scope') }}</th>
                                <th>{{ __('admin.fbn_min_price.min_price') }}</th>
                                <th>{{ __('admin.fbn_min_price.policy') }}</th>
                                <th>{{ __('admin.fbn_min_price.status') }}</th>
                                <th>{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rules as $rule)
                                <tr class="{{ $form?->id === $rule->id ? 'bg-primary-50' : '' }}">
                                    <td>
                                        @if($rule->category)
                                            {{ $rule->category->localized_name ?? $rule->category->name_en }}
                                            <p class="text-xs text-gray-400">{{ __('admin.fbn_min_price.inherits_hint') }}</p>
                                        @else
                                            <span class="font-semibold">{{ __('admin.fbn_min_price.country_default') }}</span>
                                        @endif
                                    </td>
                                    <td class="font-semibold" dir="ltr">{{ \App\Support\Money::format($rule->min_price) }} {{ $rule->currency }}</td>
                                    <td>
                                        <span class="badge {{ $rule->policy === 'reject' ? 'badge-danger' : 'badge-warning' }}">{{ __('admin.fbn_min_price.policy_'.$rule->policy) }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $rule->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $rule->is_active ? __('admin.fbn_inbound_fees.enabled') : __('admin.fbn_inbound_fees.disabled') }}</span>
                                    </td>
                                    <td>
                                        @if($canManage)
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('admin.fbn.minimum-prices.index', ['country_id' => $countryId, 'edit' => $rule->id]) }}" class="text-xs font-medium text-primary-600 hover:underline">{{ __('common.edit') }}</a>
                                                <form method="POST" action="{{ route('admin.fbn.minimum-prices.destroy', $rule) }}" onsubmit="return confirm(@js(__('admin.fbn_min_price.delete_confirm')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-danger-600 hover:underline">{{ __('common.delete') }}</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-gray-400">{{ __('admin.fbn_min_price.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        @if($canManage)
            <x-card :title="$form ? __('admin.fbn_min_price.edit_rule') : __('admin.fbn_min_price.add_rule')">
                <form method="POST" action="{{ $form ? route('admin.fbn.minimum-prices.update', $form) : route('admin.fbn.minimum-prices.store') }}" class="space-y-4">
                    @csrf
                    @if($form) @method('PUT') @endif
                    <input type="hidden" name="country_id" value="{{ $countryId }}">

                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="rule-category">{{ __('admin.fbn_min_price.category') }}</label>
                        <select id="rule-category" name="category_id" class="form-select mt-1 w-full text-sm">
                            <option value="">{{ __('admin.fbn_min_price.country_default') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $form?->category_id) === $category->id)>{{ $category->localized_name ?? $category->name_en }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-400">{{ __('admin.fbn_min_price.category_hint') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="rule-min">{{ __('admin.fbn_min_price.min_price') }} ({{ $country?->currency_code }})</label>
                        <input id="rule-min" type="number" name="min_price" step="0.01" min="0.01" required dir="ltr" class="form-input mt-1 w-full text-sm" value="{{ old('min_price', $form ? $form->min_price + 0 : '') }}">
                    </div>

                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700">{{ __('admin.fbn_min_price.policy') }}</legend>
                        @foreach(\App\Models\FbnMinimumPriceRule::POLICIES as $policy)
                            <label class="mt-2 flex items-start gap-2 text-sm text-gray-700">
                                <input type="radio" name="policy" value="{{ $policy }}" class="mt-0.5 text-primary-600" @checked(old('policy', $form?->policy ?? 'reject') === $policy)>
                                <span>
                                    <span class="font-medium">{{ __('admin.fbn_min_price.policy_'.$policy) }}</span>
                                    <span class="block text-xs text-gray-500">{{ __('admin.fbn_min_price.policy_'.$policy.'_hint') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-primary-600" @checked(old('is_active', $form?->is_active ?? true))>
                        {{ __('admin.fbn_min_price.active') }}
                    </label>

                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('admin.fbn_min_price.existing_note') }}</p>

                    <div class="flex justify-end gap-2">
                        @if($form)
                            <a href="{{ route('admin.fbn.minimum-prices.index', ['country_id' => $countryId]) }}" class="btn-secondary btn-sm">{{ __('common.cancel') }}</a>
                        @endif
                        <button type="submit" class="btn-primary btn-sm">{{ __('common.save') }}</button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
@endsection
