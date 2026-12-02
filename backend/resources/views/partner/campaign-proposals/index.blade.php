@extends('layouts.partner')

@section('title', __('promotions.proposals.title'))
@section('page-title', __('promotions.proposals.title'))

@section('content')
<div class="px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('promotions.proposals.title') }}</h1>
            <p class="mt-1 text-sm text-gray-500 max-w-2xl">{{ __('promotions.proposals.intro') }}</p>
        </div>
        <a href="{{ route('partner.campaign-proposals.create') }}" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700" data-testid="new-proposal">+ {{ __('promotions.proposals.new') }}</a>
    </div>

    @if(session('success'))<div class="mb-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif

    <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('promotions.proposals.field_title') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('promotions.proposals.field_type') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('promotions.proposals.field_start') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('promotions.proposals.field_products') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('promotions.admin.status') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($proposals as $proposal)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $proposal->title }}</td>
                            <td class="px-4 py-3">{{ __('promotions.admin.type_'.$proposal->campaign_type) }}</td>
                            <td class="px-4 py-3">{{ $proposal->proposed_start_at?->format('Y-m-d') }} · {{ $proposal->proposed_days }}d</td>
                            <td class="px-4 py-3">{{ $proposal->items_count }}</td>
                            <td class="px-4 py-3"><x-badge :color="$proposal->statusColor()">{{ __('promotions.proposals.status_'.$proposal->status) }}</x-badge></td>
                            <td class="px-4 py-3 text-end"><a href="{{ route('partner.campaign-proposals.show', $proposal) }}" class="text-primary-600 hover:underline">{{ __('promotions.admin.view') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">{{ __('promotions.proposals.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $proposals->links() }}</div>
</div>
@endsection
