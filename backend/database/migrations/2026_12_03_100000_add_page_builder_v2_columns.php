<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page Builder v2 (docs/page-builder-v2/SPEC.md §4): additive columns for template-managed sections,
 * slot-bound blocks, richer ad image items and full page snapshots.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_sections', function (Blueprint $table) {
            if (! Schema::hasColumn('page_sections', 'template_key')) {
                $table->string('template_key', 60)->nullable()->after('columns_config')->index();
            }
            if (! Schema::hasColumn('page_sections', 'template_version')) {
                $table->unsignedSmallInteger('template_version')->default(1)->after('template_key');
            }
            if (! Schema::hasColumn('page_sections', 'settings')) {
                $table->json('settings')->nullable()->after('template_version');
            }
            if (! Schema::hasColumn('page_sections', 'device_target')) {
                $table->string('device_target', 10)->default('all')->after('settings');
            }
            if (! Schema::hasColumn('page_sections', 'visible_from')) {
                $table->dateTime('visible_from')->nullable()->after('device_target');
            }
            if (! Schema::hasColumn('page_sections', 'visible_until')) {
                $table->dateTime('visible_until')->nullable()->after('visible_from');
            }
            if (! Schema::hasColumn('page_sections', 'legacy_source')) {
                $table->json('legacy_source')->nullable()->after('visible_until');
            }
        });

        Schema::table('page_blocks', function (Blueprint $table) {
            if (! Schema::hasColumn('page_blocks', 'slot_key')) {
                $table->string('slot_key', 40)->nullable()->after('section_id');
                $table->index(['section_id', 'slot_key'], 'page_blocks_section_id_slot_key_index');
            }
        });

        Schema::table('ad_image_items', function (Blueprint $table) {
            if (! Schema::hasColumn('ad_image_items', 'cta_label_en')) {
                $table->string('cta_label_en', 80)->nullable()->after('badge_label_ar');
            }
            if (! Schema::hasColumn('ad_image_items', 'cta_label_ar')) {
                $table->string('cta_label_ar', 80)->nullable()->after('cta_label_en');
            }
            if (! Schema::hasColumn('ad_image_items', 'mobile_file_id_en')) {
                $table->foreignId('mobile_file_id_en')->nullable()->after('file_id_ar')->constrained('files')->nullOnDelete();
            }
            if (! Schema::hasColumn('ad_image_items', 'mobile_file_id_ar')) {
                $table->foreignId('mobile_file_id_ar')->nullable()->after('mobile_file_id_en')->constrained('files')->nullOnDelete();
            }
            if (! Schema::hasColumn('ad_image_items', 'text_color')) {
                $table->char('text_color', 7)->nullable()->after('aspect_ratio');
            }
            if (! Schema::hasColumn('ad_image_items', 'text_position')) {
                $table->string('text_position', 20)->nullable()->after('text_color');
            }
        });

        Schema::table('page_revisions', function (Blueprint $table) {
            if (! Schema::hasColumn('page_revisions', 'children_snapshot')) {
                $table->json('children_snapshot')->nullable()->after('sections_snapshot');
            }
            if (! Schema::hasColumn('page_revisions', 'page_snapshot')) {
                $table->json('page_snapshot')->nullable()->after('children_snapshot');
            }
        });
    }

    public function down(): void
    {
        Schema::table('page_revisions', function (Blueprint $table) {
            foreach (['children_snapshot', 'page_snapshot'] as $column) {
                if (Schema::hasColumn('page_revisions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('ad_image_items', function (Blueprint $table) {
            foreach (['mobile_file_id_en', 'mobile_file_id_ar'] as $column) {
                if (Schema::hasColumn('ad_image_items', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
            foreach (['cta_label_en', 'cta_label_ar', 'text_color', 'text_position'] as $column) {
                if (Schema::hasColumn('ad_image_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('page_blocks', function (Blueprint $table) {
            if (Schema::hasColumn('page_blocks', 'slot_key')) {
                $table->dropIndex('page_blocks_section_id_slot_key_index');
                $table->dropColumn('slot_key');
            }
        });

        Schema::table('page_sections', function (Blueprint $table) {
            foreach (['template_key', 'template_version', 'settings', 'device_target', 'visible_from', 'visible_until', 'legacy_source'] as $column) {
                if (Schema::hasColumn('page_sections', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
