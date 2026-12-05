<?php

namespace App\Console\Commands;

use App\Models\TrashEntry;
use App\Services\Trash\TrashRegistry;
use App\Services\Trash\TrashService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * M2-25: opens trash entries for rows that were already soft-deleted before the trash bin existed. The actor is
 * unknown ("system") and purge_after = now + retention, so nothing is purged right away.
 */
class BackfillTrash extends Command
{
    protected $signature = 'trash:backfill';

    protected $description = 'Create trash-bin entries for items soft-deleted before the trash bin existed';

    public function handle(TrashRegistry $registry, TrashService $trash): int
    {
        $created = 0;
        $days = $trash->retentionDays();

        foreach ($registry->types() as $class => $definition) {
            if (! method_exists($class, 'bootSoftDeletes')) {
                continue;
            }

            $class::onlyTrashed()->chunkById(200, function ($models) use ($definition, $trash, $days, &$created) {
                foreach ($models as $model) {
                    /** @var Model $model */
                    $exists = TrashEntry::where('trashable_type', $model::class)->where('trashable_id', (string) $model->getKey())->exists();
                    if ($exists) {
                        continue;
                    }

                    TrashEntry::create([
                        'trashable_type' => $model::class,
                        'trashable_id' => (string) $model->getKey(),
                        'type_key' => $definition['key'],
                        'label' => Str::limit($trash->labelFor($model), 250),
                        'country_id' => $model->getAttribute('country_id'),
                        'risk_class' => $definition['risk'],
                        'deleted_by_type' => 'system',
                        'deleted_at' => $model->getAttribute('deleted_at'),
                        'purge_after' => $definition['risk'] === TrashEntry::RISK_SAFE && $days > 0 ? $this->purgeAfter($model, $days) : null,
                    ]);
                    $created++;
                }
            });
        }

        $this->info("Created {$created} trash entr(y/ies).");

        return self::SUCCESS;
    }

    /**
     * Retention counts from the real deletion date (like TrashService::updateRetention), never less than 24 hours
     * from now, so an old deletion does not show a full retention period it does not really have.
     */
    private function purgeAfter(Model $model, int $days): Carbon
    {
        $deletedAt = $model->getAttribute('deleted_at');
        $purgeAfter = ($deletedAt ? Carbon::parse($deletedAt) : now())->copy()->addDays($days);

        return $purgeAfter->max(now()->addDay());
    }
}
