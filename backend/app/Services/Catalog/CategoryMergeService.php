<?php

namespace App\Services\Catalog;

use App\Jobs\RecalculateCategoryStatsJob;
use App\Models\Admin;
use App\Models\Category;
use App\Models\MarketerCommissionRule;
use App\Models\MarketerDefaultCommission;
use App\Services\ActivityLoggerService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * X-04: merges a duplicate category (source) into its canonical twin (target).
 *
 * preview() is a read-only dry run: rows per referencing table, the rows that collide with
 * the target's own rows (target wins, the source's row is dropped — or kept for legal and
 * contract rows), and warnings (commission, availability, attributes, nested duplicates).
 *
 * merge() applies it in one locked transaction: re-parents the children, repoints every
 * foreign key listed in REFERENCES, rewrites the marketer exclusion lists, then soft-deletes
 * the source with merged_into_id set so its old slug resolves (and redirects) to the target.
 * Historical money rows are never touched: order_items.commission_category_id is not listed.
 */
class CategoryMergeService
{
    /**
     * Every column that points at a product category, except historical order rows.
     *  - key:         columns that, with the category column, identify a row logically
     *                 (a source row whose key already exists on the target is a conflict).
     *  - where:       extra filter (shared category columns that also hold classified ids).
     *  - on_conflict: drop (default: the target's row wins) | keep (legal/contract rows stay on the source).
     *
     * @var list<array{table: string, column: string, key?: list<string>, where?: array<string, string>, on_conflict?: 'drop'|'keep'}>
     */
    public const REFERENCES = [
        ['table' => 'products', 'column' => 'category_id'],
        ['table' => 'product_category_placements', 'column' => 'category_id', 'key' => ['product_id']],
        ['table' => 'product_requests', 'column' => 'category_id'],
        ['table' => 'category_attributes', 'column' => 'category_id', 'key' => ['attribute_id']],
        ['table' => 'category_commission_tiers', 'column' => 'category_id', 'key' => ['country_id']],
        ['table' => 'category_shipping_methods', 'column' => 'category_id', 'key' => ['shipping_method_id']],
        ['table' => 'country_categories', 'column' => 'category_id', 'key' => ['country_id']],
        ['table' => 'commissions', 'column' => 'category_id', 'key' => ['vendor_id']],
        ['table' => 'coupons', 'column' => 'category_id'],
        ['table' => 'custom_page_category_map', 'column' => 'category_id', 'key' => ['custom_page_id']],
        ['table' => 'page_block_categories', 'column' => 'category_id', 'key' => ['page_block_id']],
        ['table' => 'paid_ad_slots', 'column' => 'category_id'],
        ['table' => 'ad_campaign_category_targets', 'column' => 'category_id', 'key' => ['ad_campaign_id']],
        ['table' => 'marketer_commission_rules', 'column' => 'category_id', 'key' => ['marketer_id', 'scope', 'category_type'], 'where' => ['category_type' => 'product']],
        ['table' => 'marketer_default_commissions', 'column' => 'category_id', 'key' => ['country_id', 'category_type'], 'where' => ['category_type' => 'product']],
        ['table' => 'marketer_job_categories', 'column' => 'category_id', 'key' => ['marketer_job_id', 'category_type'], 'where' => ['category_type' => 'product']],
        ['table' => 'marketer_marketer_job_category', 'column' => 'category_id', 'key' => ['marketer_marketer_job_id', 'category_type'], 'where' => ['category_type' => 'product']],
        ['table' => 'marketer_profiles', 'column' => 'broker_category_id'],
        ['table' => 'marketing_fee_category_settings', 'column' => 'category_id', 'key' => ['country_id', 'fulfillment_type']],
        ['table' => 'product_bestseller_rankings', 'column' => 'category_id', 'key' => ['product_id', 'country_id', 'period']],
        ['table' => 'product_country_buybox', 'column' => 'category_id'],
        ['table' => 'tax_rules', 'column' => 'category_id'],
        ['table' => 'warranty_plans', 'column' => 'category_id'],
        ['table' => 'vendor_category_enrollments', 'column' => 'product_category_id', 'key' => ['vendor_id'], 'on_conflict' => 'keep'],
        ['table' => 'vendor_contracts', 'column' => 'product_category_id', 'key' => ['vendor_id', 'category_scope', 'contract_template_id', 'status'], 'on_conflict' => 'keep'],
        ['table' => 'classified_contract_templates', 'column' => 'product_category_id'],
        ['table' => 'contract_country_assignments', 'column' => 'product_category_id', 'key' => ['country_id']],
        ['table' => 'customer_special_requests', 'column' => 'category_id'],
        ['table' => 'shipping_distance_pricing_categories', 'column' => 'category_id', 'key' => ['shipping_distance_pricing_id']],
        ['table' => 'countries', 'column' => 'cod_supermall_category_id'],
    ];

    public function __construct(private readonly ActivityLoggerService $activity) {}

    /**
     * Dry run of merging $source into $target. Read-only.
     *
     * @return array{
     *     source: array{id: string, name: string, slug: string},
     *     target: array{id: string, name: string, slug: string},
     *     blocked: ?string,
     *     tables: list<array{table: string, column: string, rows: int, conflicts: int, on_conflict: string}>,
     *     children: int,
     *     warnings: list<string>,
     *     total_rows: int
     * }
     */
    public function preview(Category $source, Category $target): array
    {
        $tables = [];
        $total = 0;

        foreach ($this->references() as $reference) {
            $rows = $this->sourceRows($reference, $source)->count();
            if ($rows === 0) {
                continue;
            }

            $conflicts = count($this->conflictingKeys($reference, $source, $target));
            $tables[] = [
                'table' => $reference['table'],
                'column' => $reference['column'],
                'rows' => $rows,
                'conflicts' => $conflicts,
                'on_conflict' => $reference['on_conflict'] ?? 'drop',
            ];
            $total += $rows;
        }

        $excludedIn = $this->rulesExcluding($source)->count();
        if ($excludedIn > 0) {
            $tables[] = ['table' => 'marketer_commission_rules', 'column' => 'excluded_category_ids', 'rows' => $excludedIn, 'conflicts' => 0, 'on_conflict' => 'drop'];
            $total += $excludedIn;
        }

        return [
            'source' => $this->summary($source),
            'target' => $this->summary($target),
            'blocked' => $this->blockReason($source, $target),
            'tables' => $tables,
            'children' => Category::where('parent_id', $source->id)->count(),
            'warnings' => $this->warnings($source, $target),
            'total_rows' => $total,
        ];
    }

    /**
     * Merges $source into $target in one transaction and returns the preview it applied.
     *
     * @return array<string, mixed>
     */
    public function merge(Category $source, Category $target, ?Admin $admin = null): array
    {
        $result = DB::transaction(function () use ($source, $target) {
            // Lock both rows so a concurrent edit or second merge waits for this one.
            $source = Category::whereKey($source->id)->lockForUpdate()->firstOrFail();
            $target = Category::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $preview = $this->preview($source, $target);
            if ($preview['blocked'] !== null) {
                throw new InvalidArgumentException($preview['blocked']);
            }

            $dropped = [];
            $kept = [];
            foreach ($this->references() as $reference) {
                [$droppedRows, $keptRows] = $this->repoint($reference, $source, $target);
                if ($droppedRows > 0) {
                    $dropped[$reference['table']] = $droppedRows;
                }
                if ($keptRows > 0) {
                    $kept[$reference['table']] = $keptRows;
                }
            }

            $this->refreshRuleKeys($target);
            $this->rewriteExclusionLists($source, $target);

            // A placement that now equals its product's primary category is redundant.
            if (Schema::hasTable('product_category_placements')) {
                DB::table('product_category_placements as pcp')
                    ->join('products as p', 'p.id', '=', 'pcp.product_id')
                    ->where('pcp.category_id', $target->id)
                    ->where('p.category_id', $target->id)
                    ->delete();
            }

            // Children move under the target; the nested set is rebuilt from parent_id BEFORE the
            // source is deleted, because a nested-set delete also deletes everything in its lft/rgt range.
            Category::where('parent_id', $source->id)->update(['parent_id' => $target->id, 'updated_at' => now()]);
            Category::fixTree();

            $source = Category::whereKey($source->id)->firstOrFail();
            $source->forceFill(['merged_into_id' => $target->id, 'merged_at' => now(), 'is_visible' => false])->save();
            $source->delete();

            return $preview + ['dropped' => $dropped, 'kept_on_source' => $kept];
        });

        Category::flushNavCaches();
        RecalculateCategoryStatsJob::dispatch();

        $this->activity->log(
            description: 'Category "'.$source->name_en.'" merged into "'.$target->name_en.'"',
            subject: $target,
            causer: $admin,
            properties: ['merge' => $result],
            logName: 'categories',
            event: 'merged',
        );

        return $result;
    }

    /**
     * Follows merged_into_id from a merged (soft-deleted) category to the live category it
     * now lives in. Null when the chain ends on a deleted, unmerged category.
     */
    public function resolveMerged(Category $category): ?Category
    {
        $current = $category;
        for ($hop = 0; $hop < 10 && $current; $hop++) {
            if (! $current->trashed()) {
                return $current;
            }
            if (! $current->merged_into_id) {
                return null;
            }
            $current = Category::withTrashed()->find($current->merged_into_id);
        }

        return null;
    }

    /**
     * Candidate duplicate pairs: categories whose normalized AR or EN names match.
     *
     * @return list<array{key: string, categories: list<array{id: string, name_en: string, name_ar: string, slug: string, parent: ?string, products: int}>}>
     */
    public function findDuplicates(): array
    {
        $categories = Category::query()->with('parent:id,name_en')->get(['id', 'parent_id', 'name_en', 'name_ar', 'slug']);
        $products = DB::table('products')->whereNull('deleted_at')->select('category_id', DB::raw('COUNT(*) as c'))
            ->groupBy('category_id')->pluck('c', 'category_id');

        $groups = [];
        foreach ($categories as $category) {
            foreach (array_unique(array_filter([self::normalizeName($category->name_en), self::normalizeName($category->name_ar)])) as $key) {
                $groups[$key][$category->id] = $category;
            }
        }

        $pairs = [];
        $seen = [];
        foreach ($groups as $key => $members) {
            if (count($members) < 2) {
                continue;
            }
            $memberIds = array_keys($members);
            sort($memberIds);
            $signature = implode(',', $memberIds);
            if (isset($seen[$signature])) {
                continue;
            }
            $seen[$signature] = true;
            $pairs[] = [
                'key' => (string) $key,
                'categories' => array_values(array_map(fn (Category $category) => [
                    'id' => $category->id,
                    'name_en' => $category->name_en,
                    'name_ar' => $category->name_ar,
                    'slug' => $category->slug,
                    'parent' => $category->parent?->name_en,
                    'products' => (int) ($products[$category->id] ?? 0),
                ], $members)),
            ];
        }

        // Near duplicates among siblings: every word of one name is in the other
        // («المنزل» vs «المنزل والمعيشة», «Grocery» vs «Grocery & Food»).
        foreach ($categories->groupBy(fn (Category $category) => (string) $category->parent_id) as $siblings) {
            $siblings = $siblings->values();
            for ($i = 0; $i < $siblings->count(); $i++) {
                for ($j = $i + 1; $j < $siblings->count(); $j++) {
                    [$a, $b] = [$siblings[$i], $siblings[$j]];
                    if (! $this->isNearDuplicate($a, $b)) {
                        continue;
                    }
                    $ids = [$a->id, $b->id];
                    sort($ids);
                    if (isset($seen[implode(',', $ids)])) {
                        continue;
                    }
                    $seen[implode(',', $ids)] = true;
                    $pairs[] = [
                        'key' => '~'.self::normalizeName($a->name_en),
                        'categories' => array_map(fn (Category $category) => [
                            'id' => $category->id,
                            'name_en' => $category->name_en,
                            'name_ar' => $category->name_ar,
                            'slug' => $category->slug,
                            'parent' => $category->parent?->name_en,
                            'products' => (int) ($products[$category->id] ?? 0),
                        ], [$a, $b]),
                    ];
                }
            }
        }

        return $pairs;
    }

    private function isNearDuplicate(Category $a, Category $b): bool
    {
        foreach (['name_en', 'name_ar'] as $column) {
            $wordsA = self::nameWords($a->{$column});
            $wordsB = self::nameWords($b->{$column});
            if ($wordsA === [] || $wordsB === [] || $wordsA === $wordsB) {
                continue;
            }
            [$short, $long, $longRaw] = count($wordsA) <= count($wordsB)
                ? [$wordsA, $wordsB, (string) $b->{$column}]
                : [$wordsB, $wordsA, (string) $a->{$column}];
            // Only "X & Y" / «س و ص» extensions count, not "iPhone 17" vs "iPhone 17 Pro".
            $isConjunction = (bool) preg_match('/&|\band\b|\sو/u', mb_strtolower($longRaw));
            if ($isConjunction && array_diff($short, $long) === [] && $long[0] === $short[0]) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lower-cases, drops "&", "and", the Arabic "و" conjunction prefix/word, the article
     * "ال", punctuation and spaces, so «المنزل والمعيشة» ≈ «المنزل و المعيشة».
     */
    public static function normalizeName(?string $name): string
    {
        return implode('', self::nameWords($name));
    }

    /**
     * Normalized words of a category name (see normalizeName()).
     *
     * @return list<string>
     */
    public static function nameWords(?string $name): array
    {
        $name = mb_strtolower(trim((string) $name));
        $name = preg_replace('/[\x{064B}-\x{0652}]/u', '', $name); // tashkeel
        $name = preg_replace('/\s*(&|\band\b)\s*/u', ' ', $name);
        $words = preg_split('/[\s\-_,.()\/]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(function (string $word) {
            $word = preg_replace('/^و(?=ال)/u', '', $word);
            $word = preg_replace('/^ال(?=\X{2,})/u', '', $word);

            return strtr($word, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        }, $words);

        return array_values(array_filter($words, fn (string $word) => $word !== 'و'));
    }

    // ── internals ────────────────────────────────────────────────────────────

    /**
     * REFERENCES that exist in this database (some tables ship with later modules).
     *
     * @return list<array{table: string, column: string, key?: list<string>, where?: array<string, string>, on_conflict?: 'drop'|'keep'}>
     */
    private function references(): array
    {
        return array_values(array_filter(self::REFERENCES, fn (array $reference) => Schema::hasTable($reference['table'])
            && Schema::hasColumns($reference['table'], array_merge([$reference['column']], $reference['key'] ?? [], array_keys($reference['where'] ?? [])))));
    }

    private function blockReason(Category $source, Category $target): ?string
    {
        if ($source->is($target)) {
            return __('admin.categories.merge.blocked_same');
        }
        if ($source->trashed() || $target->trashed()) {
            return __('admin.categories.merge.blocked_deleted');
        }
        if ($target->isDescendantOf($source)) {
            return __('admin.categories.merge.blocked_descendant');
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function warnings(Category $source, Category $target): array
    {
        $warnings = [];

        $rateColumns = ['commission_rate', 'commission_fbp_pct', 'commission_fbp_fixed', 'commission_fbm_pct', 'commission_fbm_fixed', 'commission_fbn_pct', 'commission_fbn_fixed'];
        foreach ($rateColumns as $column) {
            if ((string) $source->{$column} !== (string) $target->{$column}) {
                $warnings[] = __('admin.categories.merge.warn_commission');
                break;
            }
        }

        if ((int) $source->return_window_days !== (int) $target->return_window_days || (bool) $source->is_returnable !== (bool) $target->is_returnable) {
            $warnings[] = __('admin.categories.merge.warn_returns');
        }

        $sourceUnavailable = DB::table('country_categories')->where('category_id', $source->id)->where('is_available', false)->pluck('country_id')->sort()->values()->all();
        $targetUnavailable = DB::table('country_categories')->where('category_id', $target->id)->where('is_available', false)->pluck('country_id')->sort()->values()->all();
        if ($sourceUnavailable !== $targetUnavailable) {
            $warnings[] = __('admin.categories.merge.warn_availability');
        }

        $missingAttributes = DB::table('category_attributes')->where('category_id', $source->id)
            ->whereNotIn('attribute_id', DB::table('category_attributes')->where('category_id', $target->id)->select('attribute_id'))
            ->count();
        if ($missingAttributes > 0) {
            $warnings[] = __('admin.categories.merge.warn_attributes', ['count' => $missingAttributes]);
        }

        $targetChildNames = Category::where('parent_id', $target->id)->get(['name_en', 'name_ar'])
            ->flatMap(fn (Category $child) => [self::normalizeName($child->name_en), self::normalizeName($child->name_ar)])
            ->filter()->flip();
        $nested = Category::where('parent_id', $source->id)->get(['name_en', 'name_ar'])
            ->filter(fn (Category $child) => $targetChildNames->has(self::normalizeName($child->name_en)) || $targetChildNames->has(self::normalizeName($child->name_ar)))
            ->map(fn (Category $child) => localized($child));
        if ($nested->isNotEmpty()) {
            $warnings[] = __('admin.categories.merge.warn_nested', ['names' => $nested->implode(', ')]);
        }

        return $warnings;
    }

    /**
     * @return array{id: string, name: string, slug: string}
     */
    private function summary(Category $category): array
    {
        return ['id' => $category->id, 'name' => localized($category), 'slug' => (string) $category->slug];
    }

    /**
     * @param  array{table: string, column: string, where?: array<string, string>}  $reference
     */
    private function sourceRows(array $reference, Category $category): Builder
    {
        $query = DB::table($reference['table'])->where($reference['column'], $category->id);
        foreach ($reference['where'] ?? [] as $column => $value) {
            $query->where($column, $value);
        }

        return $query;
    }

    /**
     * Key tuples present on both the source and the target (JSON-encoded, null-safe).
     *
     * @param  array{table: string, column: string, key?: list<string>, where?: array<string, string>}  $reference
     * @return array<string, array<string, mixed>>
     */
    private function conflictingKeys(array $reference, Category $source, Category $target): array
    {
        $key = $reference['key'] ?? [];
        if ($key === []) {
            return [];
        }

        $targetKeys = $this->sourceRows($reference, $target)->get($key)
            ->mapWithKeys(fn ($row) => [json_encode(array_values((array) $row)) => true]);

        return $this->sourceRows($reference, $source)->get($key)
            ->filter(fn ($row) => $targetKeys->has(json_encode(array_values((array) $row))))
            ->mapWithKeys(fn ($row) => [json_encode(array_values((array) $row)) => (array) $row])
            ->all();
    }

    /**
     * Moves one table's source rows to the target. Returns [dropped, kept on source].
     *
     * @param  array{table: string, column: string, key?: list<string>, where?: array<string, string>, on_conflict?: 'drop'|'keep'}  $reference
     * @return array{0: int, 1: int}
     */
    private function repoint(array $reference, Category $source, Category $target): array
    {
        $conflicts = $this->conflictingKeys($reference, $source, $target);
        $dropped = 0;
        $kept = 0;

        foreach ($conflicts as $tuple) {
            $rows = $this->sourceRows($reference, $source);
            foreach ($tuple as $column => $value) {
                $value === null ? $rows->whereNull($column) : $rows->where($column, $value);
            }

            if (($reference['on_conflict'] ?? 'drop') === 'keep') {
                $kept += $rows->count();
            } else {
                $dropped += $rows->delete();
            }
        }

        $update = $this->sourceRows($reference, $source);
        foreach ($conflicts as $tuple) {
            $update->where(function ($query) use ($tuple) {
                foreach ($tuple as $column => $value) {
                    $value === null ? $query->orWhereNotNull($column) : $query->orWhere($column, '!=', $value)->orWhereNull($column);
                }
            });
        }

        $values = [$reference['column'] => $target->id];
        if (Schema::hasColumn($reference['table'], 'updated_at')) {
            $values['updated_at'] = now();
        }
        $update->update($values);

        return [$dropped, $kept];
    }

    /**
     * The marketer commission tables key each row by a hash that includes the category id.
     */
    private function refreshRuleKeys(Category $target): void
    {
        if (Schema::hasColumn('marketer_commission_rules', 'rule_key')) {
            DB::table('marketer_commission_rules')->where('category_id', $target->id)->get(['id', 'marketer_id', 'scope', 'category_type', 'category_id'])
                ->each(fn ($row) => DB::table('marketer_commission_rules')->where('id', $row->id)->update([
                    'rule_key' => MarketerCommissionRule::makeRuleKey($row->marketer_id, (string) $row->scope, $row->category_type, $row->category_id),
                ]));
        }

        if (Schema::hasColumn('marketer_default_commissions', 'rule_key')) {
            DB::table('marketer_default_commissions')->where('category_id', $target->id)->get(['id', 'country_id', 'category_type', 'category_id'])
                ->each(fn ($row) => DB::table('marketer_default_commissions')->where('id', $row->id)->update([
                    'rule_key' => MarketerDefaultCommission::makeRuleKey((string) $row->country_id, (string) $row->category_type, $row->category_id),
                ]));
        }
    }

    private function rulesExcluding(Category $category): Builder
    {
        return DB::table('marketer_commission_rules')
            ->whereNotNull('excluded_category_ids')
            ->whereRaw('JSON_CONTAINS(excluded_category_ids, ?)', [json_encode($category->id)]);
    }

    private function rewriteExclusionLists(Category $source, Category $target): void
    {
        if (! Schema::hasColumn('marketer_commission_rules', 'excluded_category_ids')) {
            return;
        }

        $this->rulesExcluding($source)->get(['id', 'excluded_category_ids'])->each(function ($row) use ($source, $target) {
            $ids = array_map(fn ($id) => $id === $source->id ? $target->id : $id, (array) json_decode((string) $row->excluded_category_ids, true));
            DB::table('marketer_commission_rules')->where('id', $row->id)->update([
                'excluded_category_ids' => json_encode(array_values(array_unique($ids))),
                'updated_at' => now(),
            ]);
        });
    }
}
