{{--
    Client item 14: cascading category picker for the seller product form (partner / marketer).
    Choosing a category shows its subcategories, level by level, so the final choice can be a leaf.
    Client item 13: the section (General / Global) filters the tree; Nawy Options is not offered to sellers.
    Expects: $categoryTree (list of {id, parent_id, name, scopes}), $selectedCategoryId (?string), $selectedScope (string).
    The chosen id is kept in the hidden <select name="category_id">, so the admin form scripts
    (variant attributes, AI category suggestion) work unchanged.
--}}
@once
<script>
    function categoryCascade(config) {
        return {
            tree: config.tree,
            scope: config.scope,
            path: [],
            init() {
                this.path = this.pathTo(config.selected);
                this.$watch('scope', () => {
                    if (this.path.length && !this.byId(this.path[0])?.scopes.includes(this.scope)) {
                        this.setPath([]);
                    }
                });
                // An outside change (e.g. the AI category suggestion) selects that category in the cascade.
                const onExternalChange = () => {
                    if (this.$refs.value.value !== this.current()) {
                        this.path = this.pathTo(this.$refs.value.value);
                    }
                };
                // Bound once the page modules ran, so jQuery-triggered changes are seen too.
                const bind = () => window.jQuery ? window.jQuery(this.$refs.value).on('change', onExternalChange) : this.$refs.value.addEventListener('change', onExternalChange);
                document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', bind) : bind();
            },
            byId(id) {
                return this.tree.find((category) => category.id === id);
            },
            pathTo(id) {
                const path = [];
                for (let node = this.byId(id); node && path.length < 10; node = this.byId(node.parent_id)) {
                    path.unshift(node.id);
                }
                return path;
            },
            childrenOf(parentId) {
                return this.tree.filter((category) => category.parent_id === parentId && category.scopes.includes(this.scope));
            },
            get levels() {
                const levels = [{ key: 'root', options: this.childrenOf(null), selected: this.path[0] || '' }];
                this.path.forEach((id, index) => {
                    const children = this.childrenOf(id);
                    if (children.length) {
                        levels.push({ key: id, options: children, selected: this.path[index + 1] || '' });
                    }
                });
                return levels;
            },
            current() {
                return this.path[this.path.length - 1] || '';
            },
            choose(depth, id) {
                this.setPath(id ? [...this.path.slice(0, depth), id] : this.path.slice(0, depth));
            },
            setPath(path) {
                this.path = path;
                const select = this.$refs.value;
                const id = this.current();
                select.innerHTML = '';
                if (id) {
                    select.appendChild(new Option(path.map((pathId) => this.byId(pathId)?.name).join(' › '), id, true, true));
                }
                select.value = id;
                window.jQuery ? window.jQuery(select).trigger('change') : select.dispatchEvent(new Event('change', { bubbles: true }));
            },
        };
    }
</script>
@endonce

@php
    $selectedPathLabel = collect();
    $treeById = collect($categoryTree)->keyBy('id');
    for ($node = $treeById->get($selectedCategoryId), $depth = 0; $node && $depth < 10; $node = $treeById->get($node['parent_id']), $depth++) {
        $selectedPathLabel->prepend($node['name']);
    }
@endphp

<div class="sm:col-span-2 space-y-3"
    x-data="categoryCascade({ tree: @js($categoryTree), selected: @js($selectedCategoryId), scope: @js($selectedScope) })">
    <fieldset>
        <legend class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ __('product_requests.fields.category_scope') }} <span class="text-danger-500" aria-hidden="true">*</span>
        </legend>
        <div class="flex flex-wrap gap-3">
            @foreach([\App\Models\Category::SCOPE_GENERAL, \App\Models\Category::SCOPE_GLOBAL] as $scopeKey)
                <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 cursor-pointer has-[:checked]:border-primary-400 has-[:checked]:bg-primary-50">
                    <input type="radio" name="category_scope" value="{{ $scopeKey }}" x-model="scope" required class="text-primary-600">
                    {{ __('product_requests.scopes.'.$scopeKey) }}
                </label>
            @endforeach
        </div>
        <p class="text-xs text-gray-500 mt-1">{{ __('product_requests.panel.category_scope_hint') }}</p>
        @error('category_scope') <p class="form-error">{{ $message }}</p> @enderror
    </fieldset>

    {{-- Final choice (deepest selected level) --}}
    <select id="category_id" name="category_id" class="hidden" x-ref="value" aria-hidden="true" tabindex="-1">
        @if($selectedCategoryId && $selectedPathLabel->isNotEmpty())
            <option value="{{ $selectedCategoryId }}" selected>{{ $selectedPathLabel->implode(' › ') }}</option>
        @endif
    </select>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <template x-for="(level, depth) in levels" :key="level.key">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <span x-text="depth === 0 ? @js(__('product_requests.fields.category')) : @js(__('product_requests.panel.subcategory'))"></span>
                    <span x-show="depth === 0" class="text-danger-500" aria-hidden="true">*</span>
                </label>
                <select class="form-select w-full text-sm" :required="depth === 0" @change="choose(depth, $event.target.value)">
                    <option value="" x-text="depth === 0 ? @js(__('product_requests.panel.select_category')) : @js(__('product_requests.panel.select_subcategory'))"></option>
                    <template x-for="option in level.options" :key="option.id">
                        <option :value="option.id" x-text="option.name" :selected="option.id === level.selected"></option>
                    </template>
                </select>
            </div>
        </template>
    </div>
    <p class="text-xs text-gray-500">{{ __('product_requests.panel.subcategory_hint') }}</p>
    @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
</div>
