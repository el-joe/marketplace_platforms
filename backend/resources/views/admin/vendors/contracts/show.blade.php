@extends('layouts.admin')
@section('title', __('admin.contracts.signed_text_title'))

@section('content')
<div class="mx-auto max-w-4xl space-y-4 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">{{ $contract->contractTemplate?->name ?? __('admin.contracts.signed_text_title') }}</h1>
            <p class="text-xs text-gray-500">
                {{ $vendor->store_name }}
                · v{{ $contract->template_version }}
                · {{ __('admin.contracts.scope_' . $contract->category_scope) }}
                · {{ format_tz(admin_tz($contract->signed_at), 'd/m/Y H:i') }}
                · <span class="uppercase">{{ $contract->language_signed }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.vendors.contracts.index', $vendor) }}" class="btn btn-ghost btn-sm">{{ __('common.back') }}</a>
        </div>
    </div>

    <div class="rounded-xl border bg-white p-5">
        @if ($contract->hasSignedFile())
            <a href="{{ route('admin.contracts.signatures.download', $contract) }}" class="inline-flex items-center gap-2 text-sm font-medium text-primary-600 hover:underline">{{ __('admin.contracts.download_signed') }}: {{ $contract->signed_file_name }}</a>
        @else
            <div class="prose max-w-none whitespace-pre-line text-sm" dir="{{ $contract->language_signed === 'ar' ? 'rtl' : 'ltr' }}">{!! $contract->rendered_content !!}</div>
        @endif
    </div>

    <p class="text-xs text-gray-500">
        {{ __('admin.contracts.col_signed_by') }}: {{ $contract->signer_name }}
        · {{ __('admin.contracts.col_ip') }}: <span class="font-mono">{{ $contract->signed_ip ?? '—' }}</span>
    </p>
</div>
@endsection
