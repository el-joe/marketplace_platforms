<?php

namespace Tests\Feature\Loyalty;

use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\LoyaltyProgram;
use App\Models\StoreSale;
use App\Models\VendorAdmin;
use App\Services\Loyalty\LoyaltyCardTokenService;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Pos\PosCustomerLookupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** Nawy loyalty sale in person at a vendor shop: admin switch, earn per the country rules, points credited to the vendor. */
class VendorInstoreLoyaltySaleTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    private VendorAdmin $owner;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->s = MarketplaceScenario::make()->build();
        LoyaltyProgram::create([
            'country_id' => $this->s->country->id, 'is_enabled' => true, 'earn_points_per_unit' => 0.1, 'instore_earn_points_per_unit' => 0.1,
            'point_value' => 0.05, 'min_redeem_points' => 100, 'max_redeem_pct' => 30, 'expiry_months' => 12, 'pending_days_instore' => 0,
        ]);
        $this->customer = Customer::create(['name' => 'Walk In', 'email' => 'walkin@example.test', 'phone' => '+971500000777', 'password' => 'secret-pass', 'country_id' => $this->s->country->id, 'status' => 'active']);

        $this->owner = VendorAdmin::create([
            'vendor_id' => $this->s->vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        $this->owner->givePermissionTo(Permission::firstOrCreate(['name' => 'loyalty.instore', 'guard_name' => 'vendor']));
    }

    private function identified(bool $verified = true): array
    {
        return [PosCustomerLookupService::SESSION_KEY => ['id' => $this->customer->id, 'via' => $verified ? 'dynamic_qr' : 'phone', 'verified' => $verified]];
    }

    public function test_vendor_not_enabled_by_admin_gets_403(): void
    {
        $this->actingAs($this->owner, 'vendor')->get(route('partner.loyalty-sales.index'))->assertForbidden();
        $this->actingAs($this->owner, 'vendor')->withSession($this->identified())
            ->post(route('partner.loyalty-sales.store'), ['amount' => 105])->assertForbidden();

        $this->assertSame(0, StoreSale::count());
    }

    public function test_enabled_vendor_sale_earns_points_per_the_country_rule(): void
    {
        $this->s->vendor->update(['loyalty_instore_enabled' => true]);

        $this->actingAs($this->owner, 'vendor')->get(route('partner.loyalty-sales.index'))->assertOk();

        // 105 AED incl. 5% VAT → 100 net × 0.1 = 10 points.
        $this->actingAs($this->owner, 'vendor')->withSession($this->identified(verified: false))
            ->post(route('partner.loyalty-sales.store'), ['amount' => 105, 'notes' => 'Two shirts'])
            ->assertRedirect(route('partner.loyalty-sales.index'));

        $sale = StoreSale::sole();
        $this->assertSame($this->s->vendor->id, $sale->store->vendor_id);
        $this->assertSame($this->owner->id, $sale->vendor_admin_id);
        $this->assertSame(10.0, (float) $sale->points_earned);
        $this->assertSame(10.0, app(LoyaltyLedgerService::class)->availableBalance($this->customer->id, $this->s->country->id));
        $this->assertSame(0, LedgerEntry::where('reference_id', $sale->id)->count());
    }

    public function test_points_spent_by_a_qr_verified_customer_are_credited_to_the_vendor(): void
    {
        $this->s->vendor->update(['loyalty_instore_enabled' => true]);
        app(LoyaltyLedgerService::class)->credit($this->customer, $this->s->country->id, 200, ['idempotency_key' => 'seed']);
        $token = app(LoyaltyCardTokenService::class)->issue($this->customer)['token'];

        $this->actingAs($this->owner, 'vendor')->post(route('partner.loyalty-sales.identify'), ['identifier' => $token])->assertRedirect();
        $this->actingAs($this->owner, 'vendor')
            ->post(route('partner.loyalty-sales.store'), ['amount' => 105, 'points_to_use' => 200])
            ->assertSessionHasNoErrors();

        $sale = StoreSale::sole();
        $this->assertSame('dynamic_qr', $sale->customer_identified_via);
        $this->assertSame(200.0, (float) $sale->points_redeemed);
        $this->assertSame(10.0, (float) $sale->points_discount);
        $this->assertSame(10.0, (float) $sale->vendor_loyalty_credit);

        $payable = LedgerEntry::where('reference_id', $sale->id)->where('account_type', 'seller_payable')->sole();
        $this->assertSame($this->s->vendor->id, $payable->account_holder_id);
        $this->assertSame(10.0, (float) $payable->credit);
        $this->assertSame(10.0, (float) LedgerEntry::where('reference_id', $sale->id)->where('account_type', 'loyalty_redemption_expense')->sum('debit'));

        $this->assertSame([$sale->id], StoreSale::unsettledVendorLoyaltyCredits($this->s->vendor->id, 'AED')->pluck('id')->all());
    }

    public function test_unverified_customer_cannot_spend_points(): void
    {
        $this->s->vendor->update(['loyalty_instore_enabled' => true]);
        app(LoyaltyLedgerService::class)->credit($this->customer, $this->s->country->id, 200, ['idempotency_key' => 'seed']);

        $this->actingAs($this->owner, 'vendor')->withSession($this->identified(verified: false))
            ->post(route('partner.loyalty-sales.store'), ['amount' => 105, 'points_to_use' => 200])
            ->assertSessionHasErrors('points_to_use');

        $this->assertSame(0, StoreSale::count());
    }
}
