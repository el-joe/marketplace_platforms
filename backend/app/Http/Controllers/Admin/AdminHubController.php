<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Enums\RefundStatus;
use App\Enums\WalletWithdrawalRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\DeliveryAgent;
use App\Models\Marketer;
use App\Models\Payout;
use App\Models\Refund;
use App\Models\ShippingCompany;
use App\Models\TravelAgency;
use App\Models\Vendor;
use App\Models\WalletWithdrawalRequest;
use App\Services\NavigationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Read-only hub landing pages (redesign Phase 2, owner-approved 2026-12-02).
 *
 * Each hub only groups links to existing admin screens; a link is shown only when the viewer
 * passes that screen's own route permission. Headline counts are plain read-only COUNT queries,
 * cached briefly, shown only next to a screen the viewer may open, and never shown to admins whose
 * data is scoped to assigned vendors (ScopeAdminToAssignedVendor), so no hub reveals more than the
 * underlying screens do.
 */
class AdminHubController extends Controller
{
    private const COUNT_CACHE_TTL = 120;

    public function __construct(private readonly NavigationService $navigation) {}

    public function finance(Request $request): View
    {
        return $this->render($request, 'finance', [
            'admin.payouts.index' => ['pending_payouts', fn (): int => Payout::query()->where('status', PayoutStatus::Pending->value)->count()],
            'admin.wallets.withdrawals' => ['pending_withdrawals', fn (): int => WalletWithdrawalRequest::query()->where('status', WalletWithdrawalRequestStatus::Pending->value)->count()],
            'admin.transactions.refunds.index' => ['pending_refunds', fn (): int => Refund::query()->where('status', RefundStatus::Pending->value)->count()],
        ]);
    }

    public function people(Request $request): View
    {
        return $this->render($request, 'people', [
            'admin.customers.index' => [null, fn (): int => Customer::query()->count()],
            'admin.vendors.index' => [null, fn (): int => Vendor::query()->count()],
            'admin.marketers.index' => [null, fn (): int => Marketer::query()->count()],
            'admin.travel.agencies.index' => [null, fn (): int => TravelAgency::query()->count()],
            'admin.delivery.agents.index' => [null, fn (): int => DeliveryAgent::query()->count()],
            'admin.shipping-companies.index' => [null, fn (): int => ShippingCompany::query()->count()],
            'admin.admins.index' => [null, fn (): int => Admin::query()->count()],
        ]);
    }

    public function reports(Request $request): View
    {
        return $this->render($request, 'reports', []);
    }

    /**
     * @param  array<string, array{0: ?string, 1: \Closure(): int}>  $countResolvers  route => [headline key|null, resolver]
     */
    private function render(Request $request, string $hub, array $countResolvers): View
    {
        $sections = $this->navigation->adminHubSections($hub);
        $showCounts = ! $request->attributes->get('is_scoped_admin', false);

        $counts = [];
        $headlines = [];
        if ($showCounts) {
            foreach ($sections as $section) {
                foreach ($section['items'] as $item) {
                    $resolver = $countResolvers[$item['route']] ?? null;
                    if ($resolver === null) {
                        continue;
                    }
                    $value = (int) Cache::remember('admin_hub:'.$hub.':'.$item['route'], self::COUNT_CACHE_TTL, $resolver[1]);
                    $counts[$item['route']] = $value;
                    if ($resolver[0] !== null) {
                        $headlines[] = ['label' => __('admin_hubs.'.$hub.'.counts.'.$resolver[0]), 'value' => $value, 'route' => $item['route'], 'icon' => $item['icon']];
                    }
                }
            }
        }

        return view('admin.hubs.show', [
            'hub' => $hub,
            'sections' => $sections,
            'counts' => $counts,
            'headlines' => $headlines,
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('admin_hubs.'.$hub.'.title')],
            ],
        ]);
    }
}
