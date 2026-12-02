<?php

namespace App\Jobs;

use App\Support\CategoryPlacementFilter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecalculateCategoryStatsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function handle(): void
    {
        Log::info('RecalculateCategoryStatsJob: starting');

        // Get product counts per direct category
        $directCounts = DB::table('products')
            ->whereNull('deleted_at')
            ->whereNotNull('category_id')
            ->select('category_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('category_id')
            ->get()
            ->keyBy('category_id');

        // Get all categories with nested set columns
        $categories = DB::table('categories')
            ->whereNull('deleted_at')
            ->select('id', 'lft', 'rgt')
            ->get();

        // Build a map: category_id => total (subtree) product count
        foreach ($categories as $category) {
            // Products whose primary category, or an extra placement (M1-11), lies in this
            // node's subtree (lft/rgt range), each product counted once.
            $subtreeIds = $categories
                ->filter(fn ($node) => $node->lft >= $category->lft && $node->rgt <= $category->rgt)
                ->pluck('id')
                ->all();

            $subtreeCount = CategoryPlacementFilter::whereInCategories(
                DB::table('products as p')->whereNull('p.deleted_at'),
                $subtreeIds,
            )->count();

            DB::table('categories')
                ->where('id', $category->id)
                ->update(['product_count' => $subtreeCount, 'updated_at' => now()]);
        }

        Log::info('RecalculateCategoryStatsJob: done', ['categories' => $categories->count()]);
    }
}
