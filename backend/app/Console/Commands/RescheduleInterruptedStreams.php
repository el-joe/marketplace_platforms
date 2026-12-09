<?php

namespace App\Console\Commands;

use App\Services\LiveStream\InterruptedStreamRescheduler;
use Illuminate\Console\Command;

class RescheduleInterruptedStreams extends Command
{
    protected $signature = 'streams:reschedule-interrupted';

    protected $description = 'Reschedule live streams that dropped (no broadcaster heartbeat) or never started; end them after the max reschedules';

    public function handle(InterruptedStreamRescheduler $rescheduler): int
    {
        $result = $rescheduler->run();
        $this->info("rescheduled {$result['rescheduled']}, ended {$result['ended']}");

        return self::SUCCESS;
    }
}
