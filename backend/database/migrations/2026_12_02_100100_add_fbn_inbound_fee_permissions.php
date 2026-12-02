<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M1-04: FBN inbound processing fee permissions.
 *  - fbn_inbound_fees.view: the fee list.
 *  - fbn_inbound_fees.settings: per-country fee basis, amount and monthly free window.
 *  - fbn_inbound_fees.reverse: reverse a charged fee (finance correction, logged).
 * Granted to super_admin and admin; finance gets view + reverse. Other roles opt in via Roles.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const GRANTS = [
        'fbn_inbound_fees.view' => ['super_admin', 'admin', 'finance'],
        'fbn_inbound_fees.settings' => ['super_admin', 'admin'],
        'fbn_inbound_fees.reverse' => ['super_admin', 'admin', 'finance'],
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
