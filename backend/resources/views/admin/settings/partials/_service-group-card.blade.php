{{--
Shows one App\Support\ServiceSettings group (third-party credentials) inside its own module page.
Variables: $serviceSettings (Collection<Setting>), $saveUrl, $title, $description, $formId.
Values are the same `integrations` settings rows as before; fields render with the shared settings field partial.
--}}
@if($serviceSettings->isNotEmpty())
<x-card class="mb-8">
    <div class="mb-4">
        <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
        <p class="text-sm text-gray-500">{{ $description }}</p>
    </div>
    <form id="{{ $formId }}" data-service-settings-url="{{ $saveUrl }}" onsubmit="saveServiceSettingsGroup(event)">
        <div class="divide-y divide-gray-100">
            @foreach($serviceSettings as $setting)
                @include('admin.settings.partials._field', ['setting' => $setting])
            @endforeach
        </div>
        @if(auth('admin')->user()?->can('settings.edit'))
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn-primary" data-service-settings-save>{{ __('admin.save_changes') }}</button>
            </div>
        @endif
    </form>
</x-card>

@once
    @push('scripts')
        <script>
            async function saveServiceSettingsGroup(event) {
                event.preventDefault();
                const form = event.target;
                const button = form.querySelector('[data-service-settings-save]');
                const settings = {};
                form.querySelectorAll('[name^="settings["]').forEach((input) => {
                    const key = input.name.slice(9, -1);
                    if (input.type === 'checkbox') {
                        if (input.checked || !(key in settings)) settings[key] = input.checked ? '1' : '0';
                    } else {
                        settings[key] = input.value;
                    }
                });
                if (button) button.disabled = true;
                try {
                    const response = await fetch(form.dataset.serviceSettingsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ settings }),
                    });
                    const data = await response.json().catch(() => ({}));
                    if (response.ok) {
                        Toast.success(data.message);
                    } else {
                        const errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                        Toast.error([data.message, errors].filter(Boolean).join(' '));
                    }
                } catch (e) {
                    Toast.error(@json(__('admin.service_credentials.invalid')));
                } finally {
                    if (button) button.disabled = false;
                }
            }
        </script>
    @endpush
@endonce
@endif
