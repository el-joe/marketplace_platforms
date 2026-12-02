<?php

namespace App\Services\Customer;

use App\Models\Country;
use App\Services\Ads\PlacementAdService;
use App\Services\Shared\PageBuilderService;

class HomeService
{
    public function __construct(
        private readonly PageBuilderService $pageBuilder,
        private readonly PlacementAdService $placementAds,
    ) {}

    /** Admin banner placements rendered on the storefront home page (key => placement code). */
    public const HOME_PLACEMENTS = [
        'hero' => 'homepage_hero',
        'secondary_left' => 'homepage_secondary_left',
        'secondary_right' => 'homepage_secondary_right',
        'midpage' => 'homepage_midpage',
    ];

    public function getHomeData(
        Country $country,
        string $deviceTarget = 'all',
        string $audience = 'guest',
    ): array {
        return [
            'page_builder' => $this->pageBuilder->resolve($country, 'home', null, $deviceTarget, $audience),
            'placement_banners' => $this->placementBanners($country),
            'meta' => [
                'country_code' => strtolower($country->iso_code_2),
                'currency' => $country->currency_code,
                'locale' => $country->default_locale ?? app()->getLocale(),
            ],
        ];
    }

    /**
     * Live banner (or paid ad) per home placement, resolved like every other placement:
     * schedule, country, audience, device targeting and the locale x device image fallbacks
     * (a device the banner does not target gets null images; `mobile_variant` carries a
     * different mobile winner). Never cached with the page-builder skeleton.
     *
     * @return array<string, array<string, mixed>|null>
     */
    private function placementBanners(Country $country): array
    {
        $request = request();
        $audience = auth('customer')->check() ? 'logged_in' : 'guest';
        $sessionId = $request?->header('X-Session-Id')
            ?? $request?->cookie('session_id')
            ?? ($request?->hasSession() ? $request->session()->getId() : null);

        return array_map(
            fn (string $code) => $this->placementAds->resolve($code, $country, $audience, $sessionId),
            self::HOME_PLACEMENTS,
        );
    }
}
