<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\FlashSale;
use App\Models\FlashSaleOrder;
use App\Models\FlashSaleSubmission;
use App\Services\FlashSaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client note M2-16 / D-05: a live flash sale prices its listing at the flash price
 * (regular price struck through) while stock remains, and releasing sold units is idempotent.
 */
class FlashSaleLivePricingTest extends TestCase
{
    use RefreshDatabase;

    private function makeLiveSubmission(MarketplaceScenario $scenario, array $overrides = []): FlashSaleSubmission
    {
        $sale = FlashSale::create([
            'name_en' => 'Live pricing sale',
            'name_ar' => 'عرض',
            'status' => 'live',
            'submission_opens_at' => now()->subDays(5),
            'submission_closes_at' => now()->subDays(4),
            'review_deadline_at' => now()->subDays(3),
            'sale_starts_at' => now()->subHour(),
            'sale_ends_at' => now()->addHours(4),
            'min_discount_pct' => 10,
            'created_by_admin_id' => Admin::factory()->create()->id,
        ]);

        return FlashSaleSubmission::create(array_merge([
            'flash_sale_id' => $sale->id,
            'vendor_id' => $scenario->vendor->id,
            'vendor_listing_id' => $scenario->vendorListingFbp->id,
            'status' => 'live',
            'flash_price' => round((float) $scenario->vendorListingFbp->price / 2, 2),
            'original_price' => $scenario->vendorListingFbp->price,
            'calculated_discount_pct' => 50,
            'max_quantity_total' => 3,
            'max_quantity_per_customer' => 2,
            'flash_price_currency' => $scenario->country->currency_code,
        ], $overrides));
    }

    public function test_live_submission_prices_listing_at_flash_price_with_regular_price_struck_through(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $submission = $this->makeLiveSubmission($scenario);

        $pricing = app(FlashSaleService::class)->customerPricing($scenario->vendorListingFbp);

        $this->assertEquals((float) $submission->flash_price, (float) $pricing['price']);
        $this->assertEquals((float) $scenario->vendorListingFbp->price, (float) $pricing['compare_at_price']);
        $this->assertSame($submission->id, $pricing['flash_sale_submission_id']);
    }

    public function test_sold_out_submission_falls_back_to_regular_price(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $this->makeLiveSubmission($scenario, ['quantity_sold' => 3]);

        $pricing = app(FlashSaleService::class)->customerPricing($scenario->vendorListingFbp);

        $this->assertEquals((float) $scenario->vendorListingFbp->price, (float) $pricing['price']);
        $this->assertNull($pricing['flash_sale_submission_id']);
    }

    public function test_line_over_per_customer_or_remaining_quantity_does_not_qualify(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $submission = $this->makeLiveSubmission($scenario, ['quantity_sold' => 1]);
        $service = app(FlashSaleService::class);

        $this->assertTrue($service->lineQualifies($submission, 2, null));
        $this->assertFalse($service->lineQualifies($submission, 3, null));
    }

    public function test_releasing_sold_units_is_idempotent(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $submission = $this->makeLiveSubmission($scenario, ['quantity_sold' => 2]);
        $orderItemId = (string) Str::uuid();

        FlashSaleOrder::create([
            'flash_sale_submission_id' => $submission->id,
            'flash_sale_id' => $submission->flash_sale_id,
            'order_item_id' => $orderItemId,
            'quantity' => 2,
            'currency' => $submission->flash_price_currency,
            'flash_price' => $submission->flash_price,
            'original_price' => $submission->original_price,
            'discount_amount' => 1,
        ]);

        $service = app(FlashSaleService::class);
        $service->releaseForOrderItems([$orderItemId]);
        $service->releaseForOrderItems([$orderItemId]);

        $this->assertSame(0, (int) $submission->fresh()->quantity_sold);
        $this->assertSame(2, (int) FlashSaleOrder::where('order_item_id', $orderItemId)->value('released_quantity'));
    }
}
