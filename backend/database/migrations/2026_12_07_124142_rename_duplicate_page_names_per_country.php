<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pages of one country sharing a name (e.g. "Oman — Home" published + a draft twin) are indistinguishable
 * in the builder's picker. Keep the name on the published (else most recently edited) page and suffix the
 * others " (2)", " (3)"... New duplicates are blocked by validation from now on.
 */
return new class extends Migration
{
    public function up(): void
    {
        $groups = DB::table('pages')->whereNull('deleted_at')
            ->select('country_id', 'name')
            ->groupBy('country_id', 'name')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($groups as $group) {
            $pages = DB::table('pages')->whereNull('deleted_at')
                ->where('country_id', $group->country_id)->where('name', $group->name)
                ->orderByRaw("status = 'published' DESC")->orderByDesc('updated_at')
                ->get(['id']);

            $taken = DB::table('pages')->whereNull('deleted_at')->where('country_id', $group->country_id)->pluck('name')->flip();
            $n = 2;
            foreach ($pages->slice(1) as $page) {
                while (isset($taken["{$group->name} ({$n})"])) {
                    $n++;
                }
                $name = "{$group->name} ({$n})";
                $taken[$name] = true;
                DB::table('pages')->where('id', $page->id)->update(['name' => $name]);
            }
        }
    }

    public function down(): void
    {
        // Renames are not reverted: the original names collided.
    }
};
