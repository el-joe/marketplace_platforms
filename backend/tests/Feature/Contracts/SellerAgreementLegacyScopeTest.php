<?php

namespace Tests\Feature\Contracts;

use App\Models\Admin;
use App\Models\Country;
use App\Models\Notification;
use App\Models\VendorContract;
use App\Services\Vendor\SellerAgreementService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Tests\Support\CountryContractFixtures;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * M2-30 / M2-31: an "all countries (legacy)" Seller Agreement version applies to every country. When it is newer than
 * a country's own agreement it is the one new sellers of that country sign and the one existing sellers must re-sign;
 * the registration signing step only ever exposes the contracts of the country the seller registered for.
 */
class SellerAgreementLegacyScopeTest extends TestCase
{
    use CountryContractFixtures;
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
        Mail::fake();

        foreach (['classifieds.view', 'vendors.view', 'vendors.assigned_only'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }

        $this->scenario = MarketplaceScenario::make()->build();
        $this->scenario->vendor->update(['global_status' => 'active', 'onboarding_completed_at' => now(), 'vendor_type' => 'product_vendor']);
    }

    private function agreements(): SellerAgreementService
    {
        return app(SellerAgreementService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationSession(Country $country): array
    {
        return ['reg_data' => [
            'step1' => ['name' => 'Amina Seller', 'email' => 'new-seller@example.test', 'phone' => '+96890000000', 'gender' => 'female', 'country_id' => $country->id, 'password' => 'password123'],
            'step2' => ['store_name' => 'Amina Store', 'store_slug' => 'amina-store', 'business_type' => 'llc', 'business_name' => 'Amina LLC'],
            'step3' => ['contact_email' => 'new-seller@example.test', 'contact_phone' => '+96890000000', 'city_id' => $this->scenario->city->id, 'street_address' => 'Al Khuwair'],
            'documents' => [],
        ]];
    }

    public function test_a_newer_legacy_version_is_the_one_a_new_seller_of_a_country_with_an_older_own_agreement_signs(): void
    {
        $uae = $this->scenario->country;
        $uaeV2 = $this->contractTemplate('platform', 'UAE Privacy Policy', $uae, version: 2);
        $this->travel(1)->hours();
        $legacyV4 = $this->contractTemplate('platform', 'Privacy Policy', null, version: 4);

        $this->assertSame($legacyV4->id, $this->agreements()->latestPublished($uae->id)?->id);
        $this->assertSame($legacyV4->id, $this->agreements()->inForce($uae->id)?->id);

        $this->withSession($this->registrationSession($uae))->get(route('portal.register'))->assertOk()
            ->assertSee("agreementId === '{$legacyV4->id}'", false)
            ->assertDontSee("agreementId === '{$uaeV2->id}'", false);

        $complete = fn (string $templateId) => $this->withSession($this->registrationSession($uae))
            ->postJson(route('portal.register.complete'), ['terms_agreed' => '1', 'privacy_agreed' => '1', 'signature_name' => 'Amina Seller', 'agreement_language' => 'en', 'agreement_template_id' => $templateId]);

        $complete($uaeV2->id)->assertStatus(422)->assertJsonValidationErrors('agreement_template_id');
        $complete($legacyV4->id)->assertOk();

        $this->assertSame($legacyV4->id, VendorContract::sole()->contract_template_id);
    }

    public function test_a_country_version_published_after_the_legacy_one_takes_its_country_back(): void
    {
        $uae = $this->scenario->country;
        $oman = $this->extraCountry('OM', 'Oman');
        $legacy = $this->contractTemplate('platform', 'Privacy Policy', null, version: 4);
        $this->travel(1)->hours();
        $uaeV3 = $this->contractTemplate('platform', 'UAE Privacy Policy', $uae, version: 3);

        $this->assertSame($uaeV3->id, $this->agreements()->latestPublished($uae->id)?->id);
        $this->assertSame($legacy->id, $this->agreements()->latestPublished($oman->id)?->id);
    }

    public function test_publishing_a_legacy_click_wrap_version_gates_and_notifies_sellers_who_signed_their_countrys_older_agreement(): void
    {
        $uae = $this->scenario->country;
        $owner = $this->ownerFor($this->scenario->vendor);
        $uaeV2 = $this->contractTemplate('platform', 'UAE Privacy Policy', $uae, version: 2);
        $this->agreements()->sign($this->scenario->vendor, $owner, $uaeV2, 'ar', 'Khaled', null, null);

        $this->actingAs($owner, 'vendor')->get(route('partner.legal.index'))->assertOk();
        $this->assertNull($this->agreements()->pendingFor($this->scenario->vendor->fresh()));

        $this->travel(1)->hours();
        $draft = $this->contractTemplate('platform', 'Privacy Policy', null, version: 4, published: false);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['contracts.view', 'contracts.manage']);

        $this->actingAs($admin, 'admin')->post(route('admin.contracts.templates.publish', $draft))->assertRedirect();

        $this->assertSame($draft->id, $this->agreements()->pendingFor($this->scenario->vendor->fresh())?->id);
        $this->assertTrue($this->agreements()->vendorsServedBy($draft->fresh())->whereKey($this->scenario->vendor->id)->exists());
        $this->assertTrue($owner->notifications()->where('data->template_id', $draft->id)->exists());

        $this->actingAs($owner, 'vendor')->get(route('partner.dashboard'))
            ->assertRedirect(route('partner.legal.agreement'));
        $this->actingAs($owner, 'vendor')
            ->post(route('partner.legal.agreement.accept'), ['signature_name' => 'Khaled', 'language' => 'ar', 'agreed' => '1'])
            ->assertRedirect();

        $this->assertNull($this->agreements()->pendingFor($this->scenario->vendor->fresh()));
        $this->assertSame($draft->id, VendorContract::where('status', 'active')->sole()->contract_template_id);
    }

    public function test_notify_pending_agreement_command_catches_up_missed_vendors_once(): void
    {
        $uae = $this->scenario->country;
        $owner = $this->ownerFor($this->scenario->vendor);
        $uaeV2 = $this->contractTemplate('platform', 'UAE Privacy Policy', $uae, version: 2);
        $this->agreements()->sign($this->scenario->vendor, $owner, $uaeV2, 'ar', 'Khaled', null, null);
        $this->travel(1)->hours();
        $legacy = $this->contractTemplate('platform', 'Privacy Policy', null, version: 4);

        $this->artisan('contracts:notify-pending-agreement', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Notification::count());

        $this->artisan('contracts:notify-pending-agreement')->assertSuccessful();
        $this->artisan('contracts:notify-pending-agreement')->assertSuccessful();

        $this->assertSame(1, $owner->notifications()->where('data->template_id', $legacy->id)->count());
    }

    public function test_the_signing_step_and_terms_pages_are_limited_to_the_registration_country(): void
    {
        $uae = $this->scenario->country;
        $oman = $this->extraCountry('OM', 'Oman');
        $uaeAgreement = $this->contractTemplate('platform', 'UAE Seller Agreement', $uae);
        $omanAgreement = $this->contractTemplate('platform', 'Oman Seller Agreement', $oman);
        $uaeAgreement->update(['content_mode' => 'file', 'files' => ['ar' => ['path' => 'contracts/uae.pdf', 'name' => 'uae.pdf', 'mime' => 'application/pdf']]]);
        $session = $this->registrationSession($oman);

        $this->withSession($session)->get(route('portal.register'))->assertOk()
            ->assertSee("agreementId === '{$omanAgreement->id}'", false)
            ->assertDontSee("agreementId === '{$uaeAgreement->id}'", false)
            ->assertDontSee($uaeAgreement->id, false);

        $this->withSession($session)->get(route('portal.legal.seller-agreement'))->assertOk()
            ->assertSee('Oman Seller Agreement')
            ->assertDontSee('UAE Seller Agreement')
            ->assertDontSee('id="legal-country"', false);

        $this->withSession($session)->get(route('portal.legal.seller-agreement', ['country' => $uae->iso_code_2]))->assertForbidden();
        $this->withSession($session)->get(route('portal.legal.seller-agreement.file', [$uaeAgreement, 'ar']))->assertForbidden();
    }

    public function test_legacy_agreements_stay_readable_during_registration_for_every_country(): void
    {
        $oman = $this->extraCountry('OM', 'Oman');
        $this->contractTemplate('platform', 'Privacy Policy', null);

        $this->withSession($this->registrationSession($oman))->get(route('portal.legal.seller-agreement'))->assertOk()
            ->assertSee('Privacy Policy');
    }
}
