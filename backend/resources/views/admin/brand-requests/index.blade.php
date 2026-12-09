@extends('layouts.admin')

@section('title', __('brand_requests.title'))

@use('App\Enums\BrandRequestStatus')

@section('content')
<div class="p-6 space-y-4">
    <div>
        <h1 class="text-xl font-bold text-gray-900">{{ __('brand_requests.title') }}</h1>
        <p class="text-sm text-gray-500 mt-0.5">{{ __('brand_requests.admin_subtitle') }}</p>
    </div>

    {{-- ─── Status Tabs ─────────────────────────────────────────────────────── --}}
    <div class="w-full gap-1 border-b border-gray-200 overflow-x-auto whitespace-nowrap">
        @php
            $tabs = ['all' => __('brand_requests.all')];
            foreach (BrandRequestStatus::cases() as $statusCase) {
                $tabs[$statusCase->value] = $statusCase->label()
                    . ($statusCase === BrandRequestStatus::Pending ? " ({$pendingCount})" : '');
            }
        @endphp
        @foreach($tabs as $tabValue => $tabLabel)
            <a href="{{ route('admin.brand-requests.index', array_merge(request()->except(['page', 'status']), ['status' => $tabValue])) }}"
               class="inline-block px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors
                      {{ $currentStatus === $tabValue ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- ─── Filters ─────────────────────────────────────────────────────────── --}}
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="status" value="{{ $currentStatus }}">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('brand_requests.search_placeholder') }}"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm w-72 max-w-full">
        <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm">{{ __('brand_requests.filter') }}</button>
        <a href="{{ route('admin.brand-requests.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-sm">{{ __('brand_requests.reset') }}</a>
    </form>

    @error('rejection_reason')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror

    {{-- ─── Table ───────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="table-responsive">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.brand') }}</th>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.vendor') }}</th>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.website') }}</th>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.status') }}</th>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.submitted_at') }}</th>
                        <th class="px-4 py-3 text-start font-semibold text-gray-700">{{ __('brand_requests.columns.reviewed_by') }}</th>
                        <th class="px-4 py-3 text-end font-semibold text-gray-700">{{ __('brand_requests.columns.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($brandRequests as $brandRequest)
                        <tr class="hover:bg-gray-50 align-top">
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-3">
                                    @if($brandRequest->logoUrl())
                                        <a href="{{ $brandRequest->logoUrl() }}" target="_blank" rel="noopener">
                                            <img src="{{ $brandRequest->logoUrl() }}" alt="" class="w-10 h-10 rounded border border-gray-100 object-contain">
                                        </a>
                                    @endif
                                    <div>
                                        <div class="font-medium text-gray-900">{{ $brandRequest->name_en }}</div>
                                        <div class="text-xs text-gray-500">{{ $brandRequest->name_ar }}</div>
                                        @if($brandRequest->notes)
                                            <div class="text-xs text-gray-500 mt-1 max-w-xs whitespace-pre-line">{{ $brandRequest->notes }}</div>
                                        @endif
                                        @if($brandRequest->brand)
                                            <a href="{{ route('admin.brands.edit', $brandRequest->brand_id) }}" class="text-xs text-primary-600 hover:underline">
                                                {{ __('brand_requests.linked_brand', ['name' => $brandRequest->brand->name_en]) }}
                                            </a>
                                        @endif
                                        @if($brandRequest->rejection_reason)
                                            <div class="text-xs text-red-700 mt-1 max-w-xs">{{ __('brand_requests.rejection_reason') }}: {{ $brandRequest->rejection_reason }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-900">{{ $brandRequest->vendor?->store_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs" dir="ltr">
                                @if($brandRequest->linkableWebsite())
                                    <a href="{{ $brandRequest->linkableWebsite() }}" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:underline">{{ $brandRequest->website }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap {{ $brandRequest->status->color() }}">
                                    {{ $brandRequest->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap">{{ admin_tz($brandRequest->created_at)?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $brandRequest->reviewer?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-end">
                                @if($brandRequest->isPending() && auth('admin')->user()?->can('brand_requests.review'))
                                    <div x-data="{ rejecting: false }" class="inline-flex flex-col items-end gap-2">
                                        <div x-show="!rejecting" class="flex gap-2">
                                            <form method="POST" action="{{ route('admin.brand-requests.approve', $brandRequest->id) }}"
                                                  onsubmit="return confirm(@js(__('brand_requests.approve_confirm')))">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-medium">{{ __('brand_requests.approve') }}</button>
                                            </form>
                                            <button type="button" @click="rejecting = true" class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg text-xs font-medium hover:bg-red-50">{{ __('brand_requests.reject') }}</button>
                                        </div>
                                        <form x-show="rejecting" x-cloak method="POST" action="{{ route('admin.brand-requests.reject', $brandRequest->id) }}" class="w-64 space-y-2 text-start">
                                            @csrf
                                            <label for="rejection_reason_{{ $brandRequest->id }}" class="block text-xs font-medium text-gray-700">{{ __('brand_requests.rejection_reason') }}</label>
                                            <textarea id="rejection_reason_{{ $brandRequest->id }}" name="rejection_reason" rows="3" minlength="10" maxlength="1000" required
                                                      placeholder="{{ __('brand_requests.rejection_reason_placeholder') }}"
                                                      class="rounded-lg border border-gray-300 px-3 py-2 text-sm w-full resize-none"></textarea>
                                            <div class="flex gap-2">
                                                <button type="button" @click="rejecting = false" class="flex-1 px-3 py-1.5 border border-gray-300 rounded-lg text-xs">{{ __('brand_requests.cancel') }}</button>
                                                <button type="submit" class="flex-1 px-3 py-1.5 bg-red-600 text-white rounded-lg text-xs font-medium">{{ __('brand_requests.reject') }}</button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400">{{ __('brand_requests.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($brandRequests->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $brandRequests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
