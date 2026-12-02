<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PosAuth;
use App\Models\StoreShift;
use App\Services\Pos\StoreShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** M1-02: open a shift with a cash float; close it with a cash count (Z report with the variance). */
class ShiftController extends Controller
{
    public function __construct(private readonly StoreShiftService $shifts) {}

    public function create(Request $request): View|RedirectResponse
    {
        $store = PosAuth::store($request);
        if ($this->shifts->current($store, $request->user('store_staff'))) {
            return redirect()->route('pos.home');
        }

        return view('pos.shift.open');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'register_label' => ['nullable', 'string', 'max:50'],
        ]);
        $this->shifts->open(PosAuth::store($request), $request->user('store_staff'), (float) $data['opening_cash'], $data['register_label'] ?? null);

        return redirect()->route('pos.home')->with('success', __('pos.shift.opened'));
    }

    public function closeForm(Request $request): View|RedirectResponse
    {
        $shift = $this->shifts->current(PosAuth::store($request), $request->user('store_staff'));
        if (! $shift) {
            return redirect()->route('pos.shift.create');
        }

        return view('pos.shift.close', ['shift' => $shift, 'report' => $this->shifts->report($shift)]);
    }

    public function close(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'close_note' => ['nullable', 'string', 'max:500'],
        ]);
        $staff = $request->user('store_staff');
        $shift = $this->shifts->current(PosAuth::store($request), $staff);
        abort_unless($shift, 404);
        $this->shifts->close($shift, $staff, (float) $data['counted_cash'], $data['close_note'] ?? null);
        $request->session()->forget('pos_customer');

        return redirect()->route('pos.shift.report', $shift);
    }

    public function report(Request $request, StoreShift $shift): View
    {
        abort_unless($shift->store_id === PosAuth::store($request)->id, 404);

        return view('pos.shift.report', ['shift' => $shift->load('staff', 'store'), 'report' => $this->shifts->report($shift)]);
    }
}
