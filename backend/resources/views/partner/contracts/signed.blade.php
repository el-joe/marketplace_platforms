@extends('layouts.partner')
@section('title', $contract->signer_name)
@section('page-title', __('partner.contracts.signed_title'))

@section('content')
<div class="mx-auto max-w-3xl space-y-4 rounded-2xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ $contract->contractTemplate?->name ?? __('partner.contracts.signed_title') }}</h2>
            <p class="text-xs text-gray-500">
                v{{ $contract->template_version }} · {{ __('partner.contracts.scope_' . $contract->category_scope) }}
                · {{ __('partner.contracts.signed_on', ['date' => format_tz(vendor_tz($contract->signed_at))]) }}
                · <span class="uppercase">{{ $contract->language_signed }}</span>
            </p>
        </div>
        <button type="button" onclick="window.print()" class="rounded bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ __('partner.contracts.print') }}</button>
    </div>
    @if ($contract->hasSignedFile())
        <div class="flex items-center justify-between gap-3 rounded-lg border bg-gray-50 p-4 text-sm text-gray-700">
            <span>{{ $contract->signed_file_name }}</span>
            <a href="{{ route('partner.legal.signed-file', $contract) }}" class="rounded-lg bg-primary-600 px-4 py-2 font-medium text-white hover:bg-primary-700">{{ __('partner.legal.download_signed_copy') }}</a>
        </div>
    @else
        <div dir="{{ $contract->language_signed === 'ar' ? 'rtl' : 'ltr' }}" class="whitespace-pre-line text-sm leading-relaxed text-gray-800">{!! $contract->rendered_content !!}</div>
    @endif
    <p class="border-t pt-3 text-xs text-gray-500">{{ __('partner.contracts.signed_by', ['name' => $contract->signer_name, 'ip' => $contract->signed_ip ?? '—']) }}</p>
</div>
@endsection
