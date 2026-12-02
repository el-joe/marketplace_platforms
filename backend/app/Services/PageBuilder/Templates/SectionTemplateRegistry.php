<?php

namespace App\Services\PageBuilder\Templates;

use InvalidArgumentException;

/**
 * Catalogue of section templates (SPEC §2/§3). Adding a template = one class + one line here
 * (+ the storefront component and lang keys). No database change.
 */
class SectionTemplateRegistry
{
    /** @var list<class-string<SectionTemplate>> */
    public const TEMPLATES = [
        // Hero
        HeroFullTemplate::class,
        HeroSideBannerTemplate::class,
        HeroSideStackTemplate::class,
        HeroCardsOverlayTemplate::class,
        // Banners & tiles
        BannerFullTemplate::class,
        BannerSplitTemplate::class,
        BannerDuoTemplate::class,
        BannerTrioTemplate::class,
        BannerQuadTemplate::class,
        FeaturedMosaicTemplate::class,
        ImageCarouselTemplate::class,
        // Products & deals
        ProductCarouselTemplate::class,
        ProductGridTemplate::class,
        ProductSpotlightTemplate::class,
        FlashSaleTemplate::class,
        DealsClusterTemplate::class,
        MegaDealsTemplate::class,
        DealOfDayTemplate::class,
        // Discovery
        CategoryCirclesTemplate::class,
        CategoryQuadCardsTemplate::class,
        BrandStripTemplate::class,
        QuickEntriesTemplate::class,
        SearchTrendsTemplate::class,
        // Engagement & content
        CountdownBannerTemplate::class,
        VideoSpotlightTemplate::class,
        RichTextTemplate::class,
        NewsletterTemplate::class,
        ValuePropsTemplate::class,
        AppDownloadTemplate::class,
        DividerTemplate::class,
        // Marketplace
        FeaturedMarketersTemplate::class,
        ClassifiedsShowcaseTemplate::class,
        PlacementBannerTemplate::class,
        // Legacy (never shown in the library)
        LegacyStackTemplate::class,
        LegacyColumnsTemplate::class,
    ];

    /** @var array<string, SectionTemplate>|null */
    private ?array $templates = null;

    /**
     * @return array<string, SectionTemplate> keyed by template key, in catalogue order
     */
    public function all(): array
    {
        if ($this->templates === null) {
            $this->templates = [];
            foreach (self::TEMPLATES as $class) {
                $template = new $class;
                $this->templates[$template->key()] = $template;
            }
        }

        return $this->templates;
    }

    /**
     * Templates an admin can add, grouped by category.
     *
     * @return array<string, list<SectionTemplate>>
     */
    public function library(?string $pageType = null): array
    {
        $grouped = [];
        foreach ($this->all() as $template) {
            if ($template->isLegacy() || ($pageType !== null && ! $template->allowsPageType($pageType))) {
                continue;
            }
            $grouped[$template->category()][] = $template;
        }

        return $grouped;
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    public function get(string $key): SectionTemplate
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unknown section template [{$key}].");
    }

    public function find(?string $key): ?SectionTemplate
    {
        return $key === null ? null : ($this->all()[$key] ?? null);
    }
}
