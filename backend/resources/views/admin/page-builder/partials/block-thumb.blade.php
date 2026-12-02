{{--
    Redesign 2026-12 — decorative wireframe thumbnail for a block type in the library.
    Purely visual (aria-hidden). Shapes use currentColor + CSS vars from redesign/page-builder.css.
    @var string $code  block_types.code
--}}
@php
    $shape = match ($code) {
        'hero_slider' => 'hero',
        'countdown_deal', 'countdown_timer' => 'countdown',
        'video_banner' => 'video',
        'product_row', 'mega_deals', 'sponsored_grid' => 'products',
        'flash_sale' => 'flash',
        'deal_of_day' => 'deal',
        'ad_images_2col' => 'cols2',
        'ad_images_3col' => 'cols3',
        'ad_images_4col' => 'cols4',
        'image_slider' => 'slider',
        'full_banner', 'app_download_banner' => 'banner',
        'promo_tiles' => 'tiles',
        'category_pills' => 'pills',
        'quick_entries' => 'entries',
        'brand_strip' => 'brands',
        'search_trends' => 'search',
        'text_block' => 'text',
        'divider' => 'divider',
        'newsletter_signup' => 'newsletter',
        default => 'generic',
    };
@endphp
<svg class="pb-thumb-svg" viewBox="0 0 56 40" aria-hidden="true" focusable="false">
    <rect class="pb-t-bg" x="0.5" y="0.5" width="55" height="39" rx="6"/>
    @switch($shape)
        @case('hero')
            <rect class="pb-t-fill" x="5" y="6" width="46" height="22" rx="3"/>
            <rect class="pb-t-ink" x="9" y="12" width="18" height="3" rx="1.5"/>
            <rect class="pb-t-ink2" x="9" y="18" width="11" height="4" rx="2"/>
            <circle class="pb-t-ink" cx="23" cy="33" r="1.6"/><circle class="pb-t-mute" cx="28" cy="33" r="1.6"/><circle class="pb-t-mute" cx="33" cy="33" r="1.6"/>
            @break
        @case('countdown')
            <rect class="pb-t-fill" x="5" y="7" width="46" height="26" rx="3"/>
            <rect class="pb-t-card" x="10" y="14" width="9" height="12" rx="2"/><rect class="pb-t-card" x="23.5" y="14" width="9" height="12" rx="2"/><rect class="pb-t-card" x="37" y="14" width="9" height="12" rx="2"/>
            <rect class="pb-t-ink" x="12" y="19" width="5" height="2" rx="1"/><rect class="pb-t-ink" x="25.5" y="19" width="5" height="2" rx="1"/><rect class="pb-t-ink" x="39" y="19" width="5" height="2" rx="1"/>
            @break
        @case('video')
            <rect class="pb-t-fill" x="5" y="6" width="46" height="28" rx="3"/>
            <circle class="pb-t-card" cx="28" cy="20" r="7"/>
            <path class="pb-t-ink" d="M26 16.5v7l6-3.5z"/>
            @break
        @case('products')
        @case('flash')
        @case('deal')
            @if($shape === 'deal')
                <rect class="pb-t-card" x="5" y="6" width="20" height="28" rx="3"/>
                <rect class="pb-t-fill" x="8" y="9" width="14" height="13" rx="2"/>
                <rect class="pb-t-ink" x="30" y="10" width="20" height="3" rx="1.5"/>
                <rect class="pb-t-mute" x="30" y="16" width="15" height="2.5" rx="1.25"/>
                <rect class="pb-t-ink2" x="30" y="25" width="12" height="5" rx="2.5"/>
            @else
                @if($shape === 'flash')
                    <path class="pb-t-ink2" d="M9 5l-3 6h3l-1.5 5 5-7h-3l1.5-4z"/>
                    <rect class="pb-t-ink" x="16" y="8" width="16" height="3" rx="1.5"/>
                @else
                    <rect class="pb-t-ink" x="5" y="6" width="18" height="3" rx="1.5"/>
                @endif
                @foreach([5, 19, 33] as $x)
                    <rect class="pb-t-card" x="{{ $x }}" y="14" width="12" height="20" rx="2"/>
                    <rect class="pb-t-fill" x="{{ $x + 2 }}" y="16" width="8" height="8" rx="1.5"/>
                    <rect class="pb-t-mute" x="{{ $x + 2 }}" y="27" width="8" height="2" rx="1"/>
                @endforeach
                <rect class="pb-t-card" x="47" y="14" width="6" height="20" rx="2"/>
            @endif
            @break
        @case('cols2')
            <rect class="pb-t-fill" x="5" y="8" width="22" height="24" rx="3"/><rect class="pb-t-fill" x="29" y="8" width="22" height="24" rx="3"/>
            @break
        @case('cols3')
            <rect class="pb-t-fill" x="5" y="10" width="14" height="20" rx="3"/><rect class="pb-t-fill" x="21" y="10" width="14" height="20" rx="3"/><rect class="pb-t-fill" x="37" y="10" width="14" height="20" rx="3"/>
            @break
        @case('cols4')
            @foreach([5, 17, 29, 41] as $x)
                <rect class="pb-t-fill" x="{{ $x }}" y="11" width="10" height="18" rx="2"/>
            @endforeach
            @break
        @case('slider')
            <rect class="pb-t-fill" x="9" y="9" width="12" height="22" rx="2"/><rect class="pb-t-fill" x="22.5" y="9" width="12" height="22" rx="2"/><rect class="pb-t-fill" x="36" y="9" width="12" height="22" rx="2"/>
            <path class="pb-t-line" d="M6 17l-2 3 2 3M50 17l2 3-2 3" fill="none"/>
            @break
        @case('banner')
            <rect class="pb-t-fill" x="5" y="11" width="46" height="18" rx="3"/>
            <rect class="pb-t-ink" x="9" y="16" width="16" height="3" rx="1.5"/><rect class="pb-t-ink2" x="9" y="22" width="9" height="3.5" rx="1.75"/>
            @break
        @case('tiles')
            <rect class="pb-t-fill" x="5" y="5" width="22" height="14" rx="2.5"/><rect class="pb-t-fill" x="29" y="5" width="22" height="14" rx="2.5"/>
            <rect class="pb-t-fill" x="5" y="21" width="22" height="14" rx="2.5"/><rect class="pb-t-fill" x="29" y="21" width="22" height="14" rx="2.5"/>
            <rect class="pb-t-ink2" x="8" y="8" width="8" height="3" rx="1.5"/>
            @break
        @case('pills')
            <rect class="pb-t-ink" x="5" y="9" width="16" height="2.5" rx="1.25"/>
            <rect class="pb-t-card" x="5" y="17" width="14" height="8" rx="4"/><rect class="pb-t-fill" x="21" y="17" width="12" height="8" rx="4"/><rect class="pb-t-card" x="35" y="17" width="16" height="8" rx="4"/>
            <rect class="pb-t-card" x="5" y="27" width="10" height="6" rx="3"/>
            @break
        @case('entries')
            @foreach([10, 22, 34, 46] as $cx)
                <circle class="pb-t-fill" cx="{{ $cx }}" cy="17" r="5"/>
                <rect class="pb-t-mute" x="{{ $cx - 4 }}" y="26" width="8" height="2" rx="1"/>
            @endforeach
            @break
        @case('brands')
            @foreach([5, 18, 31, 44] as $x)
                <rect class="pb-t-card" x="{{ $x }}" y="13" width="10" height="14" rx="2"/>
                <circle class="pb-t-fill" cx="{{ $x + 5 }}" cy="20" r="3"/>
            @endforeach
            @break
        @case('search')
            <rect class="pb-t-card" x="5" y="7" width="46" height="9" rx="4.5"/>
            <circle class="pb-t-line" cx="11" cy="11.5" r="2.2" fill="none"/>
            <rect class="pb-t-fill" x="5" y="21" width="14" height="6" rx="3"/><rect class="pb-t-fill" x="21" y="21" width="18" height="6" rx="3"/><rect class="pb-t-fill" x="5" y="29" width="20" height="6" rx="3"/>
            @break
        @case('text')
            <rect class="pb-t-ink" x="8" y="8" width="24" height="3.5" rx="1.75"/>
            <rect class="pb-t-mute" x="8" y="16" width="40" height="2.5" rx="1.25"/><rect class="pb-t-mute" x="8" y="21" width="36" height="2.5" rx="1.25"/>
            <rect class="pb-t-mute" x="8" y="26" width="40" height="2.5" rx="1.25"/><rect class="pb-t-mute" x="8" y="31" width="22" height="2.5" rx="1.25"/>
            @break
        @case('divider')
            <rect class="pb-t-mute" x="8" y="10" width="40" height="5" rx="2"/>
            <path class="pb-t-line" d="M6 20h44" stroke-dasharray="3 2"/>
            <rect class="pb-t-mute" x="8" y="25" width="40" height="5" rx="2"/>
            @break
        @case('newsletter')
            <rect class="pb-t-ink" x="14" y="8" width="28" height="3" rx="1.5"/>
            <rect class="pb-t-mute" x="18" y="14" width="20" height="2" rx="1"/>
            <rect class="pb-t-card" x="8" y="21" width="28" height="9" rx="3"/><rect class="pb-t-ink2" x="37" y="21" width="11" height="9" rx="3"/>
            @break
        @default
            <rect class="pb-t-fill" x="8" y="8" width="40" height="24" rx="3"/>
            <path class="pb-t-line" d="M8 8l40 24M48 8L8 32" fill="none"/>
    @endswitch
</svg>
