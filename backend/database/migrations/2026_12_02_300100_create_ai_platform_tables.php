<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Nawy AI (AI-00, M2-09, M1-09, M2-35, M2-10) — additive tables and columns only.
 *
 * - ai_usage_events: one row per provider call (tokens, USD cost in micros, latency, status) for budgets/metering.
 * - ai_model_prices: editable USD-per-1M-token price list so cost survives OpenAI price changes.
 * - ai_content_suggestions / ai_translations: M2-09 audit trail + translation cache.
 * - product_embeddings / category_embeddings / image_search_queries: M1-09 vectors (float32 BLOB) + analytics.
 * - assistant_conversations / assistant_messages: M2-35 shopping assistant.
 * - ai_insights: M2-35 sales insights per owner.
 * - ai_feature_credits.owner_type gains marketer / travel_agency / customer (fixes admin "marketer" allocation).
 * - virtual_tryon_sessions gains try-on type, consent, expiry, country and cost link (M2-10); categories.tryon_type.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_usage_events')) {
            Schema::create('ai_usage_events', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('feature', 40);
                $table->string('operation', 40);
                $table->string('provider', 20);
                $table->string('model', 60)->nullable();
                $table->string('panel', 20);
                $table->string('actor_type', 30)->nullable();
                $table->char('actor_id', 36)->nullable();
                $table->char('country_id', 36)->nullable();
                $table->unsignedInteger('input_tokens')->default(0);
                $table->unsignedInteger('cached_tokens')->default(0);
                $table->unsignedInteger('output_tokens')->default(0);
                $table->unsignedInteger('image_input_tokens')->default(0);
                $table->unsignedInteger('image_output_tokens')->default(0);
                $table->unsignedBigInteger('cost_usd_micros')->default(0);
                $table->unsignedInteger('latency_ms')->default(0);
                $table->enum('status', ['ok', 'error', 'blocked', 'cached'])->default('ok');
                $table->string('error_code', 60)->nullable();
                $table->char('request_hash', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['feature', 'created_at']);
                $table->index(['actor_type', 'actor_id', 'created_at']);
                $table->index(['country_id', 'created_at']);
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('ai_model_prices')) {
            Schema::create('ai_model_prices', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('model', 60)->unique();
                $table->decimal('input_per_m', 10, 4)->default(0);
                $table->decimal('cached_input_per_m', 10, 4)->default(0);
                $table->decimal('output_per_m', 10, 4)->default(0);
                $table->decimal('image_input_per_m', 10, 4)->default(0);
                $table->decimal('image_output_per_m', 10, 4)->default(0);
                $table->timestamps();
            });

            $now = now();
            foreach (config('ai.prices', []) as $model => $price) {
                DB::table('ai_model_prices')->insert([
                    'id' => (string) Str::uuid(),
                    'model' => $model,
                    'input_per_m' => $price['input'] ?? 0,
                    'cached_input_per_m' => $price['cached'] ?? 0,
                    'output_per_m' => $price['output'] ?? 0,
                    'image_input_per_m' => $price['image_input'] ?? 0,
                    'image_output_per_m' => $price['image_output'] ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (! Schema::hasTable('ai_content_suggestions')) {
            Schema::create('ai_content_suggestions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('subject_type', 60);
                $table->char('subject_id', 36)->nullable();
                $table->string('panel', 20);
                $table->string('actor_type', 30)->nullable();
                $table->char('actor_id', 36)->nullable();
                $table->enum('operation', ['write', 'translate', 'improve', 'image_review', 'categorise']);
                $table->string('field', 60)->nullable();
                $table->string('locale', 5)->nullable();
                $table->mediumText('suggested_text')->nullable();
                $table->mediumText('accepted_text')->nullable();
                $table->enum('status', ['pending', 'accepted', 'edited', 'discarded'])->default('pending');
                $table->char('ai_usage_event_id', 36)->nullable();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id']);
                $table->index(['actor_type', 'actor_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_translations')) {
            Schema::create('ai_translations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('source_locale', 5);
                $table->string('target_locale', 5);
                $table->char('source_hash', 64);
                $table->mediumText('source_text');
                $table->mediumText('translated_text');
                $table->string('model', 60);
                $table->timestamps();

                $table->unique(['source_hash', 'target_locale']);
            });
        }

        if (! Schema::hasTable('product_embeddings')) {
            Schema::create('product_embeddings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('model', 60);
                $table->unsignedSmallInteger('dimensions');
                $table->binary('vector');
                $table->json('caption_json')->nullable();
                $table->char('source_hash', 64);
                $table->timestamp('indexed_at')->nullable();
                $table->timestamps();

                $table->unique(['product_id', 'model']);
            });
        }

        if (! Schema::hasTable('category_embeddings')) {
            Schema::create('category_embeddings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
                $table->string('model', 60);
                $table->unsignedSmallInteger('dimensions');
                $table->binary('vector');
                $table->char('source_hash', 64);
                $table->timestamps();

                $table->unique(['category_id', 'model']);
            });
        }

        if (! Schema::hasTable('image_search_queries')) {
            Schema::create('image_search_queries', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->char('customer_id', 36)->nullable();
                $table->char('country_id', 36)->nullable();
                $table->char('session_hash', 64)->nullable();
                $table->char('detected_category_id', 36)->nullable();
                $table->string('query_text_en', 500)->nullable();
                $table->string('query_text_ar', 500)->nullable();
                $table->unsignedSmallInteger('result_count')->default(0);
                $table->char('clicked_product_id', 36)->nullable();
                $table->unsignedInteger('latency_ms')->default(0);
                $table->timestamps();

                $table->index('created_at');
                $table->index(['result_count', 'created_at']);
            });
        }

        if (! Schema::hasTable('assistant_conversations')) {
            Schema::create('assistant_conversations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
                $table->char('guest_token_hash', 64)->nullable();
                $table->char('country_id', 36)->nullable();
                $table->string('locale', 5)->default('ar');
                $table->unsignedSmallInteger('message_count')->default(0);
                $table->string('last_intent', 60)->nullable();
                $table->boolean('had_zero_results')->default(false);
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'created_at']);
                $table->index('guest_token_hash');
            });
        }

        if (! Schema::hasTable('assistant_messages')) {
            Schema::create('assistant_messages', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('conversation_id')->constrained('assistant_conversations')->cascadeOnDelete();
                $table->enum('role', ['user', 'assistant']);
                $table->text('content');
                $table->json('items')->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['conversation_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_insights')) {
            Schema::create('ai_insights', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('owner_type', 30);
                $table->char('owner_id', 36)->nullable();
                $table->string('locale', 5)->default('en');
                $table->date('period_start');
                $table->date('period_end');
                $table->json('metrics');
                $table->json('insights');
                $table->string('model', 60)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['owner_type', 'owner_id', 'created_at']);
            });
        }

        DB::statement("ALTER TABLE ai_feature_credits MODIFY owner_type ENUM('vendor','marketer','travel_agency','customer') NOT NULL");

        Schema::table('virtual_tryon_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('virtual_tryon_sessions', 'tryon_type')) {
                $table->string('tryon_type', 20)->nullable()->after('status');
                $table->string('provider_model', 60)->nullable()->after('provider');
                $table->char('country_id', 36)->nullable()->after('admin_listing_id');
                $table->timestamp('consent_at')->nullable();
                $table->string('consent_version', 20)->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('purged_at')->nullable();
                $table->char('ai_usage_event_id', 36)->nullable();
                $table->tinyInteger('rating')->nullable();

                $table->index('expires_at');
                $table->index(['customer_id', 'created_at']);
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'tryon_type')) {
                $table->string('tryon_type', 20)->nullable()->after('supports_virtual_tryon');
            }
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('tryon_type'));
        Schema::table('virtual_tryon_sessions', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropIndex(['customer_id', 'created_at']);
            $table->dropColumn(['tryon_type', 'provider_model', 'country_id', 'consent_at', 'consent_version', 'expires_at', 'purged_at', 'ai_usage_event_id', 'rating']);
        });
        DB::statement("ALTER TABLE ai_feature_credits MODIFY owner_type ENUM('vendor') NOT NULL");

        foreach (['ai_insights', 'assistant_messages', 'assistant_conversations', 'image_search_queries', 'category_embeddings', 'product_embeddings', 'ai_translations', 'ai_content_suggestions', 'ai_model_prices', 'ai_usage_events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
