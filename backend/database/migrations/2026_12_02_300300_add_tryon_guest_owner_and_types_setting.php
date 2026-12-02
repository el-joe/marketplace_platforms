<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * M2-10: guest try-on sessions are owned by a hashed device key (only used when guest try-on is switched on), and
 * the admin chooses which try-on types are live (default glasses + watches; apparel/abaya/shoes after a bake-off).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('virtual_tryon_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('virtual_tryon_sessions', 'guest_token_hash')) {
                $table->char('guest_token_hash', 64)->nullable()->after('customer_id');
            }
        });

        Setting::firstOrCreate(['key' => 'ai_tryon_types'], [
            'value' => 'glasses,watch',
            'category' => 'integrations',
            'description' => 'Virtual try-on types that are live, comma separated (glasses, watch, apparel, abaya, shoes). Categories choose their type.',
            'is_encrypted' => false,
            'is_public' => false,
        ]);
        Cache::forget('setting:ai_tryon_types');
        Cache::forget('settings:integrations');
    }

    public function down(): void
    {
        Schema::table('virtual_tryon_sessions', fn (Blueprint $table) => $table->dropColumn('guest_token_hash'));
        Setting::where('key', 'ai_tryon_types')->delete();
    }
};
