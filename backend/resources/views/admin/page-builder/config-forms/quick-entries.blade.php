@php
    /** @var \App\Models\PageBlock|null $block */
    $quickEntries = \App\Services\PageBuilder\QuickEntriesBlock::class;
    $items = array_values((array) ($config['items'] ?? $quickEntries::defaultConfig()['items']));
    // Standard tiles missing from an older config are appended (hidden until the admin shows them).
    foreach ($quickEntries::STANDARD_KEYS as $standardKey) {
        if (! collect($items)->contains(fn ($item) => ($item['key'] ?? null) === $standardKey)) {
            $items[] = collect($quickEntries::defaultConfig()['items'])->firstWhere('key', $standardKey) + ['is_visible' => 0];
        }
    }
    $country = $block?->page?->country;
    $unavailable = $country ? app($quickEntries)->unavailableKeys($country) : [];
@endphp

<form data-config-form data-block-id="{{ $block?->id }}">
    @csrf
    <p class="text-xs text-gray-500 mb-3">{{ __('admin.page_builder.quick_entries.help') }}</p>

    <x-form.lang-tabs id="quick-entries-block-lang-tabs">
        <x-slot:en>
            <x-form.input name="title_en" :label="__('admin.page_builder.cf.title_en')" :value="$config['title_en'] ?? ''" dir="ltr" />
        </x-slot:en>
        <x-slot:ar>
            <x-form.input name="title_ar" :label="__('admin.page_builder.cf.title_ar')" :value="$config['title_ar'] ?? ''" dir="rtl" />
        </x-slot:ar>
    </x-form.lang-tabs>

    <template id="quick-entry-template">
        @include('admin.page-builder.config-forms.partials.quick-entry-row', ['i' => '__IDX__', 'item' => ['key' => 'custom', 'is_visible' => 1], 'unavailable' => []])
    </template>
    <div id="quick-entries-list" class="space-y-2 mt-4">
        @foreach($items as $i => $item)
            @include('admin.page-builder.config-forms.partials.quick-entry-row', ['i' => $i, 'item' => $item, 'unavailable' => $unavailable])
        @endforeach
    </div>
    <button type="button" id="add-quick-entry" class="mt-2 text-xs text-primary-600">{{ __('admin.page_builder.quick_entries.add_custom') }}</button>

    @include('admin.page-builder.config-forms.partials.block-styling', ['config' => $config])
    @include('admin.page-builder.config-forms.partials.visibility', ['block' => $block])

    <script>
    (function () {
        const list = document.getElementById('quick-entries-list');
        if (!list) return;
        // Row order is the saved order: renumber items[n] after every move/add/remove, then autosave.
        const renumber = () => {
            list.querySelectorAll('.quick-entry-row').forEach((row, index) => {
                row.querySelectorAll('[name^="items["]').forEach(input => {
                    input.name = input.name.replace(/^items\[[^\]]+\]/, `items[${index}]`);
                });
            });
            list.querySelector('[name^="items["]')?.dispatchEvent(new Event('change', { bubbles: true }));
        };
        document.getElementById('add-quick-entry')?.addEventListener('click', function () {
            if (list.querySelectorAll('.quick-entry-row').length >= {{ $quickEntries::MAX_ITEMS }}) return;
            const holder = document.createElement('div');
            holder.innerHTML = document.getElementById('quick-entry-template').innerHTML.replaceAll('__IDX__', '999');
            list.appendChild(holder.firstElementChild);
            renumber();
        });
        list.addEventListener('click', function (e) {
            const row = e.target.closest('.quick-entry-row');
            if (!row) return;
            if (e.target.closest('.qe-move-up') && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
                renumber();
            } else if (e.target.closest('.qe-move-down') && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
                renumber();
            } else if (e.target.closest('.qe-remove')) {
                row.remove();
                renumber();
            }
        });
    })();
    </script>
</form>
