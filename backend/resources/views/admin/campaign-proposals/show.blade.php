@extends('layouts.admin')

@section('title', $proposal->title)

@section('content')
<div class="max-w-5xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.campaign-proposals.index') }}" class="text-sm text-gray-500">← {{ __('promotions.admin.proposals_title') }}</a>
            <h1 class="text-xl font-bold text-gray-900 mt-1">{{ $proposal->title }}</h1>
            <p class="text-sm text-gray-500">{{ $proposal->vendor?->store_name }} · {{ $proposal->country ? localized($proposal->country) : '' }} · {{ $proposal->currency }}</p>
        </div>
        <x-badge :color="$proposal->statusColor()" size="md" data-testid="proposal-status">{{ __('promotions.proposals.status_'.$proposal->status) }}</x-badge>
    </div>

    @if(session('success'))<div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif

    @if($proposal->flashSale)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm">
            {{ __('promotions.proposals.campaign_created') }}: <a class="font-semibold text-emerald-800 underline" href="{{ route('admin.flash-sales.edit', $proposal->flash_sale_id) }}">{{ localized($proposal->flashSale) }}</a>
        </div>
    @endif

    @include('shared.promotions.proposal-summary', ['proposal' => $proposal, 'messageUrl' => auth('admin')->user()?->can('campaign_proposals.review') ? route('admin.campaign-proposals.messages', $proposal) : null])

    @if(in_array($proposal->status, \App\Models\CampaignProposal::ADMIN_REVIEWABLE, true) && auth('admin')->user()?->can('campaign_proposals.review'))
        <x-card title="{{ __('promotions.admin.review_actions') }}">
            <form method="POST" action="{{ route('admin.campaign-proposals.review', $proposal) }}" class="space-y-3">
                @csrf
                <textarea name="admin_reply" rows="3" class="form-textarea w-full" placeholder="{{ __('promotions.admin.reply_placeholder') }}">{{ old('admin_reply') }}</textarea>
                <div class="flex flex-wrap gap-2">
                    @if($proposal->status === 'submitted')
                        <button name="decision" value="under_review" class="btn btn-ghost">{{ __('promotions.admin.mark_under_review') }}</button>
                    @endif
                    <button name="decision" value="changes_requested" class="btn btn-secondary" data-testid="proposal-request-changes">{{ __('promotions.admin.request_changes') }}</button>
                    <button name="decision" value="accepted" class="btn btn-primary" data-testid="proposal-accept">{{ __('promotions.admin.accept') }}</button>
                    <button name="decision" value="rejected" class="btn btn-danger">{{ __('promotions.admin.reject') }}</button>
                </div>
            </form>
        </x-card>
    @endif
</div>
@endsection
