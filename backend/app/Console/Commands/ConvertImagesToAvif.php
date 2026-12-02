<?php

namespace App\Console\Commands;

use App\Services\Media\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Converts every existing admin/partner-managed image to AVIF with the same pipeline new uploads use
 * (App\Services\Media\ImageOptimizer: resize per type, strip metadata, Admin → Settings quality).
 *
 * Safe on live data:
 *  - the original file is never touched during conversion; the DB row is switched to the new .avif in a
 *    transaction only after the AVIF is written and verified (and only if the row still points at the
 *    original, so a concurrent admin edit wins);
 *  - JSON/HTML columns that embed the old path (page-builder blocks + revisions, section backgrounds,
 *    blog/help/static/ad-support bodies, order-item snapshots) are rewritten in the same transaction;
 *  - every conversion is recorded in `image_conversions`, so re-runs skip finished work (idempotent,
 *    resumable after Ctrl+C) and `--delete-originals` removes only originals that are verifiably replaced.
 *
 * Not converted on purpose: og/social share images (crawlers cannot read AVIF), SVG, animated GIF/WebP,
 * customer uploads (reviews, try-on, support tickets, classifieds) and documents/videos.
 *
 * Recommended order: --dry-run → convert (optionally --only=… --limit=… first) → check the storefront →
 * --delete-originals --dry-run → --delete-originals.
 */
class ConvertImagesToAvif extends Command
{
    protected $signature = 'images:convert-avif
        {--dry-run : List what would be converted/deleted without writing anything}
        {--only=* : Limit to these source keys (repeatable or comma separated); see --list}
        {--chunk=100 : Rows read per batch}
        {--limit=0 : Stop after converting this many files (0 = no limit)}
        {--delete-originals : Instead of converting, delete originals that were already converted and verified}
        {--force : Skip the confirmation prompt (for --delete-originals)}
        {--list : Show the source keys and exit}';

    protected $description = 'Convert and optimize existing admin/partner images to AVIF (resumable, keeps originals until --delete-originals)';

    /** files.file_type groups (customer uploads such as review photos — file_type "image" — are excluded). */
    private const FILE_TYPE_GROUPS = [
        'category' => ['category_image', 'classified_category_image', 'custom_page_image'],
        'banner' => ['banner_%', 'slide_%', 'section_background', 'ad_desktop%', 'ad_mobile%', 'ad_app%'],
        'page_builder' => ['promo_tile', 'ad_image', 'video_poster'],
        'content' => ['static_page_image', 'blog_post_image', 'help_center_article_image', 'ad_support_article_image'],
    ];

    /**
     * Plain path columns: key => [table, column, image type, extra columns to update (column => 'mime'|'size'|'ext'), disk column].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3?: array<string, string>, 4?: string}>
     */
    private const COLUMN_SOURCES = [
        'product' => ['product_images', 'path', 'product', ['mime_type' => 'mime', 'size_bytes' => 'size'], 'disk'],
        'brand' => ['brands', 'logo_media_id', 'brand'],
        'attribute_swatch' => ['attribute_values', 'swatch_image_path', 'icon'],
        'blog_featured' => ['blog_posts', 'featured_image_path', 'content'],
        'blog_category' => ['blog_categories', 'cover_image_path', 'content'],
        'card_offer' => ['cart_card_offers', 'card_image_path', 'content'],
        'gift_card' => ['gift_card_batches', 'image_path', 'content'],
        'voucher' => ['vouchers', 'image_path', 'content'],
        'size_guide' => ['size_guides', 'image_path', 'content'],
        'product_size_guide' => ['products', 'size_guide_image', 'content'],
        'live_stream' => ['live_streams', 'thumbnail_path', 'content'],
        'warranty_plan' => ['warranty_plans', 'image_path', 'content'],
        'packaging' => ['packaging_supplies', 'image_path', 'content'],
        'portal_content' => ['portal_contents', 'value_url', 'content'],
        'payment_gateway' => ['payment_gateways', 'image', 'icon'],
        'shipping_company' => ['shipping_companies', 'logo_path', 'icon'],
        'shipping_method' => ['shipping_methods', 'badge_image_path', 'icon'],
        'app_context' => ['app_contexts', 'icon_path', 'icon'],
        'currency' => ['currencies', 'symbol_image', 'icon'],
        'footer_icon' => ['footer_links', 'icon_path', 'icon'],
    ];

    /** Columns that may embed a converted path inside JSON/HTML: [table, column]. */
    private const CONTENT_REFERENCES = [
        ['page_blocks', 'config'],
        ['page_block_revisions', 'config_snapshot'],
        ['page_revisions', 'blocks_snapshot'],
        ['page_revisions', 'sections_snapshot'],
        ['page_sections', 'background_image_url'],
        ['page_sections', 'background_image_url_en'],
        ['page_sections', 'background_image_url_ar'],
        ['blog_posts', 'body_en'],
        ['blog_posts', 'body_ar'],
        ['help_center_articles', 'body'],
        ['help_center_articles', 'body_en'],
        ['help_center_articles', 'body_ar'],
        ['static_pages', 'content_en'],
        ['static_pages', 'content_ar'],
        ['ad_support_articles', 'body'],
        ['ad_support_articles', 'body_en'],
        ['ad_support_articles', 'body_ar'],
    ];

    /** Product image URLs are frozen into order snapshots (order history thumbnails). */
    private const PRODUCT_REFERENCES = [
        ['order_items', 'product_snapshot'],
    ];

    /** @var array{converted: int, reused: int, already: int, skipped: int, missing: int, failed: int, bytes_before: int, bytes_after: int} */
    private array $stats = ['converted' => 0, 'reused' => 0, 'already' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0, 'bytes_before' => 0, 'bytes_after' => 0];

    private int $limit = 0;

    public function __construct(private readonly ImageOptimizer $optimizer)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $sourceKeys = array_merge(array_keys(self::FILE_TYPE_GROUPS), array_keys(self::COLUMN_SOURCES));

        if ($this->option('list')) {
            $this->line('Source keys: '.implode(', ', $sourceKeys));

            return self::SUCCESS;
        }

        if (! Schema::hasTable('image_conversions') || ! Schema::hasColumn('image_conversions', 'original_path')) {
            $this->error('Run `php artisan migrate` first (image_conversions ledger is missing).');

            return self::FAILURE;
        }

        $only = collect((array) $this->option('only'))
            ->flatMap(fn ($value) => explode(',', (string) $value))
            ->map(fn ($value) => trim($value))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $unknown = array_diff($only, $sourceKeys);

        if ($unknown !== []) {
            $this->error('Unknown --only key(s): '.implode(', ', $unknown).'. Valid: '.implode(', ', $sourceKeys));

            return self::FAILURE;
        }

        $selected = $only === [] ? $sourceKeys : $only;

        return $this->option('delete-originals') ? $this->deleteOriginals($selected) : $this->convert($selected);
    }

    /** @param  list<string>  $selected */
    private function convert(array $selected): int
    {
        if (! $this->option('dry-run') && $this->optimizer->encoderFormat() !== 'avif') {
            $this->error('This server cannot encode AVIF (needs Imagick with AVIF/libheif or GD with imageavif). Nothing converted.');

            return self::FAILURE;
        }

        $this->limit = max(0, (int) $this->option('limit'));
        $chunk = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');

        $this->info(($dryRun ? '[dry run] ' : '').'Converting to AVIF at quality '.$this->optimizer->quality().' — sources: '.implode(', ', $selected));

        foreach ($selected as $key) {
            if ($this->limitReached()) {
                break;
            }

            if (isset(self::FILE_TYPE_GROUPS[$key])) {
                $this->convertFilesGroup($key, $chunk, $dryRun);
            } else {
                $this->convertColumnSource($key, $chunk, $dryRun);
            }
        }

        $this->printSummary($dryRun);

        return $this->stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function convertFilesGroup(string $group, int $chunk, bool $dryRun): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        $type = match ($group) {
            'category' => 'category',
            'banner' => 'banner',
            default => 'content',
        };

        $query = DB::table('files')
            ->where('storage_type', 'public')
            ->where('path', 'not like', '%.avif')
            ->where(function ($q) use ($group) {
                foreach (self::FILE_TYPE_GROUPS[$group] as $pattern) {
                    str_contains($pattern, '%') ? $q->orWhere('file_type', 'like', $pattern) : $q->orWhere('file_type', $pattern);
                }
            });

        $this->line("<comment>{$group}</comment> (files): ".(clone $query)->count().' candidate row(s)');

        $query->select(['id', 'path', 'key'])->chunkById($chunk, function ($rows) use ($group, $type, $dryRun) {
            foreach ($rows as $row) {
                if ($this->limitReached()) {
                    return false;
                }

                $this->processImage($group, 'public', (string) $row->path, $type, $dryRun, function (string $newPath, int $size) use ($row) {
                    $update = ['path' => $newPath, 'mime_type' => 'image/avif', 'extension' => 'avif', 'size' => $size, 'updated_at' => now()];

                    if ($row->key === $row->path) {
                        $update['key'] = $newPath;
                    }

                    return DB::table('files')->where('id', $row->id)->where('path', $row->path)->update($update);
                }, self::CONTENT_REFERENCES);
            }

            return true;
        });
    }

    private function convertColumnSource(string $key, int $chunk, bool $dryRun): void
    {
        $definition = self::COLUMN_SOURCES[$key];
        [$table, $column, $type] = $definition;
        $extra = $definition[3] ?? [];
        $diskColumn = $definition[4] ?? null;

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || ! Schema::hasColumn($table, 'id')) {
            $this->line("<comment>{$key}</comment>: table/column not present, skipped");

            return;
        }

        $hasUpdatedAt = Schema::hasColumn($table, 'updated_at');

        // Only relative paths on our own disk: absolute "/images/…" assets and external URLs are left alone.
        $query = DB::table($table)
            ->whereNotNull($column)
            ->where($column, 'like', '%/%')
            ->where($column, 'not like', 'http%')
            ->where($column, 'not like', '/%')
            ->where($column, 'not like', '%.avif');

        $this->line("<comment>{$key}</comment> ({$table}.{$column}): ".(clone $query)->count().' candidate row(s)');

        $columns = array_values(array_filter(['id', $column, $diskColumn]));
        $references = $key === 'product' ? self::PRODUCT_REFERENCES : self::CONTENT_REFERENCES;

        $query->select($columns)->chunkById($chunk, function ($rows) use ($key, $table, $column, $type, $extra, $diskColumn, $dryRun, $references, $hasUpdatedAt) {
            foreach ($rows as $row) {
                if ($this->limitReached()) {
                    return false;
                }

                $disk = $diskColumn ? ($row->{$diskColumn} ?: 'public') : 'public';
                $oldPath = (string) $row->{$column};

                $this->processImage($key, $disk, $oldPath, $type, $dryRun, function (string $newPath, int $size) use ($table, $column, $row, $oldPath, $extra, $hasUpdatedAt) {
                    $update = [$column => $newPath];

                    foreach ($extra as $extraColumn => $kind) {
                        $update[$extraColumn] = match ($kind) {
                            'mime' => 'image/avif',
                            'size' => $size,
                            'ext' => 'avif',
                        };
                    }

                    if ($hasUpdatedAt) {
                        $update['updated_at'] = now();
                    }

                    return DB::table($table)->where('id', $row->id)->where($column, $oldPath)->update($update);
                }, $references);
            }

            return true;
        });
    }

    /**
     * Convert one stored file (or reuse an earlier conversion of the same path) and point the row at it.
     *
     * @param  callable(string, int): int  $updateRow  returns affected rows
     * @param  list<array{0: string, 1: string}>  $references
     */
    private function processImage(string $source, string $disk, string $oldPath, string $type, bool $dryRun, callable $updateRow, array $references): void
    {
        $storage = Storage::disk($disk);

        $existing = DB::table('image_conversions')
            ->where('disk', $disk)
            ->where('original_path', $oldPath)
            ->orderByDesc('id')
            ->first();

        if ($existing && $storage->exists($existing->converted_path)) {
            $this->stats['reused']++;

            if ($dryRun) {
                $this->line("  reuse  {$oldPath} → {$existing->converted_path}", null, 'v');

                return;
            }

            DB::transaction(function () use ($updateRow, $existing, $oldPath, $references) {
                if ($updateRow($existing->converted_path, (int) $existing->converted_bytes) > 0) {
                    $this->rewriteReferences($references, $oldPath, $existing->converted_path);
                }
            });

            return;
        }

        if (! $storage->exists($oldPath)) {
            $this->stats['missing']++;
            $this->line("  missing  {$disk}:{$oldPath}", null, 'v');

            return;
        }

        $originalBytes = (int) $storage->size($oldPath);
        $mimeType = (string) $storage->mimeType($oldPath);

        if ($mimeType === 'image/avif') {
            $this->stats['already']++;

            return;
        }

        if (! $this->optimizer->isConvertibleMime($mimeType)) {
            $this->stats['skipped']++;
            $this->line("  skip ({$mimeType})  {$oldPath}", null, 'v');

            return;
        }

        if ($dryRun) {
            $this->stats['converted']++;
            $this->stats['bytes_before'] += $originalBytes;
            $this->line("  would convert  {$oldPath} (".$this->humanBytes($originalBytes).')', null, 'v');

            return;
        }

        $encoded = $this->optimizer->encodeSafely((string) $storage->get($oldPath), $type, $oldPath);

        if ($encoded === null || $encoded[1] !== 'avif') {
            $this->stats['skipped']++;
            $this->line("  skip (animated/unsupported)  {$oldPath}", null, 'v');

            return;
        }

        $newPath = $this->targetPath($storage, $oldPath);
        $bytes = $encoded[0];

        try {
            $storage->put($newPath, $bytes);

            if (! $storage->exists($newPath) || (int) $storage->size($newPath) !== strlen($bytes)) {
                throw new RuntimeException('written AVIF could not be verified');
            }

            $updated = DB::transaction(function () use ($updateRow, $newPath, $bytes, $references, $oldPath, $disk, $source, $originalBytes) {
                if ($updateRow($newPath, strlen($bytes)) === 0) {
                    return false; // the row changed meanwhile — leave it alone
                }

                $this->rewriteReferences($references, $oldPath, $newPath);

                DB::table('image_conversions')->insert([
                    'disk' => $disk,
                    'original_path' => $oldPath,
                    'converted_path' => $newPath,
                    'source' => $source,
                    'original_bytes' => $originalBytes,
                    'converted_bytes' => strlen($bytes),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return true;
            });
        } catch (Throwable $e) {
            $storage->delete($newPath);
            $this->stats['failed']++;
            $this->warn("  failed  {$oldPath}: {$e->getMessage()}");
            Log::warning('images:convert-avif failed', ['path' => $oldPath, 'error' => $e->getMessage()]);

            return;
        }

        if (! $updated) {
            $storage->delete($newPath);
            $this->stats['skipped']++;

            return;
        }

        $this->stats['converted']++;
        $this->stats['bytes_before'] += $originalBytes;
        $this->stats['bytes_after'] += strlen($bytes);
        $this->line("  converted  {$oldPath} → {$newPath} (".$this->humanBytes($originalBytes).' → '.$this->humanBytes(strlen($bytes)).')', null, 'v');
    }

    /**
     * Replace the old relative path (plain and JSON-escaped) inside JSON/HTML columns.
     *
     * @param  list<array{0: string, 1: string}>  $references
     */
    private function rewriteReferences(array $references, string $oldPath, string $newPath): void
    {
        $needle = '%'.addcslashes(basename($oldPath), '%_\\').'%';
        $search = [$oldPath, str_replace('/', '\/', $oldPath)];
        $replace = [$newPath, str_replace('/', '\/', $newPath)];

        foreach ($references as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)->where($column, 'like', $needle)->select(['id', $column])->orderBy('id')
                ->each(function ($row) use ($table, $column, $search, $replace) {
                    $value = (string) $row->{$column};
                    $rewritten = str_replace($search, $replace, $value);

                    if ($rewritten !== $value) {
                        DB::table($table)->where('id', $row->id)->update([$column => $rewritten]);
                    }
                });
        }
    }

    /** @param  list<string>  $selected */
    private function deleteOriginals(array $selected): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $query = DB::table('image_conversions')->whereNull('original_deleted_at')->whereIn('source', $selected);
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('No converted originals left to delete.');

            return self::SUCCESS;
        }

        if (! $dryRun && ! $this->option('force') && ! $this->confirm("Delete up to {$total} original file(s) that were converted to AVIF? This cannot be undone.")) {
            $this->warn('Aborted — nothing deleted.');

            return self::SUCCESS;
        }

        $deleted = 0;
        $kept = 0;
        $freed = 0;

        $query->chunkById(max(1, (int) $this->option('chunk')), function ($rows) use ($dryRun, &$deleted, &$kept, &$freed) {
            foreach ($rows as $row) {
                $storage = Storage::disk($row->disk);

                if (! $storage->exists($row->converted_path) || $this->stillReferenced($row->original_path)) {
                    $kept++;
                    $this->line("  keep  {$row->original_path} (AVIF missing or original still referenced)", null, 'v');

                    continue;
                }

                $bytes = $storage->exists($row->original_path) ? (int) $storage->size($row->original_path) : 0;

                if (! $dryRun) {
                    $storage->delete($row->original_path);
                    DB::table('image_conversions')->where('id', $row->id)->update(['original_deleted_at' => now(), 'updated_at' => now()]);
                }

                $deleted++;
                $freed += $bytes;
                $this->line('  '.($dryRun ? 'would delete' : 'deleted')."  {$row->original_path}", null, 'v');
            }
        });

        $this->info(($dryRun ? '[dry run] would delete ' : 'Deleted ')."{$deleted} original(s), freeing ".$this->humanBytes($freed).". Kept {$kept} (still referenced or AVIF missing).");
        Log::info('images:convert-avif --delete-originals', ['deleted' => $deleted, 'kept' => $kept, 'bytes_freed' => $freed, 'dry_run' => $dryRun]);

        return self::SUCCESS;
    }

    /** True when any known source column (or an og/social image) still points at the original path. */
    private function stillReferenced(string $path): bool
    {
        if (Schema::hasTable('files') && DB::table('files')->where('path', $path)->exists()) {
            return true;
        }

        foreach (self::COLUMN_SOURCES as $definition) {
            [$table, $column] = $definition;

            if (Schema::hasTable($table) && Schema::hasColumn($table, $column) && DB::table($table)->where($column, $path)->exists()) {
                return true;
            }
        }

        foreach (['blog_posts' => 'og_image_path', 'pages' => 'og_image_url'] as $table => $column) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)
                && DB::table($table)->where($column, 'like', '%'.addcslashes($path, '%_\\'))->exists()) {
                return true;
            }
        }

        return false;
    }

    private function targetPath(Filesystem $storage, string $oldPath): string
    {
        $directory = pathinfo($oldPath, PATHINFO_DIRNAME);
        $prefix = in_array($directory, ['.', ''], true) ? '' : $directory.'/';
        $filename = pathinfo($oldPath, PATHINFO_FILENAME);
        $candidate = $prefix.$filename.'.avif';

        while ($storage->exists($candidate)) {
            $candidate = $prefix.$filename.'-'.Str::lower(Str::random(6)).'.avif';
        }

        return $candidate;
    }

    private function limitReached(): bool
    {
        return $this->limit > 0 && $this->stats['converted'] >= $this->limit;
    }

    private function printSummary(bool $dryRun): void
    {
        $saved = $this->stats['bytes_before'] - $this->stats['bytes_after'];

        $this->newLine();
        $this->table(['', 'count'], [
            [$dryRun ? 'would convert' : 'converted', $this->stats['converted']],
            ['re-pointed to an earlier conversion', $this->stats['reused']],
            ['already AVIF', $this->stats['already']],
            ['skipped (svg/animated/not an image/row changed)', $this->stats['skipped']],
            ['missing on disk', $this->stats['missing']],
            ['failed', $this->stats['failed']],
        ]);

        if ($dryRun) {
            $this->info('Originals that would be converted: '.$this->humanBytes($this->stats['bytes_before']).'. Nothing was written.');
        } else {
            $percent = $this->stats['bytes_before'] > 0 ? round($saved / $this->stats['bytes_before'] * 100, 1) : 0;
            $this->info('Bytes: '.$this->humanBytes($this->stats['bytes_before']).' → '.$this->humanBytes($this->stats['bytes_after'])
                ." (saved {$this->humanBytes($saved)}, {$percent}%). Originals kept — run with --delete-originals once the storefront looks right.");
        }

        Log::info('images:convert-avif summary', $this->stats + ['dry_run' => $dryRun]);
    }

    private function humanBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $index = 0;
        $value = (float) $bytes;

        while (abs($value) >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }

        return round($value, 1).' '.$units[$index];
    }
}
