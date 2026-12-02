@extends('layouts.admin')

@section('title', __('admin.trash.title'))

@section('content')
    @php
        $admin = auth('admin')->user();
        $canPurge = $admin?->can('trash.purge');
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">🗑 {{ __('admin.trash.title') }}</h1>
            <p class="mt-0.5 max-w-3xl text-sm text-gray-500">{{ __('admin.trash.desc', ['days' => $retentionDays]) }}</p>
        </div>
        @can('trash.settings')
            <form method="POST" action="{{ route('admin.trash.settings') }}" class="flex flex-wrap items-end gap-2 rounded-xl border border-gray-200 bg-white p-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs text-gray-500" for="retention-days">{{ __('admin.trash.retention_days') }}</label>
                    <input id="retention-days" type="number" name="retention_days" min="0" max="3650" value="{{ $retentionDays }}" class="form-input mt-1 w-28 text-sm" dir="ltr">
                </div>
                <button type="submit" class="btn-primary btn-sm">{{ __('common.save') }}</button>
                <p class="w-full text-xs text-gray-400">{{ __('admin.trash.retention_hint') }}</p>
            </form>
        @endcan
    </div>

    @if(session('trash_restored_url'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <a href="{{ session('trash_restored_url') }}" class="font-semibold underline">{{ __('admin.trash.go_to_item') }}</a>
        </div>
    @endif
    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    {{-- Type chips --}}
    <div class="mb-3 flex flex-wrap gap-2">
        <a href="{{ route('admin.trash.index', request()->except('type', 'page')) }}" class="rounded-full border px-3 py-1 text-xs {{ request('type') ? 'border-gray-200 bg-white text-gray-600' : 'border-primary-300 bg-primary-50 text-primary-700' }}">{{ __('admin.fbn_inbound_fees.all') }}</a>
        @foreach($typeCounts as $key => $count)
            <a href="{{ route('admin.trash.index', array_merge(request()->except('page'), ['type' => $key])) }}" class="rounded-full border px-3 py-1 text-xs {{ request('type') === $key ? 'border-primary-300 bg-primary-50 text-primary-700' : 'border-gray-200 bg-white text-gray-600' }}">{{ __('admin.trash.type_'.$key) }} <span class="text-gray-400">{{ $count }}</span></a>
        @endforeach
    </div>

    <form method="GET" class="mb-4 grid grid-cols-2 gap-3 rounded-xl border border-gray-200 bg-white p-4 md:grid-cols-4 lg:grid-cols-8">
        @if(request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
        <div class="col-span-2">
            <label class="block text-xs text-gray-500" for="t-q">{{ __('common.search') }}</label>
            <input id="t-q" type="search" name="q" value="{{ request('q') }}" class="form-input mt-1 w-full text-sm" placeholder="{{ __('admin.trash.search_placeholder') }}">
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-status">{{ __('admin.fbn_section.status') }}</label>
            <select id="t-status" name="status" class="form-select mt-1 w-full text-sm">
                @foreach(['open', 'kept', 'restored', 'purged', 'all'] as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ __('admin.trash.status_'.$s) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-risk">{{ __('admin.trash.risk') }}</label>
            <select id="t-risk" name="risk" class="form-select mt-1 w-full text-sm">
                <option value="">{{ __('admin.fbn_inbound_fees.all') }}</option>
                <option value="safe" @selected(request('risk') === 'safe')>{{ __('admin.trash.risk_safe') }}</option>
                <option value="caution" @selected(request('risk') === 'caution')>{{ __('admin.trash.risk_caution') }}</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-country">{{ __('admin.fbn_inbound_fees.country') }}</label>
            <select id="t-country" name="country_id" class="form-select mt-1 w-full text-sm">
                <option value="">{{ __('admin.fbn_inbound_fees.all') }}</option>
                @foreach($countries as $c)
                    <option value="{{ $c->id }}" @selected(request('country_id') === $c->id)>{{ $c->localized_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-by">{{ __('admin.trash.deleted_by') }}</label>
            <input id="t-by" type="text" name="deleted_by" value="{{ request('deleted_by') }}" class="form-input mt-1 w-full text-sm">
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-from">{{ __('admin.trash.from') }}</label>
            <input id="t-from" type="date" name="from" value="{{ request('from') }}" class="form-input mt-1 w-full text-sm">
        </div>
        <div>
            <label class="block text-xs text-gray-500" for="t-to">{{ __('admin.trash.to') }}</label>
            <input id="t-to" type="date" name="to" value="{{ request('to') }}" class="form-input mt-1 w-full text-sm">
        </div>
        <div class="col-span-2 flex items-end md:col-span-4 lg:col-span-8">
            <button type="submit" class="btn-primary btn-sm">{{ __('admin.fbn_inbound_fees.filter') }}</button>
        </div>
    </form>

    <x-card padding="none">
        <div class="table-responsive">
            <table class="table-base w-full text-sm">
                <thead>
                    <tr>
                        <th>{{ __('admin.trash.name') }}</th>
                        <th>{{ __('admin.trash.type') }}</th>
                        <th>{{ __('admin.trash.deleted_by') }}</th>
                        <th>{{ __('admin.trash.deleted_at') }}</th>
                        <th>{{ __('admin.trash.days_left') }}</th>
                        <th>{{ __('admin.fbn_section.status') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $daysLeft = $entry->isOpen() ? $entry->daysLeft() : null;
                        @endphp
                        <tr>
                            <td class="font-medium text-gray-900">{{ $entry->label }}</td>
                            <td>
                                {{ __('admin.trash.type_'.$entry->type_key) }}
                                @if($entry->isCaution())
                                    <span class="badge badge-danger ms-1">{{ __('admin.trash.risk_caution') }}</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $entry->deleted_by_name ?? __('admin.trash.unknown_actor') }} <span class="text-gray-400">({{ $entry->deleted_by_type ?? '—' }})</span></td>
                            <td class="text-xs">{{ admin_tz($entry->deleted_at)?->translatedFormat('d M Y H:i') }}</td>
                            <td class="text-xs">
                                @if(! $entry->isOpen())
                                    —
                                @elseif($entry->isCaution())
                                    <span class="text-gray-500">{{ __('admin.trash.never_purged') }}</span>
                                @elseif($daysLeft === null)
                                    <span class="text-gray-500">{{ __('admin.trash.kept_forever') }}</span>
                                @else
                                    <span class="{{ $daysLeft < 3 ? 'font-semibold text-danger-600' : 'text-gray-700' }}">{{ trans_choice('admin.trash.days_left_value', $daysLeft, ['count' => $daysLeft]) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($entry->restored_at)
                                    <span class="badge badge-success">{{ __('admin.trash.status_restored') }}</span>
                                @elseif($entry->purged_at)
                                    <span class="badge badge-secondary">{{ __('admin.trash.status_purged') }}</span>
                                @elseif($entry->purge_skipped_reason)
                                    <span class="badge badge-warning">{{ __('admin.trash.status_kept') }}: {{ __('admin.trash.reason_'.$entry->purge_skipped_reason) }}</span>
                                @else
                                    <span class="badge badge-info">{{ __('admin.trash.status_open') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($entry->isOpen())
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.trash.show', $entry) }}" class="text-xs font-medium text-primary-600 hover:underline">{{ __('admin.trash.preview_restore') }}</a>
                                        @if($canPurge && ! $entry->isCaution())
                                            <form method="POST" action="{{ route('admin.trash.purge', $entry) }}" onsubmit="return confirm(@js(__('admin.trash.purge_confirm', ['label' => $entry->label])))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-danger-600 hover:underline">{{ __('admin.trash.purge_now') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <a href="{{ route('admin.trash.show', $entry) }}" class="text-xs text-gray-500 hover:underline">{{ __('admin.trash.details') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-gray-400">{{ __('admin.trash.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="mt-4">{{ $entries->links() }}</div>
@endsection
