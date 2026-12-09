<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vendor requests to add a brand to the catalog. An admin approves (creates or links a
 * Brand via brand_id) or rejects with a reason. See App\Services\Catalog\BrandRequestService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')->nullable()->constrained('vendors')->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_ar');
            // Path on the public disk (brand-requests/{id}/...)
            $table->string('logo_path')->nullable();
            $table->string('website', 500)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignUuid('reviewed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignUuid('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['vendor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_requests');
    }
};
