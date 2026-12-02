<?php

use App\Models\Banner;
use App\Models\Page;
use App\Services\Shared\PageCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Page Builder v2: a banner placement that no storefront placement lookup reads (`page_builder`).
 *
 *  1. adds the code to the `banners.placement_code` enum and to the placement definitions, so such
 *     banners stay editable in the Banners module and selectable in the page-builder banner picker;
 *  2. moves the default-home-preset side banners ("Home side banner (default)") that were created under
 *     `homepage_secondary_right` to it, so the demo art stops showing in `placement_banners.secondary_right`.
 *     Only banners the preset installer created are touched: same name, still on the old placement, and
 *     either holding the installer's copied image files or picked by a `hero_side_banner` section.
 *
 * Sorts before `convert_pages_to_page_builder_v2` on purpose: on a database that has not applied the
 * preset yet, the installer then files its banner under the new code straight away. Idempotent.
 */
return new class extends Migration
{
    private const CODE = 'page_builder';

    private const OLD_PLACEMENT = 'homepage_secondary_right';

    private const PRESET_BANNER_NAME = 'Home side banner (default)';

    public function up(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        $this->addEnumValue();
        $this->addDefinition();
        $this->movePresetBanners();
    }

    public function down(): void
    {
        // Data fix: nothing to undo. The extra enum value and definition are harmless to keep.
    }

    private function addEnumValue(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM banners WHERE Field = 'placement_code'");
        $type = (string) ($column->Type ?? '');

        if (! str_starts_with(strtolower($type), 'enum(')) {
            return;
        }

        preg_match_all("/'((?:[^']|'')*)'/", $type, $matches);
        $values = $matches[1];

        if (in_array(self::CODE, $values, true)) {
            return;
        }

        $list = implode(',', array_map(fn (string $value) => "'{$value}'", [...$values, self::CODE]));
        DB::statement("ALTER TABLE banners MODIFY COLUMN placement_code ENUM({$list}) NOT NULL");
    }

    private function addDefinition(): void
    {
        if (! Schema::hasTable('banner_placement_definitions')
            || DB::table('banner_placement_definitions')->where('code', self::CODE)->exists()) {
            return;
        }

        DB::table('banner_placement_definitions')->insert([
            'id' => (string) Str::uuid(),
            'code' => self::CODE,
            'name' => 'Page builder only (no placement)',
            'description' => 'Not shown in any fixed placement. Banners filed here appear only where a page-builder section picks them.',
            'width_px' => 1200,
            'height_px' => 600,
            'mobile_width_px' => 750,
            'mobile_height_px' => 400,
            'max_file_size_kb' => 512,
            'allowed_formats' => json_encode(['jpg', 'jpeg', 'png', 'webp', 'avif']),
            'device_restriction' => 'all',
            'max_simultaneous' => 100,
            'supports_vendor_ads' => 0,
            'base_rate_weekly' => 0,
            'is_active' => 1,
            'sort_order' => 210,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function movePresetBanners(): void
    {
        $candidates = DB::table('banners')
            ->where('name', self::PRESET_BANNER_NAME)
            ->where('placement_code', self::OLD_PLACEMENT)
            ->pluck('id')
            ->all();

        if ($candidates === []) {
            return;
        }

        // Evidence 1: the installer copies the default art to banners/{id}/{slot}_default.{ext}.
        $withInstallerFiles = DB::table('files')
            ->where('model_type', Banner::class)
            ->whereIn('model_id', $candidates)
            ->get(['model_id', 'path'])
            ->filter(fn ($file) => preg_match('#^banners/'.preg_quote((string) $file->model_id, '#').'/(desktop|mobile)_(en|ar)_default\.\w+$#', (string) $file->path) === 1)
            ->pluck('model_id')
            ->all();

        // Evidence 2: picked by the side slot of a hero_side_banner section (soft-deleted blocks count too).
        $pickedByPreset = [];
        $pageIds = [];

        if (Schema::hasColumn('page_blocks', 'slot_key') && Schema::hasColumn('page_sections', 'template_key')) {
            $blocks = DB::table('page_blocks')
                ->join('page_sections', 'page_sections.id', '=', 'page_blocks.section_id')
                ->where('page_blocks.block_type', 'full_banner')
                ->where('page_sections.template_key', 'hero_side_banner')
                ->get(['page_blocks.page_id', 'page_blocks.config']);

            foreach ($blocks as $block) {
                $bannerId = json_decode((string) $block->config, true)['banner_id'] ?? null;

                if (is_string($bannerId) && in_array($bannerId, $candidates, true)) {
                    $pickedByPreset[] = $bannerId;
                    $pageIds[] = $block->page_id;
                }
            }
        }

        $ids = array_values(array_unique([...$withInstallerFiles, ...$pickedByPreset]));

        if ($ids === []) {
            return;
        }

        $moved = DB::table('banners')
            ->whereIn('id', $ids)
            ->where('placement_code', self::OLD_PLACEMENT)
            ->update(['placement_code' => self::CODE, 'updated_at' => now()]);

        Log::info('page-builder v2: default side banners moved off the homepage_secondary_right placement', ['banners' => $moved]);

        foreach (Page::whereIn('id', array_unique($pageIds))->get() as $page) {
            try {
                app(PageCacheService::class)->bustPage($page);
            } catch (Throwable $e) {
                Log::warning('page-builder v2: page cache not busted after moving the side banner', ['page_id' => $page->id, 'error' => $e->getMessage()]);
            }
        }
    }
};
