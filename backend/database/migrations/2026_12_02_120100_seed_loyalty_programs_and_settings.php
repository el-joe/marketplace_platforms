<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * M1-02: one loyalty program + three tiers per country, using the client's suggested defaults
 * (CLIENT-QUESTIONS-ar.md Q4): 0.1 point per currency unit online and in store, 100 points = 5 units,
 * minimum redemption 500, max 30% of a bill, 12-month expiry, Silver 0 ×1.0 / Gold 2,000 ×1.25 / Platinum 5,000 ×1.5.
 * Referral bonuses are copied from the existing global settings. Live-safe: rows are only inserted when missing,
 * an admin's later edits are never overwritten. Plus a few global Admin → Settings rows (category customers).
 */
return new class extends Migration
{
    /** @var array<int, array{0: string, 1: string, 2: string, 3: float, 4: float, 5: int, 6: string}> */
    private const TIERS = [
        ['silver', 'Silver', 'فضي', 0, 1.00, 1, '#A7B0BE'],
        ['gold', 'Gold', 'ذهبي', 2000, 1.25, 2, '#F8B200'],
        ['platinum', 'Platinum', 'بلاتيني', 5000, 1.50, 3, '#11535F'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('loyalty_programs')) {
            return;
        }

        $referral = (float) (Setting::where('key', 'loyalty_referral_bonus_points')->value('value') ?? 50);
        $referee = (float) (Setting::where('key', 'loyalty_new_customer_bonus_points')->value('value') ?? 50);
        $now = now();

        foreach (DB::table('countries')->pluck('id') as $countryId) {
            if (! DB::table('loyalty_programs')->where('country_id', $countryId)->exists()) {
                DB::table('loyalty_programs')->insert([
                    'id' => (string) Str::uuid(),
                    'country_id' => $countryId,
                    'is_enabled' => true,
                    'earn_points_per_unit' => 0.1,
                    'instore_earn_points_per_unit' => 0.1,
                    'point_value' => 0.05,
                    'min_redeem_points' => 500,
                    'max_redeem_pct' => 30,
                    'pending_days_online' => 0,
                    'pending_days_instore' => 0,
                    'expiry_months' => 12,
                    'rounding' => 'floor',
                    'signup_bonus' => 0,
                    'referral_bonus' => $referral,
                    'referee_bonus' => $referee,
                    'instore_otp_above_amount' => 1000,
                    'allow_vendor_stores' => false,
                    'charge_commission_instore' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (self::TIERS as [$code, $nameEn, $nameAr, $min, $multiplier, $sort, $color]) {
                if (DB::table('loyalty_tiers')->where('country_id', $countryId)->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('loyalty_tiers')->insert([
                    'id' => (string) Str::uuid(),
                    'country_id' => $countryId,
                    'code' => $code,
                    'name_en' => $nameEn,
                    'name_ar' => $nameAr,
                    'min_qualifying_points' => $min,
                    'earn_multiplier' => $multiplier,
                    'sort_order' => $sort,
                    'badge_color' => $color,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $settings = [
            ['loyalty_card_token_ttl_seconds', 90, 'Nawy card QR: seconds a member QR stays valid at the till (the app refreshes it every 60 s).'],
            ['loyalty_expiry_reminder_days', 30, 'Loyalty: remind customers this many days before their points expire.'],
            ['pos_phone_lookup_per_minute', 30, 'In-store POS: maximum customer phone lookups per cashier per minute.'],
            ['pos_manual_discount_max_pct', 10, 'In-store POS: a line discount above this percent needs a supervisor PIN.'],
            ['pos_otp_max_attempts', 5, 'In-store POS: wrong OTP attempts allowed before the code is locked.'],
        ];

        foreach ($settings as [$key, $value, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => 'customers', 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );
            Cache::forget('setting:'.$key);
        }
        Cache::forget('settings:customers');
    }

    public function down(): void
    {
        Setting::whereIn('key', ['loyalty_card_token_ttl_seconds', 'loyalty_expiry_reminder_days', 'pos_phone_lookup_per_minute', 'pos_manual_discount_max_pct', 'pos_otp_max_attempts'])->delete();
    }
};
