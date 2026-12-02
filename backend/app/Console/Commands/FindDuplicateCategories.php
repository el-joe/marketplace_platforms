<?php

namespace App\Console\Commands;

use App\Services\Catalog\CategoryMergeService;
use Illuminate\Console\Command;

/**
 * X-04: report-only list of categories whose normalized Arabic or English names match
 * («الجمال والعطور» twice, «البقالة» vs «البقالة والطعام» …), with product counts, so the admin
 * can pick the canonical one and merge the other with Admin → Categories → "Merge into…".
 */
class FindDuplicateCategories extends Command
{
    protected $signature = 'catalog:find-duplicate-categories';

    protected $description = 'List candidate duplicate categories (normalized AR/EN names) with product counts. Changes nothing.';

    public function handle(CategoryMergeService $merge): int
    {
        $groups = $merge->findDuplicates();

        if ($groups === []) {
            $this->info('No duplicate category names found.');

            return self::SUCCESS;
        }

        foreach ($groups as $group) {
            $this->line('');
            $this->comment('Name key: '.$group['key']);
            $this->table(
                ['ID', 'Name (EN)', 'Name (AR)', 'Slug', 'Parent', 'Products'],
                array_map(fn (array $category) => [
                    $category['id'], $category['name_en'], $category['name_ar'], $category['slug'], $category['parent'] ?? '—', $category['products'],
                ], $group['categories']),
            );
        }

        $this->info(count($groups).' candidate group(s). Merge them in Admin → Categories → "Merge into…".');

        return self::SUCCESS;
    }
}
