<?php

namespace Tests\Feature\Customer;

use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Gaps closed for the customer mobile app (customer_app/docs/API_CONTRACT.md):
 * the X-Locale header picks the language of server strings, and the PDP listing
 * carries was-price, discount and stock state.
 */
class CustomerAppApiContractTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = MarketplaceScenario::make()->build();
        $this->country = $this->scenario->country;

        if (empty($this->country->site_code)) {
            $this->country->update(['site_code' => strtolower($this->country->iso_code_2)]);
        }

        $this->country->update(['is_active' => true, 'is_launched' => true]);
    }

    public function test_x_locale_header_selects_the_language_of_server_strings(): void
    {
        $country = $this->country->fresh();

        $this->getJson(route('customer.api.countries.index'), ['X-Locale' => 'en'])
            ->assertOk()
            ->assertJsonFragment(['site_code' => $country->site_code, 'name' => $country->name_en]);

        $this->getJson(route('customer.api.countries.index'), ['X-Locale' => 'ar'])
            ->assertOk()
            ->assertJsonFragment(['site_code' => $country->site_code, 'name' => $country->name_ar]);
    }

    public function test_without_x_locale_the_default_locale_is_kept(): void
    {
        $country = $this->country->fresh();
        $expected = config('app.locale') === 'en' ? $country->name_en : $country->name_ar;

        $this->getJson(route('customer.api.countries.index'), ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertOk()
            ->assertJsonFragment(['site_code' => $country->site_code, 'name' => $expected]);
    }

    public function test_pdp_listing_reports_discount_and_stock(): void
    {
        $listing = $this->scenario->vendorListingFbp;
        DB::table('vendor_listings')->where('id', $listing->id)->update([
            'compare_at_price' => (float) $listing->price * 2,
        ]);
        $available = (int) DB::table('warehouse_inventories')
            ->where('vendor_listing_id', $listing->id)
            ->sum('quantity_available');

        $this->getJson(route('customer.listing.show', [$this->country->site_code, $listing->id]))
            ->assertOk()
            ->assertJsonPath('data.listing.discount_pct', 50)
            ->assertJsonPath('data.listing.available_quantity', $available)
            ->assertJsonPath('data.listing.in_stock', $available > 0);
    }

    public function test_pdp_listing_reports_out_of_stock_without_a_discount(): void
    {
        $listing = $this->scenario->vendorListingFbp;
        DB::table('warehouse_inventories')->where('vendor_listing_id', $listing->id)->update(['quantity_on_hand' => 0, 'quantity_reserved' => 0]);

        $this->getJson(route('customer.listing.show', [$this->country->site_code, $listing->id]))
            ->assertOk()
            ->assertJsonPath('data.listing.compare_at_price', null)
            ->assertJsonPath('data.listing.discount_pct', null)
            ->assertJsonPath('data.listing.in_stock', false)
            ->assertJsonPath('data.listing.available_quantity', 0);
    }
}
