{{-- M1-11: "Also show in" — extra storefront placements (navigation only; money uses the main category) --}}
<section class="mt-6 bg-white rounded-xl border border-gray-200 shadow-sm p-6" id="product-placements"
    x-data="productPlacements({
        showUrl: @js(route('admin.products.placements.show', $product->id)),
        updateUrl: @js(route('admin.products.placements.update', $product->id)),
        canEdit: @js((bool) auth('admin')->user()?->can('products.edit')),
        scopeLabels: @js(collect(array_keys(\App\Models\Category::SCOPE_COLUMNS))->mapWithKeys(fn ($scopeKey) => [$scopeKey => __('admin.categories.scopes.'.$scopeKey)])),
    })" x-init="load()">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h2 class="text-base font-semibold text-gray-900">{{ __('admin.products.placements.title') }}</h2>
            <p class="mt-1 text-xs text-gray-500 max-w-3xl" x-show="primary"
               x-text="@js(__('admin.products.placements.help', ['primary' => '__PRIMARY__'])).replace('__PRIMARY__', primary?.name ?? '')"></p>
            {{-- Client item 13: show which sections the product is already in through its main category --}}
            <p class="mt-1 text-xs text-gray-700" x-show="primary">
                {{ __('admin.products.placements.primary_scopes') }}
                <template x-for="scope in primary?.scopes ?? []" :key="scope">
                    <span class="ms-1 inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700" x-text="scopeLabels[scope] ?? scope"></span>
                </template>
            </p>
            <p class="mt-1 text-xs text-gray-500" x-show="loaded && !primary">{{ __('admin.products.placements.help_no_primary') }}</p>
            <p class="mt-2 text-xs text-amber-700" x-show="primary && !primary.scopes.includes('nawy_options')">{{ __('admin.products.placements.not_nawy_primary') }}</p>
        </div>
    </div>

    <div class="mt-4 space-y-2">
        <p class="text-sm text-gray-400" x-show="loaded && rows.length === 0">{{ __('admin.products.placements.empty') }}</p>
        <template x-for="(row, index) in rows" :key="index">
            <div class="flex flex-wrap items-center gap-2">
                <select class="input w-40" x-model="row.scope" @change="row.category_id = ''" :disabled="!canEdit" aria-label="{{ __('admin.products.placements.scope') }}">
                    @foreach(array_keys(\App\Models\Category::SCOPE_COLUMNS) as $scopeKey)
                        <option value="{{ $scopeKey }}">{{ __('admin.categories.scopes.'.$scopeKey) }}</option>
                    @endforeach
                </select>
                <select class="input flex-1 min-w-56" x-model="row.category_id" :disabled="!canEdit" aria-label="{{ __('admin.products.placements.category') }}">
                    <option value="">{{ __('admin.products.placements.choose_category') }}</option>
                    <template x-for="category in optionsFor(row.scope)" :key="category.id">
                        <option :value="category.id" x-text="category.label" :selected="category.id === row.category_id"></option>
                    </template>
                </select>
                <button type="button" class="btn btn-ghost btn-xs text-red-600" x-show="canEdit" @click="rows.splice(index, 1)">{{ __('admin.products.placements.remove') }}</button>
            </div>
        </template>
    </div>

    <div class="mt-4 flex items-center gap-2" x-show="canEdit && primary">
        <button type="button" class="btn btn-ghost btn-sm" @click="rows.push({ scope: 'general', category_id: '' })" :disabled="rows.length >= 10">
            {{ __('admin.products.placements.add') }}
        </button>
        <button type="button" class="btn btn-primary btn-sm" @click="save()" :disabled="saving">{{ __('admin.products.placements.save') }}</button>
    </div>
</section>

<script>
    function productPlacements(config) {
        return {
            ...config,
            loaded: false,
            saving: false,
            primary: null,
            categories: [],
            rows: [],
            async load() {
                const res = await fetch(this.showUrl, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.primary = data.primary;
                this.categories = data.categories;
                this.rows = data.placements.map(p => ({ scope: p.scope, category_id: p.category_id }));
                this.loaded = true;
            },
            optionsFor(scope) {
                return this.categories.filter(c => c.scopes.includes(scope) && c.id !== this.primary?.id);
            },
            async save() {
                this.saving = true;
                try {
                    const res = await fetch(this.updateUrl, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: JSON.stringify({ placements: this.rows.filter(r => r.category_id) }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                        window.Toast?.error(first || data.message);
                        return;
                    }
                    window.Toast?.success(data.message);
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
