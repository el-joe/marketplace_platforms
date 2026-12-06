<?php

namespace App\Services\PageBuilder\Presets;

/**
 * The default home page (SPEC §6): an ordered list of template instances with bilingual demo copy.
 *
 * Special keys understood by HomePresetInstaller:
 *  - item `@image`: key of a default image (resources/page-builder/defaults/manifest.json); the installer
 *    fills the item's image field for both languages (and the mobile variant when the manifest has one).
 *  - slot `images`: config image field name => default image key (config-level images such as the phone mock-up).
 *  - slot `banner`: a Banners-module banner to create for a `full_banner` slot.
 *  - slot `auto`: `brands` (active brands with a logo) or `products` (best-selling products), picked at install time.
 */
class HomePagePreset
{
    public const KEY = 'home_default';

    /**
     * A link to a real category, looked up by slug / English name at install time (HomePresetInstaller);
     * stays empty when no such category exists, so the editor sets it and the section reads "incomplete".
     *
     * @return array{'@category': list<string>}
     */
    private static function category(string ...$needles): array
    {
        return ['@category' => $needles];
    }

    /** Caption colours: white on dark art, deep teal on the light / yellow art (trio-2, mosaic-2, side banner). */
    private const LIGHT_TEXT = '#ffffff';

    private const DARK_TEXT = '#0d3d45';

    private const VIEW_ALL = ['cta_label_en' => 'View all', 'cta_label_ar' => 'عرض الكل'];

    /**
     * @return list<array{template: string, name?: array{en: string, ar: string}, settings?: array<string, mixed>, background_color?: string, slots?: array<string, array<string, mixed>>}>
     */
    public function sections(): array
    {
        return [
            $this->hero(),
            $this->quickEntries(),
            [
                'template' => 'category_circles',
                'settings' => ['title_en' => 'Shop by category', 'title_ar' => 'تسوّق حسب الفئة'] + self::VIEW_ALL + ['cta_url' => '/category'],
                'slots' => ['categories' => ['config' => ['max_items' => 12]]],
            ],
            $this->dealsCluster(),
            [
                'template' => 'flash_sale',
                'settings' => [
                    'title_en' => 'Flash Sale', 'title_ar' => 'عروض خاطفة',
                    'subtitle_en' => 'Weekend price drops · limited stock', 'subtitle_ar' => 'تخفيضات نهاية الأسبوع · كمية محدودة',
                ] + self::VIEW_ALL + ['cta_url' => '/deals'],
            ],
            $this->bannerTrio(),
            $this->products('product_carousel', 'best_sellers', 'Best sellers', 'الأكثر مبيعاً', [
                'subtitle_en' => 'Picked for you from top-rated stores', 'subtitle_ar' => 'مختارة لك من أفضل المتاجر',
            ]),
            $this->categoryCards(),
            [
                'template' => 'product_spotlight',
                'name' => ['en' => 'New arrivals', 'ar' => 'وصل حديثاً'],
                'settings' => [
                    'title_en' => 'New arrivals', 'title_ar' => 'وصل حديثاً',
                    'subtitle_en' => 'Added in the last 7 days', 'subtitle_ar' => 'أضيفت خلال آخر 7 أيام',
                ] + self::VIEW_ALL + ['cta_url' => '/category'],
                'slots' => [
                    'banner' => ['items' => [[
                        '@image' => 'spotlight',
                        'badge_label_en' => 'JUST IN', 'badge_label_ar' => 'وصل للتو',
                        'title_en' => 'New arrivals', 'title_ar' => 'وصل حديثاً',
                        'subtitle_en' => 'Fresh drops added every day', 'subtitle_ar' => 'منتجات جديدة تضاف كل يوم',
                        'cta_label_en' => 'Explore new', 'cta_label_ar' => 'اكتشف الجديد',
                        'link_url' => '/category', 'text_color' => self::LIGHT_TEXT, 'text_position' => 'left',
                    ]]],
                    'products' => ['config' => ['source' => 'new_arrivals', 'max_products' => 10]],
                ],
            ],
            [
                'template' => 'placement_banner',
                'name' => ['en' => 'Mid-page placement banner', 'ar' => 'بانر منتصف الصفحة'],
                'slots' => ['placement' => ['config' => ['placement' => 'homepage_midpage']]],
            ],
            $this->mosaic(),
            $this->products('product_carousel', 'top_rated', 'Top rated', 'الأعلى تقييماً', ['heading_style' => 'ribbon']),
            [
                'template' => 'brand_strip',
                'settings' => ['title_en' => 'Top brands', 'title_ar' => 'أشهر الماركات'] + self::VIEW_ALL + ['cta_url' => '/category'],
                'slots' => ['brands' => ['config' => ['max_items' => 8], 'auto' => 'brands']],
            ],
            [
                'template' => 'featured_marketers',
                'settings' => [
                    'title_en' => 'Celebrity stores', 'title_ar' => 'متاجر المشاهير',
                    'subtitle_en' => 'Shop the picks of creators you follow', 'subtitle_ar' => 'تسوّق اختيارات صنّاع المحتوى الذين تتابعهم',
                ] + self::VIEW_ALL + ['cta_url' => '/marketers'],
            ],
            [
                'template' => 'classifieds_showcase',
                'settings' => [
                    'title_en' => 'Classifieds', 'title_ar' => 'الإعلانات المبوبة',
                    'subtitle_en' => 'Fresh listings near you', 'subtitle_ar' => 'إعلانات جديدة بالقرب منك',
                ] + self::VIEW_ALL + ['cta_url' => '/classified'],
            ],
            $this->moreReasons(),
            $this->products('product_grid', 'trending', 'Trending now', 'الرائج الآن', [
                'subtitle_en' => 'What shoppers are adding to cart this week', 'subtitle_ar' => 'ما يضيفه المتسوقون إلى السلة هذا الأسبوع',
            ]),
            [
                'template' => 'value_props',
                'slots' => ['props' => ['items' => [
                    ['icon' => 'truck', 'title_en' => 'Fast delivery', 'title_ar' => 'توصيل سريع', 'text_en' => 'Same and next day in major cities', 'text_ar' => 'في نفس اليوم أو اليوم التالي بالمدن الرئيسية'],
                    ['icon' => 'shield-check', 'title_en' => 'Secure payment', 'title_ar' => 'دفع آمن', 'text_en' => 'Cards, wallets and cash on delivery', 'text_ar' => 'بطاقات ومحافظ ودفع عند الاستلام'],
                    ['icon' => 'arrow-path', 'title_en' => 'Easy returns', 'title_ar' => 'إرجاع سهل', 'text_en' => '15-day hassle-free returns', 'text_ar' => 'إرجاع خلال 15 يوماً بلا تعقيد'],
                    ['icon' => 'check-badge', 'title_en' => 'Genuine products', 'title_ar' => 'منتجات أصلية', 'text_en' => '100% authentic from verified sellers', 'text_ar' => 'أصلية 100% من بائعين موثّقين'],
                ]]],
            ],
            [
                'template' => 'app_download',
                'slots' => ['app' => [
                    'config' => [
                        'badge_label_en' => 'NAWY APP', 'badge_label_ar' => 'تطبيق ناوي',
                        'title_en' => 'Shop faster on the app', 'title_ar' => 'تسوّق أسرع عبر التطبيق',
                        'subtitle_en' => 'App-only deals, live order tracking and one-tap reorder.',
                        'subtitle_ar' => 'عروض حصرية للتطبيق وتتبّع مباشر للطلبات وإعادة الطلب بضغطة.',
                        'background_color' => '#11535F',
                    ],
                    'images' => ['phone_mockup' => 'app-phone'],
                ]],
            ],
            [
                'template' => 'newsletter',
                'slots' => ['form' => ['config' => [
                    'title_en' => 'Get the best deals first', 'title_ar' => 'كن أول من يعرف أفضل العروض',
                    'subtitle_en' => 'Join 250,000 shoppers. One email a week, no spam.',
                    'subtitle_ar' => 'انضم إلى 250,000 متسوق. رسالة واحدة أسبوعياً بلا إزعاج.',
                ]]],
            ],
        ];
    }

    /**
     * Keys of every default image the preset references (for the designer / completeness checks).
     *
     * @return list<string>
     */
    public function imageKeys(): array
    {
        $keys = [];

        foreach ($this->sections() as $section) {
            foreach ($section['slots'] ?? [] as $slot) {
                foreach ($slot['items'] ?? [] as $item) {
                    if (isset($item['@image'])) {
                        $keys[] = $item['@image'];
                    }
                }
                foreach ($slot['images'] ?? [] as $key) {
                    $keys[] = $key;
                }
                if (isset($slot['banner']['@image'])) {
                    $keys[] = $slot['banner']['@image'];
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @return array<string, mixed>
     */
    private function hero(): array
    {
        $slide = fn (string $image, array $copy, string|array $url): array => [
            '@image' => $image,
            'badge_label_en' => $copy['badge'][0] ?? null, 'badge_label_ar' => $copy['badge'][1] ?? null,
            'title_en' => $copy['title'][0], 'title_ar' => $copy['title'][1],
            'subtitle_en' => $copy['subtitle'][0], 'subtitle_ar' => $copy['subtitle'][1],
            'cta_label_en' => $copy['cta'][0], 'cta_label_ar' => $copy['cta'][1],
            'cta_url' => $url,
            'text_color' => self::LIGHT_TEXT, 'text_position' => 'left', 'overlay_opacity' => 0,
        ];

        return [
            'template' => 'hero_side_banner',
            'name' => ['en' => 'Hero', 'ar' => 'الواجهة الرئيسية'],
            'slots' => [
                'slider' => ['items' => [
                    $slide('hero-1', [
                        'badge' => ['MEGA ELECTRONICS SALE', 'تخفيضات الإلكترونيات الكبرى'],
                        'title' => ['Up to 50% off top tech', 'خصم حتى 50% على أفضل الأجهزة'],
                        'subtitle' => ['Laptops, audio and wearables. Free delivery today.', 'لابتوبات وسماعات وساعات ذكية. توصيل مجاني اليوم.'],
                        'cta' => ['Shop the sale', 'تسوّق العروض'],
                    ], '/deals'),
                    $slide('hero-2', [
                        'title' => ['The new season is here', 'الموسم الجديد وصل'],
                        'subtitle' => ['Bags, sneakers and accessories you will love.', 'حقائب وأحذية رياضية وإكسسوارات ستعجبك.'],
                        'cta' => ['Shop now', 'تسوّق الآن'],
                    ], self::category('fashion', 'womens-fashion', 'mens-fashion')),
                    $slide('hero-3', [
                        'title' => ['Everything for your home', 'كل ما يحتاجه منزلك'],
                        'subtitle' => ['Kitchen and home essentials, delivered to your door.', 'مستلزمات المطبخ والمنزل تصلك إلى باب بيتك.'],
                        'cta' => ['Shop now', 'تسوّق الآن'],
                    ], self::category('home', 'home-kitchen', 'home-furniture')),
                ]],
                'banner' => [
                    // The copy lives on the block (it overrides the banner's own), so a reset refreshes it
                    // even when the country's default banner already exists.
                    'config' => [
                        'badge_label_en' => 'FRAGRANCE WEEK', 'badge_label_ar' => 'أسبوع العطور',
                        'title_en' => 'Fragrance deals', 'title_ar' => 'عروض العطور',
                        'subtitle_en' => 'Perfumes, oud and gift sets', 'subtitle_ar' => 'عطور وعود وأطقم هدايا',
                        'cta_label_en' => 'Shop beauty', 'cta_label_ar' => 'تسوّق الجمال',
                        'text_color' => self::DARK_TEXT, 'text_position' => 'left',
                    ],
                    'banner' => [
                        '@image' => 'side-banner',
                        'name' => 'Home side banner (default)',
                        'title_en' => 'Fragrance deals', 'title_ar' => 'عروض العطور',
                        'subtitle_en' => 'Perfumes, oud and gift sets', 'subtitle_ar' => 'عطور وعود وأطقم هدايا',
                        'cta_label_en' => 'Shop beauty', 'cta_label_ar' => 'تسوّق الجمال',
                        'cta_url' => '/deals',
                    ],
                ],
            ],
        ];
    }

    /**
     * Four entry tiles in the design's order; the fourth is a custom link to the deals page.
     *
     * @return array<string, mixed>
     */
    private function quickEntries(): array
    {
        $entry = fn (string $key, string $icon, array $title, array $subtitle, array $extra = []): array => [
            'key' => $key, 'is_visible' => 1, 'icon' => $icon,
            'title_en' => $title[0], 'title_ar' => $title[1],
            'subtitle_en' => $subtitle[0], 'subtitle_ar' => $subtitle[1],
            'image_url_en' => '', 'image_url_ar' => '', 'link_override' => '',
        ] + $extra;

        return [
            'template' => 'quick_entries',
            'slots' => ['entries' => ['items' => [
                $entry('celebrity_stores', 'store', ['Celebrity stores', 'متاجر المشاهير'], ['Shop what the stars love', 'تسوّق ما يحبه النجوم']),
                $entry('global_categories', 'globe', ['Global store', 'المتجر العالمي'], ['Brands from around the world', 'ماركات من حول العالم']),
                $entry('classifieds', 'tag', ['Classifieds', 'الإعلانات المبوبة'], ['Buy and sell near you', 'بِع واشترِ بالقرب منك']),
                $entry('custom', 'clock', ["Today's deals", 'عروض اليوم'], ['New offers every morning', 'عروض جديدة كل صباح'], ['link_url' => '/deals']),
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dealsCluster(): array
    {
        $tile = fn (string $image, array $label, array $offer, bool $cta = false): array => [
            '@image' => $image,
            'label_en' => $label[0], 'label_ar' => $label[1],
            'badge_label_en' => $offer[0], 'badge_label_ar' => $offer[1],
            'link_url' => '/deals',
        ] + ($cta ? ['cta_label_en' => 'Shop now', 'cta_label_ar' => 'تسوّق الآن'] : []);

        return [
            'template' => 'deals_cluster',
            'name' => ['en' => 'Deals', 'ar' => 'العروض'],
            'slots' => [
                'left' => [
                    'config' => ['title_en' => 'In focus', 'title_ar' => 'في دائرة الضوء'],
                    'items' => [
                        $tile('cluster-1', ['Headphones', 'سماعات'], ['Up to 40% off', 'خصم حتى 40%']),
                        $tile('cluster-2', ['Sneakers', 'أحذية رياضية'], ['Special prices', 'أسعار مميزة']),
                        $tile('cluster-3', ['Fragrance', 'عطور'], ['Up to 50% off', 'خصم حتى 50%']),
                        $tile('cluster-4', ['Blenders', 'خلاطات'], ['Special prices', 'أسعار مميزة']),
                    ],
                ],
                'center' => [
                    'config' => ['title_en' => 'Mega deals', 'title_ar' => 'عروض ميجا', 'view_all_url' => '/deals', 'ends_in_days' => 7],
                    'auto' => 'products',
                ],
                'right' => [
                    'config' => ['title_en' => 'Top picks', 'title_ar' => 'اختياراتنا لك'],
                    'items' => [
                        $tile('cluster-5', ['Smartwatches', 'ساعات ذكية'], ['Up to 35% off', 'خصم حتى 35%'], true),
                        $tile('cluster-6', ['Backpacks', 'حقائب ظهر'], ['Special prices', 'أسعار مميزة'], true),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bannerTrio(): array
    {
        $tile = fn (string $image, array $title, array $subtitle, array $cta, string $color, array $link): array => [
            '@image' => $image,
            'title_en' => $title[0], 'title_ar' => $title[1],
            'subtitle_en' => $subtitle[0], 'subtitle_ar' => $subtitle[1],
            'cta_label_en' => $cta[0], 'cta_label_ar' => $cta[1],
            'link_url' => $link, 'text_color' => $color, 'text_position' => 'left',
        ];

        return [
            'template' => 'banner_trio',
            'name' => ['en' => 'Featured offers', 'ar' => 'عروض مميزة'],
            'slots' => ['tiles' => ['items' => [
                $tile('trio-1', ['Latest mobiles', 'أحدث الجوالات'], ['Top brands, great prices', 'أفضل الماركات بأسعار مميزة'], ['Shop now', 'تسوّق الآن'], self::LIGHT_TEXT, self::category('mobiles', 'mobile-phones', 'phones')),
                $tile('trio-2', ['Fresh grocery', 'بقالة طازجة'], ['Delivered in 60 minutes', 'توصيل خلال 60 دقيقة'], ['Order now', 'اطلب الآن'], self::DARK_TEXT, self::category('grocery', 'groceries', 'supermarket')),
                $tile('trio-3', ['Sports & fitness', 'الرياضة واللياقة'], ['Gear up for less', 'تجهّز بأقل الأسعار'], ['Shop sports', 'تسوّق الرياضة'], self::LIGHT_TEXT, self::category('sports', 'sports-fitness', 'sports-outdoors')),
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryCards(): array
    {
        $card = fn (string $prefix, string $en, string $ar, array $labels): array => [
            'config' => [
                'title_en' => $en, 'title_ar' => $ar,
                'cta_label_en' => 'See more', 'cta_label_ar' => 'شاهد المزيد', 'cta_url' => '/category',
            ],
            'items' => array_map(fn (int $i): array => [
                '@image' => "{$prefix}-".($i + 1),
                'label_en' => $labels[$i][0], 'label_ar' => $labels[$i][1],
                'link_url' => self::category($labels[$i][0]),
            ], [0, 1, 2, 3]),
        ];

        return [
            'template' => 'category_quad_cards',
            'name' => ['en' => 'Category cards', 'ar' => 'بطاقات الفئات'],
            'slots' => [
                'card_1' => $card('cat-electronics', 'Top electronics', 'أفضل الإلكترونيات', [['Mobiles', 'الجوالات'], ['Laptops', 'لابتوبات'], ['Audio', 'سماعات'], ['Speakers', 'مكبرات صوت']]),
                'card_2' => $card('cat-fashion', 'Fashion picks', 'مختارات الأزياء', [['Sneakers', 'أحذية رياضية'], ['Handbags', 'حقائب يد'], ['Shirts', 'قمصان'], ['Sunglasses', 'نظارات شمسية']]),
                'card_3' => $card('cat-home', 'Home refresh', 'تجديد المنزل', [['Armchairs', 'كراسي'], ['Lighting', 'إضاءة'], ['Cookware', 'أواني الطهي'], ['Cushions', 'وسائد']]),
                'card_4' => $card('cat-beauty', 'Beauty edit', 'مختارات الجمال', [['Fragrance', 'عطور'], ['Makeup', 'مكياج'], ['Skincare', 'العناية بالبشرة'], ['Hair care', 'العناية بالشعر']]),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mosaic(): array
    {
        $tile = fn (string $image, array $title, array $subtitle, array $cta, string $color, array $link, array $badge = []): array => [
            '@image' => $image,
            'badge_label_en' => $badge[0] ?? null, 'badge_label_ar' => $badge[1] ?? null,
            'title_en' => $title[0], 'title_ar' => $title[1],
            'subtitle_en' => $subtitle[0], 'subtitle_ar' => $subtitle[1],
            'cta_label_en' => $cta[0], 'cta_label_ar' => $cta[1],
            'link_url' => $link, 'text_color' => $color, 'text_position' => 'left',
        ];

        return [
            'template' => 'featured_mosaic',
            'name' => ['en' => 'Featured collections', 'ar' => 'مجموعات مميزة'],
            'slots' => ['tiles' => ['items' => [
                $tile('mosaic-1', ['Furniture & decor', 'الأثاث والديكور'], ['Sofas, lighting and rugs up to 35% off', 'كنب وإضاءة وسجاد بخصم حتى 35%'], ['Shop home', 'تسوّق المنزل'], self::LIGHT_TEXT, self::category('furniture', 'furniture-decor', 'home'), ['HOME MAKEOVER', 'جدّد منزلك']),
                $tile('mosaic-2', ['Toys & kids', 'الألعاب والأطفال'], ['Play more for less', 'متعة أكثر بسعر أقل'], ['Shop toys', 'تسوّق الألعاب'], self::DARK_TEXT, self::category('toys', 'toys-kids', 'toys-games')),
                $tile('mosaic-3', ['Watches & accessories', 'الساعات والإكسسوارات'], ['Up to 60% off', 'خصم حتى 60%'], ['Shop now', 'تسوّق الآن'], self::LIGHT_TEXT, self::category('watches', 'watches-accessories', 'accessories')),
            ]]],
        ];
    }

    /**
     * Four image tiles; the template puts the caption under the image, so no text colour.
     *
     * @return array<string, mixed>
     */
    private function moreReasons(): array
    {
        $tile = fn (string $image, array $title, array $subtitle, ?string $url): array => [
            '@image' => $image,
            'title_en' => $title[0], 'title_ar' => $title[1],
            'subtitle_en' => $subtitle[0], 'subtitle_ar' => $subtitle[1],
            'link_url' => $url,
        ];

        return [
            'template' => 'banner_quad',
            'name' => ['en' => 'More reasons to shop', 'ar' => 'أسباب أكثر للتسوّق'],
            'settings' => ['title_en' => 'More reasons to shop', 'title_ar' => 'أسباب أكثر للتسوّق'],
            'slots' => ['tiles' => ['items' => [
                $tile('quad-1', ['Free delivery', 'توصيل مجاني'], ['On eligible orders', 'على الطلبات المؤهلة'], null),
                $tile('quad-2', ['Cash on delivery', 'الدفع عند الاستلام'], ['Pay when it arrives', 'ادفع عند وصول طلبك'], null),
                $tile('quad-3', ['Easy returns', 'إرجاع سهل'], ['15 days, no questions', 'خلال 15 يوماً بلا أسئلة'], null),
                $tile('quad-4', ['Global store', 'المتجر العالمي'], ['Shop the world, delivered', 'تسوّق من العالم ويصلك'], '/category?scope=global'),
            ]]],
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function products(string $template, string $source, string $en, string $ar, array $settings = []): array
    {
        return [
            'template' => $template,
            'name' => ['en' => $en, 'ar' => $ar],
            'settings' => ['title_en' => $en, 'title_ar' => $ar] + self::VIEW_ALL + ['cta_url' => '/category'] + $settings,
            'slots' => ['products' => ['config' => ['source' => $source, 'max_products' => 12]]],
        ];
    }
}
