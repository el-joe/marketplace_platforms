<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-29: a marketer job's section scope per category type (product / classified / travel):
 * all, selected, all_except or none. The ids for selected / all_except stay in marketer_job_categories.
 * A job + type without a row keeps the legacy reading (MarketerScopeService::jobScope()), so nothing changes
 * for existing data until the admin saves the new form.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('marketer_job_scopes')) {
            return;
        }

        Schema::create('marketer_job_scopes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('marketer_job_id')->constrained('marketer_jobs')->cascadeOnDelete();
            $table->string('category_type', 20);
            $table->string('mode', 20)->default('all');
            $table->timestamps();

            $table->unique(['marketer_job_id', 'category_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketer_job_scopes');
    }
};
