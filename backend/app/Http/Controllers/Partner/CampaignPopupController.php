<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Services\Promotions\CampaignPopupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard campaign popup endpoints (client note M2-17) for the partner panel and (via routes/marketer.php) the
 * marketer panel.
 */
class CampaignPopupController extends Controller
{
    public function __construct(private readonly CampaignPopupService $popups) {}

    public function vendorIndex(): JsonResponse
    {
        return response()->json(['popups' => $this->popups->popupsFor('vendor', (string) Auth::guard('vendor')->user()->vendor_id)]);
    }

    public function vendorClick(FlashSale $flashSale): RedirectResponse
    {
        $vendorId = (string) Auth::guard('vendor')->user()->vendor_id;
        abort_unless($this->popups->targets($flashSale, 'vendor', $vendorId), 404);

        return redirect()->to($this->popups->click($flashSale, 'vendor', $vendorId));
    }

    public function marketerIndex(): JsonResponse
    {
        return response()->json(['popups' => $this->popups->popupsFor('marketer', (string) Auth::guard('marketer')->user()->marketer?->id)]);
    }

    public function marketerClick(FlashSale $flashSale): RedirectResponse
    {
        $marketerId = (string) Auth::guard('marketer')->user()->marketer?->id;
        abort_unless($this->popups->targets($flashSale, 'marketer', $marketerId), 404);

        return redirect()->to($this->popups->click($flashSale, 'marketer', $marketerId));
    }
}
