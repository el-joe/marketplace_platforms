<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions for the admin "Brand Requests" queue (Admin\BrandRequestController).
 * Viewing goes to every role that can view brands; reviewing (approve / reject)
 * to every role that can create brands. super_admin passes via Gate::before.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    /** new permission => existing permission whose holders receive it */
    private const PERMISSIONS = [
        'brand_requests.view' => 'brands.view',
        'brand_requests.review' => 'brands.create',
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
