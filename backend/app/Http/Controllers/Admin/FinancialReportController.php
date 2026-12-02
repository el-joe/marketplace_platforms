<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionVertical;
use App\Enums\MarketerType;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Services\FinancialReportService;
use App\Support\Money;
use App\Traits\HasExport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller
{
    use HasExport;

    public function __construct(protected FinancialReportService $reports) {}

    public function index(): View
    {
        $currencies = Currency::where('is_active', true)
            ->orderBy('code')
            ->get(['code', 'name', 'symbol', 'exchange_rate_to_base', 'rate_updated_at', 'is_manually_overridden']);

        return view('admin.reports.financial', compact('currencies'));
    }

    public function data(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'include_unlaunched' => ['nullable', 'boolean'],
            'view' => ['nullable', 'in:native,usd'],
        ]);

        $from = Carbon::parse($request->from);
        $to = Carbon::parse($request->to);
        $includeUnlaunched = $request->boolean('include_unlaunched', false);

        // Fetch all data sets
        $revenue = $this->reports->revenueByCountry($from, $to);
        $commission = $this->reports->commissionByCountry($from, $to);
        $gatewayFee = $this->reports->gatewayFeeByCountry($from, $to);
        $vat = $this->reports->vatCollectedByCountry($from, $to);
        $marketer = $this->reports->marketerPayoutsByCountry($from, $to);
        $ads = $this->reports->adSpendByCountry($from, $to);

        // Active launched countries to drive the row list
        $countriesQuery = Country::where('is_active', true);
        if (! $includeUnlaunched) {
            $countriesQuery->where('is_launched', true);
        }
        $countries = $countriesQuery->orderBy('name_en')->get(['id', 'name_en', 'iso_code_2', 'flag_emoji', 'currency_code', 'is_launched']);

        // Build one row per country
        $rows = $countries->map(function ($country) use ($revenue, $commission, $gatewayFee, $vat, $marketer, $ads) {
            $rev = $revenue->firstWhere('country_id', $country->id);
            $com = $commission->firstWhere('country_id', $country->id);
            $gwf = $gatewayFee->firstWhere('country_id', $country->id);
            $vatR = $vat->firstWhere('country_id', $country->id);
            $mkt = $marketer->firstWhere('country_id', $country->id);
            $ad = $ads->firstWhere('country_id', $country->id);

            $currency = $rev->currency_code ?? $country->currency_code;

            return [
                'country_id' => $country->id,
                'country_name' => $country->name_en,
                'flag_emoji' => $country->flag_emoji,
                'iso_code_2' => $country->iso_code_2,
                'currency_code' => $currency,
                'is_launched' => $country->is_launched,
                'order_count' => $rev ? (int) $rev->order_count : 0,
                'revenue' => $rev ? Money::number($rev->total) : 0,
                'commission' => $com ? Money::number($com->commission) : 0,
                'gateway_fee' => $gwf ? Money::number($gwf->gateway_fee) : 0,
                'vat' => $vatR ? Money::number($vatR->collected_vat) : 0,
                'vat_discrepancy' => $vatR?->has_vat_discrepancy ?? false,
                'marketer' => $mkt ? Money::number($mkt->net) : 0,
                'ad_revenue' => $ad ? Money::number($ad->spend) : 0,
            ];
        });

        // USD conversion data
        $rates = Currency::pluck('exchange_rate_to_base', 'code');
        $rowsWithUsd = $rows->map(function ($row) use ($rates) {
            $rate = $rates[$row['currency_code']] ?? null;
            $row['revenue_usd'] = ($rate && $rate > 0) ? round($row['revenue'] / $rate, 2) : null;
            $row['commission_usd'] = ($rate && $rate > 0) ? round($row['commission'] / $rate, 2) : null;
            $row['gateway_fee_usd'] = ($rate && $rate > 0) ? round($row['gateway_fee'] / $rate, 2) : null;
            $row['vat_usd'] = ($rate && $rate > 0) ? round($row['vat'] / $rate, 2) : null;
            $row['marketer_usd'] = ($rate && $rate > 0) ? round($row['marketer'] / $rate, 2) : null;
            $row['ad_revenue_usd'] = ($rate && $rate > 0) ? round($row['ad_revenue'] / $rate, 2) : null;

            return $row;
        });

        $totalUsd = $rowsWithUsd->sum(fn ($r) => $r['revenue_usd'] ?? 0);

        $exceptionalZoneSummary = $this->reports->exceptionalZoneSubsidySummaryByCurrency($from, $to);
        $exceptionalZoneTopZones = $this->reports->exceptionalZoneSubsidyTopZones($from, $to, 5);

        return response()->json([
            'rows' => $rowsWithUsd->values(),
            'total_usd' => round($totalUsd, 2),
            'as_of' => now()->toIso8601String(),
            'marketing' => [
                'rows' => $this->reports->marketingFeeLines($from, $to, $this->marketingFilters($request)),
            ],
            'exceptional_zone_subsidies' => [
                'by_currency' => $exceptionalZoneSummary->values(),
                'top_zones' => $exceptionalZoneTopZones->values(),
            ],
        ]);
    }

    public function export(Request $request): Response|StreamedResponse
    {
        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'include_unlaunched' => ['nullable', 'boolean'],
        ]);

        $from = Carbon::parse($request->from);
        $to = Carbon::parse($request->to);
        $includeUnlaunched = $request->boolean('include_unlaunched', false);

        if ($request->input('section') === 'marketing') {
            return $this->exportMarketing($request, $from, $to);
        }

        $revenue = $this->reports->revenueByCountry($from, $to);
        $commission = $this->reports->commissionByCountry($from, $to);
        $gatewayFee = $this->reports->gatewayFeeByCountry($from, $to);
        $vat = $this->reports->vatCollectedByCountry($from, $to);
        $marketer = $this->reports->marketerPayoutsByCountry($from, $to);
        $ads = $this->reports->adSpendByCountry($from, $to);

        $countriesQuery = Country::where('is_active', true);
        if (! $includeUnlaunched) {
            $countriesQuery->where('is_launched', true);
        }
        $countries = $countriesQuery->orderBy('name_en')->get(['id', 'name_en', 'iso_code_2', 'currency_code', 'is_launched']);

        $rates = Currency::pluck('exchange_rate_to_base', 'code');

        $headers = [
            'Country', 'ISO', 'Currency', 'Status',
            'Orders',
            'Revenue', 'Revenue (USD est.)',
            'Commission', 'Commission (USD est.)',
            'Gateway Fees (vendor-borne)', 'Gateway Fees (USD est.)',
            'VAT Collected', 'VAT (USD est.)', 'VAT Discrepancy?',
            'Marketer Payouts (net)', 'Marketer Payouts (USD est.)',
            'Ad Revenue', 'Ad Revenue (USD est.)',
            'Period From', 'Period To', 'Export Note',
        ];

        $note = 'USD estimates use current stored exchange rates and are indicative only — not accounting-grade conversions.';

        $rows = collect();

        foreach ($countries as $country) {
            $rev = $revenue->firstWhere('country_id', $country->id);
            $com = $commission->firstWhere('country_id', $country->id);
            $gwf = $gatewayFee->firstWhere('country_id', $country->id);
            $vatR = $vat->firstWhere('country_id', $country->id);
            $mkt = $marketer->firstWhere('country_id', $country->id);
            $ad = $ads->firstWhere('country_id', $country->id);

            $ccy = $rev->currency_code ?? $country->currency_code;
            $rate = $rates[$ccy] ?? null;

            $toUsd = function ($amount) use ($rate) {
                if ($rate && $rate > 0) {
                    return round($amount / $rate, 2);
                }

                return '';
            };

            $fmt = fn ($amount) => number_format($amount, 2, '.', '');

            $revCents = $rev ? Money::number($rev->total) : 0;
            $comCents = $com ? Money::number($com->commission) : 0;
            $gwfCents = $gwf ? Money::number($gwf->gateway_fee) : 0;
            $vatCents = $vatR ? Money::number($vatR->collected_vat) : 0;
            $mktCents = $mkt ? Money::number($mkt->net) : 0;
            $adCents = $ad ? Money::number($ad->spend) : 0;

            $rows->push([
                $country->name_en,
                $country->iso_code_2,
                $ccy,
                $country->is_launched ? 'Launched' : 'Unlaunched',
                $rev ? (int) $rev->order_count : 0,
                $fmt($revCents).' '.$ccy,
                $toUsd($revCents),
                $fmt($comCents).' '.$ccy,
                $toUsd($comCents),
                $fmt($gwfCents).' '.$ccy,
                $toUsd($gwfCents),
                $fmt($vatCents).' '.$ccy,
                $toUsd($vatCents),
                ($vatR?->has_vat_discrepancy ? 'YES' : 'no'),
                $fmt($mktCents).' '.$ccy,
                $toUsd($mktCents),
                $fmt($adCents).' '.$ccy,
                $toUsd($adCents),
                $from->toDateString(),
                $to->toDateString(),
                $note,
            ]);
        }

        $filename = 'financial-report-'.$from->toDateString().'-to-'.$to->toDateString();
        $format = $request->input('format', 'csv');

        return match ($format) {
            'excel' => $this->exportExcel($filename, $headers, $rows),
            'word' => $this->exportWord($filename, 'Financial Report', $rows),
            'pdf' => $this->exportPdf($filename, 'Financial Report', $rows, $headers ?? []),
            'csv' => $this->exportCsv($filename, $headers, $rows),
            default => abort(400, 'Invalid export format.'),
        };
    }

    /** @return array{country_id?: ?string, currency?: ?string, vertical?: ?string, marketer_type?: ?string} */
    private function marketingFilters(Request $request): array
    {
        return array_filter([
            'country_id' => $request->input('country_id'),
            'currency' => $request->input('currency'),
            'vertical' => in_array($request->input('vertical'), CommissionVertical::values(), true) ? $request->input('vertical') : null,
            'marketer_type' => in_array($request->input('marketer_type'), MarketerType::values(), true) ? $request->input('marketer_type') : null,
        ]);
    }

    /** CSV/Excel/Word of the campaign-fee and commission block: one row per country + currency + vertical + marketer type (and total). */
    private function exportMarketing(Request $request, Carbon $from, Carbon $to): Response|StreamedResponse
    {
        $lines = $this->reports->marketingFeeLines($from, $to, $this->marketingFilters($request));

        $headers = [
            'Country', 'Currency', 'Vertical', 'Marketer type',
            'Campaign fees earned (fixed)', 'Campaign fees earned (variable)', 'Campaign fees earned (total)', 'Campaign fees pending',
            'Commissions pending', 'Commissions approved / paid (gross)', 'Commissions reversed',
            'Commission fees earned', 'Net paid to marketers',
            'Period From', 'Period To',
        ];

        $fmt = fn ($v) => number_format((float) $v, 2, '.', '');
        $rows = collect($lines)->map(fn ($l) => [
            $l['country_name'], $l['currency'], $l['vertical_label'], $l['marketer_type_label'],
            $fmt($l['campaign_fee_fixed']), $fmt($l['campaign_fee_variable']), $fmt($l['campaign_fee_earned']), $fmt($l['campaign_fee_pending']),
            $fmt($l['commission_pending']), $fmt($l['commission_approved']), $fmt($l['commission_reversed']),
            $fmt($l['commission_fee_earned']), $fmt($l['commission_paid_net']),
            $from->toDateString(), $to->toDateString(),
        ]);

        $filename = 'marketing-fees-report-'.$from->toDateString().'-to-'.$to->toDateString();

        return match ($request->input('format', 'csv')) {
            'excel' => $this->exportExcel($filename, $headers, $rows),
            'word' => $this->exportWord($filename, 'Campaign Fees and Commissions Report', $rows),
            'pdf' => $this->exportPdf($filename, 'Campaign Fees and Commissions Report', $rows, $headers ?? []),
            'csv' => $this->exportCsv($filename, $headers, $rows),
            default => abort(400, 'Invalid export format.'),
        };
    }
}
