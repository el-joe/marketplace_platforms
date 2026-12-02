{{-- M2-07: the marketer's acceptance to pay the delivery fee when the price is below the FBN minimum (owner-pays policy). --}}
<label class="mt-2 flex items-start gap-2 text-xs text-gray-600">
    <input type="checkbox" name="fbn_below_min_accepted" value="1" class="mt-0.5 rounded border-gray-300" @checked(old('fbn_below_min_accepted', $checked ?? false))>
    <span>{{ __('partner.fbn_min_price.accept_label') }}</span>
</label>
@error('fbn_below_min_accepted') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
