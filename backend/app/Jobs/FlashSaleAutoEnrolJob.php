<?php

namespace App\Jobs;

use App\Models\FlashSale;
use App\Services\Promotions\CampaignEnrolmentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Runs when a campaign opens for submissions (and on demand from admin): enrols opted-in listings (M2-12) and,
 * for quantity / both campaigns, pulls listings with quantity offers (M2-03). Idempotent (CampaignEnrolmentService
 * skips listings already in the campaign).
 */
class FlashSaleAutoEnrolJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 600;

    public function __construct(public readonly string $flashSaleId) {}

    public function uniqueId(): string
    {
        return $this->flashSaleId;
    }

    public function handle(CampaignEnrolmentService $enrolment): void
    {
        $sale = FlashSale::find($this->flashSaleId);
        if ($sale === null || in_array($sale->status?->value, ['ended', 'cancelled'], true)) {
            return;
        }

        if ($sale->auto_enrol_opted_in) {
            $enrolment->autoEnrol($sale);
        }

        $enrolment->pullQuantityOffers($sale);
    }
}
