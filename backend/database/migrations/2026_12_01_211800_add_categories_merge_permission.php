<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * X-04: merging two categories (Admin → Categories → "Merge into…") has its own permission.
 * It goes to super_admin and to every role that may already delete categories, because a
 * merge ends with the source category soft-deleted.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(['name' => 'categories.merge', 'guard_name' => self::GUARD]);

        Role::where('guard_name', self::GUARD)
            ->where(fn ($query) => $query
                ->where('name', 'super_admin')
                ->orWhereHas('permissions', fn ($q) => $q->where('name', 'categories.delete')->where('guard_name', self::GUARD)))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->where('name', 'categories.merge')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
