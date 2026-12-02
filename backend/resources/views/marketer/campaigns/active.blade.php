@extends('layouts.marketer')
@section('title', __('marketer.campaigns.active_title'))
@section('page-title', __('marketer.campaigns.active_title'))

@section('content')
<div class="space-y-4">
    @if($invitations->isEmpty())
        <div class="bg-white rounded-xl border border-gray-200 p-12 text-center">
            <div class="text-5xl mb-3">🚀</div>
            <h3 class="font-bold text-gray-700">{{ __('marketer.campaigns.no_active') }}</h3>
            <p class="text-gray-400 text-sm mt-1">{{ __('marketer.campaigns.no_active_hint') }}</p>
            <a href="{{ route('marketer.invitations.index') }}" class="inline-block mt-4 px-5 py-2 bg-primary-600 text-white font-bold rounded-lg text-sm hover:bg-primary-700">{{ __('marketer.campaigns.view_invitations') }}</a>
        </div>
    @else
        @foreach($invitations as $inv)
        @php
            $product = $inv->campaign->vendorListing?->productVariant?->product
                     ?? $inv->campaign->adminListing?->productVariant?->product;
        @endphp
        <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
            <div class="flex items-start justify-between">
                <div>
                    <h4 class="font-bold text-gray-900">{{ $product?->name_ar ?? $inv->campaign->getPromotedTitle() }}</h4>
                    <div class="text-sm text-gray-500 mt-0.5">
                        {{ __('marketer_campaigns.preview.vertical_badge.'.($inv->campaign->campaign_category ?: 'product')) }} • {{ $inv->campaign->vendor->name ?? 'ناوي' }} • {{ $inv->campaign->country->name_ar ?? '' }}
                    </div>
                </div>
                <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">{{ __('marketer.campaigns.status_badge_active') }}</span>
            </div>

            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-gray-50 rounded-lg p-3">
                    <div class="text-lg font-black text-gray-900">{{ number_format($inv->conversions_count ?? 0) }}</div>
                    <div class="text-xs text-gray-500">{{ __('marketer.campaigns.conversions') }}</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                    <div class="text-lg font-black text-green-600">{{ number_format($inv->conversions_sum_commission_amount ?? 0) }}</div>
                    <div class="text-xs text-gray-500">{{ __('marketer.campaigns.earned_commission') }}</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                    <div class="text-lg font-black text-yellow-600">{{ ($inv->influencer_fixed_status ?? 'none') !== 'none' ? \App\Support\Money::format($inv->influencer_fixed_amount) : __('marketer_campaigns.marketer_panel.rate_short') }}</div>
                    <div class="text-xs text-gray-500">{{ __('marketer_campaigns.marketer_panel.terms_label') }}</div>
                    @if($inv->campaign->hasNoPeerCommission())
                        <div class="text-[11px] text-yellow-700 mt-1" data-testid="no-commission-warning">{{ __('marketer.campaigns.peer.no_commission_short') }}</div>
                    @endif
                </div>
            </div>

            <x-marketer-campaign-commission-preview :invitation="$inv" compact />

            @if($inv->referral_link)
            <div class="p-3 bg-yellow-50 rounded-lg border border-yellow-100">
                <div class="text-xs font-semibold text-yellow-800 mb-1">{{ __('marketer.campaigns.your_referral_link') }}</div>
                <div class="flex items-center gap-2">
                    <code class="text-xs bg-white px-2 py-1 rounded border text-gray-700 flex-1 truncate">{{ $inv->referral_link }}</code>
                    <button onclick="navigator.clipboard.writeText('{{ $inv->referral_link }}')"
                            class="shrink-0 text-xs px-3 py-1 bg-primary-600 text-white font-semibold rounded hover:bg-primary-700">{{ __('marketer.campaigns.copy') }}</button>
                </div>
                <div class="text-xs text-gray-500 mt-1">{{ __('marketer.campaigns.code_label') }} <strong>{{ $inv->referral_code }}</strong></div>
            </div>
            @endif

            <div class="text-end">
                <a href="{{ route('marketer.campaigns.show', $inv->id) }}" class="text-xs font-semibold text-primary-700 hover:underline" data-testid="campaign-details-link">{{ __('marketer.campaigns.view_details') }}</a>
            </div>

            {{-- Samples summary --}}
            @if($inv->samples->isNotEmpty())
            <div class="text-xs text-gray-500">
                {{ __('marketer.campaigns.samples_label') }} {{ $inv->samples->where('status', 'delivered')->count() }} {{ __('marketer.campaigns.received') }} /
                {{ $inv->samples->count() }} {{ __('marketer.campaigns.total') }}
            </div>
            @endif
        </div>
        @endforeach

        <div>{{ $invitations->links() }}</div>
    @endif
</div>
@endsection
