{{-- Read-only summary of a vendor campaign proposal (M2-18), shared by the partner and admin detail pages. --}}
<div class="rounded-xl border border-gray-200 bg-white p-5 space-y-4">
    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
        <div><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_type') }}</dt><dd class="font-medium">{{ __('promotions.admin.type_'.$proposal->campaign_type) }}</dd></div>
        <div><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_start') }}</dt><dd class="font-medium">{{ $proposal->proposed_start_at?->format('Y-m-d H:i') }}</dd></div>
        <div><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_days') }}</dt><dd class="font-medium">{{ $proposal->proposed_days }}</dd></div>
        <div><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_fee_model') }}</dt><dd class="font-medium" data-testid="proposal-fee">
            @if($proposal->chargesFixedFee()){{ number_format((float) $proposal->fee_fixed_amount, 2) }} {{ $proposal->currency }}@endif
            @if($proposal->chargesFixedFee() && $proposal->chargesPercentFee()) + @endif
            @if($proposal->chargesPercentFee()){{ rtrim(rtrim(number_format((float) $proposal->fee_percent, 2), '0'), '.') }}% {{ __('promotions.proposals.fee_kind_percent') }}@endif
        </dd></div>
        @if($proposal->needs_banner)
            <div class="col-span-2 sm:col-span-4"><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_needs_banner') }}</dt>
                <dd class="font-medium">{{ strtoupper(str_replace('_', ' ', (string) $proposal->banner_pricing_model)) }} · {{ $proposal->banner_period ? __('promotions.proposals.period_'.$proposal->banner_period) : '' }} · {{ $proposal->adSlot?->name }} {{ $proposal->banner_placement }}</dd></div>
        @endif
        @if($proposal->notes)
            <div class="col-span-2 sm:col-span-4"><dt class="text-xs text-gray-500">{{ __('promotions.proposals.field_notes') }}</dt><dd class="whitespace-pre-line">{{ $proposal->notes }}</dd></div>
        @endif
    </dl>

    <div class="table-responsive">
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-500"><tr>
                <th class="py-2 text-start">{{ __('promotions.proposals.field_product') }}</th>
                <th class="py-2 text-start">{{ __('promotions.proposals.field_discount_type') }}</th>
                <th class="py-2 text-start">{{ __('promotions.proposals.field_max_qty') }}</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($proposal->items as $item)
                    @php $l = $item->vendorListing; @endphp
                    <tr>
                        <td class="py-2">{{ $l?->productVariant?->product ? localized($l->productVariant->product) : '—' }}</td>
                        <td class="py-2">
                            @if($item->proposed_price !== null)
                                <span class="line-through text-gray-400">{{ number_format((float) $l?->price, 2) }}</span> → <strong>{{ number_format((float) $item->proposed_price, 2) }}</strong> {{ $l?->currency }}
                            @else — @endif
                            @if(!empty($item->quantity_offer_snapshot))
                                <span class="block text-xs text-emerald-700">{{ collect($item->quantity_offer_snapshot)->pluck('label')->implode(' · ') }}</span>
                            @endif
                        </td>
                        <td class="py-2">{{ $item->max_quantity ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($proposal->fees->isNotEmpty())
        <div>
            <p class="text-sm font-semibold text-gray-800 mb-1">{{ __('promotions.proposals.fees') }}</p>
            <ul class="text-sm space-y-1">
                @foreach($proposal->fees as $fee)
                    <li>{{ __('promotions.proposals.fee_kind_'.$fee->kind) }}: {{ number_format((float) $fee->amount, 2) }} {{ $fee->currency }} — {{ __('promotions.proposals.fee_status_'.$fee->status) }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

<div class="rounded-xl border border-gray-200 bg-white p-5 mt-4">
    <p class="text-sm font-semibold text-gray-800 mb-3">{{ __('promotions.proposals.messages') }}</p>
    <div class="space-y-3">
        @forelse($proposal->messages as $message)
            <div class="rounded-lg px-3 py-2 text-sm {{ $message->author_type === 'admin' ? 'bg-primary-50' : 'bg-gray-50' }}">
                <p class="text-xs text-gray-500">{{ $message->author_type === 'admin' ? __('promotions.proposals.admin') : __('promotions.proposals.vendor') }} · {{ $message->created_at?->format('Y-m-d H:i') }}</p>
                <p class="whitespace-pre-line">{{ $message->body }}</p>
            </div>
        @empty
            <p class="text-xs text-gray-400">—</p>
        @endforelse
    </div>
    @isset($messageUrl)
        <form method="POST" action="{{ $messageUrl }}" class="mt-3 flex gap-2">
            @csrf
            <input type="text" name="body" required maxlength="2000" class="flex-1 rounded-lg border-gray-300 text-sm" placeholder="{{ __('promotions.proposals.reply') }}">
            <button class="rounded-lg bg-gray-900 px-4 py-2 text-sm text-white">{{ __('promotions.proposals.send') }}</button>
        </form>
    @endisset
</div>
