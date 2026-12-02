<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Services\PageBuilder\LegacySectionConverter;
use Illuminate\Console\Command;

/**
 * Page Builder v2 (docs/page-builder-v2/SPEC.md §5): turn pre-v2 sections and loose blocks into
 * template-managed sections. Idempotent; never deletes content; writes a "Before v2 conversion"
 * revision per changed page.
 */
class PageBuilderConvertLegacy extends Command
{
    protected $signature = 'page-builder:convert-legacy
        {--page= : Convert only this page id}
        {--dry-run : Report what would change without writing anything}';

    protected $description = 'Convert legacy page-builder sections and loose blocks to v2 template sections';

    public function handle(LegacySectionConverter $converter): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $pages = Page::withTrashed()
            ->when($this->option('page'), fn ($query, $id) => $query->whereKey($id))
            ->orderBy('created_at')
            ->get();

        if ($pages->isEmpty()) {
            $this->warn('No pages found.');

            return self::SUCCESS;
        }

        $rows = [];
        $changed = 0;

        foreach ($pages as $page) {
            $report = $converter->convertPage($page, null, $dryRun);

            if (! $report['changed']) {
                continue;
            }

            $changed++;
            $rows[] = [$page->id, $report['page'], $report['converted'], $report['split'], $report['legacy'], $report['loose'], $report['hidden']];

            if ($this->output->isVerbose()) {
                foreach ($report['sections'] as $section) {
                    $this->line("  {$section['action']}: {$section['section']} → {$section['template']}");
                }
            }
        }

        if ($rows !== []) {
            $this->table(['Page id', 'Page', 'Sections', 'Split', 'Legacy', 'From loose blocks', 'Hidden'], $rows);
        }

        $this->info(($dryRun ? '[dry run] ' : '').$changed.' of '.$pages->count().' page(s) '.($dryRun ? 'would be converted.' : 'converted.'));

        return self::SUCCESS;
    }
}
