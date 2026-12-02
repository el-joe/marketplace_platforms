@extends('layouts.pos')
@section('title', __('pos.nav.sale'))
@section('content')
@php
    $currency = $posStore->country->currency_code;
    $config = [
        'currency' => $currency,
        'vatRate' => (float) $posStore->country->vat_rate,
        'program' => $program ? [
            'enabled' => (bool) $program->is_enabled,
            'rate' => (float) $program->instore_earn_points_per_unit,
            'pointValue' => (float) $program->point_value,
            'minRedeem' => (int) $program->min_redeem_points,
            'maxPct' => (int) $program->max_redeem_pct,
            'rounding' => $program->rounding,
            'otpAbove' => $program->instore_otp_above_amount !== null ? (float) $program->instore_otp_above_amount : null,
        ] : null,
        'customer' => $customerCard,
        'canManual' => $canManual,
        'routes' => [
            'scan' => route('pos.catalog.scan'),
            'search' => route('pos.catalog.search'),
            'lookup' => route('pos.customers.lookup'),
            'scanCustomer' => route('pos.customers.scan'),
            'enrol' => route('pos.customers.enrol'),
            'otpSend' => route('pos.customers.otp.send'),
            'otpVerify' => route('pos.customers.otp.verify'),
            'clearCustomer' => route('pos.customers.clear'),
            'complete' => route('pos.sales.store'),
        ],
    ];
@endphp
<div x-data="posSale(@js($config))" x-cloak class="grid lg:grid-cols-[1fr_360px] gap-4 items-start pb-24 lg:pb-0">

    {{-- ── Items ─────────────────────────────────────────────── --}}
    <section class="bg-white rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,.08)] p-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold flex items-center gap-2"><span class="size-7 rounded-full bg-primary-600 text-white grid place-items-center text-sm">2</span>{{ __('pos.sale.items') }}</h2>
            <span class="text-xs text-gray-500">{{ __('pos.sale.shift_since', ['time' => $shift->opened_at->format('H:i')]) }}</span>
        </div>
        <div class="relative">
            <input x-ref="scan" x-model="scanInput" @keydown.enter.prevent="scanOrSearch()" @input.debounce.350ms="liveSearch()" type="text" autocomplete="off"
                   data-testid="pos-scan" placeholder="{{ __('pos.sale.scan_placeholder') }}"
                   class="w-full h-12 border border-gray-200 rounded-[10px] ps-4 pe-28 text-base focus:outline-none focus:ring-2 focus:ring-primary-600">
            <button type="button" @click="scanOrSearch()" class="absolute end-1 top-1 h-10 px-4 rounded-lg bg-primary-600 text-white text-sm font-bold">{{ __('pos.sale.add') }}</button>
            <div x-show="results.length" @click.outside="results = []" class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-[10px] shadow-lg max-h-72 overflow-auto">
                <template x-for="item in results" :key="item.listing_id">
                    <button type="button" @click="addItem(item)" class="w-full text-start px-4 py-3 hover:bg-primary-50 flex justify-between gap-3 border-b border-gray-100">
                        <span class="text-sm"><span x-text="item.description"></span> <span class="text-xs text-gray-500" x-text="item.sku"></span></span>
                        <span class="text-sm font-bold whitespace-nowrap" x-text="money(item.unit_price)"></span>
                    </button>
                </template>
            </div>
        </div>
        <p x-show="scanError" x-text="scanError" class="text-sm text-[#E12413] mt-2"></p>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-gray-500 text-xs">
                    <tr class="border-b border-gray-200">
                        <th class="text-start py-2">{{ __('pos.sale.product') }}</th>
                        <th class="text-start py-2">{{ __('pos.sale.price') }}</th>
                        <th class="text-center py-2">{{ __('pos.sale.qty') }}</th>
                        <th class="text-end py-2">{{ __('pos.sale.total') }}</th>
                        <th class="w-10"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(line, index) in lines" :key="line.key">
                        <tr class="border-b border-gray-100" data-testid="pos-line">
                            <td class="py-3">
                                <div class="font-semibold" x-text="line.description"></div>
                                <div class="text-xs text-gray-500"><span x-text="line.sku || ''"></span> <span x-show="line.is_manual" class="bg-[#FFF4EC] text-[#973414] rounded px-1">{{ __('pos.sale.manual') }}</span></div>
                            </td>
                            <td class="py-3 whitespace-nowrap" x-text="money(line.unit_price)"></td>
                            <td class="py-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" @click="changeQty(index, -1)" class="size-9 rounded-lg border border-gray-200 text-lg">−</button>
                                    <span class="w-8 text-center font-bold" x-text="line.qty"></span>
                                    <button type="button" @click="changeQty(index, 1)" class="size-9 rounded-lg border border-gray-200 text-lg">+</button>
                                </div>
                            </td>
                            <td class="py-3 text-end font-bold whitespace-nowrap" x-text="money(line.unit_price * line.qty)"></td>
                            <td class="py-3 text-end"><button type="button" @click="lines.splice(index, 1)" class="size-9 rounded-lg text-[#E12413] hover:bg-red-50" aria-label="{{ __('pos.sale.remove') }}">✕</button></td>
                        </tr>
                    </template>
                    <tr x-show="!lines.length"><td colspan="5" class="py-10 text-center text-gray-500">{{ __('pos.sale.empty') }}</td></tr>
                </tbody>
            </table>
        </div>
        <button type="button" @click="openManual()" class="mt-3 h-10 px-4 rounded-[10px] border border-dashed border-primary-600 text-primary-600 text-sm font-semibold">+ {{ __('pos.sale.manual_amount') }}</button>
    </section>

    {{-- ── Customer + payment ────────────────────────────────── --}}
    <aside class="space-y-4 lg:sticky lg:top-4">
        <section class="bg-white rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,.08)] p-4">
            <h2 class="text-base font-bold flex items-center gap-2 mb-3"><span class="size-7 rounded-full bg-primary-600 text-white grid place-items-center text-sm">1</span>{{ __('pos.sale.customer') }}</h2>
            <template x-if="!customer">
                <div class="space-y-2">
                    <div class="flex gap-2">
                        <input x-model="phone" @keydown.enter.prevent="lookup()" type="tel" dir="ltr" data-testid="pos-phone" placeholder="{{ __('pos.sale.phone_placeholder') }}" class="flex-1 h-11 border border-gray-200 rounded-[10px] px-3">
                        <button type="button" @click="lookup()" class="h-11 px-4 rounded-[10px] bg-primary-800 text-white text-sm font-bold">{{ __('pos.sale.find') }}</button>
                    </div>
                    <button type="button" @click="openQr()" class="w-full h-11 rounded-[10px] border border-primary-600 text-primary-600 font-semibold text-sm">▣ {{ __('pos.sale.scan_qr') }}</button>
                    <div x-show="notFound" class="rounded-[10px] bg-[#FFF4EC] p-3 text-sm space-y-2">
                        <p>{{ __('pos.customer.not_found_enrol') }}</p>
                        <input x-model="enrolName" type="text" placeholder="{{ __('pos.sale.customer_name_optional') }}" class="w-full h-10 border border-gray-200 rounded-lg px-3">
                        <button type="button" @click="enrol()" class="w-full h-10 rounded-lg bg-brand-coral text-white font-bold">{{ __('pos.sale.enrol') }}</button>
                    </div>
                    <p class="text-xs text-gray-500">{{ __('pos.sale.guest_hint') }}</p>
                </div>
            </template>
            <template x-if="customer">
                <div class="rounded-[10px] bg-[#EFFDF2] border border-[#38AE04]/30 p-3" data-testid="pos-customer-card">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold" x-text="customer.masked_name || '—'"></div>
                            <div class="text-xs text-gray-700" dir="ltr" x-text="customer.masked_phone"></div>
                        </div>
                        <span x-show="customer.tier" class="text-xs font-bold px-2 py-0.5 rounded-full bg-brand-yellow text-gray-950" x-text="customer.tier"></span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span>{{ __('pos.sale.balance') }}: <b x-text="points(customer.balance)"></b></span>
                        <span x-show="customer.verified" class="text-xs text-[#38AE04] font-bold">✓ <span x-text="customer.via === 'dynamic_qr' ? t('pos.verified_qr') : t('pos.verified_otp')"></span></span>
                    </div>
                    <div class="mt-2 flex gap-2">
                        <button type="button" x-show="!customer.verified" @click="sendOtp()" class="flex-1 h-9 rounded-lg bg-white border border-primary-600 text-primary-600 text-xs font-bold">{{ __('pos.sale.verify_otp') }}</button>
                        <button type="button" @click="clearCustomer()" class="h-9 px-3 rounded-lg bg-white border border-gray-200 text-xs">{{ __('pos.sale.change_customer') }}</button>
                    </div>
                </div>
            </template>
        </section>

        <section class="bg-white rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,.08)] p-4 space-y-3">
            <h2 class="text-base font-bold flex items-center gap-2"><span class="size-7 rounded-full bg-primary-600 text-white grid place-items-center text-sm">3</span>{{ __('pos.sale.payment') }}</h2>
            <div class="flex gap-2">
                @foreach(['cash', 'card', 'split'] as $method)
                    <button type="button" @click="method = '{{ $method }}'" :class="method === '{{ $method }}' ? 'bg-primary-50 border-primary-600 text-primary-600' : 'border-gray-200'" class="flex-1 h-9 rounded-full border text-sm font-semibold">{{ __('pos.methods.'.$method) }}</button>
                @endforeach
            </div>
            <div x-show="customer && program && program.enabled" class="rounded-[10px] border border-gray-200 p-3 text-sm space-y-2">
                <label class="flex items-center justify-between gap-2">
                    <span class="font-semibold">{{ __('pos.sale.use_points') }}</span>
                    <input x-model.number="pointsToUse" :disabled="!customer || !customer.verified" type="number" min="0" step="1" dir="ltr" class="w-28 h-9 border border-gray-200 rounded-lg px-2 disabled:bg-gray-100">
                </label>
                <p class="text-xs text-gray-500" x-show="customer && !customer.verified">{{ __('pos.sale.points_need_verify') }}</p>
                <p class="text-xs text-gray-500" x-show="customer && customer.verified" x-text="t('pos.points_hint', {min: program?.minRedeem, pct: program?.maxPct, max: points(maxRedeemablePoints)})"></p>
            </div>
            <div x-show="method === 'cash' || method === 'split'">
                <label class="block text-xs text-gray-500 mb-1" x-text="method === 'split' ? t('pos.cash_part') : t('pos.cash_tendered')"></label>
                <input x-model.number="cashInput" type="number" min="0" step="0.01" dir="ltr" class="w-full h-11 border border-gray-200 rounded-[10px] px-3" :placeholder="money(due)">
                <p x-show="method === 'cash' && change > 0" class="text-sm mt-1">{{ __('pos.sale.change') }}: <b x-text="money(change)"></b></p>
            </div>
            <div x-show="method === 'card' || method === 'split'">
                <label class="block text-xs text-gray-500 mb-1">{{ __('pos.sale.card_reference') }}</label>
                <input x-model="cardReference" type="text" maxlength="100" dir="ltr" class="w-full h-11 border border-gray-200 rounded-[10px] px-3">
            </div>
            <input x-model="externalReceipt" type="text" maxlength="60" placeholder="{{ __('pos.sale.store_receipt_no') }}" class="w-full h-10 border border-gray-200 rounded-[10px] px-3 text-sm">

            <dl class="text-sm space-y-1 border-t border-gray-200 pt-3">
                <div class="flex justify-between"><dt class="text-gray-500">{{ __('pos.sale.subtotal') }}</dt><dd x-text="money(subtotal)"></dd></div>
                <div class="flex justify-between" x-show="pointsDiscount > 0"><dt class="text-gray-500">{{ __('pos.sale.points_discount') }}</dt><dd class="text-[#E12413]" x-text="'−' + money(pointsDiscount)"></dd></div>
                <div class="flex justify-between text-xs text-gray-500"><dt>{{ __('pos.sale.vat_included') }}</dt><dd x-text="money(vat)"></dd></div>
                <div class="flex justify-between text-lg font-black"><dt>{{ __('pos.sale.due') }}</dt><dd data-testid="pos-due" x-text="money(due)"></dd></div>
            </dl>
            <div x-show="customer && earnPreview > 0" class="rounded-full bg-brand-yellow/15 text-gray-950 text-sm font-bold text-center py-2" data-testid="pos-points-preview" x-text="t('pos.points_preview', {points: points(earnPreview)})"></div>
            <p x-show="error" x-text="error" class="text-sm text-[#E12413]" data-testid="pos-error"></p>
            <button type="button" @click="complete()" :disabled="busy || !lines.length" data-testid="pos-complete"
                    class="hidden lg:block w-full h-12 rounded-[10px] bg-primary-600 disabled:opacity-50 text-white font-bold text-base">{{ __('pos.sale.complete') }}</button>
        </section>
    </aside>

    {{-- Mobile / portrait sticky bar --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 p-3 flex items-center gap-3 z-30">
        <div class="flex-1"><div class="text-xs text-gray-500">{{ __('pos.sale.due') }}</div><div class="text-lg font-black" x-text="money(due)"></div></div>
        <button type="button" @click="complete()" :disabled="busy || !lines.length" class="h-12 px-6 rounded-[10px] bg-primary-600 disabled:opacity-50 text-white font-bold">{{ __('pos.sale.complete') }}</button>
    </div>

    {{-- ── Modals ─────────────────────────────────────────────── --}}
    <div x-show="modal" class="fixed inset-0 z-40 bg-gray-950/45 grid place-items-center p-4" @keydown.escape.window="closeModal()">
        {{-- success --}}
        <div x-show="modal === 'success'" class="w-[327px] max-w-full bg-white rounded-2xl p-6 text-center shadow-[0_12px_40px_rgba(0,0,0,.18)]" data-testid="pos-success">
            <div class="mx-auto size-16 rounded-full bg-[#38AE04] text-white grid place-items-center text-3xl">✓</div>
            <h3 class="mt-3 text-lg font-black">{{ __('pos.sale.recorded') }}</h3>
            <p class="text-sm text-gray-500" x-text="lastSale?.sale_number"></p>
            <p class="mt-2 text-xl font-black" x-text="lastSale ? money(lastSale.total) : ''"></p>
            <p x-show="lastSale?.change > 0" class="text-sm">{{ __('pos.sale.change') }}: <b x-text="money(lastSale?.change || 0)"></b></p>
            <div x-show="lastSale?.points_earned > 0" class="mt-3 rounded-[10px] bg-[#EFFDF2] p-3 text-sm">
                <div class="font-bold text-[#38AE04]" x-text="'+' + points(lastSale?.points_earned) + ' ' + t('pos.points_word')"></div>
                <div x-show="lastSale?.new_balance !== null" x-text="t('pos.new_balance', {points: points(lastSale?.new_balance)})"></div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <a :href="lastSale?.receipt_url" target="_blank" class="h-11 leading-[2.75rem] rounded-[10px] border border-primary-600 text-primary-600 font-semibold text-sm">{{ __('pos.receipt.print') }}</a>
                <button type="button" @click="newSale()" class="h-11 rounded-[10px] bg-primary-600 text-white font-bold text-sm">{{ __('pos.sale.new_sale') }}</button>
            </div>
        </div>

        {{-- OTP --}}
        <div x-show="modal === 'otp'" class="w-[340px] max-w-full bg-white rounded-2xl p-6 shadow-[0_12px_40px_rgba(0,0,0,.18)]">
            <h3 class="text-lg font-black">{{ __('pos.otp.title') }}</h3>
            <p class="text-sm text-gray-500 mt-1" x-text="otpMessage"></p>
            <input x-model="otpCode" x-ref="otp" @keydown.enter.prevent="verifyOtp()" inputmode="numeric" maxlength="6" dir="ltr" data-testid="pos-otp" class="mt-3 w-full h-12 text-center tracking-[0.5em] text-xl border border-gray-200 rounded-[10px]">
            <p x-show="otpError" x-text="otpError" class="text-sm text-[#E12413] mt-2"></p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" @click="closeModal()" class="h-11 rounded-[10px] border border-gray-200">{{ __('pos.cancel') }}</button>
                <button type="button" @click="verifyOtp()" class="h-11 rounded-[10px] bg-primary-600 text-white font-bold">{{ __('pos.otp.verify') }}</button>
            </div>
        </div>

        {{-- Supervisor PIN --}}
        <div x-show="modal === 'pin'" class="w-[340px] max-w-full bg-white rounded-2xl p-6 shadow-[0_12px_40px_rgba(0,0,0,.18)]">
            <h3 class="text-lg font-black">{{ __('pos.pin.title') }}</h3>
            <p class="text-sm text-gray-500 mt-1">{{ __('pos.pin.hint') }}</p>
            <input x-model="pin" x-ref="pin" @keydown.enter.prevent="submitPin()" type="password" inputmode="numeric" maxlength="12" dir="ltr" class="mt-3 w-full h-12 text-center text-xl border border-gray-200 rounded-[10px]">
            <p x-show="pinError" x-text="pinError" class="text-sm text-[#E12413] mt-2"></p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" @click="closeModal()" class="h-11 rounded-[10px] border border-gray-200">{{ __('pos.cancel') }}</button>
                <button type="button" @click="submitPin()" class="h-11 rounded-[10px] bg-primary-800 text-white font-bold">{{ __('pos.pin.approve') }}</button>
            </div>
        </div>

        {{-- Manual line --}}
        <div x-show="modal === 'manual'" class="w-[360px] max-w-full bg-white rounded-2xl p-6 shadow-[0_12px_40px_rgba(0,0,0,.18)] space-y-3">
            <h3 class="text-lg font-black">{{ __('pos.sale.manual_amount') }}</h3>
            <input x-model="manual.description" type="text" maxlength="255" placeholder="{{ __('pos.sale.manual_description') }}" class="w-full h-11 border border-gray-200 rounded-[10px] px-3">
            <input x-model.number="manual.price" type="number" min="0" step="0.01" dir="ltr" placeholder="{{ __('pos.sale.price') }}" class="w-full h-11 border border-gray-200 rounded-[10px] px-3">
            <p class="text-xs text-gray-500" x-show="!canManual">{{ __('pos.sale.manual_needs_pin') }}</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="closeModal()" class="h-11 rounded-[10px] border border-gray-200">{{ __('pos.cancel') }}</button>
                <button type="button" @click="addManual()" class="h-11 rounded-[10px] bg-primary-600 text-white font-bold">{{ __('pos.sale.add') }}</button>
            </div>
        </div>

        {{-- Customer QR --}}
        <div x-show="modal === 'qr'" class="w-[380px] max-w-full bg-white rounded-2xl p-6 shadow-[0_12px_40px_rgba(0,0,0,.18)] space-y-3">
            <h3 class="text-lg font-black">{{ __('pos.sale.scan_qr') }}</h3>
            <video x-ref="video" x-show="cameraOn" playsinline muted class="w-full rounded-[10px] bg-black aspect-square object-cover"></video>
            <p class="text-xs text-gray-500">{{ __('pos.sale.qr_hint') }}</p>
            <input x-model="qrToken" x-ref="qrInput" @keydown.enter.prevent="scanCustomer(qrToken)" type="text" dir="ltr" data-testid="pos-qr-input" placeholder="NWY1.…" class="w-full h-11 border border-gray-200 rounded-[10px] px-3 text-xs">
            <p x-show="qrError" x-text="qrError" class="text-sm text-[#E12413]"></p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="closeModal()" class="h-11 rounded-[10px] border border-gray-200">{{ __('pos.cancel') }}</button>
                <button type="button" @click="scanCustomer(qrToken)" class="h-11 rounded-[10px] bg-primary-600 text-white font-bold">{{ __('pos.sale.confirm') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection
