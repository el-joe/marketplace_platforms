@extends('layouts.admin')

@section('title', __('admin.fbn_inbound_fees.settings_title'))

@section('content')
    @php
        $canEdit = auth('admin')->user()?->can('fbn_inbound_fees.settings');
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('admin.fbn_inbound_fees.settings_title') }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">{{ __('admin.fbn_inbound_fees.settings_desc') }}</p>
        </div>
        @can('fbn_inbound_fees.view')
            <a href="{{ route('admin.fbn.inbound-fees.index') }}" class="btn-secondary btn-sm">{{ __('admin.fbn_inbound_fees.title') }}</a>
        @endcan
    </div>

    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    <div class="space-y-4">
        @foreach($countries as $country)
            @php
                $setting = $settings->get($country->id);
                $isOld = old('country_id') === $country->id;
                $val = fn (string $key, $default = null) => $isOld ? old($key) : ($setting?->{$key} ?? $default);
                $open = request('country') === $country->id || $isOld || ($setting?->is_enabled ?? false);
            @endphp
            <details class="rounded-xl border border-gray-200 bg-white shadow-sm" @if($open) open @endif>
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 px-5 py-4">
                    <span class="font-semibold text-gray-900">{{ $country->localized_name }} <span class="text-xs font-normal text-gray-400">({{ $country->currency_code }})</span></span>
                    @if($setting?->is_enabled)
                        <span class="badge badge-success">{{ __('admin.fbn_inbound_fees.enabled') }}</span>
                    @else
                        <span class="badge badge-secondary">{{ __('admin.fbn_inbound_fees.disabled') }}</span>
                    @endif
                </summary>

                <form method="POST" action="{{ route('admin.fbn.inbound-fees.settings.update', $country) }}" class="border-t border-gray-100 px-5 py-4" data-fee-form>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="country_id" value="{{ $country->id }}">

                    @if($summary = $summaries->get($country->id))
                        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ __('admin.fbn_inbound_fees.vendor_sees') }} <span class="font-medium">{{ $summary }}</span></p>
                    @endif

                    <label class="mb-4 flex items-center gap-2 text-sm font-medium text-gray-800">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" class="rounded border-gray-300 text-primary-600" @checked($val('is_enabled', false)) @disabled(! $canEdit)>
                        {{ __('admin.fbn_inbound_fees.enable_label') }}
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="basis-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.fee_basis') }}</label>
                            <select name="fee_basis" id="basis-{{ $country->id }}" class="form-select mt-1 w-full text-sm" @disabled(! $canEdit)>
                                @foreach(\App\Models\FbnInboundFeeSetting::BASES as $basis)
                                    <option value="{{ $basis }}" @selected($val('fee_basis', 'per_shipment') === $basis)>{{ __('admin.fbn_inbound_fees.basis_'.$basis) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="amount-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.fee_amount') }} ({{ $country->currency_code }})</label>
                            <input type="number" step="0.01" min="0" name="fee_amount" id="amount-{{ $country->id }}" value="{{ $val('fee_amount', 0) + 0 }}" class="form-input mt-1 w-full text-sm" dir="ltr" required @disabled(! $canEdit)>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="min-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.min_fee') }}</label>
                            <input type="number" step="0.01" min="0" name="min_fee" id="min-{{ $country->id }}" value="{{ $val('min_fee') !== null ? $val('min_fee') + 0 : '' }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="max-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.max_fee') }}</label>
                            <input type="number" step="0.01" min="0" name="max_fee" id="max-{{ $country->id }}" value="{{ $val('max_fee') !== null ? $val('max_fee') + 0 : '' }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="free-units-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_units_per_shipment') }}</label>
                            <input type="number" step="1" min="0" name="free_units_per_shipment" id="free-units-{{ $country->id }}" value="{{ $val('free_units_per_shipment') }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                            <p class="mt-1 text-xs text-gray-500">{{ __('admin.fbn_inbound_fees.free_units_per_shipment_hint') }}</p>
                        </div>
                    </div>

                    <fieldset class="mt-5 rounded-lg border border-emerald-100 bg-emerald-50/50 p-4">
                        <legend class="px-1 text-sm font-semibold text-emerald-800">{{ __('admin.fbn_inbound_fees.free_window') }}</legend>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="from-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_day_from') }}</label>
                                <select name="free_day_from" id="from-{{ $country->id }}" class="form-select mt-1 w-full text-sm" data-day-from @disabled(! $canEdit)>
                                    <option value="">{{ __('admin.fbn_inbound_fees.no_free_window') }}</option>
                                    @for($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}" @selected((string) $val('free_day_from') === (string) $d)>{{ $d }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="to-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_day_to') }}</label>
                                <select name="free_day_to" id="to-{{ $country->id }}" class="form-select mt-1 w-full text-sm" data-day-to @disabled(! $canEdit)>
                                    <option value="">{{ __('admin.fbn_inbound_fees.no_free_window') }}</option>
                                    @for($d = 1; $d <= 31; $d++)
                                        <option value="{{ $d }}" @selected((string) $val('free_day_to') === (string) $d)>{{ $d }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="date-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_window_date') }}</label>
                                <select name="free_window_date" id="date-{{ $country->id }}" class="form-select mt-1 w-full text-sm" @disabled(! $canEdit)>
                                    <option value="received_at" @selected($val('free_window_date', 'received_at') === 'received_at')>{{ __('admin.fbn_inbound_fees.window_received_at') }}</option>
                                    <option value="submitted_at" @selected($val('free_window_date') === 'submitted_at')>{{ __('admin.fbn_inbound_fees.window_submitted_at') }}</option>
                                </select>
                            </div>
                        </div>
                        <p class="mt-3 text-sm text-emerald-800" data-window-helper aria-live="polite"></p>
                    </fieldset>

                    <fieldset class="mt-4 rounded-lg border border-emerald-100 bg-emerald-50/50 p-4">
                        <legend class="px-1 text-sm font-semibold text-emerald-800">{{ __('admin.fbn_inbound_fees.free_period') }}</legend>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                                <input type="checkbox" name="free_period_enabled" value="1" @checked((bool) $val('free_period_enabled', false)) @disabled(! $canEdit)>
                                {{ __('admin.fbn_inbound_fees.free_period_enabled') }}
                            </label>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="pfrom-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_period_from') }}</label>
                                <input type="date" name="free_period_from" id="pfrom-{{ $country->id }}" value="{{ substr((string) $val('free_period_from'), 0, 10) }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="pto-{{ $country->id }}">{{ __('admin.fbn_inbound_fees.free_period_to') }}</label>
                                <input type="date" name="free_period_to" id="pto-{{ $country->id }}" value="{{ substr((string) $val('free_period_to'), 0, 10) }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">{{ __('admin.fbn_inbound_fees.free_period_hint') }}</p>
                    </fieldset>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-400">
                            @if($setting?->updated_at)
                                {{ __('admin.fbn_inbound_fees.last_updated', ['date' => admin_tz($setting->updated_at)?->translatedFormat('d M Y H:i'), 'admin' => $setting->updatedByAdmin?->name ?? '—']) }}
                            @endif
                        </p>
                        @if($canEdit)
                            <button type="submit" class="btn-primary btn-sm">{{ __('common.save') }}</button>
                        @endif
                    </div>
                </form>
            </details>
        @endforeach
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const T = {
        none: @json(__('admin.fbn_inbound_fees.helper_none')),
        range: @json(__('admin.fbn_inbound_fees.helper_range')),
        wrap: @json(__('admin.fbn_inbound_fees.helper_wrap')),
        incomplete: @json(__('admin.fbn_inbound_fees.helper_incomplete')),
    };
    document.querySelectorAll('[data-fee-form]').forEach(function (form) {
        const from = form.querySelector('[data-day-from]');
        const to = form.querySelector('[data-day-to]');
        const out = form.querySelector('[data-window-helper]');
        function render() {
            if (!from.value && !to.value) { out.textContent = T.none; return; }
            if (!from.value || !to.value) { out.textContent = T.incomplete; return; }
            const tpl = parseInt(from.value, 10) <= parseInt(to.value, 10) ? T.range : T.wrap;
            out.textContent = tpl.replace(':from', from.value).replace(':to', to.value);
        }
        from.addEventListener('change', render);
        to.addEventListener('change', render);
        render();
    });
})();
</script>
@endpush
