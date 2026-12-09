<?php

namespace Tests\Feature\Fbn;

use App\Models\Admin;
use App\Models\FbnInboundFee;
use App\Models\FbnInboundFeeSetting;
use App\Models\FbnInboundRequest;
use App\Models\FlashSale;
use App\Services\Fbn\InboundProcessingFeeService;
use App\Services\Promotions\CampaignDiscountFloor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** NW-16 (FBN inbound fee free period from → to) and NW-22 (per-category flash-sale minimum discount, global fallback). */
class FreePeriodAndCategoryFloorTest extends TestCase
{
    use RefreshDatabase;

    private function setting(array $attrs = []): FbnInboundFeeSetting
    {
        return new FbnInboundFeeSetting($attrs + [
            'is_enabled' => true, 'fee_basis' => 'per_shipment', 'fee_amount' => 10, 'currency' => 'AED', 'free_window_date' => 'received_at',
        ]);
    }

    public function test_fee_is_zero_inside_the_free_period_and_charged_outside_it(): void
    {
        $service = app(InboundProcessingFeeService::class);
        $setting = $this->setting(['free_period_enabled' => true, 'free_period_from' => '2026-12-10', 'free_period_to' => '2026-12-20']);
        $request = new FbnInboundRequest;

        $inside = $service->quote($setting, $request, 5, CarbonImmutable::parse('2026-12-20 23:00'));
        $this->assertTrue($inside['free']);
        $this->assertSame(FbnInboundFee::WAIVE_FREE_PERIOD, $inside['free_reason']);
        $this->assertEquals(0, $inside['amount']);

        $outside = $service->quote($setting, $request, 5, CarbonImmutable::parse('2026-12-21 00:00'));
        $this->assertFalse($outside['free']);
        $this->assertEquals(10, $outside['amount']);

        $setting->free_period_enabled = false;
        $this->assertEquals(10, $service->quote($setting, $request, 5, CarbonImmutable::parse('2026-12-15'))['amount']);
    }

    public function test_shipment_is_free_up_to_the_free_unit_allowance(): void
    {
        $service = app(InboundProcessingFeeService::class);
        $request = new FbnInboundRequest;
        $date = CarbonImmutable::parse('2026-12-15');

        $perShipment = $this->setting(['free_units_per_shipment' => 10]);
        $within = $service->quote($perShipment, $request, 10, $date);
        $this->assertTrue($within['free']);
        $this->assertSame(FbnInboundFee::WAIVE_FREE_QUANTITY, $within['free_reason']);
        $this->assertEquals(10, $service->quote($perShipment, $request, 11, $date)['amount']);

        $perUnit = $this->setting(['fee_basis' => 'per_unit', 'fee_amount' => 2, 'free_units_per_shipment' => 10]);
        $this->assertEquals(6, $service->quote($perUnit, $request, 13, $date)['amount'], 'only the 3 units above the allowance are charged');
    }

    public function test_settings_form_validates_free_period_order(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        foreach (['fbn_inbound_fees.view', 'fbn_inbound_fees.settings', 'vendors.assigned_only'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['fbn_inbound_fees.view', 'fbn_inbound_fees.settings']);

        $base = ['is_enabled' => 1, 'fee_basis' => 'per_shipment', 'fee_amount' => 5, 'free_window_date' => 'received_at'];
        $url = route('admin.fbn.inbound-fees.settings.update', $scenario->country->id);

        $this->actingAs($admin, 'admin')
            ->put($url, $base + ['free_period_enabled' => 1, 'free_period_from' => '2026-12-20', 'free_period_to' => '2026-12-10'])
            ->assertSessionHasErrors('free_period_to');
        $this->actingAs($admin, 'admin')
            ->put($url, $base + ['free_period_enabled' => 1, 'free_period_from' => '2026-12-10'])
            ->assertSessionHasErrors('free_period_to');
        $this->actingAs($admin, 'admin')
            ->put($url, $base + ['free_period_enabled' => 1, 'free_period_from' => '2026-12-10', 'free_period_to' => '2026-12-20'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $saved = FbnInboundFeeSetting::where('country_id', $scenario->country->id)->sole();
        $this->assertTrue($saved->hasFreePeriod());
    }

    public function test_flash_sale_minimum_is_per_category_with_global_fallback(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $sale = FlashSale::create([
            'name_en' => 'Floor sale', 'name_ar' => 'عرض', 'status' => 'draft',
            'submission_opens_at' => now(), 'submission_closes_at' => now()->addDay(), 'review_deadline_at' => now()->addDays(2),
            'sale_starts_at' => now()->addDays(3), 'sale_ends_at' => now()->addDays(4),
            'min_discount_pct' => 10, 'created_by_admin_id' => Admin::factory()->create()->id,
        ]);
        $floor = app(CampaignDiscountFloor::class);

        $fallback = $floor->minimumFor($sale, $scenario->category->id, 200);
        $this->assertEquals(20, $fallback['amount']);
        $this->assertNull($fallback['category_id']);

        $floor->syncRules($sale, [['category_id' => $scenario->category->id, 'min_discount_type' => 'percent', 'min_discount_value' => 30]]);
        $this->assertDatabaseHas('flash_sale_category_rules', ['flash_sale_id' => $sale->id, 'category_id' => $scenario->category->id]);
        $rule = $floor->minimumFor($sale, $scenario->category->id, 200);
        $this->assertEquals(60, $rule['amount']);
        $this->assertSame($scenario->category->id, $rule['category_id']);

        $listing = $scenario->vendorListingFbp;
        $this->expectException(ValidationException::class);
        $floor->assertMeets($sale, $listing, (float) $listing->price * 0.8);
    }
}
