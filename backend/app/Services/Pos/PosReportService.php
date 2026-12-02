<?php

namespace App\Services\Pos;

use App\Models\Country;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Store;
use App\Models\StoreRefund;
use App\Models\StoreSale;
use App\Models\StoreSalePayment;
use App\Models\StoreShift;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * M1-02 reports for finance / operations: in-store sales (per store, cashier, payment method), shifts with cash
 * variance, the points liability per country (outstanding points × point value) and exceptions.
 */
class PosReportService
{
    /** @param  array{from: Carbon, to: Carbon, country_id?: ?string, store_id?: ?string}  $filters */
    public function salesQuery(array $filters): Builder
    {
        return StoreSale::query()
            ->whereBetween('store_sales.created_at', [$filters['from'], $filters['to']])
            ->when($filters['country_id'] ?? null, fn ($q, $id) => $q->where('store_sales.country_id', $id))
            ->when($filters['store_id'] ?? null, fn ($q, $id) => $q->where('store_sales.store_id', $id));
    }

    /** @return array<string, mixed> */
    public function salesSummary(array $filters): array
    {
        $valid = fn () => $this->salesQuery($filters)->where('store_sales.status', '!=', StoreSale::STATUS_VOIDED);
        $refunds = StoreRefund::whereHas('sale', fn ($q) => $q->whereBetween('created_at', [$filters['from'], $filters['to']])
            ->when($filters['country_id'] ?? null, fn ($w, $id) => $w->where('country_id', $id))
            ->when($filters['store_id'] ?? null, fn ($w, $id) => $w->where('store_id', $id)));

        return [
            'totals' => [
                'sales_count' => $valid()->count(),
                'sales_total' => (float) $valid()->sum('total'),
                'tax_total' => (float) $valid()->sum('tax_total'),
                'refunds_total' => (float) (clone $refunds)->sum('amount'),
                'points_earned' => (float) $valid()->sum('points_earned'),
                'points_redeemed' => (float) $valid()->sum('points_redeemed'),
                'identified_pct' => ($count = $valid()->count()) ? round($valid()->whereNotNull('store_sales.customer_id')->count() / $count * 100) : 0,
            ],
            'by_store' => $valid()->join('stores', 'stores.id', '=', 'store_sales.store_id')
                ->selectRaw('stores.code, stores.name_en, stores.name_ar, store_sales.currency, COUNT(*) AS sales, SUM(store_sales.total) AS total, SUM(store_sales.points_earned) AS points')
                ->groupBy('stores.code', 'stores.name_en', 'stores.name_ar', 'store_sales.currency')->orderByDesc('total')->get(),
            'by_cashier' => $valid()->join('store_staff', 'store_staff.id', '=', 'store_sales.store_staff_id')
                ->selectRaw('store_staff.name, store_sales.currency, COUNT(*) AS sales, SUM(store_sales.total) AS total')
                ->groupBy('store_staff.name', 'store_sales.currency')->orderByDesc('total')->get(),
            'by_method' => StoreSalePayment::whereIn('store_sale_id', $valid()->select('store_sales.id'))
                ->join('store_sales', 'store_sales.id', '=', 'store_sale_payments.store_sale_id')
                ->selectRaw('store_sale_payments.method, store_sales.currency, COUNT(*) AS payments, SUM(store_sale_payments.amount) AS total')
                ->groupBy('store_sale_payments.method', 'store_sales.currency')->get(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> per country */
    public function liability(): Collection
    {
        $programs = LoyaltyProgram::all()->keyBy('country_id');

        return Country::where('is_active', true)->orderBy('name_en')->get()->map(function (Country $country) use ($programs) {
            $program = $programs->get($country->id);
            $base = LoyaltyTransaction::where('country_id', $country->id);
            $outstanding = (float) (clone $base)->where('status', 'available')->where('remaining_points', '>', 0)->sum('remaining_points');
            $pending = (float) (clone $base)->where('status', 'pending')->sum('points');
            $negative = (float) LoyaltyTransaction::where('country_id', $country->id)->where('status', 'available')
                ->selectRaw('customer_id, SUM(points) AS balance')->groupBy('customer_id')->havingRaw('SUM(points) < 0')->get()->sum('balance');
            $expiring = (float) (clone $base)->where('status', 'available')->where('remaining_points', '>', 0)->whereBetween('expires_at', [now(), now()->addDays(30)])->sum('remaining_points');
            $value = $program ? (float) $program->point_value : 0;

            return [
                'country' => $country,
                'currency' => $country->currency_code,
                'enabled' => (bool) $program?->is_enabled,
                'point_value' => $value,
                'outstanding_points' => round($outstanding, 2),
                'liability' => round($outstanding * $value, 2),
                'pending_points' => round($pending, 2),
                'pending_liability' => round($pending * $value, 2),
                'expiring_30d' => round($expiring, 2),
                'negative_balances' => round($negative, 2),
                'members' => (clone $base)->distinct('customer_id')->count('customer_id'),
                'earned_30d' => round((float) (clone $base)->where('points', '>', 0)->whereIn('type', ['earn'])->where('created_at', '>=', now()->subDays(30))->sum('points'), 2),
                'redeemed_30d' => round(abs((float) (clone $base)->where('type', 'redeem')->where('created_at', '>=', now()->subDays(30))->sum('points')), 2),
            ];
        });
    }

    /** @return Collection<int, array<string, mixed>> voids, refunds, manual lines, supervisor approvals, repeated sales to one customer */
    public function exceptions(array $filters): Collection
    {
        $rows = collect();

        $this->salesQuery($filters)->with(['store', 'staff'])->where(fn ($q) => $q->where('status', StoreSale::STATUS_VOIDED)
            ->orWhereNotNull('approved_by_supervisor_id')
            ->orWhereHas('items', fn ($i) => $i->where('is_manual', true)))
            ->latest()->limit(500)->get()
            ->each(function (StoreSale $sale) use ($rows) {
                $kind = $sale->status === StoreSale::STATUS_VOIDED ? 'void' : ($sale->items()->where('is_manual', true)->exists() ? 'manual_line' : 'approval');
                $rows->push(['kind' => $kind, 'at' => $sale->status === StoreSale::STATUS_VOIDED ? $sale->voided_at : $sale->created_at, 'store' => $sale->store?->code, 'staff' => $sale->staff?->name, 'reference' => $sale->sale_number, 'amount' => (float) $sale->total, 'currency' => $sale->currency, 'note' => $sale->void_reason]);
            });

        StoreRefund::with(['sale.store', 'staff'])->whereBetween('created_at', [$filters['from'], $filters['to']])
            ->when($filters['store_id'] ?? null, fn ($q, $id) => $q->whereHas('sale', fn ($s) => $s->where('store_id', $id)))
            ->when($filters['country_id'] ?? null, fn ($q, $id) => $q->whereHas('sale', fn ($s) => $s->where('country_id', $id)))
            ->latest()->limit(500)->get()
            ->each(fn (StoreRefund $refund) => $rows->push(['kind' => 'refund', 'at' => $refund->created_at, 'store' => $refund->sale?->store?->code, 'staff' => $refund->staff?->name, 'reference' => $refund->refund_number.' ← '.$refund->sale?->sale_number, 'amount' => (float) $refund->amount, 'currency' => $refund->sale?->currency, 'note' => $refund->reason]));

        // More than 3 identified sales to the same customer in one store within an hour.
        $this->salesQuery($filters)->whereNotNull('customer_id')->where('status', '!=', StoreSale::STATUS_VOIDED)
            ->selectRaw('store_id, customer_id, DATE_FORMAT(created_at, "%Y-%m-%d %H:00") AS hour_slot, COUNT(*) AS c, SUM(total) AS t, MAX(currency) AS currency')
            ->groupBy('store_id', 'customer_id', 'hour_slot')->havingRaw('COUNT(*) > 3')->get()
            ->each(fn ($r) => $rows->push(['kind' => 'frequent_customer', 'at' => Carbon::parse($r->hour_slot), 'store' => optional(Store::find($r->store_id))->code, 'staff' => null, 'reference' => Customer::maskName(Customer::whereKey($r->customer_id)->value('name')), 'amount' => (float) $r->t, 'currency' => $r->currency, 'note' => $r->c.' × / 1h']));

        return $rows->sortByDesc('at')->values();
    }

    /** @return LengthAwarePaginator */
    public function shifts(array $filters)
    {
        return StoreShift::with(['store', 'staff'])
            ->whereBetween('opened_at', [$filters['from'], $filters['to']])
            ->when($filters['store_id'] ?? null, fn ($q, $id) => $q->where('store_id', $id))
            ->when($filters['country_id'] ?? null, fn ($q, $id) => $q->whereHas('store', fn ($s) => $s->where('country_id', $id)))
            ->latest('opened_at')
            ->paginate(30)->withQueryString();
    }
}
