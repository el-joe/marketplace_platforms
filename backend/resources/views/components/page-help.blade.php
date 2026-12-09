{{-- Client note 4 (2026-12-09): "Page guide" for the current panel page. Content: lang/{en,ar}/page_help.php,
     looked up by route name without the panel prefix (admin.products.edit → products.edit → products → _default). --}}
@php
    $routeName = (string) request()->route()?->getName();
    [$panel, $rest] = array_pad(explode('.', $routeName, 2), 2, '');
    $guides = trans('page_help.'.$panel);
    $guide = null;
    if (is_array($guides)) {
        $parts = $rest === '' ? [] : explode('.', $rest);
        while ($parts && ! $guide) {
            $guide = $guides[implode('.', $parts)] ?? null;
            array_pop($parts);
        }
        $guide ??= $guides['_default'] ?? null;
    }
@endphp
@if (is_array($guide))
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative">
        <button type="button" @click="open = true"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900"
            aria-haspopup="dialog" :aria-expanded="open.toString()" data-page-help-button>
            <x-heroicon name="question-mark-circle" class="w-5 h-5" />
            <span class="hidden lg:inline">{{ __('page_help_ui.button') }}</span>
        </button>
        <template x-teleport="body">
            <div x-show="open" x-cloak class="fixed inset-0 z-[90]" role="dialog" aria-modal="true" aria-labelledby="page-help-title">
                <div class="absolute inset-0 bg-gray-900/40" @click="open = false"></div>
                <aside x-show="open" x-transition
                    class="absolute top-0 bottom-0 end-0 w-full max-w-md bg-white shadow-xl flex flex-col" data-page-help-panel>
                    <header class="flex items-start justify-between gap-3 px-5 py-4 border-b border-gray-100">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-primary-600">{{ __('page_help_ui.heading') }}</p>
                            <h2 id="page-help-title" class="text-lg font-bold text-gray-900">{{ $guide['title'] ?? '' }}</h2>
                        </div>
                        <button type="button" @click="open = false" class="p-1.5 rounded-lg text-gray-500 hover:bg-gray-100" aria-label="{{ __('page_help_ui.close') }}">
                            <x-heroicon name="x-mark" class="w-5 h-5" />
                        </button>
                    </header>
                    <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5 text-sm text-gray-700">
                        @if (! empty($guide['intro']))
                            <p>{{ $guide['intro'] }}</p>
                        @endif
                        @if (! empty($guide['steps']))
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-2">{{ __('page_help_ui.steps') }}</h3>
                                <ol class="space-y-2">
                                    @foreach ($guide['steps'] as $i => $step)
                                        <li class="flex gap-3">
                                            <span class="shrink-0 w-6 h-6 rounded-full bg-primary-50 text-primary-700 text-xs font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                                            <span class="pt-0.5">{{ $step }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        @if (! empty($guide['tips']))
                            <div class="rounded-lg bg-amber-50 border border-amber-100 p-3">
                                <h3 class="font-semibold text-amber-900 mb-1">{{ __('page_help_ui.tips') }}</h3>
                                <ul class="list-disc ps-5 space-y-1 text-amber-900">
                                    @foreach ($guide['tips'] as $tip)
                                        <li>{{ $tip }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        </template>
    </div>
@endif
