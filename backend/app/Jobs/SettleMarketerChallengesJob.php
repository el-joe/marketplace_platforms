<?php

namespace App\Jobs;

use App\Services\Marketer\MarketerChallengeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * M2-02: daily settlement of marketer challenges whose settlement date (end + return window) passed. Idempotent.
 */
class SettleMarketerChallengesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MarketerChallengeService $challenges): void
    {
        $challenges->settleDue();
    }
}
