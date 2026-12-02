<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Promotions engine (docs/implementation/plans/PROMO-ENGINE.md, client notes M2-03/12/13/15/16/17/18).
 *
 * Extends the flash-sale module (flash_sales stays the campaign header) instead of adding a second campaign system:
 *  - flash_sales: campaign type, scope modes (categories / fulfillment models / vendors), minimum discount as % or
 *    amount, auto-enrolment of opted-in listings, coupon stacking switches, listing lock, dashboard popup.
 *  - flash_sale_category_rules: per-category minimum discount (M2-13).
 *  - flash_sale_targets: vendor / marketer id lists for "selected" and "all except" (M2-16, M2-17).
 *  - flash_sale_popup_views: dashboard popup analytics (M2-17).
 *  - listing_promo_consents: seller opt-in to Nawy promotions with a maximum discount (M2-12).
 *  - listing_quantity_offers: buy-more-save-more tiers on a listing (M2-03).
 *  - campaign_proposals (+ items, messages, fees): vendor campaign proposals and their fees (M2-18).
 *  - flash_sale_submissions / cart_items / order_items: campaign source and quantity-offer pricing per line.
 *
 * Additive only; every step is guarded so a re-run is harmless.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('flash_sales', 'campaign_type')) {
            Schema::table('flash_sales', function (Blueprint $table) {
                $table->string('campaign_type', 20)->default('price_discount')->after('description_ar');
                $table->string('origin', 20)->default('admin')->after('campaign_type');
                $table->char('campaign_proposal_id', 36)->nullable()->after('origin')->index();
                $table->string('category_scope_mode', 20)->default('all')->after('eligible_categories');
                $table->string('fulfillment_scope_mode', 20)->default('all')->after('category_scope_mode');
                $table->json('eligible_fulfillment_models')->nullable()->after('fulfillment_scope_mode');
                $table->string('vendor_scope_mode', 20)->default('all')->after('eligible_fulfillment_models');
                $table->string('min_discount_type', 10)->default('percent')->after('min_discount_pct');
                $table->decimal('min_discount_amount', 19, 4)->nullable()->after('min_discount_type');
                $table->boolean('auto_enrol_opted_in')->default(false)->after('min_discount_amount');
                $table->string('target_discount_type', 10)->nullable()->after('auto_enrol_opted_in');
                $table->decimal('target_discount_value', 19, 4)->nullable()->after('target_discount_type');
                $table->boolean('allow_platform_coupons')->default(true)->after('target_discount_value');
                $table->boolean('allow_vendor_coupons')->default(true)->after('allow_platform_coupons');
                $table->boolean('lock_listings')->default(true)->after('allow_vendor_coupons');
                $table->boolean('popup_enabled')->default(false)->after('lock_listings');
                $table->string('popup_image_en_path')->nullable()->after('popup_enabled');
                $table->string('popup_image_ar_path')->nullable()->after('popup_image_en_path');
                $table->string('popup_link_url', 500)->nullable()->after('popup_image_ar_path');
                $table->string('popup_vendor_mode', 20)->default('none')->after('popup_link_url');
                $table->string('popup_marketer_mode', 20)->default('none')->after('popup_vendor_mode');
                $table->boolean('popup_only_in_scope_sellers')->default(false)->after('popup_marketer_mode');
            });

            // Existing campaigns that already limit categories keep that limit as "selected".
            DB::table('flash_sales')
                ->whereNotNull('eligible_categories')
                ->where('eligible_categories', '!=', '[]')
                ->where('eligible_categories', '!=', 'null')
                ->update(['category_scope_mode' => 'selected']);
        }

        if (! Schema::hasTable('flash_sale_category_rules')) {
            Schema::create('flash_sale_category_rules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('flash_sale_id')->constrained('flash_sales')->cascadeOnDelete();
                $table->char('category_id', 36)->index();
                $table->string('min_discount_type', 10)->default('percent');
                $table->decimal('min_discount_value', 19, 4)->default(0);
                $table->timestamps();

                $table->unique(['flash_sale_id', 'category_id']);
            });
        }

        if (! Schema::hasTable('flash_sale_targets')) {
            Schema::create('flash_sale_targets', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('flash_sale_id')->constrained('flash_sales')->cascadeOnDelete();
                $table->string('purpose', 30);
                $table->string('target_type', 20);
                $table->char('target_id', 36);
                $table->timestamps();

                $table->unique(['flash_sale_id', 'purpose', 'target_id'], 'fst_sale_purpose_target_unique');
                $table->index(['target_type', 'target_id']);
            });
        }

        if (! Schema::hasTable('flash_sale_popup_views')) {
            Schema::create('flash_sale_popup_views', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('flash_sale_id')->constrained('flash_sales')->cascadeOnDelete();
                $table->string('viewer_type', 20);
                $table->char('viewer_id', 36);
                $table->unsignedInteger('views_count')->default(0);
                $table->timestamp('last_viewed_at')->nullable();
                $table->timestamp('clicked_at')->nullable();
                $table->timestamps();

                $table->unique(['flash_sale_id', 'viewer_type', 'viewer_id'], 'fspv_sale_viewer_unique');
            });
        }

        if (! Schema::hasTable('listing_promo_consents')) {
            Schema::create('listing_promo_consents', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('listing_type', 20);
                $table->char('listing_id', 36);
                $table->boolean('opted_in')->default(false);
                $table->string('max_discount_type', 10)->default('percent');
                $table->decimal('max_discount_value', 19, 4)->default(0);
                $table->char('currency', 3)->nullable();
                $table->string('updated_by_type', 20)->nullable();
                $table->char('updated_by_id', 36)->nullable();
                $table->timestamps();

                $table->unique(['listing_type', 'listing_id']);
                $table->index('opted_in');
            });
        }

        if (! Schema::hasTable('listing_quantity_offers')) {
            Schema::create('listing_quantity_offers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('listing_type', 20);
                $table->char('listing_id', 36);
                $table->unsignedSmallInteger('min_qty');
                $table->string('offer_type', 20);
                $table->decimal('value', 19, 4)->nullable();
                $table->unsignedSmallInteger('free_units')->nullable();
                $table->string('availability', 20)->default('always');
                $table->boolean('is_active')->default(true);
                $table->timestamp('valid_from')->nullable();
                $table->timestamp('valid_until')->nullable();
                $table->char('currency', 3)->nullable();
                $table->timestamps();

                $table->index(['listing_type', 'listing_id']);
            });
        }

        if (! Schema::hasTable('campaign_proposals')) {
            Schema::create('campaign_proposals', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->char('vendor_id', 36)->index();
                $table->char('country_id', 36)->nullable()->index();
                $table->char('currency', 3);
                $table->string('status', 30)->default('draft')->index();
                $table->string('title', 200);
                $table->string('campaign_type', 20)->default('price_discount');
                $table->timestamp('proposed_start_at')->nullable();
                $table->unsignedSmallInteger('proposed_days')->default(7);
                $table->string('fee_model', 20)->default('fixed');
                $table->decimal('fee_fixed_amount', 19, 4)->default(0);
                $table->decimal('fee_percent', 5, 2)->default(0);
                $table->boolean('needs_banner')->default(false);
                $table->string('banner_pricing_model', 30)->nullable();
                $table->string('banner_period', 20)->nullable();
                $table->string('banner_placement', 255)->nullable();
                $table->char('paid_ad_slot_id', 36)->nullable();
                $table->text('notes')->nullable();
                $table->text('admin_reply')->nullable();
                $table->char('reviewed_by_admin_id', 36)->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->char('flash_sale_id', 36)->nullable()->index();
                $table->char('paid_ad_booking_id', 36)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaign_proposal_items')) {
            Schema::create('campaign_proposal_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('campaign_proposal_id')->constrained('campaign_proposals')->cascadeOnDelete();
                $table->char('vendor_listing_id', 36)->index();
                $table->decimal('proposed_price', 19, 4)->nullable();
                $table->string('proposed_discount_type', 10)->nullable();
                $table->decimal('proposed_discount_value', 19, 4)->nullable();
                $table->json('quantity_offer_snapshot')->nullable();
                $table->unsignedInteger('max_quantity')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaign_proposal_messages')) {
            Schema::create('campaign_proposal_messages', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('campaign_proposal_id')->constrained('campaign_proposals')->cascadeOnDelete();
                $table->string('author_type', 20);
                $table->char('author_id', 36)->nullable();
                $table->text('body');
                $table->string('attachment_path')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaign_proposal_fees')) {
            Schema::create('campaign_proposal_fees', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('campaign_proposal_id')->constrained('campaign_proposals')->cascadeOnDelete();
                $table->char('vendor_id', 36)->index();
                $table->char('currency', 3);
                $table->string('kind', 20);
                $table->char('sub_order_id', 36)->nullable();
                $table->decimal('base_amount', 19, 4)->default(0);
                $table->decimal('amount', 19, 4);
                $table->string('status', 20)->default('pending')->index();
                $table->string('settlement', 30)->nullable();
                $table->char('wallet_transaction_id', 36)->nullable();
                $table->unsignedBigInteger('payout_id')->nullable()->index();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();

                $table->unique(['campaign_proposal_id', 'kind', 'sub_order_id'], 'cpf_proposal_kind_suborder_unique');
            });
        }

        if (! Schema::hasColumn('flash_sale_submissions', 'source')) {
            Schema::table('flash_sale_submissions', function (Blueprint $table) {
                $table->string('source', 20)->default('manual')->after('status');
                $table->string('applied_discount_type', 10)->nullable()->after('calculated_discount_pct');
                $table->decimal('applied_discount_value', 19, 4)->nullable()->after('applied_discount_type');
                $table->json('quantity_offer_snapshot')->nullable()->after('applied_discount_value');
                $table->string('listing_type', 20)->default('vendor')->after('admin_listing_id');
                $table->char('marketer_listing_id', 36)->nullable()->after('listing_type')->index();
            });
        }

        if (! Schema::hasColumn('cart_items', 'quantity_offer_id')) {
            Schema::table('cart_items', function (Blueprint $table) {
                $table->char('quantity_offer_id', 36)->nullable()->after('flash_sale_submission_id');
                $table->char('campaign_flash_sale_id', 36)->nullable()->after('quantity_offer_id');
                $table->decimal('pre_offer_unit_price', 19, 4)->nullable()->after('unit_price');
                $table->decimal('quantity_offer_discount', 19, 4)->default(0)->after('pre_offer_unit_price');
            });
        }

        if (! Schema::hasColumn('order_items', 'quantity_offer_id')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->decimal('original_unit_price', 19, 4)->nullable()->after('unit_price');
                $table->decimal('campaign_discount_amount', 19, 4)->default(0)->after('original_unit_price');
                $table->decimal('quantity_offer_discount_amount', 19, 4)->default(0)->after('campaign_discount_amount');
                $table->char('quantity_offer_id', 36)->nullable()->after('flash_sale_submission_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['original_unit_price', 'campaign_discount_amount', 'quantity_offer_discount_amount', 'quantity_offer_id']);
        });
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['quantity_offer_id', 'campaign_flash_sale_id', 'pre_offer_unit_price', 'quantity_offer_discount']);
        });
        Schema::table('flash_sale_submissions', function (Blueprint $table) {
            $table->dropIndex(['marketer_listing_id']);
            $table->dropColumn(['source', 'applied_discount_type', 'applied_discount_value', 'quantity_offer_snapshot', 'listing_type', 'marketer_listing_id']);
        });
        Schema::dropIfExists('campaign_proposal_fees');
        Schema::dropIfExists('campaign_proposal_messages');
        Schema::dropIfExists('campaign_proposal_items');
        Schema::dropIfExists('campaign_proposals');
        Schema::dropIfExists('listing_quantity_offers');
        Schema::dropIfExists('listing_promo_consents');
        Schema::dropIfExists('flash_sale_popup_views');
        Schema::dropIfExists('flash_sale_targets');
        Schema::dropIfExists('flash_sale_category_rules');
        Schema::table('flash_sales', function (Blueprint $table) {
            $table->dropIndex(['campaign_proposal_id']);
            $table->dropColumn([
                'campaign_type', 'origin', 'campaign_proposal_id', 'category_scope_mode', 'fulfillment_scope_mode',
                'eligible_fulfillment_models', 'vendor_scope_mode', 'min_discount_type', 'min_discount_amount',
                'auto_enrol_opted_in', 'target_discount_type', 'target_discount_value', 'allow_platform_coupons',
                'allow_vendor_coupons', 'lock_listings', 'popup_enabled', 'popup_image_en_path', 'popup_image_ar_path',
                'popup_link_url', 'popup_vendor_mode', 'popup_marketer_mode', 'popup_only_in_scope_sellers',
            ]);
        });
    }
};
