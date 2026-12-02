@extends('layouts.marketer')
@section('title', __('marketer.dashboard.title'))
@section('page-title', __('marketer.dashboard.page_title'))

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
@endpush

@section('content')
    {{-- M2-17: campaign popup on every dashboard open --}}
    @include('shared.promotions.campaign-popup', ['popupsUrl' => route('marketer.campaign-popups.index')])
<div class="space-y-6">

    {{-- Welcome banner if pending --}}
    @if($marketer->global_status?->value === 'pending')
    <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-5 flex items-start gap-4">
        <div class="text-2xl">⏳</div>
        <div>
            <div class="font-bold text-yellow-900">{{ __('marketer.dashboard.account_pending_heading') }}</div>
            <p class="text-yellow-700 text-sm mt-1">{{ __('marketer.dashboard.account_pending_hint') }}</p>
        </div>
    </div>
    @endif

    {{-- Stats Cards --}}
    {{-- Redesign 2026-12: KPI tiles link to the existing page behind each number (same auth.marketer group). --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('marketer.invitations.index') }}" class="mk-kpi">
            <span class="mk-kpi-icon bg-violet-50 text-violet-700"><x-heroicon name="envelope" class="w-5 h-5" /></span>
            <div class="mk-kpi-label">{{ __('marketer.dashboard.pending_invitations') }}</div>
            <div class="mk-kpi-value text-gray-900">{{ $stats['pendingInvitations'] }}</div>
        </a>
        <a href="{{ route('marketer.campaigns.active') }}" class="mk-kpi">
            <span class="mk-kpi-icon bg-primary-50 text-primary-700"><x-heroicon name="play-circle" class="w-5 h-5" /></span>
            <div class="mk-kpi-label">{{ __('marketer.dashboard.active_campaigns') }}</div>
            <div class="mk-kpi-value text-primary-700">{{ $stats['activeCampaigns'] }}</div>
        </a>
        <a href="{{ route('marketer.reports.index') }}" class="mk-kpi">
            <span class="mk-kpi-icon bg-green-50 text-green-700"><x-heroicon name="arrow-trending-up" class="w-5 h-5" /></span>
            <div class="mk-kpi-label">{{ __('marketer.dashboard.total_conversions') }}</div>
            <div class="mk-kpi-value text-green-700">{{ number_format($stats['totalConversions']) }}</div>
        </a>
        <a href="{{ route('marketer.finance.commissions') }}" class="mk-kpi">
            <span class="mk-kpi-icon bg-amber-50 text-amber-700"><x-heroicon name="banknotes" class="w-5 h-5" /></span>
            <div class="mk-kpi-label">{{ __('marketer.dashboard.total_earnings') }}</div>
            <div class="mk-kpi-value text-gray-900">{{ number_format($stats['totalEarnings']) }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ __('marketer.dashboard.pending_earnings_label') }} <span class="tabular-nums">{{ number_format($stats['pendingEarnings']) }}</span></div>
        </a>
    </div>

    {{-- Earnings Chart --}}
    @if(!empty($stats['monthlyEarnings']))
    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-6">
        <h3 class="font-bold text-gray-800 mb-4">{{ __('marketer.dashboard.monthly_earnings_chart') }}</h3>
        <canvas id="earningsChart" height="80"></canvas>
    </div>
    @endif

    {{-- Pending Invitations --}}
    @if($recentInvitations->isNotEmpty())
    <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800">{{ __('marketer.dashboard.pending_invitations_section') }}</h3>
            <a href="{{ route('marketer.invitations.index') }}" class="text-primary-700 text-sm hover:underline">{{ __('marketer.dashboard.view_all') }}</a>
        </div>
        <div class="space-y-3">
            @foreach($recentInvitations as $invitation)
            @php
                $product = $invitation->campaign?->vendorListing?->productVariant?->product
                         ?? $invitation->campaign?->adminListing?->productVariant?->product;
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-gray-50 border border-gray-200 rounded-xl">
                <div>
                    <div class="font-semibold text-gray-900 text-sm">{{ $product?->name_ar ?? $invitation->campaign->title ?? __('marketer.invitations.campaign_default_label') }}</div>
                    <div class="text-xs text-gray-500">
                        {{ $invitation->campaign->vendor->name ?? __('marketer.brand_name') }} •
                        {{ $invitation->campaign->country->name_ar ?? '' }} •
                        {{ __('marketer.dashboard.expires_in') }} {{ $invitation->expires_at?->diffForHumans() ?? __('marketer.dashboard.soon') }}
                    </div>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="{{ route('marketer.invitations.accept', $invitation) }}">
                        @csrf
                        <button class="px-3 py-1.5 bg-primary-600 text-white text-xs font-semibold rounded-lg hover:bg-primary-700">{{ __('marketer.dashboard.accept') }}</button>
                    </form>
                    <form method="POST" action="{{ route('marketer.invitations.reject', $invitation) }}">
                        @csrf
                        <button class="px-3 py-1.5 bg-white border border-gray-300 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-50">{{ __('marketer.dashboard.reject') }}</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
@if(!empty($stats['monthlyEarnings']))
const ctx = document.getElementById('earningsChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: {{ Js::from(array_column($stats['monthlyEarnings'], 'month')) }},
        datasets: [{
            label: '{{ __('marketer.dashboard.earnings_chart_label') }}',
            data: {{ Js::from(array_column($stats['monthlyEarnings'], 'total')) }},
            backgroundColor: 'rgba(109, 40, 217, 0.75)',
            borderColor: 'rgb(109, 40, 217)',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
@endif
</script>
@endpush
