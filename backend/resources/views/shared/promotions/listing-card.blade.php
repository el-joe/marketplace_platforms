{{--
    Seller listing promotions (PROMO-ENGINE §10, client notes M2-12, M2-03, M2-15).
    @param  \Illuminate\Database\Eloquent\Model  $promoListing   VendorListing or MarketerListing
    @param  string  $consentUrl
    @param  string  $offersUrl
--}}
@php
    $promo = \App\Http\Controllers\Partner\ListingPromotionController::cardData($promoListing);
    $lockCampaign = app(\App\Services\Promotions\CampaignLockService::class)->lockingCampaign($promoListing);
@endphp

@if($lockCampaign)
    <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-amber-900" data-testid="campaign-lock-banner">
        <p class="font-semibold text-sm">🔒 {{ __('promotions.lock.banner_title') }}</p>
        <p class="text-sm mt-1">{{ __('promotions.lock.banner_body', ['campaign' => localized($lockCampaign), 'date' => $lockCampaign->sale_ends_at?->format('Y-m-d H:i')]) }}</p>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4"
     x-data="{
        locked: @js((bool) $lockCampaign),
        consent: @js($promo['consent']),
        tiers: @js($promo['offers']),
        busy: false,
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); if (!window.__hasToast) { console.log(message); } },
        async send(url, body) {
            this.busy = true;
            try {
                const res = await fetch(url, { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' }, body: JSON.stringify(body) });
                const data = await res.json().catch(() => ({}));
                const msg = data.message || (data.errors ? Object.values(data.errors)[0][0] : '');
                this.notify(res.ok ? 'success' : 'error', msg);
                this.$refs[url === @js($consentUrl) ? 'consentMsg' : 'offersMsg'].textContent = msg;
                this.$refs[url === @js($consentUrl) ? 'consentMsg' : 'offersMsg'].className = res.ok ? 'text-xs mt-2 text-emerald-700' : 'text-xs mt-2 text-red-600';
            } finally { this.busy = false; }
        },
     }">
    {{-- M2-12: Nawy promotions opt-in --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4" data-testid="promo-consent-card">
        <h3 class="font-semibold text-gray-900 text-sm">{{ __('promotions.consent.title') }}</h3>
        <p class="text-xs text-gray-500 mt-1">{{ __('promotions.consent.intro') }}</p>
        <label class="flex items-center gap-2 mt-3 text-sm">
            <input type="checkbox" x-model="consent.opted_in" :disabled="locked" class="rounded border-gray-300" name="promo_opted_in">
            {{ __('promotions.consent.opt_in') }}
        </label>
        <div class="grid grid-cols-2 gap-3 mt-3" x-show="consent.opted_in">
            <div>
                <label class="block text-xs text-gray-600 mb-1">{{ __('promotions.consent.max_type') }}</label>
                <select x-model="consent.max_discount_type" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" name="promo_max_type">
                    <option value="percent">{{ __('promotions.consent.percent') }}</option>
                    <option value="amount">{{ __('promotions.consent.amount') }} ({{ $promo['currency'] }})</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-600 mb-1">{{ __('promotions.consent.max_value') }}</label>
                <input type="number" step="0.01" min="0" x-model="consent.max_discount_value" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" name="promo_max_value">
            </div>
        </div>
        @if($promo['strictest_minimum'])
            <p class="text-xs text-amber-700 mt-2">{{ __('promotions.consent.strictest_minimum', ['minimum' => $promo['strictest_minimum']]) }}</p>
        @endif
        <button type="button" class="mt-3 rounded-lg bg-gray-900 text-white text-sm px-4 py-2 disabled:opacity-50" :disabled="locked || busy"
                data-testid="save-promo-consent"
                @click="send(@js($consentUrl), { opted_in: consent.opted_in, max_discount_type: consent.max_discount_type, max_discount_value: consent.max_discount_value })">
            {{ __('common.save') }}
        </button>
        <p x-ref="consentMsg" class="text-xs mt-2"></p>
    </div>

    {{-- M2-03: quantity offers --}}
    <div class="bg-white rounded-xl border border-gray-200 p-4" data-testid="quantity-offers-card">
        <h3 class="font-semibold text-gray-900 text-sm">{{ __('promotions.quantity_offer.title') }}</h3>
        <p class="text-xs text-gray-500 mt-1">{{ __('promotions.quantity_offer.intro') }}</p>
        <div class="space-y-2 mt-3">
            <template x-for="(tier, i) in tiers" :key="i">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 items-end border-b border-gray-100 pb-2">
                    <div>
                        <label class="block text-[11px] text-gray-500">{{ __('promotions.quantity_offer.min_qty') }}</label>
                        <input type="number" min="1" x-model="tier.min_qty" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" :name="`tier_min_qty_${i}`">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label class="block text-[11px] text-gray-500">{{ __('promotions.quantity_offer.offer_type') }}</label>
                        <select x-model="tier.offer_type" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" :name="`tier_type_${i}`">
                            <option value="percent_off">{{ __('promotions.quantity_offer.type_percent_off') }}</option>
                            <option value="amount_off_per_unit">{{ __('promotions.quantity_offer.type_amount_off_per_unit') }}</option>
                            <option value="free_units">{{ __('promotions.quantity_offer.type_free_units') }}</option>
                        </select>
                    </div>
                    <div x-show="tier.offer_type !== 'free_units'">
                        <label class="block text-[11px] text-gray-500">{{ __('promotions.quantity_offer.value') }}</label>
                        <input type="number" step="0.01" min="0" x-model="tier.value" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" :name="`tier_value_${i}`">
                    </div>
                    <div x-show="tier.offer_type === 'free_units'">
                        <label class="block text-[11px] text-gray-500">{{ __('promotions.quantity_offer.free_units') }}</label>
                        <input type="number" min="1" x-model="tier.free_units" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm" :name="`tier_free_${i}`">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500">{{ __('promotions.quantity_offer.availability') }}</label>
                        <select x-model="tier.availability" :disabled="locked" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="always">{{ __('promotions.quantity_offer.availability_always') }}</option>
                            <option value="campaigns_only">{{ __('promotions.quantity_offer.availability_campaigns_only') }}</option>
                        </select>
                    </div>
                    <button type="button" class="text-xs text-red-600 text-start" x-show="!locked" @click="tiers.splice(i, 1)">{{ __('promotions.quantity_offer.remove') }}</button>
                </div>
            </template>
            <p class="text-xs text-gray-400" x-show="tiers.length === 0">{{ __('promotions.quantity_offer.none') }}</p>
        </div>
        <div class="flex gap-2 mt-3">
            <button type="button" class="rounded-lg border border-gray-300 text-sm px-3 py-2" x-show="!locked" data-testid="add-quantity-tier"
                    @click="tiers.push({ min_qty: 2, offer_type: 'percent_off', value: '', free_units: 1, availability: 'always', is_active: true })">+ {{ __('promotions.quantity_offer.add_tier') }}</button>
            <button type="button" class="rounded-lg bg-gray-900 text-white text-sm px-4 py-2 disabled:opacity-50" :disabled="locked || busy" data-testid="save-quantity-offers"
                    @click="send(@js($offersUrl), { tiers })">{{ __('promotions.quantity_offer.save') }}</button>
        </div>
        <p x-ref="offersMsg" class="text-xs mt-2"></p>
    </div>
</div>
