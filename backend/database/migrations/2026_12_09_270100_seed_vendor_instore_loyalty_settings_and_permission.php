<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Nawy loyalty at vendor shops: global switch + how points spent at a vendor are settled (Admin → Settings,
 * category customers like the other loyalty settings), and the vendor team permission loyalty.instore for the
 * owner and manager roles. Live-safe: rows only inserted when missing.
 */
return new class extends Migration
{
    private const SETTINGS = [
        'loyalty_vendor_instore_enabled' => ['1', 'Nawy loyalty: allow vendors (enabled one by one on the vendor page) to sell in person with Nawy points.'],
        'loyalty_vendor_redemption_settlement' => ['platform_reimburses', 'Nawy loyalty: points a customer spends at a vendor shop — platform_reimburses (credited to the vendor on the next payout) or vendor_absorbs (vendor gives the discount at its own cost).'],
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as $key => [$value, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => 'customers', 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );
            Cache::forget('setting:'.$key);
        }
        Cache::forget('settings:customers');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::firstOrCreate(['name' => 'loyalty.instore', 'guard_name' => 'vendor']);
        Role::where('guard_name', 'vendor')->whereIn('name', ['vendor_owner', 'vendor_manager'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Setting::whereIn('key', array_keys(self::SETTINGS))->delete();
        Permission::where('guard_name', 'vendor')->where('name', 'loyalty.instore')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
