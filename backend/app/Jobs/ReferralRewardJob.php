<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Setting;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReferralRewardJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly Customer $referrer,
        public readonly Customer $referred,
    ) {}

    /**
     * M1-02: bonuses go through the points ledger (idempotent per referral, so a retried job never pays twice),
     * at the amounts of each customer's country loyalty program (falling back to the old global settings).
     */
    public function handle(LoyaltyLedgerService $ledger, LoyaltyProgramResolver $programs): void
    {
        if (! (bool) Setting::get('loyalty_enabled', true)) {
            return;
        }

        foreach ([
            [$this->referrer, 'referral_bonus', 'loyalty_referral_bonus_points', 'referral_bonus:referrer:'.$this->referrer->id.':'.$this->referred->id],
            [$this->referred, 'referee_bonus', 'loyalty_new_customer_bonus_points', 'referral_bonus:referee:'.$this->referred->id],
        ] as [$customer, $programField, $settingKey, $key]) {
            $program = $programs->forCustomer($customer);
            if (! $program?->is_enabled) {
                continue;
            }

            $points = (float) ($program->{$programField} ?? Setting::get($settingKey, 50));
            $ledger->credit($customer, $program->country_id, $points, [
                'idempotency_key' => $key,
                'type' => LoyaltyTransaction::TYPE_REFERRAL_BONUS,
                'source_type' => 'referral',
                'source_id' => $this->referred->id,
                'channel' => LoyaltyTransaction::CHANNEL_SYSTEM,
            ]);
        }
    }
}
