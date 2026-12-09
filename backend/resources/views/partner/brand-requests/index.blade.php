@extends('layouts.partner')

@section('title', __('brand_requests.title'))
@section('page-title', __('brand_requests.title'))

@use('App\Enums\BrandRequestStatus')
@php
    $inputClass = 'w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400/40';
@endphp

@section('content')
<div class="space-y-4">
    <p class="text-sm text-gray-500">{{ __('brand_requests.panel_subtitle') }}</p>

    {{-- Submit form --}}
    @if(auth('vendor')->user()?->can('listings.create'))
        <form method="POST" action="{{ route('partner.brand-requests.store') }}" enctype="multipart/form-data"
            class="bg-white rounded-2xl border border-gray-200 p-5 space-y-4">
            @csrf
            <h2 class="font-semibold text-gray-800">{{ __('brand_requests.new_request') }}</h2>

            @if($errors->any())
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc ps-5 space-y-0.5">
                        @foreach($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name_en" class="block text-sm font-medium text-gray-700 mb-1">{{ __('brand_requests.fields.name_en') }} <span class="text-red-500">*</span></label>
                    <input id="name_en" name="name_en" value="{{ old('name_en') }}" required maxlength="255" dir="ltr" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="name_ar" class="block text-sm font-medium text-gray-700 mb-1">{{ __('brand_requests.fields.name_ar') }} <span class="text-red-500">*</span></label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar') }}" required maxlength="255" dir="rtl" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="website" class="block text-sm font-medium text-gray-700 mb-1">{{ __('brand_requests.fields.website') }}</label>
                    <input id="website" type="url" name="website" value="{{ old('website') }}" maxlength="500" dir="ltr" placeholder="https://" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="logo" class="block text-sm font-medium text-gray-700 mb-1">{{ __('brand_requests.fields.logo') }}</label>
                    <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="{{ $inputClass }}">
                    <p class="text-xs text-gray-400 mt-1">{{ __('brand_requests.fields.logo_hint') }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">{{ __('brand_requests.fields.notes') }}</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000" class="{{ $inputClass }} resize-none">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 bg-yellow-400 hover:bg-yellow-300 text-gray-900 text-sm font-semibold px-5 py-2 rounded-xl transition-colors">
                    {{ __('brand_requests.submit') }}
                </button>
            </div>
        </form>
    @endif

    {{-- Status tabs --}}
    <div class="bg-white rounded-2xl border border-gray-200">
        <div class="flex items-center overflow-x-auto">
            <a href="{{ route('partner.brand-requests.index') }}" @class([
                'flex-shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors',
                'border-yellow-400 text-yellow-600' => ! $statusFilter,
                'border-transparent text-gray-500 hover:text-gray-700' => $statusFilter,
            ])>{{ __('brand_requests.all') }}</a>
            @foreach(BrandRequestStatus::cases() as $status)
                <a href="{{ route('partner.brand-requests.index', ['status' => $status->value]) }}" @class([
                    'flex-shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors',
                    'border-yellow-400 text-yellow-600' => $statusFilter === $status,
                    'border-transparent text-gray-500 hover:text-gray-700' => $statusFilter !== $status,
                ])>{{ $status->label() }}</a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500">
                        <th class="px-4 py-3 text-start font-semibold">{{ __('brand_requests.columns.brand') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('brand_requests.columns.website') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('brand_requests.columns.status') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('brand_requests.columns.submitted_at') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($brandRequests as $brandRequest)
                        <tr class="hover:bg-gray-50/60 align-top">
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-lg border border-gray-100 bg-gray-50 overflow-hidden shrink-0 flex items-center justify-center">
                                        @if($brandRequest->logoUrl())
                                            <img src="{{ $brandRequest->logoUrl() }}" alt="" class="w-full h-full object-contain" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-800">{{ $brandRequest->name_en }}</p>
                                        <p class="text-xs text-gray-500">{{ $brandRequest->name_ar }}</p>
                                        @if($brandRequest->status === BrandRequestStatus::Rejected && $brandRequest->rejection_reason)
                                            <p class="text-xs text-red-600 mt-1 max-w-sm">
                                                <span class="font-medium">{{ __('brand_requests.rejection_reason') }}:</span>
                                                {{ $brandRequest->rejection_reason }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600" dir="ltr">
                                @if($brandRequest->linkableWebsite())
                                    <a href="{{ $brandRequest->linkableWebsite() }}" target="_blank" rel="noopener noreferrer" class="hover:text-yellow-600">{{ $brandRequest->website }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $brandRequest->status->color() }}">
                                    {{ $brandRequest->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500">{{ vendor_tz($brandRequest->created_at)?->format('Y/m/d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-gray-400">{{ __('brand_requests.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($brandRequests->hasPages())
        <div>{{ $brandRequests->links() }}</div>
    @endif
</div>
@endsection
