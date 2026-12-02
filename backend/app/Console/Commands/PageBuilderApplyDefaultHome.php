<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageBuilder\AdBookingConfirmationRequired;
use App\Services\PageBuilder\LegacySectionConverter;
use App\Services\PageBuilder\Presets\HomePresetInstaller;
use Illuminate\Console\Command;

/**
 * Page Builder v2 (docs/page-builder-v2/SPEC.md §6): build home pages from the default preset.
 * The previous content is snapshotted first ("Version history → restore" brings it back).
 */
class PageBuilderApplyDefaultHome extends Command
{
    protected $signature = 'page-builder:apply-default-home
        {--country=* : Limit to these country site codes (e.g. uae)}
        {--only-empty : Only home pages nobody curated (no sections, or only sections converted from loose blocks)}
        {--force : Also replace home pages that have curated sections, and cancel active paid-ad bookings on them}';

    protected $description = 'Reset home pages to the default page-builder preset';

    public function handle(HomePresetInstaller $installer, LegacySectionConverter $converter): int
    {
        $countries = array_filter((array) $this->option('country'));

        $pages = Page::query()
            ->where('page_type', 'home')
            ->when($countries !== [], fn ($query) => $query->whereHas('country', fn ($q) => $q->whereIn('site_code', $countries)))
            ->with('country:id,site_code')
            ->orderBy('created_at')
            ->get();

        $applied = 0;

        foreach ($pages as $page) {
            $label = "{$page->name} [".($page->country?->site_code ?? '-')."] {$page->id}";
            $uncurated = $installer->isUncurated($page);

            if (! $uncurated && ($this->option('only-empty') || ! $this->option('force'))) {
                $this->line('skip (has '.PageSection::where('page_id', $page->id)->count()." curated sections): {$label}");

                continue;
            }

            $admin = Admin::find($converter->actorId($page));
            if (! $admin) {
                $this->warn("skip (no admin to attribute the change to): {$label}");

                continue;
            }

            try {
                $installer->apply($page, $admin, (bool) $this->option('force'));
                $applied++;
                $this->info("default applied: {$label}");
            } catch (AdBookingConfirmationRequired $e) {
                $this->warn("skip ({$e->bookings->count()} active ad bookings; use --force): {$label}");
            }
        }

        $this->info("{$applied} of {$pages->count()} home page(s) reset to the default.");

        return self::SUCCESS;
    }
}
