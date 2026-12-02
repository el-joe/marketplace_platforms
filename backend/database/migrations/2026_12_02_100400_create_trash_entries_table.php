<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * M2-25: admin trash bin.
 *
 *  - trash_entries: index of soft-deleted items of the whitelisted (restorable) models, with who deleted them, when they
 *    are purged, and what happened (restored / purged / kept because referenced). Financial records (orders, payments,
 *    wallets, ledger, payouts) are never registered.
 *  - Settings → General: trash_retention_days (default 30, the client's suggested answer; 0 = keep forever).
 *  - Permissions: trash.view, trash.restore, trash.restore_sensitive (money / third-party items), trash.purge,
 *    trash.settings. super_admin and admin get all; operations gets view + restore.
 */
return new class extends Migration
{
    private const GUARD = 'admin';

    private const GRANTS = [
        'trash.view' => ['super_admin', 'admin', 'operations'],
        'trash.restore' => ['super_admin', 'admin', 'operations'],
        'trash.restore_sensitive' => ['super_admin', 'admin'],
        'trash.purge' => ['super_admin'],
        'trash.settings' => ['super_admin'],
    ];

    public function up(): void
    {
        Schema::create('trash_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('trashable_type');
            $table->string('trashable_id', 64);
            $table->string('type_key', 50)->index()->comment('Registry key, e.g. category, brand, voucher');
            $table->string('label');
            $table->uuid('country_id')->nullable()->index();
            $table->string('risk_class', 10)->default('safe')->comment('safe | caution');
            $table->string('deleted_by_type', 50)->nullable();
            $table->string('deleted_by_id', 64)->nullable();
            $table->string('deleted_by_name')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('purge_after')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->string('restored_by_id', 64)->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->string('purge_skipped_reason')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();

            $table->index(['trashable_type', 'trashable_id']);
            $table->index(['purge_after', 'purged_at', 'restored_at']);
        });

        Setting::firstOrCreate(
            ['key' => 'trash_retention_days'],
            ['value' => 30, 'category' => 'general', 'description' => 'Trash bin: deleted items can be restored for this many days, then safe items are permanently deleted (0 = keep forever).', 'is_encrypted' => 0, 'is_public' => 0]
        );
        Cache::forget('setting:trash_retention_days');
        Cache::forget('settings:general');

        foreach (self::GRANTS as $name => $roles) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
            Role::where('guard_name', self::GUARD)->whereIn('name', $roles)->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', self::GUARD)->whereIn('name', array_keys(self::GRANTS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Setting::where('key', 'trash_retention_days')->delete();
        Cache::forget('setting:trash_retention_days');
        Schema::dropIfExists('trash_entries');
    }
};
