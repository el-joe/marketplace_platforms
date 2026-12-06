<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Services\FlashSaleService;
use App\Services\Promotions\CampaignLockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * NW-23 (M2-15): a listing in a live, locking campaign cannot be changed by its seller and its stock can only grow.
 * NW-24 / NW-25: a campaign created from the admin form keeps its type and ticked categories, and announces
 * itself on the vendor dashboard by default.
 */
class FlashSaleCampaignLockAndDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private function liveCampaign(MarketplaceScenario $scenario, bool $lock = true): FlashSale
    {
        $sale = FlashSale::create([
            'name_en' => 'White Friday', 'name_ar' => 'الجمعة البيضاء', 'status' => 'live',
            'submission_opens_at' => now()->subDays(5), 'submission_closes_at' => now()->subDays(4),
            'review_deadline_at' => now()->subDays(3), 'sale_starts_at' => now()->subHour(), 'sale_ends_at' => now()->addDay(),
            'min_discount_pct' => 10, 'lock_listings' => $lock, 'created_by_admin_id' => Admin::factory()->create()->id,
        ]);

        FlashSaleSubmission::create([
            'flash_sale_id' => $sale->id, 'vendor_id' => $scenario->vendor->id, 'vendor_listing_id' => $scenario->vendorListingFbp->id,
            'status' => 'live', 'flash_price' => round((float) $scenario->vendorListingFbp->price / 2, 2),
            'original_price' => $scenario->vendorListingFbp->price, 'calculated_discount_pct' => 50,
            'max_quantity_total' => 3, 'flash_price_currency' => $scenario->country->currency_code,
        ]);

        return $sale;
    }

    private function actAsVendor(Vendor $vendor): void
    {
        $this->actingAs(VendorAdmin::create([
            'vendor_id' => $vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]), 'vendor');
    }

    public function test_seller_cannot_edit_or_reduce_stock_of_a_listing_in_a_live_locking_campaign(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $this->liveCampaign($scenario);
        $this->actAsVendor($scenario->vendor);
        $locks = app(CampaignLockService::class);
        $listing = $scenario->vendorListingFbp->fresh();

        $locks->assertStockChange($listing, 5); // increasing stock stays allowed

        try {
            $locks->assertStockChange($listing, -1);
            $this->fail('Stock decrease was allowed during the campaign.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('الجمعة البيضاء', collect($e->errors())->flatten()->first());
        }

        $this->expectException(ValidationException::class);
        $listing->update(['price' => (float) $listing->price + 1]);
    }

    public function test_campaign_without_lock_leaves_the_listing_editable(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $this->liveCampaign($scenario, lock: false);
        $this->actAsVendor($scenario->vendor);
        $listing = $scenario->vendorListingFbp->fresh();

        app(CampaignLockService::class)->assertStockChange($listing, -1);
        $listing->update(['price' => (float) $listing->price + 1]);

        $this->assertEquals((float) $scenario->vendorListingFbp->price + 1, (float) $listing->fresh()->price);
    }

    public function test_created_campaign_keeps_type_and_categories_and_enables_the_vendor_popup(): void
    {
        $scenario = MarketplaceScenario::make()->build();

        $sale = app(FlashSaleService::class)->create([
            'name_en' => 'Bundles week', 'name_ar' => 'أسبوع الحزم', 'campaign_type' => FlashSale::TYPE_QUANTITY_BUNDLE,
            'submission_opens_at' => now()->addDay(), 'submission_closes_at' => now()->addDays(2),
            'review_deadline_at' => now()->addDays(3), 'sale_starts_at' => now()->addDays(4), 'sale_ends_at' => now()->addDays(5),
            'min_discount_pct' => 10, 'eligible_categories' => [$scenario->category->id],
        ], Admin::factory()->create())->fresh();

        $this->assertSame(FlashSale::TYPE_QUANTITY_BUNDLE, $sale->campaign_type);
        $this->assertSame('selected', $sale->category_scope_mode);
        $this->assertTrue((bool) $sale->popup_enabled);
        $this->assertSame('all', $sale->popup_vendor_mode);
    }
}
