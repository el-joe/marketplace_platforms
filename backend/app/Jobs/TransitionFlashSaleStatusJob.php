<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Legacy entry point kept because it is still scheduled. It used an older status
 * vocabulary ('open', 'review', 'scheduled', 'active') that FlashSaleStatus /
 * FlashSaleSubmissionStatus do not define, so it could write sale statuses the
 * app cannot read. It now runs the same transitions as FlashSaleSchedulerJob
 * (draft → submission_open → submission_closed, approved → live, live → ended),
 * keeping one vocabulary; every transition there is conditional, so running both
 * jobs is harmless.
 */
class TransitionFlashSaleStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        (new FlashSaleSchedulerJob)->handle();
    }
}
