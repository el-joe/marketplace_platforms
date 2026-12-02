<?php

namespace App\Services\PageBuilder\Kinds;

/**
 * Catalogue of block kinds, keyed by block_type code.
 */
class BlockKindRegistry
{
    /** @var list<class-string<BlockKind>> */
    public const KINDS = [
        HeroSliderKind::class,
        FullBannerKind::class,
        AdImages2ColKind::class,
        AdImages3ColKind::class,
        AdImages4ColKind::class,
        ImageSliderKind::class,
        PromoTilesKind::class,
        ProductRowKind::class,
        FlashSaleKind::class,
        MegaDealsKind::class,
        DealOfDayKind::class,
        CategoryPillsKind::class,
        BrandStripKind::class,
        QuickEntriesKind::class,
        SearchTrendsKind::class,
        CountdownTimerKind::class,
        CountdownDealKind::class,
        VideoBannerKind::class,
        TextBlockKind::class,
        NewsletterSignupKind::class,
        ValuePropsKind::class,
        AppDownloadBannerKind::class,
        DividerKind::class,
        FeaturedMarketersKind::class,
        ClassifiedShowcaseKind::class,
        PlacementBannerKind::class,
        SponsoredGridKind::class,
    ];

    /** @var array<string, BlockKind>|null */
    private ?array $kinds = null;

    /**
     * @return array<string, BlockKind>
     */
    public function all(): array
    {
        if ($this->kinds === null) {
            $this->kinds = [];
            foreach (self::KINDS as $class) {
                $kind = new $class;
                $this->kinds[$kind->code()] = $kind;
            }
        }

        return $this->kinds;
    }

    public function has(string $code): bool
    {
        return isset($this->all()[$code]);
    }

    public function find(string $code): ?BlockKind
    {
        return $this->all()[$code] ?? null;
    }

    /**
     * The kind of a block type, or a schema-less fallback for unknown types.
     */
    public function get(string $code): BlockKind
    {
        return $this->all()[$code] ?? new GenericKind($code);
    }
}
