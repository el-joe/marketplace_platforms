@extends('layouts.admin')

@section('title', __('admin.fbn_inbound_fees.title'))

@section('content')
    @php
        $canReverse = auth('admin')->user()?->can('fbn_inbound_fees.reverse');
    @endphp
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('admin.fbn_inbound_fees.title') }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">{{ __('admin.fbn_inbound_fees.desc') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.fbn.inbound.index') }}" class="btn-secondary btn-sm">{{ __('admin.nav.fbn_inbound') }}</a>
            @can('fbn_inbound_fees.settings')
                <a href="{{ route('admin.fbn.inbound-fees.settings') }}" class="btn-primary btn-sm">{{ __('admin.fbn_inbound_fees.settings_title') }}</a>
            @endcan
        </div>
    </div>

    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    @if($totals->isNotEmpty())
        <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach(['pending', 'invoiced', 'paid'] as $status)
                <div class="rounded-xl border border-gray-200 bg-white p-4">
                    <p class="text-xs text-gray-500">{{ __('admin.fbn_inbound_fees.status_'.$status) }}</p>
                    @forelse($totals->where('status', $status) as $row)
                        <p class="text-lg font-bold text-gray-900" dir="ltr">{{ \App\Support\Money::format($row->total) }} {{ $row->currency }}</p>
                    @empty
                        <p class="text-lg font-bold text-gray-300">0</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <div>
            <label class="block text-xs text-gray-500" for="f-q">{{ __('common.search') }}</label>
            <input type="search" id="f-q" name="q" value="{{ request('q') }}" class="form-input mt-1 text-sm" placeholder="{{ __('admin.fbn_inbound_fees.search_placeholder') }}">
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="f-status">{{ __('admin.fbn_section.status') }}</label>
            <select id="f-status" name="status" class="form-select mt-1 text-sm">
                <option value="">{{ __('admin.fbn_inbound_fees.all') }}</option>
                @foreach(['pending', 'invoiced', 'paid', 'reversed', 'free_window'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('admin.fbn_inbound_fees.status_'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="f-country">{{ __('admin.fbn_inbound_fees.country') }}</label>
            <select id="f-country" name="country_id" class="form-select mt-1 text-sm">
                <option value="">{{ __('admin.fbn_inbound_fees.all') }}</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}" @selected(request('country_id') === $country->id)>{{ $country->localized_name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary btn-sm">{{ __('admin.fbn_inbound_fees.filter') }}</button>
    </form>

    <x-card padding="none">
        <div class="table-responsive">
            <table class="table-base w-full text-sm">
                <thead>
                    <tr>
                        <th>{{ __('admin.fbn_section.request_number') }}</th>
                        <th>{{ __('admin.fbn_section.vendor') }}</th>
                        <th>{{ __('admin.fbn_section.warehouse') }}</th>
                        <th>{{ __('admin.fbn_inbound_fees.basis') }}</th>
                        <th>{{ __('admin.fbn_inbound_fees.amount') }}</th>
                        <th>{{ __('admin.fbn_section.status') }}</th>
                        <th>{{ __('admin.fbn_inbound_fees.payout') }}</th>
                        <th>{{ __('admin.fbn_inbound_fees.charged_at') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fees as $fee)
                        <tr>
                            <td class="font-mono text-xs">{{ $fee->inboundRequest?->request_number ?? '—' }}</td>
                            <td>{{ $fee->vendor?->store_name ?? '—' }}</td>
                            <td class="text-xs">{{ $fee->warehouse?->name ?? '—' }}</td>
                            <td class="text-xs">
                                {{ __('admin.fbn_inbound_fees.basis_'.$fee->fee_basis) }}
                                <span class="text-gray-400" dir="ltr">({{ rtrim(rtrim(number_format($fee->quantity_basis, 3), '0'), '.') }} × {{ \App\Support\Money::format($fee->rate) }})</span>
                            </td>
                            <td class="font-semibold {{ (float) $fee->amount < 0 ? 'text-success-600' : '' }}" dir="ltr">{{ \App\Support\Money::format($fee->amount) }} {{ $fee->currency }}</td>
                            <td>
                                <span class="badge badge-{{ $fee->statusColor() }}">{{ $fee->isCredit() ? __('admin.fbn_inbound_fees.credit') : $fee->statusLabel() }}</span>
                                @if($fee->reversal_reason)
                                    <p class="mt-1 max-w-xs text-xs text-gray-500">{{ $fee->reversal_reason }} @if($fee->reversedByAdmin)— {{ $fee->reversedByAdmin->name }}@endif</p>
                                @endif
                            </td>
                            <td class="text-xs">
                                @if($fee->payout)
                                    <a class="text-primary-600 hover:underline" href="{{ route('admin.payouts.show', $fee->payout) }}">{{ $fee->payout->payout_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-xs">{{ admin_tz($fee->charged_at)?->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                @if($canReverse && $fee->canBeReversed())
                                    <details>
                                        <summary class="cursor-pointer text-xs font-medium text-danger-600">{{ __('admin.fbn_inbound_fees.reverse') }}</summary>
                                        <form method="POST" action="{{ route('admin.fbn.inbound-fees.reverse', $fee) }}" class="mt-2 w-60 space-y-2">
                                            @csrf
                                            <p class="text-xs text-gray-500">{{ $fee->status === 'pending' ? __('admin.fbn_inbound_fees.reverse_hint_pending') : __('admin.fbn_inbound_fees.reverse_hint_settled') }}</p>
                                            <label class="sr-only" for="reason-{{ $fee->id }}">{{ __('admin.fbn_inbound_fees.reason') }}</label>
                                            <textarea id="reason-{{ $fee->id }}" name="reason" rows="2" required minlength="3" class="form-input w-full text-xs" placeholder="{{ __('admin.fbn_inbound_fees.reason') }}"></textarea>
                                            <button type="submit" class="btn btn-xs btn-danger">{{ __('admin.fbn_inbound_fees.confirm_reverse') }}</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-gray-400">{{ __('admin.fbn_inbound_fees.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">{{ $fees->links() }}</div>
@endsection
