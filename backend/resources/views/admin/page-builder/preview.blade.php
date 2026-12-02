{{-- R5: admin preview for the page-builder "Preview" button. Read-only; any page status. --}}
@php
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    $q = fn (array $override) => '?'.http_build_query(array_merge(['lang' => $lang, 'device' => $device, 'audience' => $audience], $override));
    $width = ['desktop' => 'max-w-6xl', 'mobile' => 'max-w-sm', 'app' => 'max-w-sm'][$device];
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('admin.page_builder.preview') }} · {{ $page->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen">
    <header class="sticky top-0 z-10 bg-white border-b border-gray-200">
        <div class="mx-auto max-w-6xl px-4 py-3 flex flex-wrap items-center gap-3">
            <div class="min-w-0">
                <p class="text-xs text-gray-500">{{ __('admin.page_builder.preview') }} · {{ $lang === 'ar' ? ($page->country?->name_ar ?? $page->country?->name_en) : $page->country?->name_en }}</p>
                <h1 class="text-base font-semibold truncate">{{ $page->name }}</h1>
            </div>
            <span class="badge rounded-full px-2 py-0.5 text-xs font-medium bg-amber-100 text-amber-800" data-testid="pb-preview-status">{{ $page->status?->value ?? $page->status }}</span>
            <nav class="ms-auto flex flex-wrap items-center gap-2 text-xs" aria-label="Preview options">
                @foreach ($devices as $d)
                    <a href="{{ $q(['device' => $d]) }}" class="rounded-lg px-2.5 py-1.5 border {{ $d === $device ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-300' }}">{{ $d }}</a>
                @endforeach
                <span class="w-px h-5 bg-gray-200"></span>
                @foreach ($audiences as $a)
                    <a href="{{ $q(['audience' => $a]) }}" class="rounded-lg px-2.5 py-1.5 border {{ $a === $audience ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-300' }}">{{ $a }}</a>
                @endforeach
                <span class="w-px h-5 bg-gray-200"></span>
                <a href="{{ $q(['lang' => $lang === 'ar' ? 'en' : 'ar']) }}" class="rounded-lg px-2.5 py-1.5 border bg-white text-gray-700 border-gray-300">{{ $lang === 'ar' ? 'English' : 'العربية' }}</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto {{ $width }} px-4 py-6 space-y-4" data-testid="pb-preview">
        @if ($blockCount === 0)
            <div class="rounded-xl bg-white p-10 text-center text-sm text-gray-500">{{ $lang === 'ar' ? 'لا توجد بلوكات ظاهرة لهذه الخيارات.' : 'No blocks are visible for these options.' }}</div>
        @endif

        @foreach ($sections as $section)
            <section class="rounded-xl p-3 space-y-3" style="{{ $section['background_color'] ? 'background-color: '.e($section['background_color']) : '' }}">
                @if ($section['name'])
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $section['name'] }}</p>
                @endif
                @if ($section['layout'] === 'columns')
                    <div class="grid gap-3" style="grid-template-columns: repeat({{ max(1, count($section['columns'])) }}, minmax(0, 1fr))">
                        @foreach ($section['columns'] as $column)
                            <div class="space-y-3">
                                @foreach ($column as $block)
                                    @include('admin.page-builder.partials.preview-block', ['block' => $block])
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @else
                    @foreach ($section['blocks'] as $block)
                        @include('admin.page-builder.partials.preview-block', ['block' => $block])
                    @endforeach
                @endif
            </section>
        @endforeach

        @foreach ($ungrouped as $block)
            @include('admin.page-builder.partials.preview-block', ['block' => $block])
        @endforeach
    </main>
</body>
</html>
