<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Home pages installed from the preset before it resolved real categories link every themed banner
 * ("Latest mobiles", "Furniture & decor", ...) to the generic /category page. Point each one at the
 * category it advertises, found by slug / English name like HomePresetInstaller::categoryPath().
 * A banner whose category does not exist keeps its link (it stays clickable on live pages).
 */
return new class extends Migration
{
    /** @var array<string, list<string>> banner title (EN) => category slugs / names to look for */
    private const TARGETS = [
        'Latest mobiles' => ['mobiles', 'mobile-phones', 'phones'],
        'Fresh grocery' => ['grocery', 'groceries', 'supermarket'],
        'Fresh groceries' => ['grocery', 'groceries', 'supermarket'],
        'Sports & fitness' => ['sports', 'sports-fitness', 'sports-outdoors'],
        'Furniture & decor' => ['furniture', 'furniture-decor', 'home'],
        'Refresh your home' => ['furniture', 'furniture-decor', 'home'],
        'Toys & kids' => ['toys', 'toys-kids', 'toys-games'],
        'Watches & accessories' => ['watches', 'watches-accessories', 'accessories'],
    ];

    public function up(): void
    {
        foreach (self::TARGETS as $title => $needles) {
            $slug = DB::table('categories')
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereIn(DB::raw('LOWER(slug)'), $needles)->orWhereIn(DB::raw('LOWER(name_en)'), $needles))
                ->orderBy('sort_order')
                ->value('slug');

            if ($slug) {
                DB::table('ad_image_items')
                    ->where('link_url', '/category')
                    ->where('title_en', $title)
                    ->update(['link_url' => '/'.ltrim((string) $slug, '/')]);
            }
        }
    }

    public function down(): void
    {
        // Not reverted: /category was the wrong target.
    }
};
