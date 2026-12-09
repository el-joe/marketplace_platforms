<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Country;
use App\Models\CountryCategory;
use App\Models\CountryPaymentGateway;
use App\Models\CountryShippingSetting;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductCostReference;
use App\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Client complaint 9 Dec 2026: create screens must accept the whole record in one save
 * (no "save first, then come back" for images, sub-settings, etc.).
 */
class CreateScreenCompletenessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $perms): Admin
    {
        foreach ([...$perms, 'vendors.assigned_only'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($perms);

        return $admin;
    }

    private function shippingMethod(string $code = 'standard'): ShippingMethod
    {
        return ShippingMethod::create([
            'name' => ucfirst($code), 'code' => $code, 'is_active' => true,
            'badge_color_hex' => '#111111', 'badge_text_color_hex' => '#FFFFFF',
        ]);
    }

    private function bankTransferGateway(): PaymentGateway
    {
        return PaymentGateway::create([
            'code' => 'bank_transfer', 'type' => 'offline', 'name' => 'Bank transfer', 'name_ar' => 'تحويل بنكي',
            'required_fields' => [['key' => 'bank_name', 'label' => 'Bank'], ['key' => 'account_number', 'label' => 'Account', 'secret' => true]],
            'is_active' => true, 'sort_order' => 1,
        ]);
    }

    public function test_shipping_method_is_created_with_its_badge_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin(['settings.view', 'settings.edit']);

        $this->actingAs($admin, 'admin')->get(route('admin.shipping-methods.create'))
            ->assertOk()->assertSee('name="image"', false)->assertSee('multipart/form-data', false);

        $this->actingAs($admin, 'admin')->post(route('admin.shipping-methods.store'), [
            'name' => 'Express', 'code' => 'express',
            'badge_color_hex' => '#111111', 'badge_text_color_hex' => '#FFFFFF',
            'image' => UploadedFile::fake()->image('badge.png', 64, 64),
        ])->assertRedirect(route('admin.shipping-methods.index'));

        $method = ShippingMethod::where('code', 'express')->firstOrFail();
        $this->assertStringStartsWith('shipping-methods/'.$method->id.'/badge_', $method->badge_image_path);
        Storage::disk('public')->assertExists($method->badge_image_path);
    }

    public function test_shipping_method_rejects_non_image_badge_on_create(): void
    {
        $admin = $this->admin(['settings.view', 'settings.edit']);

        $this->actingAs($admin, 'admin')->post(route('admin.shipping-methods.store'), [
            'name' => 'Bad', 'code' => 'bad',
            'badge_color_hex' => '#111111', 'badge_text_color_hex' => '#FFFFFF',
            'image' => UploadedFile::fake()->create('badge.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('shipping_methods', ['code' => 'bad']);
    }

    public function test_country_is_created_with_shipping_overrides_and_payment_gateways(): void
    {
        $admin = $this->admin(['countries.view', 'countries.edit', 'settings.edit']);
        $method = $this->shippingMethod();
        $gateway = $this->bankTransferGateway();
        $category = Category::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.countries.create'))
            ->assertOk()
            ->assertSee('name="settings[0][shipping_method_id]"', false)
            ->assertSee("payment_gateways[{$gateway->id}][enabled]", false);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.countries.store'), [
            'iso_code_2' => 'ZQ', 'iso_code_3' => 'ZQZ', 'name_en' => 'Zedland', 'name_ar' => 'زدلاند', 'vat_rate' => 5,
            'settings' => [['shipping_method_id' => $method->id, 'is_active' => '1', 'free_shipping_threshold' => '150.50']],
            'overrides' => [['category_id' => $category->id, 'is_available' => '0', 'commission_fbp_pct' => '7.5', 'unavailable_reason' => 'Not allowed']],
            'payment_gateways' => [$gateway->id => [
                'enabled' => '1', 'gateway_id' => $gateway->id, 'display_name_en' => 'Bank', 'display_name_ar' => 'بنك',
                'environment' => 'sandbox', 'fee_pct' => '0', 'fee_fixed' => '0',
                'credentials' => ['bank_name' => 'ZB', 'account_number' => '123'],
            ]],
        ]);

        $country = Country::where('iso_code_2', 'ZQ')->firstOrFail();
        $response->assertRedirect(route('admin.countries.edit', $country->id));

        $setting = CountryShippingSetting::where('country_id', $country->id)->firstOrFail();
        $this->assertTrue((bool) $setting->is_active);
        $this->assertEquals(150.5, (float) $setting->free_shipping_threshold);

        $override = CountryCategory::where('country_id', $country->id)->where('category_id', $category->id)->firstOrFail();
        $this->assertFalse((bool) $override->is_available);
        $this->assertSame('Not allowed', $override->unavailable_reason);

        $cpg = CountryPaymentGateway::where('country_id', $country->id)->firstOrFail();
        $this->assertSame($gateway->id, $cpg->gateway_id);
        $this->assertSame(['bank_name' => 'ZB', 'account_number' => '123'], $cpg->getCredentials());
    }

    public function test_country_create_validates_sub_tabs_and_creates_nothing_on_error(): void
    {
        $admin = $this->admin(['countries.view', 'countries.edit']);

        $this->actingAs($admin, 'admin')->post(route('admin.countries.store'), [
            'iso_code_2' => 'ZR', 'name_en' => 'Errland', 'name_ar' => 'إيرلاند', 'vat_rate' => 5,
            'settings' => [['shipping_method_id' => 'missing', 'is_active' => '1']],
        ])->assertSessionHasErrors('settings.0.shipping_method_id');

        $this->assertDatabaseMissing('countries', ['iso_code_2' => 'ZR']);
    }

    public function test_country_create_ignores_gateways_without_settings_permission(): void
    {
        $admin = $this->admin(['countries.view', 'countries.edit']);
        $gateway = $this->bankTransferGateway();

        $this->actingAs($admin, 'admin')->post(route('admin.countries.store'), [
            'iso_code_2' => 'ZP', 'iso_code_3' => 'ZPZ', 'name_en' => 'Permland', 'name_ar' => 'بيرملاند', 'vat_rate' => 5,
            'payment_gateways' => [$gateway->id => ['enabled' => '1', 'gateway_id' => $gateway->id, 'display_name_en' => 'Bank']],
        ])->assertRedirect();

        $this->assertSame(0, CountryPaymentGateway::count());
    }

    public function test_product_is_created_with_frequently_bought_together_and_cost_data(): void
    {
        $admin = $this->admin(['products.view', 'products.create', 'products.edit', 'products.cost_data.view', 'products.cost_data.edit']);
        $related = Product::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin, 'admin')->postJson(route('admin.products.store'), [
            'name_en' => 'Bundle Widget', 'name_ar' => 'ودجت', 'category_id' => $category->id, 'status' => 'draft',
            'frequently_bought_together' => [$related->id],
            'cost_reference' => json_encode(['manufacturer_name' => 'ACME', 'manufacturer_cost' => 10, 'shipping_cost' => 2.5, 'landed_cost' => 12.5, 'competitor_links' => [], 'notes' => '']),
        ])->assertOk();

        $product = Product::where('name_en', 'Bundle Widget')->firstOrFail();
        $this->assertSame([$related->id], $product->frequentlyBoughtTogether()->pluck('products.id')->all());

        $ref = ProductCostReference::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('ACME', $ref->manufacturer_name);
        $this->assertEquals(12.5, (float) $ref->landed_cost);
    }

    public function test_product_create_rejects_invalid_cost_data_like_the_edit_tab(): void
    {
        $admin = $this->admin(['products.view', 'products.create', 'products.cost_data.edit']);
        $category = Category::factory()->create();

        $this->actingAs($admin, 'admin')->postJson(route('admin.products.store'), [
            'name_en' => 'Bad Cost', 'name_ar' => 'ودجت', 'category_id' => $category->id, 'status' => 'draft',
            'cost_reference' => json_encode(['manufacturer_url' => 'not a url']),
        ])->assertStatus(422)->assertJsonValidationErrors('manufacturer_url');

        $this->assertDatabaseMissing('products', ['name_en' => 'Bad Cost']);
    }

    public function test_gateway_connection_can_be_tested_with_unsaved_values(): void
    {
        $admin = $this->admin(['settings.view', 'settings.edit']);
        $gateway = $this->bankTransferGateway();

        $this->actingAs($admin, 'admin')->postJson(route('admin.payment-gateways.test-draft-connection'), [
            'gateway_id' => $gateway->id,
            'credentials' => ['bank_name' => 'ZB', 'account_number' => '123'],
        ])->assertOk()->assertJson(['success' => true]);

        $this->actingAs($admin, 'admin')->postJson(route('admin.payment-gateways.test-draft-connection'), [
            'gateway_id' => $gateway->id,
        ])->assertOk()->assertJson(['success' => false]);

        $this->assertSame(0, CountryPaymentGateway::count());
    }

    public function test_product_and_flash_sale_create_pages_render_the_formerly_edit_only_tabs(): void
    {
        $admin = $this->admin(['products.view', 'products.create', 'products.cost_data.view', 'products.cost_data.edit', 'flash_sales.view', 'flash_sales.create', 'flash_sales.edit']);

        $this->actingAs($admin, 'admin')->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('name="cost_reference"', false)
            ->assertSee('frequently_bought_together[]', false);

        $this->actingAs($admin, 'admin')->get(route('admin.flash-sales.create'))
            ->assertOk()
            ->assertSee('id="campaign-engine-form"', false)
            ->assertSee('FLASH_SALE_AFTER_CREATE', false);
    }
}
