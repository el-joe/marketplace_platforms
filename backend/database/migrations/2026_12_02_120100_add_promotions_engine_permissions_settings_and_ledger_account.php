<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Promotions engine (PROMO-ENGINE.md §6, §8):
 *  - admin permissions: flash_sales.override_lock (edit a listing locked by a live campaign is logged; the
 *    permission gates the admin "override" notice), campaign_proposals.view / campaign_proposals.review;
 *  - vendor permission campaigns.manage (propose campaigns) for the vendor owner role;
 *  - ledger account promotion_fee_revenue for vendor campaign-proposal fees;
 *  - settings: maximum % a seller may pre-authorise, maximum quantity-offer tiers per listing.
 */
return new class extends Migration
{
    /** new admin permission => existing permissions whose holders receive it */
    private const ADMIN_PERMISSIONS = [
        'flash_sales.override_lock' => ['flash_sales.edit'],
        'campaign_proposals.view' => ['flash_sales.view'],
        'campaign_proposals.review' => ['flash_sales.edit'],
    ];

    private const OLD_ENUM = "enum('customer_payment','platform_revenue','platform_commission','seller_payable','gateway_fee','tax_payable','refund_liability','shipping_revenue','cod_clearing','marketer_commission_payable','marketer_payable','carrier_payable','warranty_revenue','coupon_expense','shipping_subsidy_expense','wallet_liability')";

    private const NEW_ENUM = "enum('customer_payment','platform_revenue','platform_commission','seller_payable','gateway_fee','tax_payable','refund_liability','shipping_revenue','cod_clearing','marketer_commission_payable','marketer_payable','carrier_payable','warranty_revenue','coupon_expense','shipping_subsidy_expense','wallet_liability','promotion_fee_revenue')";

    private const SETTINGS = [
        'promo_consent_max_percent' => ['90', 'vendors', 'Promotions (M2-12): the highest % discount a seller may pre-authorise for Nawy campaigns on a listing.'],
        'quantity_offer_max_tiers' => ['5', 'vendors', 'Promotions (M2-03): maximum quantity-offer tiers (buy more, save more) per listing.'],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ADMIN_PERMISSIONS as $name => $grantedAlongside) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);

            Role::where('guard_name', 'admin')
                ->where(fn ($query) => $query
                    ->where('name', 'super_admin')
                    ->orWhereHas('permissions', fn ($q) => $q->whereIn('name', $grantedAlongside)->where('guard_name', 'admin')))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        Permission::firstOrCreate(['name' => 'campaigns.manage', 'guard_name' => 'vendor']);
        Role::where('name', 'vendor_owner')->where('guard_name', 'vendor')->first()?->givePermissionTo('campaigns.manage');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE ledger_entries MODIFY account_type '.self::NEW_ENUM.' NOT NULL');
        }

        foreach (self::SETTINGS as $key => [$value, $category, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => $category, 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );
            Cache::forget('setting:'.$key);
            Cache::forget('settings:'.$category);
        }
    }

    public function down(): void
    {
        Setting::whereIn('key', array_keys(self::SETTINGS))->delete();

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE ledger_entries MODIFY account_type '.self::OLD_ENUM.' NOT NULL');
        }

        Permission::where('guard_name', 'admin')->whereIn('name', array_keys(self::ADMIN_PERMISSIONS))->delete();
        Permission::where('guard_name', 'vendor')->where('name', 'campaigns.manage')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
