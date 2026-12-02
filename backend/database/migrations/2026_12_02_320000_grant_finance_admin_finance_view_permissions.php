<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * R14 (owner-approved 2026-12-02): the finance_admin role saw no Finance menu item, because its
 * defaults (orders.refund, settings.payment_gateways) are not the permissions the Finance screens'
 * routes enforce (admin.permission:payouts.view, transactions.view, ledger.view, wallets.view,
 * subscriptions.view, analytics.view for Financial reports). The menu already uses the route
 * permissions, so showing the items without these grants would only produce 403 links.
 *
 * Additive only: grants the read (".view") permissions to the existing finance_admin admin-guard role.
 * Nothing is revoked; approve/manage permissions (payouts.approve, wallets.manage, …) are not granted.
 * Does nothing if the role or a permission does not exist.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const ROLE = 'finance_admin';

    private const PERMISSIONS = [
        'payouts.view',
        'transactions.view',
        'ledger.view',
        'wallets.view',
        'subscriptions.view',
        'analytics.view',
    ];

    public function up(): void
    {
        $role = Role::where('name', self::ROLE)->where('guard_name', self::GUARD)->first();
        if ($role === null) {
            return;
        }

        $permissions = Permission::where('guard_name', self::GUARD)->whereIn('name', self::PERMISSIONS)->get();
        $role->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally empty: administrators may rely on these grants after deploy, and removing
        // permissions from an editable role on rollback could take away access they granted themselves.
    }
};
