<?php

namespace App\Console\Commands;

use App\Enums\ClassifiedListingStatus;
use App\Models\ClassifiedListing;
use App\Services\ProductLink\ClassifiedShareLinkService;
use Illuminate\Console\Command;

/**
 * M2-22: re-issue classified barcodes as tracked storefront links (barcode_version 2). Idempotent: listings already
 * on version 2 are skipped unless --force. Old printed codes keep pointing at the backend page (untracked).
 */
class RegenerateClassifiedBarcodes extends Command
{
    protected $signature = 'classifieds:regenerate-barcodes {--force : Regenerate version-2 barcodes too}';

    protected $description = 'Regenerate classified listing barcodes as tracked storefront links (M2-22)';

    public function handle(ClassifiedShareLinkService $links): int
    {
        $count = 0;

        ClassifiedListing::query()
            ->whereIn('status', [ClassifiedListingStatus::Active->value, ClassifiedListingStatus::Paused->value])
            ->when(! $this->option('force'), fn ($q) => $q->where('barcode_version', '<', ClassifiedShareLinkService::BARCODE_VERSION))
            ->chunkById(100, function ($listings) use ($links, &$count) {
                foreach ($listings as $listing) {
                    try {
                        $links->generateBarcode($listing);
                        $count++;
                    } catch (\Throwable $e) {
                        report($e);
                        $this->warn("{$listing->listing_number}: {$e->getMessage()}");
                    }
                }
            });

        $this->info("Regenerated {$count} classified barcode(s).");

        return self::SUCCESS;
    }
}
