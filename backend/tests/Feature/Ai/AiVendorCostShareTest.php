<?php

namespace Tests\Feature\Ai;

use App\Models\AiFeatureCredit;
use App\Models\AiVendorCharge;
use App\Models\Country;
use App\Models\Currency;
use App\Models\LedgerEntry;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Services\Ai\AiCreditService;
use App\Services\Ai\AiVendorCostShareService;
use App\Services\Ai\Exceptions\AiUnavailableException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Item 20: sellers share AI cost after their free monthly credits (percent / fixed, monthly caps, ledger charge). */
class AiVendorCostShareTest extends TestCase
{
    use DatabaseTransactions;

    private Vendor $vendor;

    private AiCreditService $credits;

    protected function setUp(): void
    {
        parent::setUp();

        $country = Country::factory()->create(['currency_code' => 'AED']);
        $this->vendor = Vendor::factory()->create(['country_id' => $country->id]);
        foreach (['USD' => 1, 'AED' => 3.6725] as $code => $rate) {
            Currency::updateOrCreate(['code' => $code], ['name' => $code, 'symbol' => $code, 'decimal_places' => 2, 'exchange_rate_to_base' => $rate, 'is_active' => true]);
        }

        config([
            'ai.limits.free_monthly_writing_credits' => 2,
            'ai.vendor_cost_share' => ['mode' => 'percent', 'percent' => 50, 'fixed_per_use' => 0, 'monthly_usage_cap' => 0, 'monthly_spend_cap_usd' => 0],
        ]);
        $this->credits = app(AiCreditService::class);
    }

    public function test_use_within_free_credits_is_not_charged(): void
    {
        $this->credits->ensureAvailable('vendor', $this->vendor->id);
        $left = $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 2_000_000);

        $this->assertSame(1, $left);
        $this->assertSame(0, AiVendorCharge::where('vendor_id', $this->vendor->id)->count());
    }

    public function test_percent_mode_charges_share_of_real_cost_and_posts_ledger(): void
    {
        $this->useUpFreeCredits();

        $this->credits->ensureAvailable('vendor', $this->vendor->id);
        $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 2_000_000); // $2 real cost

        $charge = AiVendorCharge::where('vendor_id', $this->vendor->id)->sole();
        $this->assertSame(1_000_000, $charge->charge_usd_micros); // 50% of $2
        $this->assertSame('AED', $charge->currency);
        $this->assertEqualsWithDelta(3.6725, (float) $charge->amount, 0.00001);
        $this->assertSame(AiVendorCharge::STATUS_PENDING, $charge->status);

        $entries = LedgerEntry::where('reference_type', AiVendorCostShareService::LEDGER_REFERENCE)->where('reference_id', $charge->id)->get();
        $this->assertEqualsWithDelta(3.6725, (float) $entries->firstWhere('account_type', 'seller_payable')->debit, 0.00001);
        $this->assertSame($this->vendor->id, $entries->firstWhere('account_type', 'seller_payable')->account_holder_id);
        $this->assertEqualsWithDelta(3.6725, (float) $entries->firstWhere('account_type', 'platform_revenue')->credit, 0.00001);
    }

    public function test_fixed_mode_charges_fixed_amount_per_use(): void
    {
        config(['ai.vendor_cost_share.mode' => 'fixed', 'ai.vendor_cost_share.fixed_per_use' => 1.0]);
        $this->useUpFreeCredits();

        $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 123);

        $charge = AiVendorCharge::where('vendor_id', $this->vendor->id)->sole();
        $this->assertSame(1_000_000, $charge->charge_usd_micros);
        $this->assertEqualsWithDelta(3.6725, (float) $charge->amount, 0.00001);
    }

    public function test_monthly_usage_cap_blocks_further_paid_uses(): void
    {
        config(['ai.vendor_cost_share.monthly_usage_cap' => 1]);
        $this->useUpFreeCredits();
        $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 1000);

        try {
            $this->credits->ensureAvailable('vendor', $this->vendor->id);
            $this->fail('Usage cap did not block.');
        } catch (AiUnavailableException $e) {
            $this->assertSame(AiUnavailableException::LIMIT, $e->reason);
        }
    }

    public function test_monthly_spend_cap_blocks_further_paid_uses(): void
    {
        config(['ai.vendor_cost_share.monthly_spend_cap_usd' => 1.0]);
        $this->useUpFreeCredits();
        $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 2_000_000); // $1 charged = cap

        $this->expectException(AiUnavailableException::class);
        $this->credits->ensureAvailable('vendor', $this->vendor->id);
    }

    public function test_mode_none_keeps_the_zero_credit_block(): void
    {
        config(['ai.vendor_cost_share.mode' => 'none']);
        $this->useUpFreeCredits();

        try {
            $this->credits->ensureAvailable('vendor', $this->vendor->id);
            $this->fail('Zero credits did not block.');
        } catch (AiUnavailableException $e) {
            $this->assertSame(AiUnavailableException::NO_CREDITS, $e->reason);
        }
    }

    public function test_vendor_usage_page_lists_charges_and_rule(): void
    {
        $this->useUpFreeCredits();
        $this->credits->debit('vendor', $this->vendor->id, costUsdMicros: 2_000_000);
        $owner = VendorAdmin::create([
            'vendor_id' => $this->vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);

        $this->actingAs($owner, 'vendor')->get(route('partner.ai.usage'))
            ->assertOk()
            ->assertSee(__('ai.cost_share.rule_percent', ['percent' => '50', 'amount' => '0']))
            ->assertSee('AED');
    }

    private function useUpFreeCredits(): void
    {
        AiFeatureCredit::balanceFor('vendor', $this->vendor->id, AiCreditService::FEATURE_WRITING)
            ->update(['credits_remaining' => 0, 'reset_at' => now()->startOfMonth()->toDateString()]);
    }
}
