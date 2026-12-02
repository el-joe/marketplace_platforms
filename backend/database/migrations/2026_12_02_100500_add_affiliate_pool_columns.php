<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * M2-01: open affiliate pool (offers market).
 * - marketer_campaigns: an offer is an open campaign listed in the pool with the vendor's offer commission rate and
 *   an optional buyer discount (vendor-funded, carried by the claim code).
 * - affiliate_promo_codes: a claim code is tied to its invitation / campaign / listing and to the vendor-funded
 *   product coupon that gives the buyer the discount at the cart.
 * - marketer_campaign_materials: ad materials (images / videos / captions) the vendor attaches to an offer.
 * - marketer_campaign_samples.requested_at / request_status: a sample a marketer asked for when claiming.
 * - setting marketer / affiliate_pool_min_stock (default 10).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('marketer_campaigns', 'listed_in_pool')) {
            Schema::table('marketer_campaigns', function (Blueprint $table) {
                $table->boolean('listed_in_pool')->default(false);
                $table->decimal('offer_commission_rate', 5, 2)->nullable();
                $table->string('offer_buyer_discount_type', 10)->nullable(); // percent | amount
                $table->decimal('offer_buyer_discount_value', 12, 2)->nullable();
                $table->boolean('offer_influencers_allowed')->default(true);
                $table->timestamp('pool_published_at')->nullable();
                $table->index(['listed_in_pool', 'status', 'country_id'], 'mc_pool_index');
            });
        }

        if (! Schema::hasColumn('affiliate_promo_codes', 'marketer_campaign_invitation_id')) {
            Schema::table('affiliate_promo_codes', function (Blueprint $table) {
                $table->uuid('marketer_campaign_invitation_id')->nullable()->index();
                $table->uuid('marketer_campaign_id')->nullable()->index();
                $table->uuid('vendor_listing_id')->nullable();
                $table->uuid('coupon_id')->nullable()->index();
                $table->string('funded_by', 10)->default('vendor');
            });
        }

        if (! Schema::hasTable('marketer_campaign_materials')) {
            Schema::create('marketer_campaign_materials', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('marketer_campaign_id')->constrained('marketer_campaigns')->cascadeOnDelete();
                $table->string('type', 10)->default('image'); // image | video | text | file
                $table->string('path')->nullable();
                $table->text('caption_ar')->nullable();
                $table->text('caption_en')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('marketer_campaign_samples', 'request_status')) {
            Schema::table('marketer_campaign_samples', function (Blueprint $table) {
                $table->string('request_status', 12)->nullable(); // requested | approved | declined (pool sample requests)
                $table->timestamp('requested_at')->nullable();
            });
        }

        Setting::firstOrCreate(
            ['key' => 'affiliate_pool_min_stock'],
            ['value' => 10, 'category' => 'marketer', 'description' => 'Offers market: a listing must keep at least this stock (or its category minimum, whichever is higher, plus reserved samples) to be listed; below it the offer is paused and hidden.', 'is_encrypted' => 0, 'is_public' => 0]
        );
        Cache::forget('setting:affiliate_pool_min_stock');
        Cache::forget('settings:marketer');
    }

    public function down(): void
    {
        Setting::where('key', 'affiliate_pool_min_stock')->delete();
        Schema::table('marketer_campaign_samples', fn (Blueprint $table) => $table->dropColumn(['request_status', 'requested_at']));
        Schema::dropIfExists('marketer_campaign_materials');
        Schema::table('affiliate_promo_codes', fn (Blueprint $table) => $table->dropColumn(['marketer_campaign_invitation_id', 'marketer_campaign_id', 'vendor_listing_id', 'coupon_id', 'funded_by']));
        Schema::table('marketer_campaigns', function (Blueprint $table) {
            $table->dropIndex('mc_pool_index');
            $table->dropColumn(['listed_in_pool', 'offer_commission_rate', 'offer_buyer_discount_type', 'offer_buyer_discount_value', 'offer_influencers_allowed', 'pool_published_at']);
        });
    }
};
