<?php

namespace Tests\Feature\Fbn;

use App\Models\Admin;
use App\Models\FbnRemovalFeeSetting;
use App\Models\FbnRemovalRequest;
use App\Models\LedgerEntry;
use App\Models\VendorAdmin;
use App\Notifications\Vendor\FbnRemovalRequestUpdated;
use App\Services\Fbn\FbnRemovalService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** Client request 2026-12-09: vendor withdraws stock from Nawy FBN warehouses for a removal fee. */
class FbnRemovalTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->s = MarketplaceScenario::make()->build();
        FbnRemovalFeeSetting::create([
            'country_id' => $this->s->country->id, 'is_enabled' => true, 'fee_basis' => 'per_unit',
            'fee_amount' => 2, 'min_fee' => 15, 'currency' => $this->s->country->currency_code,
        ]);
    }

    private function vendorUser(): VendorAdmin
    {
        $user = VendorAdmin::create([
            'vendor_id' => $this->s->vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        foreach (['listings.view', 'listings.edit'] as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'vendor']));
        }

        return $user;
    }

    private function admin(): Admin
    {
        foreach (['fbn_removals.view', 'fbn_removals.manage', 'vendors.assigned_only'] as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['fbn_removals.view', 'fbn_removals.manage']);

        return $admin;
    }

    private function submit(int $quantity, string $method = 'deduct_from_payout')
    {
        return $this->actingAs($this->vendorUser(), 'vendor')->post(route('partner.fbn-removals.store'), [
            'warehouse_inventory_id' => $this->s->vendorListingFbnInventory->id,
            'quantity' => $quantity,
            'payment_method' => $method,
            'delivery_address' => 'Warehouse 4, Al Quoz, Dubai',
        ]);
    }

    public function test_quote_applies_rate_per_unit_with_the_minimum(): void
    {
        $service = app(FbnRemovalService::class);
        $inventory = $this->s->vendorListingFbnInventory;

        $this->assertEquals(15, $service->quote($inventory, 3)['amount'], 'below the minimum');
        $this->assertEquals(20, $service->quote($inventory, 10)['amount']);

        FbnRemovalFeeSetting::query()->update(['fee_basis' => 'per_request', 'fee_amount' => 30]);
        $this->assertEquals(30, $service->quote($inventory->fresh(), 10)['amount']);

        FbnRemovalFeeSetting::query()->update(['is_enabled' => false]);
        $this->assertEquals(0, $service->quote($inventory->fresh(), 10)['amount']);
    }

    public function test_approve_and_complete_removes_stock_and_posts_the_fee_for_the_next_payout(): void
    {
        $this->submit(5)->assertRedirect(route('partner.fbn-removals.index'))->assertSessionHasNoErrors();
        $removal = FbnRemovalRequest::sole();
        $inventory = $this->s->vendorListingFbnInventory;
        $this->assertSame(5, $inventory->fresh()->quantity_reserved, 'held while pending');

        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->post(route('admin.fbn.removals.approve', $removal))->assertSessionHas('success');
        $this->actingAs($admin, 'admin')->post(route('admin.fbn.removals.complete', $removal))->assertSessionHas('success');

        $removal->refresh();
        $inventory->refresh();
        $this->assertSame('completed', $removal->status);
        $this->assertSame(35, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $this->assertDatabaseHas('inventory_movements', [
            'warehouse_inventory_id' => $inventory->id, 'movement_type' => 'outbound', 'quantity_delta' => -5,
            'reference_type' => 'fbn_removal_request', 'reference_id' => $removal->id,
        ]);

        $this->assertSame(FbnRemovalRequest::FEE_PENDING, $removal->fee_status);
        $ledger = LedgerEntry::where('reference_type', FbnRemovalService::LEDGER_REFERENCE)->where('reference_id', $removal->id)->get();
        $this->assertEquals(15, (float) $ledger->firstWhere('account_type', 'seller_payable')->debit);
        $this->assertEquals(15, (float) $ledger->firstWhere('account_type', 'platform_revenue')->credit);

        Notification::assertSentTimes(FbnRemovalRequestUpdated::class, 2);
    }

    public function test_pay_now_is_charged_to_the_vendor_wallet(): void
    {
        $wallets = app(WalletService::class);
        $wallet = $wallets->getOrCreateWallet('vendor', $this->s->vendor->id, $this->s->country->currency_code);
        $wallets->credit($wallet, 100, 'test', null, 'top up');

        $this->submit(10, 'pay_now');
        $removal = FbnRemovalRequest::sole();
        $service = app(FbnRemovalService::class);
        $admin = $this->admin();
        $service->approve($removal, $admin);
        $service->complete($removal, $admin);

        $this->assertSame(FbnRemovalRequest::FEE_PAID, $removal->fresh()->fee_status);
        $this->assertEquals(80, (float) $wallet->fresh()->balance);
        $this->assertTrue(LedgerEntry::where('reference_id', $removal->id)->where('account_type', 'wallet_liability')->exists());
    }

    public function test_reject_releases_the_reservation_and_charges_nothing(): void
    {
        $this->submit(5);
        $removal = FbnRemovalRequest::sole();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.fbn.removals.reject', $removal), ['rejection_reason' => 'Stock count pending'])
            ->assertSessionHas('success');

        $inventory = $this->s->vendorListingFbnInventory->fresh();
        $this->assertSame('rejected', $removal->fresh()->status);
        $this->assertSame(40, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $this->assertSame(FbnRemovalRequest::FEE_NONE, $removal->fresh()->fee_status);
        $this->assertFalse(LedgerEntry::where('reference_id', $removal->id)->exists());
    }

    public function test_quantity_above_available_is_refused(): void
    {
        $this->s->vendorListingFbnInventory->update(['quantity_reserved' => 38]);

        $this->submit(3)->assertSessionHasErrors('quantity');

        $this->assertSame(0, FbnRemovalRequest::count());
        $this->assertSame(38, $this->s->vendorListingFbnInventory->fresh()->quantity_reserved);
    }
}
