<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M1-01: Marketing → Cart upsell (Nawy Options). Granted to super_admin, marketing_admin and
 * every role that already manages the cart card offers (the sibling cart marketing screen).
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const PERMISSIONS = ['cart_upsell.view', 'cart_upsell.manage'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            Role::where('guard_name', self::GUARD)
                ->where(fn ($query) => $query
                    ->whereIn('name', ['super_admin', 'marketing_admin'])
                    ->orWhereHas('permissions', fn ($q) => $q->where('name', 'cart_card_offers.view')->where('guard_name', self::GUARD)))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->whereIn('name', self::PERMISSIONS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
