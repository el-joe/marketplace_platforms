@extends('layouts.admin')

@section('title', __('admin.trash.restore_title'))

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.trash.index') }}" class="text-sm text-primary-600 hover:underline">← {{ __('admin.trash.title') }}</a>
        <h1 class="mt-2 text-2xl font-bold text-gray-900">{{ $entry->label }}</h1>
        <p class="text-sm text-gray-500">
            {{ __('admin.trash.type_'.$entry->type_key) }} ·
            {{ __('admin.trash.deleted_line', ['by' => $entry->deleted_by_name ?? __('admin.trash.unknown_actor'), 'date' => admin_tz($entry->deleted_at)?->translatedFormat('d M Y H:i')]) }}
        </p>
    </div>

    @if($errors->any())
        <x-flash-message type="error" :message="$errors->first()" />
    @endif

    <div class="max-w-3xl space-y-4">
        {{-- Where it reappears --}}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <h2 class="text-sm font-semibold text-emerald-900">{{ __('admin.trash.where_title') }}</h2>
            <p class="mt-1 text-sm text-emerald-800">
                {{ __('admin.trash.where_text', ['location' => $location['label']]) }}
                @if($location['url'])
                    <a href="{{ $location['url'] }}" class="font-semibold underline" target="_blank" rel="noopener">{{ __('admin.trash.open_location') }}</a>
                @endif
            </p>
            @if($preview && $preview['restore_as'] !== [])
                <p class="mt-2 text-sm text-emerald-800">
                    {{ __('admin.trash.restore_as_text') }}
                    @foreach($preview['restore_as'] as $column => $value)
                        <span class="badge badge-warning">{{ $column }} = {{ is_bool($value) ? ($value ? 'true' : 'false') : $value }}</span>
                    @endforeach
                </p>
            @endif
        </div>

        @if(! $entry->isOpen())
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700">
                {{ $entry->restored_at ? __('admin.trash.already_restored', ['date' => admin_tz($entry->restored_at)?->translatedFormat('d M Y H:i')]) : __('admin.trash.already_purged', ['date' => admin_tz($entry->purged_at)?->translatedFormat('d M Y H:i')]) }}
            </div>
        @else
            {{-- Not restored automatically --}}
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <h2 class="text-sm font-semibold text-gray-800">{{ __('admin.trash.not_restored_title') }}</h2>
                <ul class="mt-1 list-inside list-disc text-sm text-gray-600">
                    @if($preview['not_restored'])
                        <li>{{ __($preview['not_restored']) }}</li>
                    @endif
                    <li>{{ __('admin.trash.not_restored_generic') }}</li>
                    @foreach($preview['warnings'] as $warning)
                        <li class="text-amber-700">{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>

            @if($preview['blocked'])
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $preview['blocked'] }}</div>
            @else
                <form method="POST" action="{{ route('admin.trash.restore', $entry) }}" class="space-y-4">
                    @csrf

                    @if($preview['conflicts'] !== [])
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <h2 class="text-sm font-semibold text-amber-900">{{ __('admin.trash.conflicts_title') }}</h2>
                            @foreach($preview['conflicts'] as $conflict)
                                <p class="mt-1 text-sm text-amber-800">{{ __('admin.trash.conflict_text', ['column' => $conflict['column'], 'value' => $conflict['value']]) }}</p>
                                <label class="mt-2 block text-xs font-medium text-amber-900" for="res-{{ $conflict['column'] }}">{{ __('admin.trash.conflict_new_value', ['column' => $conflict['column']]) }}</label>
                                <input id="res-{{ $conflict['column'] }}" type="text" name="resolutions[{{ $conflict['column'] }}]" required value="{{ old('resolutions.'.$conflict['column'], $conflict['value'].'-restored') }}" class="form-input mt-1 w-full text-sm" dir="ltr">
                            @endforeach
                        </div>
                    @endif

                    @if($entry->isCaution())
                        <div class="rounded-xl border border-red-300 bg-red-50 p-4">
                            <h2 class="text-sm font-semibold text-red-900">⚠ {{ __('admin.trash.financial_title') }}</h2>
                            <ul class="mt-1 list-inside list-disc text-sm text-red-800">
                                @foreach($preview['financial'] as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                            <label class="mt-3 block text-xs font-medium text-red-900" for="confirm-label">{{ __('admin.trash.confirm_type', ['label' => $entry->label]) }}</label>
                            <input id="confirm-label" type="text" name="confirm_label" required autocomplete="off" class="form-input mt-1 w-full text-sm" value="{{ old('confirm_label') }}">
                        </div>
                    @endif

                    @if($canRestore)
                        <button type="submit" class="btn-primary">{{ __('admin.trash.restore_button') }}</button>
                    @else
                        <p class="rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-600">{{ $entry->isCaution() ? __('admin.trash.sensitive_permission') : __('admin.trash.no_restore_permission') }}</p>
                        <button type="button" class="btn-primary opacity-50" disabled>{{ __('admin.trash.restore_button') }}</button>
                    @endif
                </form>
            @endif
        @endif
    </div>
@endsection
