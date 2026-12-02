<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Wave 2 marketers & affiliates permissions:
 * - M2-20 Nawy promotion links + platform promotion fee rules
 * - M2-02 marketer challenges (tiered gamification)
 * Granted to super_admin and to the roles that already hold the listed permissions.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    /** new permission => existing permissions whose holders receive it */
    private const PERMISSIONS = [
        'platform_promo_links.view' => ['product_link_commission.view', 'marketers.view'],
        'platform_promo_links.manage' => ['product_link_commission.manage', 'marketers.manage'],
        'platform_promotion_fees.manage' => ['product_link_commission.manage'],
        'marketer_challenges.view' => ['marketers.view'],
        'marketer_challenges.manage' => ['marketers.manage'],
        'marketer_challenges.settle' => ['marketer_commission_settings.manage'],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name => $grantedAlongside) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::where('guard_name', self::GUARD)
                ->where(fn ($query) => $query
                    ->where('name', 'super_admin')
                    ->orWhereHas('permissions', fn ($q) => $q->whereIn('name', $grantedAlongside)->where('guard_name', self::GUARD)))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->whereIn('name', array_keys(self::PERMISSIONS))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
