<?php

namespace App\Services\Pos;

use App\Models\Store;
use App\Models\StoreStaff;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: an action the cashier's role cannot do (void, refund, manual line, discount above the limit) needs a
 * supervisor or manager of the same store to type their PIN on the till. Returns who approved it.
 */
class PosApprovalService
{
    /** @throws ValidationException */
    public function authorize(StoreStaff $actor, Store $store, string $capability, ?string $pin): StoreStaff
    {
        if ($actor->canDo($capability)) {
            return $actor;
        }

        if (! $pin) {
            throw ValidationException::withMessages(['supervisor_pin' => __('pos.errors.supervisor_required')])->status(423);
        }

        $supervisor = $store->staff()
            ->where('status', 'active')
            ->whereIn('role', [StoreStaff::ROLE_SUPERVISOR, StoreStaff::ROLE_MANAGER])
            ->whereNotNull('pin_hash')
            ->get()
            ->first(fn (StoreStaff $candidate) => $candidate->canDo($capability) && $candidate->checkPin($pin));

        if (! $supervisor) {
            throw ValidationException::withMessages(['supervisor_pin' => __('pos.errors.supervisor_pin_wrong')])->status(423);
        }

        return $supervisor;
    }
}
