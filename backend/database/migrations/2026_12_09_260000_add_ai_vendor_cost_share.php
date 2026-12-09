<?php

use App\Models\Setting;
use App\Support\ServiceSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Item 20 (client 9 Dec 2026): sellers share the cost of AI services after their free monthly credits.
 * - Admin → Settings → Integrations → AI rows: ai_vendor_cost_share_mode / _percent / _fixed_per_use,
 *   ai_vendor_monthly_usage_cap, ai_vendor_monthly_spend_cap_usd (defaults = off). Existing rows are never overwritten.
 * - ai_vendor_charges: one row per paid AI use, posted to the ledger and deducted on the vendor's next payout.
 */
return new class extends Migration
{
    private const KEYS = [
        'ai_vendor_cost_share_mode' => 'none',
        'ai_vendor_cost_share_percent' => 0.0,
        'ai_vendor_cost_share_fixed_per_use' => 0.0,
        'ai_vendor_monthly_usage_cap' => 0,
        'ai_vendor_monthly_spend_cap_usd' => 0.0,
    ];

    public function up(): void
    {
        foreach (self::KEYS as $key => $value) {
            if (Setting::where('key', $key)->exists()) {
                continue;
            }

            Setting::create([
                'key' => $key,
                'value' => $value,
                'category' => 'integrations',
                'description' => ServiceSettings::GROUPS['ai'][$key][2] ?? null,
                'is_encrypted' => false,
                'is_public' => false,
            ]);
            Cache::forget('setting:'.$key);
        }
        Cache::forget('settings:integrations');

        if (! Schema::hasTable('ai_vendor_charges')) {
            Schema::create('ai_vendor_charges', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->char('vendor_id', 36);
                $table->string('feature', 40);
                $table->string('mode', 10); // percent | fixed
                $table->decimal('rate', 12, 4); // percent, or USD per use
                $table->unsignedBigInteger('cost_usd_micros')->default(0); // real AI cost of the use
                $table->unsignedBigInteger('charge_usd_micros')->default(0);
                $table->decimal('amount', 14, 4); // in `currency`
                $table->char('currency', 3);
                $table->string('status', 20)->default('pending'); // pending | invoiced
                $table->unsignedBigInteger('payout_id')->nullable();
                $table->timestamp('invoiced_at')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'created_at']);
                $table->index(['vendor_id', 'status', 'currency']);
                $table->index('payout_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_vendor_charges');
        Setting::whereIn('key', array_keys(self::KEYS))->delete();
        Cache::forget('settings:integrations');
    }
};
