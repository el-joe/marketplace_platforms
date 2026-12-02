<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer opt-out for push notifications (next to the marketing email/SMS/WhatsApp preferences).
 * On by default; CustomerFCMService skips customers who turned it off.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'push_notifications_enabled')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->boolean('push_notifications_enabled')->default(true)->after('marketing_whatsapp_enabled');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'push_notifications_enabled')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropColumn('push_notifications_enabled');
            });
        }
    }
};
