<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer profile photo (customer app: POST /profile/avatar), stored through the AVIF image pipeline.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'avatar_path')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('qr_code_path');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'avatar_path')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropColumn('avatar_path');
            });
        }
    }
};
