<?php

namespace Tests\Feature\Loyalty;

use App\Models\Country;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Services\Loyalty\LoyaltyCardTokenService;
use App\Services\Loyalty\LoyaltyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** M1-02: the points ledger — FIFO lots, reversals, expiry, tiers that never drop on spending, signed card QR. */
class LoyaltyLedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private Customer $customer;

    private LoyaltyLedgerService $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->country = Country::factory()->create(['currency_code' => 'AED']);
        LoyaltyProgram::create(['country_id' => $this->country->id, 'is_enabled' => true, 'earn_points_per_unit' => 0.1, 'instore_earn_points_per_unit' => 0.1, 'point_value' => 0.05, 'min_redeem_points' => 100, 'max_redeem_pct' => 30, 'expiry_months' => 12]);
        LoyaltyTier::create(['country_id' => $this->country->id, 'code' => 'silver', 'name_en' => 'Silver', 'name_ar' => 'فضي', 'min_qualifying_points' => 0, 'earn_multiplier' => 1]);
        LoyaltyTier::create(['country_id' => $this->country->id, 'code' => 'gold', 'name_en' => 'Gold', 'name_ar' => 'ذهبي', 'min_qualifying_points' => 200, 'earn_multiplier' => 1.25]);
        $this->customer = Customer::create(['name' => 'Test Member', 'email' => 'member@example.test', 'phone' => '+971500000999', 'password' => 'secret-pass', 'country_id' => $this->country->id, 'status' => 'active']);
        $this->ledger = app(LoyaltyLedgerService::class);
    }

    public function test_redeem_consumes_lots_fifo_and_reversal_restores_them(): void
    {
        $first = $this->ledger->credit($this->customer, $this->country->id, 100, ['idempotency_key' => 'a']);
        $second = $this->ledger->credit($this->customer, $this->country->id, 100, ['idempotency_key' => 'b']);
        $redeem = $this->ledger->redeem($this->customer, $this->country->id, 150, ['idempotency_key' => 'r']);

        $this->assertSame(0.0, (float) $first->fresh()->remaining_points);
        $this->assertSame(50.0, (float) $second->fresh()->remaining_points);
        $this->assertSame(50.0, (float) $this->customer->fresh()->loyalty_points);

        $this->ledger->reverseRedeem($redeem, 60, ['idempotency_key' => 'rr']);
        $this->ledger->reverseRedeem($redeem, 60, ['idempotency_key' => 'rr']);

        $this->assertSame(110.0, (float) $this->customer->fresh()->loyalty_points);
    }

    public function test_reverse_earn_after_spending_goes_negative_and_new_points_pay_the_debt(): void
    {
        $lot = $this->ledger->credit($this->customer, $this->country->id, 100, ['idempotency_key' => 'a']);
        $this->ledger->redeem($this->customer, $this->country->id, 100, ['idempotency_key' => 'r']);
        $this->ledger->reverseEarn($lot, 40, ['idempotency_key' => 'x']);

        $this->assertSame(-40.0, $this->ledger->availableBalance($this->customer->id, $this->country->id));

        $new = $this->ledger->credit($this->customer, $this->country->id, 100, ['idempotency_key' => 'c']);
        $this->assertSame(60.0, (float) $new->fresh()->remaining_points);
        $this->assertSame(60.0, (float) $this->customer->fresh()->loyalty_points);
    }

    public function test_pending_points_are_not_spendable_until_released(): void
    {
        $lot = $this->ledger->credit($this->customer, $this->country->id, 80, ['idempotency_key' => 'p', 'pending' => true]);
        $this->assertSame(0.0, (float) $this->customer->fresh()->loyalty_points);
        $this->assertSame(80.0, (float) $this->customer->fresh()->loyalty_points_pending);

        $this->ledger->release($lot);
        $this->assertSame(80.0, (float) $this->customer->fresh()->loyalty_points);
        $this->assertNotNull($lot->fresh()->expires_at);
    }

    public function test_expired_lot_is_written_off_once(): void
    {
        $lot = $this->ledger->credit($this->customer, $this->country->id, 50, ['idempotency_key' => 'e', 'expires_at' => now()->subDay()]);
        $this->ledger->expire($lot);
        $this->ledger->expire($lot->fresh());

        $this->assertSame(1, LoyaltyTransaction::where('type', LoyaltyTransaction::TYPE_EXPIRE)->count());
        $this->assertSame(0.0, (float) $this->customer->fresh()->loyalty_points);
    }

    public function test_spending_points_never_lowers_the_tier(): void
    {
        $this->ledger->credit($this->customer, $this->country->id, 250, ['idempotency_key' => 'g']);
        $this->assertSame('gold', $this->customer->fresh()->loyaltyTier->code);

        $this->ledger->redeem($this->customer, $this->country->id, 250, ['idempotency_key' => 'spend']);
        $this->ledger->recalculateTier($this->customer->fresh(), $this->country->id);

        $this->assertSame('gold', $this->customer->fresh()->loyaltyTier->code);
    }

    public function test_card_token_is_single_use_and_rejects_tampering(): void
    {
        $tokens = app(LoyaltyCardTokenService::class);
        $issued = $tokens->issue($this->customer);

        $this->assertNull($tokens->verify($issued['token'].'x'));
        $this->assertSame($this->customer->id, $tokens->verify($issued['token'])?->id);
        $this->assertNull($tokens->verify($issued['token']));
    }
}
