@extends('layouts.partner')

@section('title', $proposal->title)
@section('page-title', __('promotions.proposals.title'))

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8 max-w-4xl">
    <a href="{{ route('partner.campaign-proposals.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← {{ __('promotions.proposals.title') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">{{ $proposal->title }}</h1>
        <x-badge :color="$proposal->statusColor()" size="md" data-testid="proposal-status">{{ __('promotions.proposals.status_'.$proposal->status) }}</x-badge>
    </div>

    @if(session('success'))<div class="mt-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mt-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif

    @if($proposal->admin_reply)
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><strong>{{ __('promotions.proposals.admin_reply') }}:</strong> {{ $proposal->admin_reply }}</div>
    @endif

    <div class="mt-4 flex flex-wrap gap-2">
        @if(in_array($proposal->status, \App\Models\CampaignProposal::VENDOR_EDITABLE, true))
            <a href="{{ route('partner.campaign-proposals.edit', $proposal) }}" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white" data-testid="proposal-edit">{{ __('common.edit') }}</a>
        @endif
        @if(!in_array($proposal->status, ['accepted', 'rejected', 'withdrawn'], true))
            <form method="POST" action="{{ route('partner.campaign-proposals.withdraw', $proposal) }}">@csrf
                <button class="rounded-lg border border-gray-300 px-4 py-2 text-sm">{{ __('promotions.proposals.withdraw') }}</button>
            </form>
        @endif
        @if($proposal->flashSale)
            <a href="{{ route('partner.flash-sales.show', $proposal->flash_sale_id) }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">{{ __('promotions.proposals.campaign_created') }}: {{ localized($proposal->flashSale) }}</a>
        @endif
    </div>

    <div class="mt-4">
        @include('shared.promotions.proposal-summary', ['proposal' => $proposal, 'messageUrl' => route('partner.campaign-proposals.messages', $proposal)])
    </div>
</div>
@endsection
