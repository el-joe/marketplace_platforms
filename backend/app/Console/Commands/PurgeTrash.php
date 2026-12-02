<?php

namespace App\Console\Commands;

use App\Services\Trash\TrashService;
use Illuminate\Console\Command;

/**
 * M2-25: permanently deletes trash-bin items past the retention period (Settings → General → trash_retention_days).
 * Only safe, unreferenced items are purged; caution (money / third-party) items and referenced ones are kept with a
 * reason. Idempotent; scheduled hourly.
 */
class PurgeTrash extends Command
{
    protected $signature = 'trash:purge {--dry-run : Only report how many items would be purged}';

    protected $description = 'Permanently delete safe trash-bin items past the retention period';

    public function handle(TrashService $trash): int
    {
        $result = $trash->purgeExpired((bool) $this->option('dry-run'));

        $this->info(($this->option('dry-run') ? '[dry-run] would purge ' : 'Purged ').$result['purged'].' item(s); kept '.$result['kept'].'.');

        return self::SUCCESS;
    }
}
