@extends('layouts.admin')
@section('title', __('loyalty.admin.nav.staff'))
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ __('loyalty.admin.staff.title') }}</h1>
        <p class="text-sm text-gray-500">{{ __('loyalty.admin.staff.subtitle') }} <a href="{{ $posUrl }}" target="_blank" class="text-primary-600 hover:underline" dir="ltr">{{ $posUrl }}</a></p>
    </div>
    <a href="{{ route('admin.store-staff.create') }}" class="btn btn-primary btn-sm">+ {{ __('loyalty.admin.staff.create') }}</a>
</div>
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('loyalty.admin.search') }}" class="form-input w-56">
    <select name="store_id" class="form-input w-56" onchange="this.form.submit()">
        <option value="">{{ __('loyalty.admin.all_stores') }}</option>
        @foreach($stores as $store)<option value="{{ $store->id }}" @selected(request('store_id') === $store->id)>{{ $store->code }} — {{ $store->localizedName() }}</option>@endforeach
    </select>
    <button class="btn btn-secondary btn-sm">{{ __('loyalty.admin.filter') }}</button>
</form>
<x-card padding="none">
    <div class="table-responsive">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500">
                <tr>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.staff.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.staff.phone') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.staff.role') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.nav.stores') }}</th>
                    <th class="px-4 py-3 text-center">{{ __('loyalty.admin.staff.pin') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('loyalty.admin.staff.last_login') }}</th>
                    <th class="px-4 py-3 text-center">{{ __('loyalty.admin.status') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($staff as $member)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $member->name }}</td>
                    <td class="px-4 py-3" dir="ltr">{{ $member->phone }}</td>
                    <td class="px-4 py-3">{{ __('pos.roles.'.$member->role) }}</td>
                    <td class="px-4 py-3">{{ $member->stores->pluck('code')->join(', ') }}</td>
                    <td class="px-4 py-3 text-center">{{ $member->pin_hash ? '✓' : '—' }}</td>
                    <td class="px-4 py-3">{{ $member->last_login_at?->diffForHumans() ?? '—' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge :color="$member->status === 'active' ? 'success' : 'danger'">{{ __('loyalty.admin.staff.statuses.'.$member->status) }}</x-badge></td>
                    <td class="px-4 py-3 text-end"><a href="{{ route('admin.store-staff.edit', $member) }}" class="text-primary-600 hover:underline text-xs">{{ __('loyalty.admin.edit') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-gray-500">{{ __('loyalty.admin.staff.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-card>
<div class="mt-4">{{ $staff->links() }}</div>
@endsection
