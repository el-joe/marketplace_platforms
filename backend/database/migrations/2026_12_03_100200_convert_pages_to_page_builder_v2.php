<?php

use App\Models\Admin;
use App\Models\Page;
use App\Services\PageBuilder\AdBookingConfirmationRequired;
use App\Services\PageBuilder\LegacySectionConverter;
use App\Services\PageBuilder\Presets\HomePresetInstaller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Page Builder v2 data conversion (docs/page-builder-v2/SPEC.md §5 + §6), run once on deploy:
 *
 *  1. every page: legacy sections / loose blocks → template-managed sections
 *     (same as `php artisan page-builder:convert-legacy`; idempotent, deletes nothing, writes a
 *     "Before v2 conversion" revision per changed page);
 *  2. home pages that had NO real sections before the conversion get the default home preset
 *     (same as `php artisan page-builder:apply-default-home --only-empty`; the replaced content is in
 *     the page's version history). Home pages with curated sections are converted in place only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasColumn('page_sections', 'template_key') || ! Page::withTrashed()->exists()) {
            return;
        }

        $converter = app(LegacySectionConverter::class);
        $installer = app(HomePresetInstaller::class);

        foreach (Page::withTrashed()->orderBy('created_at')->get() as $page) {
            $report = $converter->convertPage($page);

            if ($report['changed']) {
                Log::info('page-builder v2: page converted', array_diff_key($report, ['sections' => true]));
            }
        }

        foreach (Page::where('page_type', 'home')->orderBy('created_at')->get() as $page) {
            if (! $installer->isUncurated($page)) {
                continue;
            }

            $admin = Admin::find($converter->actorId($page));
            if (! $admin) {
                continue;
            }

            try {
                $installer->apply($page, $admin);
                Log::info('page-builder v2: default home preset applied', ['page_id' => $page->id]);
            } catch (AdBookingConfirmationRequired $e) {
                // Paid ads are booked on this page: leave it converted in place for the owner to reset.
                Log::warning('page-builder v2: default home preset skipped (active ad bookings)', ['page_id' => $page->id]);
            }
        }
    }

    public function down(): void
    {
        // Data conversion: nothing to undo here. Each changed page has a "Before v2 conversion" /
        // "Before reset to default" revision that restores its previous content.
    }
};
