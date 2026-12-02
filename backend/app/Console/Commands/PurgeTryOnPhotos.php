<?php

namespace App\Console\Commands;

use App\Models\VirtualTryonSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Privacy retention for virtual try-on: deletes customer photos and result images older than
 * the `tryon_retention_hours` admin setting (Settings → Customers, default 24) from the private disk and clears their paths.
 * The session rows stay for usage/credit reporting. Safe to run repeatedly.
 */
class PurgeTryOnPhotos extends Command
{
    protected $signature = 'tryon:purge {--dry-run : Only report how many sessions would be purged}';

    protected $description = 'Delete virtual try-on customer photos and results past the retention period';

    public function handle(): int
    {
        $hours = max(1, (int) setting('tryon_retention_hours', 24));
        $cutoff = now()->subHours($hours);
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('private');
        $purged = 0;

        VirtualTryonSession::query()
            ->where('created_at', '<', $cutoff)
            ->where(fn ($q) => $q->whereNotNull('customer_photo_path')->orWhere('result_image_path', 'like', 'tryon/%'))
            ->chunkById(200, function ($sessions) use ($disk, $dryRun, &$purged) {
                foreach ($sessions as $session) {
                    $purged++;

                    if ($dryRun) {
                        continue;
                    }

                    foreach ([$session->customer_photo_path, $session->result_image_path] as $path) {
                        if ($path && str_starts_with($path, 'tryon/')) {
                            $disk->delete($path);
                        }
                    }

                    $session->forceFill([
                        'customer_photo_path' => null,
                        'result_image_path' => str_starts_with((string) $session->result_image_path, 'tryon/') ? null : $session->result_image_path,
                        'purged_at' => now(),
                    ])->save();
                }
            });

        $this->info(($dryRun ? '[dry-run] Would purge ' : 'Purged ')."{$purged} try-on session(s) older than {$hours}h.");

        return self::SUCCESS;
    }
}
