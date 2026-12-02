{{-- R5: one block in the admin page preview (see PageBuilderPreviewController::summariseBlock). --}}
<article class="rounded-xl bg-white shadow-sm border border-gray-200 overflow-hidden" data-preview-block="{{ $block['type'] }}">
    <div class="flex items-center gap-2 px-3 py-2 border-b border-gray-100 text-xs text-gray-500">
        <span class="font-medium text-gray-700">{{ $block['label'] }}</span>
        @if ($block['device'] !== 'all')
            <span class="rounded bg-gray-100 px-1.5 py-0.5">{{ $block['device'] }}</span>
        @endif
    </div>
    <div class="p-3 space-y-3">
        @if ($block['title'])
            <h2 class="text-base font-semibold">{{ $block['title'] }}</h2>
        @endif

        @if ($block['html'])
            {{-- Already cleaned by HtmlSanitizer in Shared\PageBuilderService (R1). --}}
            <div class="pb-preview-html text-sm leading-relaxed space-y-2 [&_h2]:text-lg [&_h2]:font-semibold [&_h3]:font-semibold [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5 [&_a]:text-primary-700 [&_a]:underline">{!! $block['html'] !!}</div>
        @endif

        @if ($block['images'])
            <div class="flex gap-2 overflow-x-auto">
                @foreach (array_slice($block['images'], 0, 8) as $src)
                    <img src="{{ $src }}" alt="" loading="lazy" class="h-28 w-auto max-w-[16rem] shrink-0 rounded-lg object-cover bg-gray-100">
                @endforeach
            </div>
        @endif

        @if ($block['items'])
            <ul class="flex flex-wrap gap-1.5 text-xs">
                @foreach (array_slice($block['items'], 0, 24) as $item)
                    <li class="rounded-full bg-gray-100 px-2.5 py-1 text-gray-700">{{ \Illuminate\Support\Str::limit($item, 40) }}</li>
                @endforeach
            </ul>
        @endif

        @if (! $block['title'] && ! $block['html'] && ! $block['images'] && ! $block['items'])
            <p class="text-xs text-gray-400">—</p>
        @endif
    </div>
</article>
