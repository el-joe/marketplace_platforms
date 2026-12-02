<?php

namespace App\Services\Trash;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\TrashEntry;
use App\Services\ActivityLoggerService;
use App\Support\Money;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * M2-25: admin trash bin — records who deleted what, previews and performs restores (with "where it reappears",
 * conflicts and financial-risk warnings), and purges safe, unreferenced items after the retention period.
 */
class TrashService
{
    /** Guards checked (in order) to find who deleted an item. */
    private const ACTOR_GUARDS = ['admin', 'vendor', 'marketer', 'travel_agency', 'delivery', 'shipping_supervisor', 'customer'];

    public function __construct(
        private readonly TrashRegistry $registry,
        private readonly ActivityLoggerService $activity,
    ) {}

    public function retentionDays(): int
    {
        return max(0, (int) setting('trash_retention_days', 30));
    }

    // ── Model event hooks (never block the delete / restore itself) ──────────────────────────────────────────────

    public function recordDeleted(Model $model): void
    {
        try {
            $definition = $this->registry->definitionFor($model);
            if (! $definition || ! Schema::hasTable('trash_entries')) {
                return;
            }

            $existing = TrashEntry::open()->where('trashable_type', $model::class)->where('trashable_id', (string) $model->getKey())->exists();
            if ($existing) {
                return;
            }

            [$actorType, $actor] = $this->currentActor();
            $days = $this->retentionDays();

            $entry = TrashEntry::create([
                'trashable_type' => $model::class,
                'trashable_id' => (string) $model->getKey(),
                'type_key' => $definition['key'],
                'label' => Str::limit($this->labelFor($model), 250),
                'country_id' => $model->getAttribute('country_id'),
                'risk_class' => $definition['risk'],
                'deleted_by_type' => $actorType,
                'deleted_by_id' => $actor ? (string) $actor->getKey() : null,
                'deleted_by_name' => $actor ? ($actor->name ?? $actor->email ?? null) : null,
                'deleted_at' => $model->getAttribute('deleted_at') ?? now(),
                'purge_after' => $definition['risk'] === TrashEntry::RISK_SAFE && $days > 0 ? now()->addDays($days) : null,
                'snapshot' => $this->snapshotOf($model),
            ]);

            Cache::forget('nav.badge.trash_open_entries');
            $this->log($entry, 'trashed', $actor instanceof Model ? $actor : null);
            $this->announceMovedToTrash($entry);
        } catch (\Throwable $e) {
            Log::warning('Trash: could not record deleted item', ['model' => $model::class, 'id' => $model->getKey(), 'error' => $e->getMessage()]);
        }
    }

    public function recordRestored(Model $model): void
    {
        try {
            if (! $this->registry->definitionFor($model) || ! Schema::hasTable('trash_entries')) {
                return;
            }

            $entries = TrashEntry::open()->where('trashable_type', $model::class)->where('trashable_id', (string) $model->getKey())->get();
            [, $actor] = $this->currentActor();
            foreach ($entries as $entry) {
                $entry->update(['restored_at' => now(), 'restored_by_id' => $actor ? (string) $actor->getKey() : null]);
                $this->log($entry, 'restored', $actor instanceof Model ? $actor : null);
            }
            Cache::forget('nav.badge.trash_open_entries');
        } catch (\Throwable $e) {
            Log::warning('Trash: could not record restored item', ['model' => $model::class, 'id' => $model->getKey(), 'error' => $e->getMessage()]);
        }
    }

    public function recordPurged(Model $model): void
    {
        try {
            if (! $this->registry->definitionFor($model) || ! Schema::hasTable('trash_entries')) {
                return;
            }

            $entries = TrashEntry::open()->where('trashable_type', $model::class)->where('trashable_id', (string) $model->getKey())->get();
            [, $actor] = $this->currentActor();
            foreach ($entries as $entry) {
                $entry->update(['purged_at' => now()]);
                $this->log($entry, 'purged', $actor instanceof Model ? $actor : null);
            }
            Cache::forget('nav.badge.trash_open_entries');
        } catch (\Throwable $e) {
            Log::warning('Trash: could not record purged item', ['model' => $model::class, 'id' => $model->getKey(), 'error' => $e->getMessage()]);
        }
    }

    /** Entries opened during this request (for the "moved to trash" notice). */
    private static array $recordedThisRequest = [];

    public function movedToTrashMessage(TrashEntry $entry): string
    {
        $days = $this->retentionDays();

        return $entry->isCaution()
            ? __('admin.trash.moved_to_trash_caution')
            : ($days > 0 ? __('admin.trash.moved_to_trash', ['days' => $days]) : __('admin.trash.moved_to_trash_forever'));
    }

    private function announceMovedToTrash(TrashEntry $entry): void
    {
        if (app()->runningInConsole() || ! request()) {
            return;
        }
        self::$recordedThisRequest[] = $entry;

        // Redirect-based deletes: show it on the next page (admin layout renders `success`).
        if (! request()->expectsJson() && request()->hasSession()) {
            request()->session()->flash('trash_notice', $this->movedToTrashMessage($entry));
        }
    }

    /** JSON delete responses: put the "moved to trash" text in `message` so the admin toast shows it. */
    public function decorateJsonResponse(mixed $response): void
    {
        if (self::$recordedThisRequest === []) {
            return;
        }
        $entries = self::$recordedThisRequest;
        self::$recordedThisRequest = [];
        if (! $response instanceof JsonResponse || $response->getStatusCode() >= 400) {
            return;
        }
        $data = $response->getData(true);
        if (! is_array($data)) {
            return;
        }
        $data['message'] = $this->movedToTrashMessage(end($entries));
        $data['trash_entry_id'] = end($entries)->id;
        $response->setData($data);
    }

    // ── Restore ──────────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * What a restore will do, for the restore screen.
     *
     * @return array{model: ?Model, definition: ?array, location: array{label: string, url: ?string}, restore_as: array<string, mixed>, conflicts: array<int, array{column: string, columns: array<int, string>, value: mixed}>, blocked: ?string, warnings: array<int, string>, not_restored: ?string, financial: array<int, string>}
     */
    public function preview(TrashEntry $entry): array
    {
        $model = $entry->trashable();
        $definition = $this->registry->definitionFor($entry->trashable_type);
        $preview = [
            'model' => $model,
            'definition' => $definition,
            'location' => $this->locationFor($entry),
            'restore_as' => [],
            'conflicts' => [],
            'blocked' => null,
            'warnings' => [],
            'not_restored' => $definition['not_restored'] ?? null,
            'financial' => [],
        ];

        if (! $model || ! $definition) {
            $preview['blocked'] = __('admin.trash.blocked_missing');

            return $preview;
        }
        if (! $model->trashed()) {
            $preview['blocked'] = __('admin.trash.blocked_not_trashed');

            return $preview;
        }

        $preview['restore_as'] = $this->applicableRestoreAs($model, $definition['restore_as']);
        $preview['conflicts'] = $this->conflictsFor($model, $definition['unique']);

        if ($model instanceof Category && $model->parent_id && Category::onlyTrashed()->whereKey($model->parent_id)->exists()) {
            $preview['blocked'] = __('admin.trash.blocked_parent_trashed');
        }
        if ($model instanceof Product && $model->category_id && Category::onlyTrashed()->whereKey($model->category_id)->exists()) {
            $preview['warnings'][] = __('admin.trash.warning_product_category_trashed');
            $preview['restore_as']['status'] = 'draft';
        }
        if ($model instanceof Product) {
            $count = $this->cascadeVariantsQuery($model, $entry)->count();
            if ($count > 0) {
                $preview['warnings'][] = __('admin.trash.warning_variants_restored', ['count' => $count]);
            }
        }

        if ($entry->isCaution()) {
            $preview['financial'] = $this->financialNotes($model);
        }

        return $preview;
    }

    /**
     * Restore an item. $resolutions maps a conflicting column to its new value (e.g. ['slug' => 'beauty-2']).
     *
     * @param  array<string, string>  $resolutions
     *
     * @throws ValidationException when blocked or a conflict is not resolved
     */
    public function restore(TrashEntry $entry, Admin $admin, array $resolutions = []): Model
    {
        $preview = $this->preview($entry);
        if ($preview['blocked']) {
            throw ValidationException::withMessages(['restore' => $preview['blocked']]);
        }

        /** @var Model $model */
        $model = $preview['model'];
        $definition = $preview['definition'];

        foreach ($preview['conflicts'] as $conflict) {
            $value = trim((string) ($resolutions[$conflict['column']] ?? ''));
            if ($value === '' || $value === (string) $conflict['value']) {
                throw ValidationException::withMessages(['resolutions.'.$conflict['column'] => __('admin.trash.conflict_required', ['column' => $conflict['column']])]);
            }
            $model->setAttribute($conflict['column'], $value);
            if ($this->conflictsFor($model, [$conflict['columns']]) !== []) {
                throw ValidationException::withMessages(['resolutions.'.$conflict['column'] => __('admin.trash.conflict_still', ['value' => $value])]);
            }
        }

        DB::transaction(function () use ($model, $definition, $preview, $entry) {
            $model->restore();

            if ($preview['restore_as'] !== []) {
                $model->forceFill($preview['restore_as'])->save();
            } elseif ($model->isDirty()) {
                $model->save();
            }

            if ($model instanceof Product) {
                $this->cascadeVariantsQuery($model, $entry)->get()->each(fn (ProductVariant $v) => $v->restore());
            }

            if ($definition['after_restore']) {
                ($definition['after_restore'])($model);
            }
        });

        return $model;
    }

    // ── Purge ────────────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * Permanently delete a safe, unreferenced item. Returns false (and records why) when it must be kept.
     */
    public function purge(TrashEntry $entry, ?Admin $admin = null): bool
    {
        if (! $entry->isOpen()) {
            return false;
        }
        if ($entry->isCaution()) {
            $entry->update(['purge_skipped_reason' => 'caution']);

            return false;
        }

        $model = $entry->trashable();
        $definition = $this->registry->definitionFor($entry->trashable_type);
        if (! $model || ! $definition) {
            $entry->update(['purged_at' => now(), 'purge_skipped_reason' => 'missing']);

            return true;
        }

        if ($definition['references'] && ($definition['references'])($model)) {
            $entry->update(['purge_skipped_reason' => 'referenced']);

            return false;
        }

        try {
            DB::transaction(function () use ($model, $definition) {
                if ($definition['on_purge']) {
                    ($definition['on_purge'])($model);
                }
                $model->forceDelete();
            });
        } catch (QueryException $e) {
            $entry->update(['purge_skipped_reason' => 'referenced']);
            Log::info('Trash: purge skipped (database reference)', ['entry' => $entry->id, 'error' => $e->getMessage()]);

            return false;
        }

        // forceDeleted listener stamps purged_at; make sure even without it.
        $entry->refresh();
        if ($entry->purged_at === null) {
            $entry->update(['purged_at' => now()]);
        }

        return true;
    }

    /**
     * Purge every safe entry past its retention date. Idempotent; caution entries are never purged.
     *
     * @return array{purged: int, kept: int}
     */
    public function purgeExpired(bool $dryRun = false): array
    {
        $purged = 0;
        $kept = 0;

        TrashEntry::open()
            ->where('risk_class', TrashEntry::RISK_SAFE)
            ->whereNotNull('purge_after')
            ->where('purge_after', '<=', now())
            ->orderBy('purge_after')
            ->chunkById(100, function ($entries) use (&$purged, &$kept, $dryRun) {
                foreach ($entries as $entry) {
                    if ($dryRun) {
                        $purged++;

                        continue;
                    }
                    $this->purge($entry) ? $purged++ : $kept++;
                }
            });

        return ['purged' => $purged, 'kept' => $kept];
    }

    /**
     * Change the retention period and recompute purge dates of open safe entries. A shorter period never purges
     * sooner than 24 hours after the change.
     */
    public function updateRetention(int $days, ?Admin $admin = null): void
    {
        $days = max(0, $days);
        Setting::set('trash_retention_days', $days, $admin?->id);
        Cache::forget('settings:general');

        $floor = now()->addDay();
        TrashEntry::open()->where('risk_class', TrashEntry::RISK_SAFE)->chunkById(200, function ($entries) use ($days, $floor) {
            foreach ($entries as $entry) {
                $purgeAfter = $days === 0 ? null : ($entry->deleted_at ?? now())->copy()->addDays($days);
                if ($purgeAfter && $purgeAfter->lt($floor)) {
                    $purgeAfter = $floor;
                }
                $entry->update(['purge_after' => $purgeAfter]);
            }
        });

        $this->activity->log(
            description: 'Trash retention changed to '.$days.' days',
            causer: $admin,
            properties: ['days' => $days],
            logName: 'trash',
            event: 'settings',
        );
    }

    // ── Helpers ──────────────────────────────────────────────────────────────────────────────────────────────────

    /** @return array{label: string, url: ?string} */
    public function locationFor(TrashEntry $entry): array
    {
        $definition = $this->registry->definitionFor($entry->trashable_type);
        $route = $definition['route'] ?? null;

        return [
            'label' => __('admin.trash.location_'.$entry->type_key),
            'url' => $route && Route::has($route) ? route($route) : null,
        ];
    }

    public function labelFor(Model $model): string
    {
        foreach (['name_en', 'title_en', 'name', 'title', 'question_en', 'card_name_en', 'code', 'slug'] as $column) {
            $value = $model->getAttribute($column);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        $product = null;
        if (method_exists($model, 'productVariant')) {
            $product = $model->productVariant()->withTrashed()->first()?->product()->withTrashed()->first();
        }
        $definition = $this->registry->definitionFor($model);
        $prefix = __('admin.trash.type_'.($definition['key'] ?? 'item'));

        return $product ? $prefix.' — '.($product->name_en ?? $product->name_ar) : $prefix.' #'.Str::limit((string) $model->getKey(), 8, '');
    }

    /** @return array{0: ?string, 1: ?Authenticatable} */
    private function currentActor(): array
    {
        foreach (self::ACTOR_GUARDS as $guard) {
            try {
                $user = Auth::guard($guard)->user();
            } catch (\Throwable) {
                $user = null;
            }
            if ($user) {
                return [$guard, $user];
            }
        }

        return [app()->runningInConsole() ? 'system' : null, null];
    }

    /** @return array<string, mixed> */
    private function snapshotOf(Model $model): array
    {
        return collect($model->attributesToArray())
            ->reject(fn ($v) => is_array($v) && count($v) > 20)
            ->map(fn ($v) => is_string($v) ? Str::limit($v, 300) : $v)
            ->all();
    }

    /** @return array<string, mixed> */
    private function applicableRestoreAs(Model $model, array $restoreAs): array
    {
        $table = $model->getTable();

        return collect($restoreAs)->filter(fn ($v, string $column) => Schema::hasColumn($table, $column))->all();
    }

    /**
     * Unique values of this item that another live row now uses.
     *
     * @param  array<int, string|array<int, string>>  $uniqueSets
     * @return array<int, array{column: string, columns: array<int, string>, value: mixed}>
     */
    private function conflictsFor(Model $model, array $uniqueSets): array
    {
        $conflicts = [];
        foreach ($uniqueSets as $set) {
            $columns = (array) $set;
            $query = $model->newQuery()->whereKeyNot($model->getKey());
            foreach ($columns as $column) {
                $value = $model->getAttribute($column);
                $value === null ? $query->whereNull($column) : $query->where($column, $value);
            }
            $editable = collect($columns)->first(fn ($c) => ! str_ends_with($c, '_id')) ?? $columns[0];
            if ($model->getAttribute($editable) !== null && $query->exists()) {
                $conflicts[] = ['column' => $editable, 'columns' => $columns, 'value' => $model->getAttribute($editable)];
            }
        }

        return $conflicts;
    }

    private function cascadeVariantsQuery(Product $product, TrashEntry $entry): Builder
    {
        $deletedAt = $product->deleted_at ?? $entry->deleted_at ?? now();

        return ProductVariant::onlyTrashed()
            ->where('product_id', $product->id)
            ->whereBetween('deleted_at', [$deletedAt->copy()->subMinutes(2), $deletedAt->copy()->addMinutes(2)]);
    }

    /** @return array<int, string> */
    private function financialNotes(Model $model): array
    {
        $notes = [__('admin.trash.financial_generic')];
        $currency = $model->getAttribute('currency_code') ?? $model->getAttribute('currency') ?? '';

        if ($model->getAttribute('amount') !== null) {
            $notes[] = __('admin.trash.financial_value', ['amount' => Money::format($model->getAttribute('amount')), 'currency' => $currency]);
        }
        if ($model->getAttribute('price') !== null) {
            $notes[] = __('admin.trash.financial_price', ['amount' => Money::format($model->getAttribute('price')), 'currency' => $currency]);
        }
        foreach (['max_commission_budget', 'budget', 'marketing_fee_total'] as $column) {
            if ($model->getAttribute($column) !== null && (float) $model->getAttribute($column) > 0) {
                $notes[] = __('admin.trash.financial_budget', ['amount' => Money::format($model->getAttribute($column)), 'currency' => $currency]);
                break;
            }
        }
        if ($model->getAttribute('valid_until')) {
            $notes[] = __('admin.trash.financial_validity', ['date' => (string) $model->getAttribute('valid_until')]);
        }

        return $notes;
    }

    private function log(TrashEntry $entry, string $event, ?Model $causer): void
    {
        $this->activity->log(
            description: 'Trash: '.$entry->type_key.' '.$event.' — '.$entry->label,
            subject: $entry,
            causer: $causer,
            properties: [
                'trashable_type' => $entry->trashable_type,
                'trashable_id' => $entry->trashable_id,
                'label' => $entry->label,
                'risk_class' => $entry->risk_class,
                'subject_display_name' => $entry->label,
            ],
            logName: 'trash',
            event: $event,
        );
    }
}
