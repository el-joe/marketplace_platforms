<?php

use App\Services\PageBuilder\QuickEntriesBlock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * M1-07: page-builder block "Quick entries" (celebrity stores, Global categories, classifieds,
 * optional custom tiles), each tile shown/hidden by the admin. Seeders do not run on live, so the
 * block_types row is inserted here (BlockTypeSeeder carries the same row for fresh installs).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('block_types')->where('code', QuickEntriesBlock::CODE)->exists()) {
            return;
        }

        DB::table('block_types')->insert([
            'id' => (string) Str::uuid(),
            'code' => QuickEntriesBlock::CODE,
            'label_en' => 'Quick entries',
            'label_ar' => 'مداخل سريعة',
            'group' => 'discovery',
            'icon' => 'squares-plus',
            'description_en' => 'Big homepage entry tiles: Celebrity stores, Global categories and Classifieds (plus custom tiles). Use this to show/hide homepage entries.',
            'description_ar' => 'مربعات دخول كبيرة في الصفحة الرئيسية: متاجر المشاهير والفئات العالمية والإعلانات المبوبة (مع مربعات مخصصة). استخدمها لإظهار أو إخفاء مداخل الصفحة الرئيسية.',
            'config_schema' => json_encode(['title_en', 'title_ar', 'items']),
            'default_config' => json_encode(QuickEntriesBlock::defaultConfig()),
            'is_active' => true,
            'requires_permission' => null,
            'max_per_page' => 1,
            'sort_order' => (int) DB::table('block_types')->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('block_types')->where('code', QuickEntriesBlock::CODE)->delete();
    }
};
