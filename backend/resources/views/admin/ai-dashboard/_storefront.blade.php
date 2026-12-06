{{-- QA NW-26/27: storefront AI (virtual try-on + Nawy AI assistant) switches, limits and try-on category groups --}}
@php $canEditSettings = auth('admin')->user()?->can('settings.edit'); @endphp

<div class="space-y-4">
    <div>
        <h2 class="text-lg font-bold text-gray-900">{{ __('ai.dashboard.storefront_title') }}</h2>
        <p class="text-sm text-gray-500">{{ __('ai.dashboard.storefront_hint') }}</p>
        @if($platform['provider'] !== 'openai')
            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ __('ai.dashboard.storefront_mock_warning') }}</p>
        @elseif(! $platform['key_set'])
            <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ __('ai.dashboard.storefront_not_configured') }}</p>
        @endif
    </div>

    <div class="rounded-2xl border bg-white p-5">
        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="font-semibold text-gray-700">{{ __('ai.dashboard.tryon_types_title') }}</h3>
                <p class="text-xs text-gray-500">{{ __('ai.dashboard.tryon_types_hint') }}</p>
            </div>
            <a href="{{ route('admin.categories.index') }}" class="text-xs font-medium text-primary-600 hover:underline">{{ __('ai.dashboard.manage_categories') }} →</a>
        </div>
        <form method="POST" action="{{ route('admin.ai.tryon-types.update') }}">
            @csrf
            <div class="table-responsive">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-gray-500">
                        <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.tryon_type_col') }}</th>
                        <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.tryon_live_col') }}</th>
                        <th class="pb-2 text-start font-medium">{{ __('ai.dashboard.tryon_categories_col') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @foreach($tryonTypes as $row)
                        <tr>
                            <td class="py-2"><label for="tryon-type-{{ $row['type'] }}">{{ __('ai.tryon_admin.types.'.$row['type']) }}</label></td>
                            <td class="py-2">
                                <input type="checkbox" id="tryon-type-{{ $row['type'] }}" name="types[]" value="{{ $row['type'] }}" @checked($row['live']) @disabled(! $canEditSettings)
                                       class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            </td>
                            <td class="py-2">
                                {{ number_format($row['categories']) }}
                                @if($row['live'] && $row['categories'] === 0)
                                    <span class="ms-2 text-xs text-amber-700">{{ __('ai.dashboard.tryon_no_categories') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($canEditSettings)
                <div class="mt-3 flex justify-end">
                    <button type="submit" class="btn-primary">{{ __('ai.dashboard.tryon_types_save') }}</button>
                </div>
            @endif
        </form>
    </div>

    @include('admin.settings.partials._service-group-card', [
        'serviceSettings' => $storefrontSettings,
        'saveUrl' => route('admin.ai.storefront-settings.update'),
        'title' => __('ai.dashboard.storefront_title'),
        'description' => __('ai.dashboard.storefront_hint'),
        'formId' => 'ai-storefront-settings',
    ])
</div>
