<?php

namespace App\Services\PageBuilder\Kinds;

/**
 * Pre-v2 twin of countdown_timer; kept so converted `countdown_deal` blocks stay editable.
 */
class CountdownDealKind extends CountdownTimerKind
{
    public function code(): string
    {
        return 'countdown_deal';
    }
}
