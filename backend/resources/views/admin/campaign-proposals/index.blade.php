@extends('layouts.admin')

@section('title', __('promotions.admin.proposals_title'))

@section('content')
    <x-card>
        <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
            <div>
                <label class="form-label">{{ __('promotions.admin.status') }}</label>
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">{{ __('promotions.admin.all_statuses') }}</option>
                    @foreach(\App\Models\CampaignProposal::STATUSES as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('promotions.proposals.status_'.$status) }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <div class="table-responsive">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-start">{{ __('promotions.admin.proposal') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('promotions.admin.vendor') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('promotions.proposals.country') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('promotions.admin.start') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('promotions.admin.fee') }}</th>
                        <th class="px-3 py-2 text-start">{{ __('promotions.admin.status') }}</th>
                        <th class="px-3 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($proposals as $proposal)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $proposal->title }} <span class="text-xs text-gray-400">· {{ __('promotions.admin.type_'.$proposal->campaign_type) }} · {{ $proposal->items_count }}</span></td>
                            <td class="px-3 py-2">{{ $proposal->vendor?->store_name }}</td>
                            <td class="px-3 py-2">{{ $proposal->country ? localized($proposal->country) : '—' }} ({{ $proposal->currency }})</td>
                            <td class="px-3 py-2">{{ $proposal->proposed_start_at?->format('Y-m-d') }} · {{ $proposal->proposed_days }}d</td>
                            <td class="px-3 py-2">
                                @if($proposal->chargesFixedFee()){{ number_format((float) $proposal->fee_fixed_amount, 2) }} {{ $proposal->currency }}@endif
                                @if($proposal->chargesPercentFee()) {{ (float) $proposal->fee_percent }}%@endif
                            </td>
                            <td class="px-3 py-2"><x-badge :color="$proposal->statusColor()">{{ __('promotions.proposals.status_'.$proposal->status) }}</x-badge></td>
                            <td class="px-3 py-2 text-end"><a class="text-primary-600 hover:underline" href="{{ route('admin.campaign-proposals.show', $proposal) }}">{{ __('promotions.admin.view') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-gray-400">{{ __('promotions.proposals.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $proposals->links() }}</div>
    </x-card>
@endsection
