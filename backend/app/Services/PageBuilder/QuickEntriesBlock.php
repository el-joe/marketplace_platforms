<?php

namespace App\Services\PageBuilder;

use App\Models\Category;
use App\Models\Country;
use App\Models\Marketer;
use App\Services\Customer\ClassifiedSectionService;
use Illuminate\Support\Facades\DB;

/**
 * M1-07: page-builder block `quick_entries` — big homepage entry tiles for Celebrity stores
 * (/marketers), Global categories (/category?scope=global) and Classifieds (/classified), plus
 * optional custom tiles. Each tile can be hidden, retitled (AR/EN) and given an image by the
 * admin; a standard tile whose destination has nothing in the country is dropped automatically.
 */
class QuickEntriesBlock
{
    public const CODE = 'quick_entries';

    public const MAX_ITEMS = 8;

    public const STANDARD_KEYS = ['celebrity_stores', 'global_categories', 'classifieds'];

    /** Icons an entry may show instead of the one its key implies (storefront glyph names). */
    public const ICONS = ['store', 'globe', 'tag', 'clock', 'bolt', 'gift', 'star', 'heart'];

    /** Storefront paths (the storefront adds the /{country}-{locale} prefix). */
    private const HREFS = [
        'celebrity_stores' => '/marketers',
        'global_categories' => '/category?scope=global',
        'classifieds' => '/classified',
    ];

    /**
     * The config new blocks start with (also stored on the block_types row).
     *
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'title_en' => '',
            'title_ar' => '',
            'items' => [
                ['key' => 'celebrity_stores', 'is_visible' => 1, 'title_en' => 'Celebrity stores', 'title_ar' => 'متاجر المشاهير', 'image_url_en' => '', 'image_url_ar' => '', 'link_override' => ''],
                ['key' => 'global_categories', 'is_visible' => 1, 'title_en' => 'Global', 'title_ar' => 'عالمي', 'image_url_en' => '', 'image_url_ar' => '', 'link_override' => ''],
                ['key' => 'classifieds', 'is_visible' => 1, 'title_en' => 'Classifieds', 'title_ar' => 'الإعلانات المبوبة', 'image_url_en' => '', 'image_url_ar' => '', 'link_override' => ''],
            ],
        ];
    }

    /**
     * Validation rules for the admin config save.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $link = ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https://)#'];

        return [
            'config.items' => ['nullable', 'array', 'max:'.self::MAX_ITEMS],
            'config.items.*.key' => ['required', 'string', 'in:'.implode(',', [...self::STANDARD_KEYS, 'custom'])],
            'config.items.*.title_en' => ['nullable', 'string', 'max:60'],
            'config.items.*.title_ar' => ['nullable', 'string', 'max:60'],
            'config.items.*.alt_text_en' => ['nullable', 'string', 'max:120'],
            'config.items.*.alt_text_ar' => ['nullable', 'string', 'max:120'],
            'config.items.*.link_override' => $link,
            'config.items.*.link_url' => $link,
        ];
    }

    /**
     * Storefront payload: `{title, entries: [{key, title, href, image_url, subtitle, icon}]}`, visible tiles only.
     *
     * @param  array<string, mixed>  $config
     * @return array{title: array{ar: ?string, en: ?string}, entries: list<array<string, mixed>>}
     */
    public function resolve(array $config, Country $country): array
    {
        $items = collect(array_values((array) ($config['items'] ?? [])))
            ->take(self::MAX_ITEMS)
            ->filter(fn ($item) => is_array($item) && filter_var($item['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN))
            ->map(fn (array $item) => $this->resolveItem($item, $country))
            ->filter()
            ->values()
            ->all();

        return [
            'title' => ['ar' => ($config['title_ar'] ?? null) ?: null, 'en' => ($config['title_en'] ?? null) ?: null],
            'entries' => $items,
        ];
    }

    /**
     * Standard tiles whose destination is empty in this country (shown as a warning in the editor).
     *
     * @return list<string>
     */
    public function unavailableKeys(Country $country): array
    {
        return array_values(array_filter(self::STANDARD_KEYS, fn (string $key) => ! $this->isAvailable($key, $country)));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function resolveItem(array $item, Country $country): ?array
    {
        $key = (string) ($item['key'] ?? '');
        $isStandard = in_array($key, self::STANDARD_KEYS, true);

        if (! $isStandard && $key !== 'custom') {
            return null; // unknown or removed key in an old config
        }

        $override = self::safeLink($item['link_override'] ?? null);
        $href = $isStandard ? ($override ?? self::HREFS[$key]) : self::safeLink($item['link_url'] ?? $item['link_override'] ?? null);

        if ($href === null || ($isStandard && ! $this->isAvailable($key, $country))) {
            return null;
        }

        $titleEn = trim((string) ($item['title_en'] ?? ''));
        $titleAr = trim((string) ($item['title_ar'] ?? ''));
        $imageEn = trim((string) ($item['image_url_en'] ?? ''));
        $imageAr = trim((string) ($item['image_url_ar'] ?? ''));
        $subtitleEn = trim((string) ($item['subtitle_en'] ?? ''));
        $subtitleAr = trim((string) ($item['subtitle_ar'] ?? ''));
        $altEn = trim((string) ($item['alt_text_en'] ?? ''));
        $altAr = trim((string) ($item['alt_text_ar'] ?? ''));
        $icon = (string) ($item['icon'] ?? '');

        return [
            'key' => $key,
            // One language missing falls back to the other rather than an empty tile.
            'title' => ['en' => $titleEn ?: $titleAr, 'ar' => $titleAr ?: $titleEn],
            'href' => $href,
            'image_url' => ['en' => ($imageEn ?: $imageAr) ?: null, 'ar' => ($imageAr ?: $imageEn) ?: null],
            'subtitle' => ['en' => ($subtitleEn ?: $subtitleAr) ?: null, 'ar' => ($subtitleAr ?: $subtitleEn) ?: null],
            'icon' => in_array($icon, self::ICONS, true) ? $icon : null,
            'alt' => ['en' => ($altEn ?: $altAr) ?: null, 'ar' => ($altAr ?: $altEn) ?: null],
        ];
    }

    private function isAvailable(string $key, Country $country): bool
    {
        return match ($key) {
            'global_categories' => Category::query()->where('is_active', true)->where('is_visible', true)->where('in_global', true)->exists(),
            'classifieds' => app(ClassifiedSectionService::class)->tree($country)->isNotEmpty(),
            'celebrity_stores' => Marketer::storefrontEnabled() && DB::table('marketers')->exists(),
            default => true,
        };
    }

    /**
     * A relative storefront path ("/marketers") or an https URL; anything else is dropped.
     */
    public static function safeLink(mixed $link): ?string
    {
        $link = trim((string) $link);

        return $link !== '' && preg_match('#^(/(?!/)|https://)#', $link) ? $link : null;
    }
}
