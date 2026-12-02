<?php

namespace App\Jobs;

use App\Services\Promotions\CampaignProposalFeeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Daily (before AutoCompleteOrdersJob's payouts): accrue the "% of campaign sales" fee of accepted vendor campaign
 * proposals for every completed sub-order (client note M2-18). Idempotent — one fee row per sub-order.
 */
class AccrueCampaignProposalFeesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(CampaignProposalFeeService $fees): void
    {
        $fees->accruePercentFees();
    }
}
