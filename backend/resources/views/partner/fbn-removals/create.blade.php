@extends('layouts.partner')

@section('title', __('fbn_removal.partner.new_title'))
@section('page-title', __('fbn_removal.partner.new_title'))

@section('content')
    @php($product = $inventory->vendorListing?->productVariant?->product)
    <div class="max-w-2xl">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('fbn_removal.partner.new_title') }}</h2>
            <p class="text-sm text-gray-500 mt-0.5">{{ __('fbn_removal.partner.new_subtitle') }}</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('partner.fbn-removals.store') }}" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-5" id="fbn-removal-form">
            @csrf
            <input type="hidden" name="warehouse_inventory_id" value="{{ $inventory->id }}">

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div><dt class="text-xs text-gray-400">{{ __('fbn_removal.product') }}</dt><dd class="font-medium text-gray-800">{{ $product?->{'name_'.app()->getLocale()} ?: $product?->name_en }}</dd></div>
                <div><dt class="text-xs text-gray-400">{{ __('fbn_removal.warehouse') }}</dt><dd class="font-medium text-gray-800">{{ $inventory->warehouse->name }}</dd></div>
                <div><dt class="text-xs text-gray-400">{{ __('fbn_removal.available') }}</dt><dd class="font-bold text-gray-900">{{ $available }}</dd></div>
            </dl>

            <div>
                <label for="removal-qty" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('fbn_removal.quantity') }} <span class="text-red-500">*</span></label>
                <input type="number" id="removal-qty" name="quantity" min="1" max="{{ $available }}" value="{{ old('quantity', $available > 0 ? 1 : 0) }}" required
                       class="w-40 border border-gray-200 rounded-xl px-3 py-2 text-sm" dir="ltr">
                <p class="mt-1 text-xs text-gray-500">{{ __('fbn_removal.partner.quantity_hint', ['available' => $available]) }}</p>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900" aria-live="polite">
                <span>{{ __('fbn_removal.partner.fee_quote') }}</span>
                <strong id="removal-fee" dir="ltr">—</strong>
                <p class="mt-1 text-xs">
                    @if($setting?->is_enabled)
                        {{ __('fbn_removal.rule_'.$setting->fee_basis, ['amount' => \App\Support\Money::format($setting->fee_amount), 'currency' => $setting->currency]) }}
                        @if($setting->min_fee !== null && (float) $setting->min_fee > 0)
                            · {{ __('fbn_removal.rule_min', ['amount' => \App\Support\Money::format($setting->min_fee), 'currency' => $setting->currency]) }}
                        @endif
                    @else
                        {{ __('fbn_removal.partner.no_fee') }}
                    @endif
                </p>
            </div>

            <fieldset>
                <legend class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('fbn_removal.payment_method') }} <span class="text-red-500">*</span></legend>
                <div class="space-y-2">
                    <label class="flex items-start gap-2 text-sm">
                        <input type="radio" name="payment_method" value="deduct_from_payout" required class="mt-0.5" @checked(old('payment_method', 'deduct_from_payout') === 'deduct_from_payout')>
                        <span>{{ __('fbn_removal.payment_methods.deduct_from_payout') }}<span class="block text-xs text-gray-500">{{ __('fbn_removal.partner.deduct_hint') }}</span></span>
                    </label>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="radio" name="payment_method" value="pay_now" required class="mt-0.5" @checked(old('payment_method') === 'pay_now')>
                        <span>{{ __('fbn_removal.payment_methods.pay_now') }}<span class="block text-xs text-gray-500">{{ __('fbn_removal.partner.pay_now_hint', ['balance' => \App\Support\Money::format($walletBalance), 'currency' => $currency]) }}</span></span>
                    </label>
                </div>
            </fieldset>

            <div>
                <label for="removal-address" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('fbn_removal.delivery_address') }} <span class="text-red-500">*</span></label>
                <textarea id="removal-address" name="delivery_address" rows="3" required maxlength="1000" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">{{ old('delivery_address') }}</textarea>
            </div>
            <div>
                <label for="removal-phone" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('fbn_removal.contact_phone') }}</label>
                <input type="tel" id="removal-phone" name="contact_phone" maxlength="30" value="{{ old('contact_phone') }}" class="w-60 border border-gray-200 rounded-xl px-3 py-2 text-sm" dir="ltr">
            </div>
            <div>
                <label for="removal-notes" class="block text-sm font-medium text-gray-700 mb-1.5">{{ __('fbn_removal.notes') }}</label>
                <textarea id="removal-notes" name="vendor_notes" rows="2" maxlength="1000" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">{{ old('vendor_notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('partner.listings.show', $inventory->vendor_listing_id) }}" class="text-sm text-gray-600 hover:underline">{{ __('common.cancel') }}</a>
                <button type="submit" class="px-4 py-2 bg-primary-600 text-white text-sm font-medium rounded-xl hover:bg-primary-700" @disabled($available < 1)>{{ __('fbn_removal.partner.submit') }}</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const qty = document.getElementById('removal-qty');
    const out = document.getElementById('removal-fee');
    const url = @json(route('partner.fbn-removals.quote'));
    const inventory = @json($inventory->id);
    let timer;
    function refresh() {
        const q = parseInt(qty.value, 10);
        if (!q || q < 1) { out.textContent = '—'; return; }
        fetch(url + '?inventory=' + encodeURIComponent(inventory) + '&quantity=' + q, { headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : null)
            .then(d => { out.textContent = d ? Number(d.amount).toFixed(2) + ' ' + d.currency : '—'; });
    }
    qty.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refresh, 250); });
    refresh();
})();
</script>
@endpush
