<?php

namespace Tests\Feature\Checkout;

use App\Exceptions\InternationalShippingIneligibleException;
use App\Models\CartItem;
use App\Models\Country;
use App\Models\InternationalShippingEligibility;
use App\Models\VendorAdmin;
use App\Services\Checkout\CartLineSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

class VendorShipToCountriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_border_line_requires_destination_in_vendor_ship_to_list(): void
    {
        $s = MarketplaceScenario::make()->build();
        $destination = Country::factory()->create(['is_active' => true]);

        InternationalShippingEligibility::create([
            'vendor_listing_id' => $s->vendorListingFbp->id,
            'destination_country_id' => $destination->id,
            'is_active' => true,
        ]);

        $item = new CartItem(['vendor_listing_id' => $s->vendorListingFbp->id, 'quantity' => 1, 'unit_price' => 10]);
        $source = CartLineSource::resolve($item);

        try {
            $source->assertEligibleForDestination($destination->id);
            $this->fail('Destination not in the vendor ship-to list must be ineligible.');
        } catch (InternationalShippingIneligibleException) {
            // expected
        }

        $s->vendor->update(['ship_to_country_ids' => [$destination->id]]);
        $source->fulfilmentListing->unsetRelation('vendor');

        $source->assertEligibleForDestination($destination->id);
        $this->assertTrue($s->vendor->fresh()->shipsTo($s->vendor->country_id));
    }

    public function test_vendor_saves_ship_to_countries_from_partner_profile(): void
    {
        $s = MarketplaceScenario::make()->build();
        $destination = Country::factory()->create(['is_active' => true]);
        $owner = VendorAdmin::create([
            'vendor_id' => $s->vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        $owner->givePermissionTo(Permission::firstOrCreate(['name' => 'settings.edit', 'guard_name' => 'vendor']));

        $this->actingAs($owner, 'vendor')
            ->put(route('partner.profile.ship-to.update'), ['ship_to_country_ids' => [$destination->id, $s->vendor->country_id]])
            ->assertRedirect();

        $this->assertSame([$destination->id], $s->vendor->fresh()->ship_to_country_ids);
    }
}
