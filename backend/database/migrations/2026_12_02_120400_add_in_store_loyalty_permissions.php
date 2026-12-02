<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M1-02: admin permissions for stores, store staff, POS reports and the loyalty program. Granted to super_admin and
 * to the roles that already hold the closest existing permission.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    /** new permission => existing permissions whose holders receive it */
    private const PERMISSIONS = [
        'stores.view' => ['warehouses.view', 'analytics.view'],
        'stores.manage' => ['warehouses.manage'],
        'store_staff.manage' => ['warehouses.manage'],
        'pos_reports.view' => ['analytics.view'],
        'loyalty.view' => ['customers.view', 'settings.view'],
        'loyalty.settings' => ['settings.edit'],
        'loyalty.adjust' => ['customers.edit'],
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
