<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M2-09 / M2-35: `ai.assist` opens the AI write / translate / category & price suggestion buttons in admin forms.
 * Granted to super_admin and to every role that can already edit the content those forms save.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const GRANTED_ALONGSIDE = ['products.edit', 'products.create', 'categories.edit', 'brands.edit', 'blog.manage'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(['name' => 'ai.assist', 'guard_name' => self::GUARD]);

        Role::where('guard_name', self::GUARD)
            ->where(fn ($query) => $query
                ->where('name', 'super_admin')
                ->orWhereHas('permissions', fn ($q) => $q->whereIn('name', self::GRANTED_ALONGSIDE)->where('guard_name', self::GUARD)))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->where('name', 'ai.assist')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
