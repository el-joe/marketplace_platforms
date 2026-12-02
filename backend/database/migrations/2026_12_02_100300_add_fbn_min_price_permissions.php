<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M2-07: FBN minimum price rules. view = the rules + below-minimum report; manage = create / edit / delete rules.
 * Granted to super_admin, admin and catalog; finance gets view. Other roles opt in via Roles.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const GRANTS = [
        'fbn_min_price.view' => ['super_admin', 'admin', 'catalog', 'finance'],
        'fbn_min_price.manage' => ['super_admin', 'admin', 'catalog'],
    ];

    public function up(): void
    {
        foreach (self::GRANTS as $name => $roles) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::where('guard_name', self::GUARD)
                ->whereIn('name', $roles)
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->whereIn('name', array_keys(self::GRANTS))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
