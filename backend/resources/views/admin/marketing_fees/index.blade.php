@extends('layouts.admin')

@push('scripts')
    @vite('resources/js/components/select2.js')
@endpush

@section('title', __('marketing_fees.title'))

@section('content')
    @php
        $canEdit = auth('admin')->user()->can('marketer_fee_settings.edit');
        $input = 'rounded-md border-gray-300 shadow-sm text-sm focus:border-primary-500 focus:ring-primary-500';
        $btn = 'inline-flex items-center rounded-md bg-primary-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-primary-700';
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ __('marketing_fees.title') }}</h1>
        <p class="text-sm text-gray-500 mt-0.5">{{ __('marketing_fees.subtitle') }}</p>
    </div>

    <div class="mb-6 flex items-start gap-2 rounded-md border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800" data-fee-formula>
        <x-heroicon name="information-circle" class="mt-0.5 h-4 w-4 shrink-0" />
        <div>
            <div class="font-semibold">{{ __('marketing_fees.campaign.formula_title') }}</div>
            <p class="mt-1">{{ __('marketing_fees.campaign.formula') }}</p>
            <p class="mt-1 text-blue-700">{{ __('marketing_fees.campaign.formula_example') }}</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-data="{ tab: '{{ $tab }}' }" data-marketing-fees>
        <div class="mb-4 flex gap-2 border-b border-gray-200">
            @foreach (['fixed', 'variable', 'verticals', 'report'] as $t)
                <button type="button" @click="tab = '{{ $t }}'"
                    :class="tab === '{{ $t }}' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="-mb-px border-b-2 px-4 py-2 text-sm font-medium">{{ __('marketing_fees.tab_'.$t) }}</button>
            @endforeach
        </div>

        {{-- Fixed fees --}}
        <div x-show="tab === 'fixed'" class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.fixed_hint') }}</p>
            <div class="table-responsive">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.country') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.fixed_amount') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.fixed_percentage') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.scope.applies_to') }}</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($countries as $country)
                            @php $row = $countrySettings->get($country->id); @endphp
                            <tr>
                                <form method="POST" action="{{ route('admin.marketing-fees.update-fixed') }}" class="contents">
                                    @csrf
                                    <input type="hidden" name="country_id" value="{{ $country->id }}">
                                    <td class="px-3 py-2 text-gray-900">{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }} <span class="text-xs text-gray-400">{{ $country->currency_code }}</span></td>
                                    <td class="px-3 py-2"><input type="number" min="0" step="0.0001" name="fixed_amount" value="{{ $row?->fixed_amount ?? 0 }}" class="w-28 {{ $input }}" @disabled(! $canEdit)></td>
                                    <td class="px-3 py-2"><input type="number" min="0" max="100" step="0.0001" name="fixed_percentage" value="{{ $row?->fixed_percentage ?? 0 }}" class="w-28 {{ $input }}" @disabled(! $canEdit)></td>
                                    @php
                                        $rowTypes = (array) ($row?->applies_to_types ?? []);
                                        $rowVerticals = $row?->applies_to_verticals;
                                    @endphp
                                    <td class="px-3 py-2 align-top" x-data="{ mode: @js($row?->applies_to_mode ?? 'all'), vScoped: @js($rowVerticals !== null) }" data-fixed-scope>
                                        <select name="applies_to_mode" x-model="mode" class="{{ $input }} text-xs" @disabled(! $canEdit)>
                                            @foreach (['all', 'selected', 'all_except'] as $mode)
                                                <option value="{{ $mode }}">{{ __('marketing_fees.scope.modes.'.$mode) }}</option>
                                            @endforeach
                                        </select>
                                        <div x-show="mode !== 'all'" x-cloak class="mt-1 flex flex-wrap gap-2 text-xs">
                                            @foreach ($types as $type)
                                                <label class="inline-flex items-center gap-1"><input type="checkbox" name="applies_to_types[]" value="{{ $type->value }}" @checked(in_array($type->value, $rowTypes, true)) @disabled(! $canEdit) class="rounded border-gray-300"> {{ $type->label() }}</label>
                                            @endforeach
                                        </div>
                                        <label class="mt-2 flex items-center gap-1 text-xs text-gray-600"><input type="checkbox" name="verticals_scoped" value="1" x-model="vScoped" @disabled(! $canEdit) class="rounded border-gray-300"> {{ __('marketing_fees.scope.limit_verticals') }}</label>
                                        <div x-show="vScoped" x-cloak class="mt-1 flex flex-wrap gap-2 text-xs">
                                            @foreach ($verticals as $vertical)
                                                <label class="inline-flex items-center gap-1"><input type="checkbox" name="applies_to_verticals[]" value="{{ $vertical->value }}" @checked(in_array($vertical->value, (array) $rowVerticals, true)) @disabled(! $canEdit) class="rounded border-gray-300"> {{ $vertical->label() }}</label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-3 py-2">@if ($canEdit)<button type="submit" class="{{ $btn }}">{{ __('common.save') }}</button>@endif</td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Variable fees --}}
        <div x-show="tab === 'variable'" x-cloak class="space-y-6">
            @if ($canEdit)
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900 mb-1">{{ __('marketing_fees.add_rule') }}</h2>
                    <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.variable_hint') }}</p>
                    <form method="POST" action="{{ route('admin.marketing-fees.update-variable') }}" class="grid gap-4 md:grid-cols-3" x-data="{ mode: @js(old('types_mode', 'all')) }">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.country') }}</label>
                            <select name="country_id" required class="w-full {{ $input }}">
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @selected(old('country_id') === $country->id)>{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <x-form.async-select name="category_id" :label="__('marketing_fees.category')" :placeholder="__('marketing_fees.category_placeholder')"
                                :search-url="route('admin.marketing-fees.categories')" :min-length="0" required />
                        </div>
                        <div class="md:col-span-3" data-variable-scope>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.type') }}</label>
                            <div class="inline-flex flex-wrap rounded-lg border overflow-hidden text-xs">
                                @foreach (['all', 'selected', 'all_except'] as $mode)
                                    <label class="px-3 py-1.5 cursor-pointer border-e last:border-e-0" :class="mode === '{{ $mode }}' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700'">
                                        <input type="radio" class="sr-only" name="types_mode" value="{{ $mode }}" x-model="mode"> {{ __('marketing_fees.scope.modes.'.$mode) }}
                                    </label>
                                @endforeach
                            </div>
                            <div x-show="mode !== 'all'" x-cloak class="mt-2 flex flex-wrap gap-3 text-xs">
                                @foreach ($types as $type)
                                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="types[]" value="{{ $type->value }}" @checked(in_array($type->value, (array) old('types', []), true)) class="rounded border-gray-300"> {{ $type->label() }}</label>
                                @endforeach
                            </div>
                            <p x-show="mode === 'all_except'" x-cloak class="mt-1 text-xs text-gray-500">{{ __('marketing_fees.scope.except_hint') }}</p>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.fixed_amount') }}</label>
                            <input type="number" min="0" step="0.0001" name="fixed_amount" value="{{ old('fixed_amount', 0) }}" required class="w-full {{ $input }}">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.percentage') }}</label>
                            <input type="number" min="0" max="100" step="0.0001" name="percentage" value="{{ old('percentage', 0) }}" required class="w-full {{ $input }}">
                        </div>
                        <div class="md:col-span-3"><button type="submit" class="{{ $btn }}">{{ __('common.save') }}</button></div>
                    </form>
                </div>
            @endif

            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">{{ __('marketing_fees.existing_rules') }}</h2>
                    <form method="GET" action="{{ route('admin.marketing-fees.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="variable">
                        <select name="country_id" onchange="this.form.submit()" class="{{ $input }}">
                            <option value="">{{ __('marketing_fees.all_countries') }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected(request('country_id') === $country->id)>{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.country') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.category') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.type') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.fixed_amount') }}</th>
                                <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.percentage') }}</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($variableSettings as $row)
                                <tr>
                                    <td class="px-3 py-2">{{ app()->getLocale() === 'ar' ? $row->country?->name_ar : $row->country?->name_en }}</td>
                                    <td class="px-3 py-2">{{ $row->category?->name }}</td>
                                    <td class="px-3 py-2">{{ $row->fulfillment_type->label() }}
                                        @if ($row->is_excluded)<span class="ms-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">{{ __('marketing_fees.scope.excluded') }}</span>@endif
                                    </td>
                                    <td class="px-3 py-2">{{ $row->fixed_amount }}</td>
                                    <td class="px-3 py-2">{{ $row->percentage }}%</td>
                                    <td class="px-3 py-2">
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('admin.marketing-fees.destroy-variable', $row) }}" onsubmit="return confirm(@js(__('marketing_fees.delete_confirm')))">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800">{{ __('common.delete') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ __('marketing_fees.no_rules') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Classified / travel campaign fees: variable fee per country and vertical (the fixed tab still applies on top) --}}
        <div x-show="tab === 'verticals'" x-cloak class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.verticals_hint') }}</p>
            <div class="table-responsive">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.country') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.vertical') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.fixed_amount') }}</th>
                            <th class="px-3 py-2 text-start font-medium text-gray-500">{{ __('marketing_fees.percentage') }}</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($countries as $country)
                            @foreach ($verticals as $vertical)
                                @php $row = $verticalSettings->get($country->id.'|'.$vertical->value); @endphp
                                <tr>
                                    <form method="POST" action="{{ route('admin.marketing-fees.update-vertical') }}" class="contents">
                                        @csrf
                                        <input type="hidden" name="country_id" value="{{ $country->id }}">
                                        <input type="hidden" name="vertical" value="{{ $vertical->value }}">
                                        <td class="px-3 py-2 text-gray-900">{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }} <span class="text-xs text-gray-400">{{ $country->currency_code }}</span></td>
                                        <td class="px-3 py-2 text-gray-700">{{ $vertical->label() }}</td>
                                        <td class="px-3 py-2"><input type="number" min="0" step="0.0001" name="fixed_amount" value="{{ $row?->fixed_amount ?? 0 }}" class="w-28 {{ $input }}" @disabled(! $canEdit)></td>
                                        <td class="px-3 py-2"><input type="number" min="0" max="100" step="0.0001" name="percentage" value="{{ $row?->percentage ?? 0 }}" class="w-28 {{ $input }}" @disabled(! $canEdit)></td>
                                        <td class="px-3 py-2">@if ($canEdit)<button type="submit" class="{{ $btn }}">{{ __('common.save') }}</button>@endif</td>
                                    </form>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Report: read from the stored campaign snapshots and conversions, never from current settings --}}
        <div x-show="tab === 'report'" x-cloak class="space-y-6" data-marketing-fee-report>
            @if ($report)
                @php
                    $fmtMoney = fn ($v) => \App\Support\Money::format($v);
                    $reportQuery = array_filter(request()->only(['from', 'to', 'country_id', 'currency', 'vertical', 'marketer_type']));
                @endphp
                <form method="GET" action="{{ route('admin.marketing-fees.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm" data-report-filters>
                    <input type="hidden" name="tab" value="report">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('common.from') }}</label>
                        <input type="date" name="from" value="{{ $report['from']->toDateString() }}" class="{{ $input }}" dir="ltr">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('common.to') }}</label>
                        <input type="date" name="to" value="{{ $report['to']->toDateString() }}" class="{{ $input }}" dir="ltr">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.country') }}</label>
                        <select name="country_id" class="{{ $input }}">
                            <option value="">{{ __('marketing_fees.all_countries') }}</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected(request('country_id') === $country->id)>{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.currency') }}</label>
                        <select name="currency" class="{{ $input }}">
                            <option value="">{{ __('marketing_fees.reports.all_currencies') }}</option>
                            @foreach ($currencies as $code)
                                <option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.reports.vertical') }}</label>
                        <select name="vertical" class="{{ $input }}">
                            <option value="">{{ __('marketing_fees.reports.all_verticals') }}</option>
                            @foreach (\App\Enums\CommissionVertical::cases() as $vertical)
                                <option value="{{ $vertical->value }}" @selected(request('vertical') === $vertical->value)>{{ $vertical->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.reports.marketer_type') }}</label>
                        <select name="marketer_type" class="{{ $input }}">
                            <option value="">{{ __('marketing_fees.reports.all_marketer_types') }}</option>
                            @foreach (\App\Enums\MarketerType::cases() as $mt)
                                <option value="{{ $mt->value }}" @selected(request('marketer_type') === $mt->value)>{{ $mt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="{{ $btn }}">{{ __('marketing_fees.reports.apply') }}</button>
                    <a href="{{ route('admin.marketing-fees.report.export', $reportQuery) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50" data-report-export>{{ __('marketing_fees.reports.export_csv') }}</a>
                </form>

                {{-- Campaign fees per country + currency + vertical (campaign snapshot) --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">{{ __('marketing_fees.reports.campaign_fees_title') }}</h2>
                    <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.reports.campaign_fees_hint') }}</p>
                    <div class="table-responsive">
                        <table class="min-w-full divide-y divide-gray-200 text-sm" data-report-campaign-fees>
                            <thead class="bg-gray-50">
                                <tr>
                                    @foreach (['country', 'vertical', 'campaigns', 'subtotal', 'fixed', 'variable', 'campaign_fee', 'grand_total', 'collected', 'pending'] as $col)
                                        <th class="px-3 py-2 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('marketing_fees.reports.col_'.$col) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($report['campaigns'] as $r)
                                    <tr class="{{ $r['vertical'] === 'total' ? 'bg-gray-50 font-semibold' : '' }}" data-row-type="{{ $r['vertical'] }}" data-currency="{{ $r['currency'] }}">
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $r['country_name'] }} <span class="text-xs text-gray-400">{{ $r['currency'] }}</span></td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $r['vertical_label'] }}</td>
                                        <td class="px-3 py-2 tabular-nums">{{ (int) $r['campaigns'] }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="subtotal">{{ $fmtMoney($r['subtotal']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="fixed">{{ $fmtMoney($r['fixed_fee']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="variable">{{ $fmtMoney($r['variable_fee']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="campaign_fee">{{ $fmtMoney($r['campaign_fee']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="grand_total">{{ $fmtMoney($r['grand_total']) }}</td>
                                        <td class="px-3 py-2 tabular-nums text-green-700" data-col="collected">{{ $fmtMoney($r['collected']) }}</td>
                                        <td class="px-3 py-2 tabular-nums text-amber-700" data-col="pending">{{ $fmtMoney($r['pending']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="px-3 py-6 text-center text-gray-500">{{ __('marketing_fees.reports.empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Commissions per vertical and marketer type --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">{{ __('marketing_fees.reports.commissions_title') }}</h2>
                    <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.reports.commissions_hint') }}</p>
                    <div class="table-responsive">
                        <table class="min-w-full divide-y divide-gray-200 text-sm" data-report-commissions>
                            <thead class="bg-gray-50">
                                <tr>
                                    @foreach (['country', 'vertical', 'marketer_type', 'pending', 'approved', 'reversed', 'fee_earned', 'paid_net'] as $col)
                                        <th class="px-3 py-2 text-start font-medium text-gray-500 whitespace-nowrap">{{ __('marketing_fees.reports.col_comm_'.$col) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($report['commissions'] as $r)
                                    <tr class="{{ $r['vertical'] === 'total' ? 'bg-gray-50 font-semibold' : '' }}" data-row-type="{{ $r['vertical'] }}" data-currency="{{ $r['currency'] }}">
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $r['country_name'] }} <span class="text-xs text-gray-400">{{ $r['currency'] }}</span></td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $r['vertical_label'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $r['marketer_type_label'] }}</td>
                                        <td class="px-3 py-2 tabular-nums text-amber-700" data-col="pending">{{ $fmtMoney($r['commission_pending']) }}</td>
                                        <td class="px-3 py-2 tabular-nums text-green-700" data-col="approved">{{ $fmtMoney($r['commission_approved']) }}</td>
                                        <td class="px-3 py-2 tabular-nums text-red-600" data-col="reversed">{{ $fmtMoney($r['commission_reversed']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="fee_earned">{{ $fmtMoney($r['commission_fee_earned']) }}</td>
                                        <td class="px-3 py-2 tabular-nums" data-col="paid_net">{{ $fmtMoney($r['commission_paid_net']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-3 py-6 text-center text-gray-500">{{ __('marketing_fees.reports.empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
    </div>

    {{-- Live calculator --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm mt-6" data-fee-calculator
        x-data="feeCalculator(@js(route('admin.marketing-fees.calculate')))">
        <h2 class="text-lg font-semibold text-gray-900 mb-1">{{ __('marketing_fees.calculator_title') }}</h2>
        <p class="text-xs text-gray-500 mb-4">{{ __('marketing_fees.calculator_hint') }}</p>
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.subtotal_campaign') }}</label>
                <input type="number" min="0" step="0.01" x-model="subtotal" @input.debounce.300ms="run()" class="w-full {{ $input }}">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.country') }}</label>
                <select x-model="country" @change="run()" class="w-full {{ $input }}">
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}">{{ app()->getLocale() === 'ar' ? $country->name_ar : $country->name_en }} ({{ $country->currency_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <x-form.async-select name="calc_category_id" :label="__('marketing_fees.category')" :placeholder="__('marketing_fees.category_placeholder')"
                    :search-url="route('admin.marketing-fees.categories')" :min-length="0" />
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">{{ __('marketing_fees.type') }}</label>
                <select x-model="type" @change="run()" class="w-full {{ $input }}">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4 flex items-center gap-3">
            <button type="button" @click="run()" class="{{ $btn }}">{{ __('marketing_fees.calculate') }}</button>
            <span x-show="error" x-cloak class="text-xs text-red-600">{{ __('marketing_fees.calc_error') }}</span>
        </div>
        <dl x-show="result" x-cloak class="mt-4 grid max-w-md grid-cols-2 gap-y-1 text-sm">
            <dt class="text-gray-500">{{ __('marketing_fees.result_subtotal') }}</dt><dd class="font-medium" x-text="result?.subtotal.toFixed(2)"></dd>
            <dt class="text-gray-500">{{ __('marketing_fees.result_fixed') }}</dt><dd class="font-medium" x-text="result?.fixed_fee.toFixed(2)"></dd>
            <dt class="text-gray-500">{{ __('marketing_fees.result_variable') }}</dt><dd class="font-medium" x-text="result?.variable_fee.toFixed(2)"></dd>
            <dt class="text-gray-500">{{ __('marketing_fees.result_total') }}</dt><dd class="font-semibold" x-text="result?.marketing_fees.toFixed(2)"></dd>
            <dt class="text-gray-500">{{ __('marketing_fees.result_grand') }}</dt><dd class="font-bold text-gray-900" x-text="result?.grand_total.toFixed(2)"></dd>
        </dl>
    </div>

    <script>
        function feeCalculator(url) {
            return {
                subtotal: 100, country: @js($countries->first()?->id), type: 'fbn',
                result: null, error: false,
                async run() {
                    this.error = false;
                    const cat = document.getElementById('calc_category_id');
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                            body: JSON.stringify({ subtotal: this.subtotal, country_id: this.country, category_id: cat?.value || null, fulfillment_type: this.type }),
                        });
                        if (!res.ok) throw new Error('bad');
                        this.result = await res.json();
                    } catch (e) { this.result = null; this.error = true; }
                },
                init() {
                    const cat = document.getElementById('calc_category_id');
                    if (cat && window.jQuery) { window.jQuery(cat).on('change', () => this.run()); }
                },
            };
        }
    </script>
@endsection
