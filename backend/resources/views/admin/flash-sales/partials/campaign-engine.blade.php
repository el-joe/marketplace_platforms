{{-- Promotions engine tab (PROMO-ENGINE §10): type, targeting, discount rules, enrolment, coupons, lock, popup. --}}
@php
    $engine = \App\Http\Controllers\Admin\CampaignEngineController::viewData($sale);
    // On the create page $sale is a new, unsaved model: the tab is filled there and saved right after the sale is created.
    $engineEditable = !in_array($sale->status?->value, ['ended', 'cancelled']);
    $scopeModes = ['all' => __('promotions.admin.mode_all'), 'selected' => __('promotions.admin.mode_selected'), 'all_except' => __('promotions.admin.mode_all_except')];
    $popupModes = ['none' => __('promotions.admin.mode_none')] + $scopeModes;
    $fulfillmentLabels = ['fbm' => __('promotions.admin.fulfillment_fbp'), 'fbn' => __('promotions.admin.fulfillment_fbn'), 'cross_dock' => __('promotions.admin.fulfillment_fbm')];
    $currency = $sale->country?->currency_code;
@endphp
<form id="campaign-engine-form" class="space-y-6" enctype="multipart/form-data" novalidate
      x-data="{
          type: @js($sale->campaign_type ?? 'price_discount'),
          catMode: @js($sale->category_scope_mode ?? 'all'),
          fulMode: @js($sale->fulfillment_scope_mode ?? 'all'),
          venMode: @js($sale->vendor_scope_mode ?? 'all'),
          minType: @js($sale->min_discount_type ?? 'percent'),
          autoEnrol: @js((bool) $sale->auto_enrol_opted_in),
          popup: @js((bool) $sale->popup_enabled),
          popVen: @js($sale->popup_vendor_mode ?? 'none'),
          popMkt: @js($sale->popup_marketer_mode ?? 'none'),
          rules: @js($engine['categoryRules']),
          addRule() { this.rules.push({ category_id: '', min_discount_type: 'percent', min_discount_value: '' }) },
      }">
    @csrf

    {{-- On create the campaign type is picked in the Details tab (sent with this form on save). --}}
    @if($sale->exists)
    <x-card title="{{ __('promotions.admin.section_type') }}">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @foreach(['price_discount', 'quantity_bundle', 'both'] as $type)
                <label class="flex items-start gap-2 rounded-lg border p-3 cursor-pointer" :class="type === '{{ $type }}' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'">
                    <input type="radio" name="campaign_type" value="{{ $type }}" x-model="type" class="form-radio mt-1" @disabled(!$engineEditable)>
                    <span>
                        <span class="block text-sm font-medium text-gray-900">{{ __('promotions.admin.type_'.$type) }}</span>
                        <span class="block text-xs text-gray-500">{{ __('promotions.admin.type_'.$type.'_hint') }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </x-card>
    @endif

    <x-card title="{{ __('promotions.admin.section_targeting') }}">
        <div class="space-y-5">
            <div>
                <label class="form-label">{{ __('promotions.admin.category_scope') }}</label>
                <select name="category_scope_mode" x-model="catMode" class="form-select w-full sm:w-64" @disabled(!$engineEditable)>
                    @foreach($scopeModes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div x-show="catMode !== 'all'" class="mt-2">
                    <select name="eligible_categories[]" multiple data-select2-init class="form-select w-full" @disabled(!$engineEditable)>
                        @foreach($engine['categoryOptions'] as $id => $label)
                            <option value="{{ $id }}" @selected(in_array($id, (array) $sale->eligible_categories, true))>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">{{ __('promotions.admin.category_scope_hint') }}</p>
                </div>
            </div>

            <div>
                <label class="form-label">{{ __('promotions.admin.fulfillment_scope') }}</label>
                <select name="fulfillment_scope_mode" x-model="fulMode" class="form-select w-full sm:w-64" @disabled(!$engineEditable)>
                    @foreach($scopeModes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div x-show="fulMode !== 'all'" class="mt-2 flex flex-wrap gap-4">
                    @foreach($fulfillmentLabels as $value => $label)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="eligible_fulfillment_models[]" value="{{ $value }}" class="form-checkbox"
                                   @checked(in_array($value, (array) $sale->eligible_fulfillment_models, true)) @disabled(!$engineEditable)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="form-label">{{ __('promotions.admin.vendor_scope') }}</label>
                <select name="vendor_scope_mode" x-model="venMode" class="form-select w-full sm:w-64" @disabled(!$engineEditable)>
                    @foreach($scopeModes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div x-show="venMode !== 'all'" class="mt-2">
                    <select name="vendor_ids[]" multiple data-async-select data-config='@json(['url' => route('admin.flash-sales.search.vendors')])' class="form-select w-full" @disabled(!$engineEditable)>
                        @foreach($engine['vendorScopeIds'] as $id => $name)<option value="{{ $id }}" selected>{{ $name }}</option>@endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-card>

    <x-card title="{{ __('promotions.admin.section_discount_rules') }}">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="form-label">{{ __('promotions.admin.min_discount_type') }}</label>
                <select name="min_discount_type" x-model="minType" class="form-select w-full" @disabled(!$engineEditable)>
                    <option value="percent">{{ __('promotions.admin.percent') }}</option>
                    <option value="amount">{{ __('promotions.admin.amount') }} ({{ $currency }})</option>
                </select>
            </div>
            <div x-show="minType === 'percent'">
                <label class="form-label">{{ __('promotions.admin.min_discount_pct') }}</label>
                <input type="number" step="0.01" min="0" max="95" name="min_discount_pct" value="{{ (float) $sale->min_discount_pct }}" class="form-input w-full" @disabled(!$engineEditable)>
            </div>
            <div x-show="minType === 'amount'">
                <label class="form-label">{{ __('promotions.admin.min_discount_amount') }} ({{ $currency }})</label>
                <input type="number" step="0.01" min="0" name="min_discount_amount" value="{{ $sale->min_discount_amount !== null ? (float) $sale->min_discount_amount : '' }}" class="form-input w-full" @disabled(!$engineEditable)>
            </div>
        </div>

        <div class="mt-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-800">{{ __('promotions.admin.category_minimums') }}</p>
                @if($engineEditable)
                    <button type="button" class="btn btn-ghost btn-sm" @click="addRule()" data-testid="add-category-rule">+ {{ __('promotions.admin.add_rule') }}</button>
                @endif
            </div>
            <p class="text-xs text-gray-500 mb-2">{{ __('promotions.admin.category_minimums_hint') }}</p>
            <div class="table-responsive">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs text-gray-500">
                        <th class="py-1 pe-2">{{ __('promotions.admin.category') }}</th>
                        <th class="py-1 pe-2">{{ __('promotions.admin.min_discount_type') }}</th>
                        <th class="py-1 pe-2">{{ __('promotions.admin.value') }}</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                        <template x-for="(rule, i) in rules" :key="i">
                            <tr>
                                <td class="py-1 pe-2">
                                    <select class="form-select w-full" :name="`category_rules[${i}][category_id]`" x-model="rule.category_id" @disabled(!$engineEditable)>
                                        <option value="">—</option>
                                        @foreach($engine['categoryOptions'] as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                                    </select>
                                </td>
                                <td class="py-1 pe-2">
                                    <select class="form-select w-full" :name="`category_rules[${i}][min_discount_type]`" x-model="rule.min_discount_type" @disabled(!$engineEditable)>
                                        <option value="percent">%</option>
                                        <option value="amount">{{ $currency ?: __('promotions.admin.amount') }}</option>
                                    </select>
                                </td>
                                <td class="py-1 pe-2"><input type="number" step="0.01" min="0" class="form-input w-28" :name="`category_rules[${i}][min_discount_value]`" x-model="rule.min_discount_value" @disabled(!$engineEditable)></td>
                                <td class="py-1">@if($engineEditable)<button type="button" class="text-danger-600 text-xs" @click="rules.splice(i, 1)">{{ __('promotions.admin.remove') }}</button>@endif</td>
                            </tr>
                        </template>
                        <tr x-show="rules.length === 0"><td colspan="4" class="py-2 text-xs text-gray-400">{{ __('promotions.admin.no_rules') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </x-card>

    <x-card title="{{ __('promotions.admin.section_enrolment') }}">
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="auto_enrol_opted_in" value="0">
            <input type="checkbox" name="auto_enrol_opted_in" value="1" x-model="autoEnrol" class="form-checkbox" @disabled(!$engineEditable)>
            {{ __('promotions.admin.auto_enrol') }}
        </label>
        <p class="text-xs text-gray-500 mt-1">{{ __('promotions.admin.auto_enrol_hint') }}</p>
        <div x-show="autoEnrol" class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-3">
            <div>
                <label class="form-label">{{ __('promotions.admin.target_discount_type') }}</label>
                <select name="target_discount_type" class="form-select w-full" @disabled(!$engineEditable)>
                    <option value="">{{ __('promotions.admin.target_minimum') }}</option>
                    <option value="percent" @selected($sale->target_discount_type === 'percent')>{{ __('promotions.admin.percent') }}</option>
                    <option value="amount" @selected($sale->target_discount_type === 'amount')>{{ __('promotions.admin.amount') }} ({{ $currency }})</option>
                </select>
            </div>
            <div>
                <label class="form-label">{{ __('promotions.admin.target_discount_value') }}</label>
                <input type="number" step="0.01" min="0" name="target_discount_value" value="{{ $sale->target_discount_value !== null ? (float) $sale->target_discount_value : '' }}" class="form-input w-full" @disabled(!$engineEditable)>
            </div>
        </div>
        <p class="text-xs text-gray-500 mt-3" x-show="type !== 'price_discount'">{{ __('promotions.admin.quantity_pull_hint') }}</p>

        @if($sale->exists)
        <div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm" id="campaign-scope-preview" data-url="{{ route('admin.flash-sales.campaign-engine.preview', $sale->id) }}">
            <p class="font-medium text-gray-700 mb-1">{{ __('promotions.admin.preview_title') }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs text-gray-600">
                <span>{{ __('promotions.admin.preview_vendors') }}: <strong data-k="vendors">…</strong></span>
                <span>{{ __('promotions.admin.preview_listings') }}: <strong data-k="listings">…</strong></span>
                <span>{{ __('promotions.admin.preview_opted_in') }}: <strong data-k="opted_in">…</strong></span>
                <span>{{ __('promotions.admin.preview_marketer_opted_in') }}: <strong data-k="marketer_opted_in">…</strong></span>
                <span>{{ __('promotions.admin.preview_offers') }}: <strong data-k="with_quantity_offers">…</strong></span>
            </div>
            @if($engineEditable && $sale->status?->value !== 'draft')
                <button type="button" id="campaign-run-enrol" data-url="{{ route('admin.flash-sales.campaign-engine.enrol', $sale->id) }}" class="btn btn-secondary btn-sm mt-3">{{ __('promotions.admin.run_enrol') }}</button>
            @endif
        </div>
        @endif
    </x-card>

    <x-card title="{{ __('promotions.admin.section_coupons_lock') }}">
        <div class="space-y-2 text-sm">
            @foreach(['allow_platform_coupons', 'allow_vendor_coupons', 'lock_listings'] as $flag)
                <label class="flex items-center gap-2">
                    <input type="hidden" name="{{ $flag }}" value="0">
                    <input type="checkbox" name="{{ $flag }}" value="1" class="form-checkbox" @checked($sale->{$flag} ?? true) @disabled(!$engineEditable)>
                    {{ __('promotions.admin.'.$flag) }}
                </label>
            @endforeach
            <p class="text-xs text-gray-500">{{ __('promotions.admin.lock_hint') }}</p>
        </div>
    </x-card>

    <x-card title="{{ __('promotions.admin.section_popup') }}">
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="popup_enabled" value="0">
            <input type="checkbox" name="popup_enabled" value="1" x-model="popup" class="form-checkbox" @disabled(!$engineEditable)>
            {{ __('promotions.admin.popup_enabled') }}
        </label>
        <p class="text-xs text-gray-500 mt-1">{{ __('promotions.admin.popup_hint') }}</p>
        <div x-show="popup" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
            @foreach(['en', 'ar'] as $locale)
                <div>
                    <label class="form-label">{{ __('promotions.admin.popup_image_'.$locale) }}</label>
                    @if($engine['popupImage'.ucfirst($locale)])
                        <img src="{{ $engine['popupImage'.ucfirst($locale)] }}" alt="" class="h-24 rounded border mb-2">
                    @endif
                    <input type="file" name="popup_image_{{ $locale }}" accept="image/*" class="form-input w-full" @disabled(!$engineEditable)>
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <label class="form-label">{{ __('promotions.admin.popup_link') }}</label>
                <input type="text" name="popup_link_url" value="{{ $sale->popup_link_url }}" placeholder="{{ __('promotions.admin.popup_link_placeholder') }}" class="form-input w-full" @disabled(!$engineEditable)>
            </div>
            <div>
                <label class="form-label">{{ __('promotions.admin.popup_vendors') }}</label>
                <select name="popup_vendor_mode" x-model="popVen" class="form-select w-full" @disabled(!$engineEditable)>
                    @foreach($popupModes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div x-show="popVen === 'selected' || popVen === 'all_except'" class="mt-2">
                    <select name="popup_vendor_ids[]" multiple data-async-select data-config='@json(['url' => route('admin.flash-sales.search.vendors')])' class="form-select w-full" @disabled(!$engineEditable)>
                        @foreach($engine['popupVendorIds'] as $id => $name)<option value="{{ $id }}" selected>{{ $name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="form-label">{{ __('promotions.admin.popup_marketers') }}</label>
                <select name="popup_marketer_mode" x-model="popMkt" class="form-select w-full" @disabled(!$engineEditable)>
                    @foreach($popupModes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <div x-show="popMkt === 'selected' || popMkt === 'all_except'" class="mt-2">
                    <select name="popup_marketer_ids[]" multiple data-async-select data-config='@json(['url' => route('admin.flash-sales.search.marketers')])' class="form-select w-full" @disabled(!$engineEditable)>
                        @foreach($engine['popupMarketerIds'] as $id => $name)<option value="{{ $id }}" selected>{{ $name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="hidden" name="popup_only_in_scope_sellers" value="0">
                <input type="checkbox" name="popup_only_in_scope_sellers" value="1" class="form-checkbox" @checked($sale->popup_only_in_scope_sellers) @disabled(!$engineEditable)>
                {{ __('promotions.admin.popup_only_in_scope') }}
            </label>
        </div>
    </x-card>

    @if($engineEditable && $sale->exists)
        <div class="flex justify-end">
            <button type="submit" id="campaign-engine-submit" class="btn btn-primary">{{ __('promotions.admin.save') }}</button>
        </div>
    @endif
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('campaign-engine-form');
    const preview = document.getElementById('campaign-scope-preview');
    const toast = (type, message) => window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } }));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const paint = (data) => Object.entries(data || {}).forEach(([k, v]) => { const el = preview?.querySelector(`[data-k="${k}"]`); if (el) el.textContent = v; });

    if (preview) {
        fetch(preview.dataset.url, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(r => paint(r.preview)).catch(() => {});
    }

    // QA Wave 2: the page's main "Save Changes" buttons also save unsaved campaign / popup
    // settings, so nothing typed in this tab is lost.
    let engineDirty = false;
    form?.addEventListener('input', () => { engineDirty = true; });
    form?.addEventListener('change', () => { engineDirty = true; });
    ['flash-sale-form', 'flash-sale-form-rules'].forEach((id) => {
        document.getElementById(id)?.addEventListener('submit', () => {
            if (engineDirty && form && document.getElementById('campaign-engine-submit')) {
                form.requestSubmit();
            }
        });
    });

    @if(! $sale->exists)
    // Create page: flash-sale-form.js calls this with the new sale's campaign-engine URL right after
    // the sale is created, so everything typed here is saved by the one "Create" click.
    window.FLASH_SALE_AFTER_CREATE = async (url) => {
        if (!engineDirty || !form) return;
        const data = new FormData(form);
        const main = document.getElementById('flash-sale-form');
        data.set('campaign_type', main?.querySelector('[name="campaign_type"]')?.value || data.get('campaign_type') || 'price_discount');
        if (!data.get('min_discount_pct')) {
            data.set('min_discount_pct', main?.querySelector('[name="min_discount_pct"]')?.value || '0');
        }
        try {
            const res = await fetch(url, { method: 'POST', body: data, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
            if (!res.ok) {
                const body = await res.json().catch(() => ({}));
                toast('error', body.message || 'Error');
            }
        } catch (err) {
            toast('error', String(err));
        }
    };
    @endif

    form?.addEventListener('submit', async (e) => {
        @if(! $sale->exists)
        e.preventDefault();
        return;
        @endif
        e.preventDefault();
        const btn = document.getElementById('campaign-engine-submit');
        btn && (btn.disabled = true);
        form.querySelectorAll('.field-error').forEach(el => el.remove());
        try {
            const res = await fetch(@json($sale->exists ? route('admin.flash-sales.campaign-engine.update', $sale->id) : null), {
                method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            });
            const body = await res.json();
            if (!res.ok) {
                Object.entries(body.errors || {}).forEach(([field, messages]) => {
                    const name = field.replace(/\.(\d+)\./g, '[$1][').replace(/\.(\w+)$/, (m, p) => field.includes('.') ? `[${p}]` : m).replace(/\[(\w+)$/, '[$1]');
                    const input = form.querySelector(`[name="${field}"], [name="${field}[]"], [name="${name}"]`);
                    const p = document.createElement('p');
                    p.className = 'field-error text-xs text-danger-600 mt-1';
                    p.textContent = messages[0];
                    (input?.parentNode ?? form).appendChild(p);
                });
                toast('error', body.message || 'Error');
            } else {
                engineDirty = false;
                toast('success', body.message);
                paint(body.preview);
            }
        } catch (err) {
            toast('error', String(err));
        } finally {
            btn && (btn.disabled = false);
        }
    });

    document.getElementById('campaign-run-enrol')?.addEventListener('click', async (e) => {
        e.target.disabled = true;
        const res = await fetch(e.target.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
        const body = await res.json().catch(() => ({}));
        toast(res.ok ? 'success' : 'error', body.message || '');
        e.target.disabled = false;
    });
});
</script>
