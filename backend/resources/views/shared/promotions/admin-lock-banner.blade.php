{{--
    NW-23 / M2-15: admin-side notice that a listing is frozen for its seller by a live campaign.
    @param  \Illuminate\Database\Eloquent\Model  $lockListing   VendorListing or MarketerListing
--}}
@php($lockCampaign = app(\App\Services\Promotions\CampaignLockService::class)->lockingCampaign($lockListing))
@if($lockCampaign)
    <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-amber-900" role="status" data-testid="campaign-lock-admin-banner">
        <p class="font-semibold text-sm">{{ __('promotions.lock.banner_title') }}</p>
        <p class="text-sm mt-1">{{ __('promotions.lock.admin_banner', ['campaign' => localized($lockCampaign), 'date' => $lockCampaign->sale_ends_at?->format('Y-m-d H:i')]) }}</p>
    </div>
@endif
