<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * FBN removal (vendor withdrawal from Nawy warehouses) permissions, granted to super_admin and to every role holding
 * the matching FBN inbound-fee permission:
 *  - fbn_removals.view: the withdrawal requests queue (← fbn_inbound_fees.view).
 *  - fbn_removals.manage: approve / reject / complete a request (← fbn_inbound_fees.settings).
 *  - fbn_removals.settings: per-country removal fee (← fbn_inbound_fees.settings).
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    /** new permission => existing permission whose holders receive it */
    private const PERMISSIONS = [
        'fbn_removals.view' => 'fbn_inbound_fees.view',
        'fbn_removals.manage' => 'fbn_inbound_fees.settings',
        'fbn_removals.settings' => 'fbn_inbound_fees.settings',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name => $grantedAlongside) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::where('guard_name', self::GUARD)
                ->where(fn ($q) => $q->where('name', 'super_admin')
                    ->orWhereHas('permissions', fn ($p) => $p->where('name', $grantedAlongside)->where('guard_name', self::GUARD)))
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
