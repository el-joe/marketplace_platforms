<?php

namespace App\Support\Scope;

use Illuminate\Database\Eloquent\Model;

/**
 * Shared "all / selected / all except / none" matcher over a category tree.
 *
 * A category matches a selected (or excluded) id when the id is the category itself or one of its ancestors,
 * so picking a parent section covers every sub-section under it.
 */
final class ScopeMatcher
{
    public const ALL = 'all';

    public const SELECTED = 'selected';

    public const ALL_EXCEPT = 'all_except';

    public const NONE = 'none';

    /** @var array<string, list<string>> short-lived cache: "Model|id" => chain */
    private static array $chains = [];

    private static int $cachedAt = 0;

    /** @return list<string> */
    public static function modes(): array
    {
        return [self::ALL, self::SELECTED, self::ALL_EXCEPT, self::NONE];
    }

    /**
     * @param  list<string>  $ids  the selected / excluded ids
     * @param  list<string>  $chain  the category id followed by its ancestors (empty when the item has no category)
     */
    public static function matches(string $mode, array $ids, array $chain): bool
    {
        $hit = $chain !== [] && array_intersect($chain, $ids) !== [];

        return match ($mode) {
            self::NONE => false,
            self::SELECTED => $hit,
            self::ALL_EXCEPT => ! $hit,
            default => true,
        };
    }

    /**
     * The category id followed by its ancestors (nearest first), cached for the request.
     *
     * @param  class-string<Model>  $modelClass  a model with a parent_id column
     * @return list<string>
     */
    public static function chain(string $modelClass, ?string $categoryId): array
    {
        if (! $categoryId) {
            return [];
        }

        // Queue workers live for days: never trust a chain older than five minutes (a section may have moved).
        if (time() - self::$cachedAt > 300 || count(self::$chains) > 2000) {
            self::$chains = [];
            self::$cachedAt = time();
        }

        $key = $modelClass.'|'.$categoryId;
        if (isset(self::$chains[$key])) {
            return self::$chains[$key];
        }

        $ids = [];
        $current = $categoryId;
        while ($current && ! in_array($current, $ids, true) && count($ids) < 20) {
            $ids[] = $current;
            $current = $modelClass::query()->whereKey($current)->value('parent_id');
        }

        return self::$chains[$key] = $ids;
    }

    /** Forget the cached chains (tests, long-running workers after a tree edit). */
    public static function flush(): void
    {
        self::$chains = [];
    }
}
