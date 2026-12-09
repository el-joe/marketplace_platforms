@extends('layouts.admin')

@section('title', __('fbn_removal.admin.title'))

@section('content')
    @php
        $canManage = auth('admin')->user()?->can('fbn_removals.manage');
    @endphp
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ __('fbn_removal.admin.title') }}</h1>
            <p class="mt-0.5 text-sm text-gray-500">{{ __('fbn_removal.admin.desc') }}</p>
        </div>
        @can('fbn_removals.settings')
            <a href="{{ route('admin.fbn.removals.settings') }}" class="btn-primary btn-sm">{{ __('fbn_removal.admin.settings_title') }}</a>
        @endcan
    </div>

    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <div>
            <label class="block text-xs text-gray-500" for="f-q">{{ __('common.search') }}</label>
            <input type="search" id="f-q" name="q" value="{{ request('q') }}" class="form-input mt-1 text-sm" placeholder="{{ __('fbn_removal.admin.search_placeholder') }}">
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="f-status">{{ __('fbn_removal.status') }}</label>
            <select id="f-status" name="status" class="form-select mt-1 text-sm">
                <option value="">{{ __('fbn_removal.admin.all') }}</option>
                @foreach(\App\Models\FbnRemovalRequest::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('fbn_removal.statuses.'.$status) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary btn-sm">{{ __('fbn_removal.admin.filter') }}</button>
    </form>

    <x-card padding="none">
        <div class="table-responsive">
            <table class="table-base w-full text-sm">
                <thead>
                    <tr>
                        <th>{{ __('fbn_removal.request_number') }}</th>
                        <th>{{ __('fbn_removal.vendor') }}</th>
                        <th>{{ __('fbn_removal.product') }}</th>
                        <th>{{ __('fbn_removal.warehouse') }}</th>
                        <th>{{ __('fbn_removal.quantity') }}</th>
                        <th>{{ __('fbn_removal.fee') }}</th>
                        <th>{{ __('fbn_removal.delivery_address') }}</th>
                        <th>{{ __('fbn_removal.status') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($removals as $removal)
                        @php($product = $removal->vendorListing?->productVariant?->product)
                        <tr class="align-top">
                            <td class="font-mono text-xs">{{ $removal->request_number }}<p class="text-gray-400">{{ admin_tz($removal->created_at)?->translatedFormat('d M Y H:i') }}</p></td>
                            <td>{{ $removal->vendor?->store_name ?? '—' }}</td>
                            <td class="text-xs">{{ $product?->{'name_'.app()->getLocale()} ?: $product?->name_en }}</td>
                            <td class="text-xs">{{ $removal->warehouse?->name ?? '—' }}</td>
                            <td class="font-semibold">{{ $removal->quantity }}</td>
                            <td class="text-xs">
                                <span class="font-semibold" dir="ltr">{{ \App\Support\Money::format($removal->fee_amount) }} {{ $removal->currency }}</span>
                                <p class="text-gray-500">{{ __('fbn_removal.payment_methods.'.$removal->payment_method) }}</p>
                                @if($removal->fee_status !== 'none')
                                    <p class="text-gray-500">{{ __('fbn_removal.fee_statuses.'.$removal->fee_status) }}
                                        @if($removal->payout) — <a class="text-primary-600 hover:underline" href="{{ route('admin.payouts.show', $removal->payout) }}">{{ $removal->payout->payout_number }}</a>@endif
                                    </p>
                                @endif
                            </td>
                            <td class="max-w-xs text-xs">
                                {{ $removal->delivery_address }}
                                @if($removal->contact_phone)<p dir="ltr">{{ $removal->contact_phone }}</p>@endif
                                @if($removal->vendor_notes)<p class="text-gray-500">{{ $removal->vendor_notes }}</p>@endif
                            </td>
                            <td>
                                <span class="badge badge-{{ $removal->statusColor() }}">{{ __('fbn_removal.statuses.'.$removal->status) }}</span>
                                @if($removal->rejection_reason)<p class="mt-1 max-w-xs text-xs text-gray-500">{{ $removal->rejection_reason }}</p>@endif
                            </td>
                            <td class="space-y-2">
                                @if($canManage && $removal->status === 'pending')
                                    <form method="POST" action="{{ route('admin.fbn.removals.approve', $removal) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-primary">{{ __('fbn_removal.admin.approve') }}</button>
                                    </form>
                                @endif
                                @if($canManage && $removal->status === 'approved')
                                    <form method="POST" action="{{ route('admin.fbn.removals.complete', $removal) }}" onsubmit="return confirm(@js(__('fbn_removal.admin.complete_confirm')))">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success">{{ __('fbn_removal.admin.complete') }}</button>
                                    </form>
                                @endif
                                @if($canManage && $removal->isOpen())
                                    <details>
                                        <summary class="cursor-pointer text-xs font-medium text-danger-600">{{ __('fbn_removal.admin.reject') }}</summary>
                                        <form method="POST" action="{{ route('admin.fbn.removals.reject', $removal) }}" class="mt-2 w-60 space-y-2">
                                            @csrf
                                            <label class="sr-only" for="reason-{{ $removal->id }}">{{ __('fbn_removal.admin.reason') }}</label>
                                            <textarea id="reason-{{ $removal->id }}" name="rejection_reason" rows="2" required minlength="3" class="form-input w-full text-xs" placeholder="{{ __('fbn_removal.admin.reason') }}"></textarea>
                                            <button type="submit" class="btn btn-xs btn-danger">{{ __('fbn_removal.admin.confirm_reject') }}</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-gray-400">{{ __('fbn_removal.admin.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">{{ $removals->links() }}</div>
@endsection
