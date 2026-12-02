<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class PlacementBannerKind extends BlockKind
{
    /** Banner placement codes a placement_banner block may show (see HomeService::HOME_PLACEMENTS). */
    public const PLACEMENTS = ['homepage_hero', 'homepage_secondary_left', 'homepage_secondary_right', 'homepage_midpage'];

    /** Short names accepted in old/hand-written configs. */
    public const ALIASES = [
        'hero' => 'homepage_hero',
        'secondary' => 'homepage_secondary_left',
        'secondary_left' => 'homepage_secondary_left',
        'secondary_right' => 'homepage_secondary_right',
        'midpage' => 'homepage_midpage',
    ];

    public function code(): string
    {
        return 'placement_banner';
    }

    public function role(): string
    {
        return 'image';
    }

    public function icon(): string
    {
        return 'rectangle-group';
    }

    public function fields(): array
    {
        return [
            Field::select('placement', self::PLACEMENTS, 'placement')->default('homepage_midpage')->required(),
        ];
    }

    public static function placementCode(mixed $value): string
    {
        $value = (string) $value;

        return in_array($value, self::PLACEMENTS, true) ? $value : (self::ALIASES[$value] ?? 'homepage_midpage');
    }
}
