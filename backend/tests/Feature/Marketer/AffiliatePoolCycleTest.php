<?php

namespace Tests\Feature\Marketer;

use App\Models\Admin;
use App\Models\AffiliatePromoCode;
use App\Models\VendorAdmin;
use App\Services\Inventory\InventoryService;
use App\Services\Marketer\AffiliatePoolService;
use App\Services\MarketerCampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\Support\CampaignSampleFixtures as F;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * QA NW-19: open affiliate market. Vendor publishes an offer -> influencer picks it and gets a tracking link + code;
 * the admin min-stock setting (affiliate_pool_min_stock) blocks publishing and claiming below it.
 */
class AffiliatePoolCycleTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    private AffiliatePoolService $pool;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Notification::fake();
        $this->withoutVite();
        $this->s = MarketplaceScenario::make()->build();
        F::categoryQty($this->s, minStock: 0);
        F::setting('min_affiliate_commission_percentage', 0);
        $this->pool = app(AffiliatePoolService::class);
    }

    private function stock(): int
    {
        return app(InventoryService::class)->availableStock($this->s->vendorListingFbn);
    }

    private function publish()
    {
        $campaign = $this->pool->publish($this->s->vendor, $this->s->vendorListingFbn, [
            'commission_rate' => 10, 'influencers_allowed' => true, 'ends_at' => now()->addMonth()->toDateString(),
        ]);
        app(MarketerCampaignService::class)->approveCampaign($campaign, Admin::factory()->create());

        return $campaign->fresh();
    }

    public function test_offers_never_give_the_buyer_a_discount_even_if_one_is_posted(): void
    {
        F::setting('affiliate_pool_min_stock', 1);
        $campaign = $this->pool->publish($this->s->vendor, $this->s->vendorListingFbn, [
            'commission_rate' => 10, 'buyer_discount_type' => 'percent', 'buyer_discount_value' => 15,
            'ends_at' => now()->addMonth()->toDateString(),
        ]);
        app(MarketerCampaignService::class)->approveCampaign($campaign, Admin::factory()->create());

        $this->assertNull($campaign->fresh()->offer_buyer_discount_type);
        $code = $this->pool->claim($campaign->fresh(), F::influencer($this->s))['code'];
        $this->assertNull($code->coupon_id, 'the claim code is a tracking code, not a buyer coupon');
    }

    public function test_publishing_below_the_admin_min_stock_is_refused(): void
    {
        F::setting('affiliate_pool_min_stock', $this->stock() + 1);

        $this->expectException(ValidationException::class);
        $this->publish();
    }

    public function test_influencer_picks_an_offer_and_gets_a_tracking_link_and_the_vendor_sees_it(): void
    {
        F::setting('affiliate_pool_min_stock', 1);
        $campaign = $this->publish();
        $influencer = F::influencer($this->s);

        $result = $this->pool->claim($campaign, $influencer);

        $this->assertSame('accepted', $result['invitation']->status);
        $this->assertNotEmpty($result['invitation']->referral_link);
        $this->assertInstanceOf(AffiliatePromoCode::class, $result['code']);
        $this->assertSame($result['invitation']->id, $this->pool->claim($campaign, $influencer)['invitation']->id, 'claim is idempotent');

        Permission::firstOrCreate(['name' => 'marketer_campaigns.view', 'guard_name' => 'vendor']);
        $owner = VendorAdmin::create([
            'vendor_id' => $this->s->vendor->id, 'name' => 'Owner', 'email' => 'owner-'.Str::random(6).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        $owner->givePermissionTo('marketer_campaigns.view');

        $this->actingAs($owner, 'vendor')->get(route('partner.offers-market.index'))
            ->assertOk()
            ->assertSee($influencer->name)
            ->assertSee($result['invitation']->referral_link, false);
    }

    public function test_offer_below_min_stock_is_hidden_and_cannot_be_claimed(): void
    {
        F::setting('affiliate_pool_min_stock', 1);
        $campaign = $this->publish();
        $affiliate = F::affiliate($this->s);
        $this->assertSame(1, $this->pool->browse($affiliate, ['pool_only' => true])->total());

        F::setting('affiliate_pool_min_stock', $this->stock() + 1);

        $this->assertSame(0, $this->pool->browse($affiliate, ['pool_only' => true])->total());
        $this->expectException(ValidationException::class);
        $this->pool->claim($campaign, $affiliate);
    }
}
