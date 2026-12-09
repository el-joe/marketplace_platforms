@extends('layouts.admin')

@section('title', __('fbn_removal.admin.settings_title'))

@section('content')
    @php
        $canEdit = auth('admin')->user()?->can('fbn_removals.settings');
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('fbn_removal.admin.settings_title') }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">{{ __('fbn_removal.admin.settings_desc') }}</p>
        </div>
        <a href="{{ route('admin.fbn.removals.index') }}" class="btn-secondary btn-sm">{{ __('fbn_removal.admin.title') }}</a>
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
                    <span class="badge {{ $setting?->is_enabled ? 'badge-success' : 'badge-secondary' }}">{{ $setting?->is_enabled ? __('fbn_removal.admin.enabled') : __('fbn_removal.admin.disabled') }}</span>
                </summary>

                <form method="POST" action="{{ route('admin.fbn.removals.settings.update', $country) }}" class="border-t border-gray-100 px-5 py-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="country_id" value="{{ $country->id }}">

                    <label class="mb-4 flex items-center gap-2 text-sm font-medium text-gray-800">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" class="rounded border-gray-300 text-primary-600" @checked($val('is_enabled', false)) @disabled(! $canEdit)>
                        {{ __('fbn_removal.admin.enable_label') }}
                    </label>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="basis-{{ $country->id }}">{{ __('fbn_removal.admin.fee_basis') }} <span class="text-danger-600">*</span></label>
                            <select name="fee_basis" id="basis-{{ $country->id }}" class="form-select mt-1 w-full text-sm" required @disabled(! $canEdit)>
                                @foreach(\App\Models\FbnRemovalFeeSetting::BASES as $basis)
                                    <option value="{{ $basis }}" @selected($val('fee_basis', 'per_unit') === $basis)>{{ __('fbn_removal.basis.'.$basis) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="amount-{{ $country->id }}">{{ __('fbn_removal.admin.fee_amount') }} ({{ $country->currency_code }}) <span class="text-danger-600">*</span></label>
                            <input type="number" step="0.01" min="0" name="fee_amount" id="amount-{{ $country->id }}" value="{{ $val('fee_amount', 0) + 0 }}" class="form-input mt-1 w-full text-sm" dir="ltr" required @disabled(! $canEdit)>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="min-{{ $country->id }}">{{ __('fbn_removal.admin.min_fee') }}</label>
                            <input type="number" step="0.01" min="0" name="min_fee" id="min-{{ $country->id }}" value="{{ $val('min_fee') !== null ? $val('min_fee') + 0 : '' }}" class="form-input mt-1 w-full text-sm" dir="ltr" @disabled(! $canEdit)>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-400">
                            @if($setting?->updated_at)
                                {{ __('fbn_removal.admin.last_updated', ['date' => admin_tz($setting->updated_at)?->translatedFormat('d M Y H:i'), 'admin' => $setting->updatedByAdmin?->name ?? '—']) }}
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
