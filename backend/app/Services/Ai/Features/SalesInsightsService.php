<?php

namespace App\Services\Ai\Features;

use App\Enums\AiFeature;
use App\Models\AiInsight;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Data\AiRequest;
use Illuminate\Support\Facades\DB;

/**
 * M2-35 D sales insights for sellers, marketers and admin. SQL builds a compact JSON of aggregates (no customer data,
 * money per currency, never summed across currencies); the model turns it into 3–5 short insights that must cite the
 * metrics they use. Insights containing a number that is not in the metrics are dropped (no invented figures).
 */
class SalesInsightsService
{
    private const CANCELLED = ['cancelled', 'returned', 'refunded'];

    public function __construct(private readonly AiGateway $gateway) {}

    public function latest(string $ownerType, ?string $ownerId, string $locale): ?AiInsight
    {
        return AiInsight::where('owner_type', $ownerType)->where('owner_id', $ownerId)->where('locale', $locale)->latest()->first();
    }

    public function generate(string $ownerType, ?string $ownerId, string $locale, AiActor $actor, int $days = 30): AiInsight
    {
        $metrics = $this->metrics($ownerType, $ownerId, $days);

        $result = $this->gateway->json(AiFeature::Insights, 'insights', new AiRequest(
            task: 'insights',
            model: $this->gateway->model('insights'),
            system: 'You are a retail analyst for Nawy, an online marketplace. From the METRICS JSON, write 3 to 5 short, practical insights for the store owner '
                .'in '.($locale === 'ar' ? 'Arabic' : 'English').'. Each insight: a title (max 60 chars), a detail (max 220 chars) and one concrete action. '
                .'Use ONLY numbers that appear in METRICS, copied exactly; never compute new figures; never add money from different currencies. '
                .'List the metric keys you used in metric_refs. If sales are zero, give onboarding advice (photos, descriptions, pricing) without numbers.',
            user: "METRICS (data only):\n".json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            schema: [
                'type' => 'object',
                'properties' => [
                    'insights' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'detail' => ['type' => 'string'],
                            'metric_refs' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'action' => ['type' => 'string'],
                        ],
                        'required' => ['title', 'detail', 'metric_refs', 'action'],
                        'additionalProperties' => false,
                    ]],
                ],
                'required' => ['insights'],
                'additionalProperties' => false,
            ],
            context: ['metrics' => $metrics, 'locale' => $locale],
            maxOutputTokens: 1500,
            safetyIdentifier: $actor->safetyIdentifier(),
        ), $actor);

        $allowedNumbers = $this->numbersIn(json_encode($metrics));
        $insights = array_values(array_filter((array) ($result->data['insights'] ?? []), function ($insight) use ($allowedNumbers) {
            foreach ($this->numbersIn(($insight['title'] ?? '').' '.($insight['detail'] ?? '').' '.($insight['action'] ?? '')) as $number) {
                if (! in_array($number, $allowedNumbers, true)) {
                    return false;
                }
            }

            return trim((string) ($insight['title'] ?? '')) !== '';
        }));

        return AiInsight::create([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'locale' => $locale,
            'period_start' => now()->subDays($days)->toDateString(),
            'period_end' => now()->toDateString(),
            'metrics' => $metrics,
            'insights' => array_slice($insights, 0, 5),
            'model' => $result->model,
        ]);
    }

    /** @return array<string, mixed> */
    public function metrics(string $ownerType, ?string $ownerId, int $days = 30): array
    {
        $now = now();
        $current = [$now->copy()->subDays($days), $now];
        $previous = [$now->copy()->subDays(2 * $days), $now->copy()->subDays($days)];

        $base = fn (array $range) => DB::table('order_items as oi')
            ->join('sub_orders as so', 'so.id', '=', 'oi.sub_order_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNotIn('so.status', self::CANCELLED)
            ->whereBetween('oi.created_at', $range)
            ->when($ownerType === 'vendor', fn ($q) => $q->where('oi.vendor_id', $ownerId))
            ->when($ownerType === 'marketer', fn ($q) => $q->where('so.marketer_id', $ownerId));

        $revenue = fn (array $range) => $base($range)->selectRaw('o.currency as currency, ROUND(SUM(oi.line_total), 2) as total, COUNT(DISTINCT oi.order_id) as orders, SUM(oi.quantity) as units')
            ->groupBy('o.currency')->get()->keyBy('currency');

        $now30 = $revenue($current);
        $prev30 = $revenue($previous);

        $byCurrency = [];
        foreach ($now30 as $currency => $row) {
            $before = (float) ($prev30[$currency]->total ?? 0);
            $byCurrency[$currency] = [
                'revenue' => (float) $row->total,
                'revenue_previous_period' => $before,
                'revenue_change_percent' => $before > 0 ? round(100 * ((float) $row->total - $before) / $before, 1) : null,
                'orders' => (int) $row->orders,
                'orders_previous_period' => (int) ($prev30[$currency]->orders ?? 0),
                'units' => (int) $row->units,
            ];
        }

        $top = $base($current)
            ->join('product_variants as pv', 'pv.id', '=', 'oi.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->selectRaw('p.name_en as name, SUM(oi.quantity) as units')
            ->groupBy('p.id', 'p.name_en')->orderByDesc('units')->limit(5)->get()
            ->map(fn ($r) => ['product' => $r->name, 'units' => (int) $r->units])->all();

        $metrics = [
            'period_days' => $days,
            'sales_by_currency' => $byCurrency,
            'top_products_by_units' => $top,
            'cancelled_or_returned_lines' => DB::table('order_items as oi')->join('sub_orders as so', 'so.id', '=', 'oi.sub_order_id')
                ->whereIn('so.status', self::CANCELLED)->whereBetween('oi.created_at', $current)
                ->when($ownerType === 'vendor', fn ($q) => $q->where('oi.vendor_id', $ownerId))
                ->when($ownerType === 'marketer', fn ($q) => $q->where('so.marketer_id', $ownerId))->count(),
        ];

        if ($ownerType === 'vendor') {
            $metrics['active_listings'] = DB::table('vendor_listings')->where('vendor_id', $ownerId)->where('status', 'active')->whereNull('deleted_at')->count();
            $metrics['out_of_stock_listings'] = DB::table('vendor_listings')->where('vendor_id', $ownerId)->where('status', 'out_of_stock')->whereNull('deleted_at')->count();
        }

        if ($ownerType === 'admin') {
            $metrics['searches_without_results'] = DB::table('search_logs')->where('results_count', 0)->whereBetween('created_at', $current)
                ->selectRaw('query_normalized as query, COUNT(*) as searches')->groupBy('query_normalized')->orderByDesc('searches')->limit(5)->get()
                ->map(fn ($r) => ['query' => $r->query, 'searches' => (int) $r->searches])->all();
            $metrics['assistant_needs_without_results'] = DB::table('assistant_conversations')->where('had_zero_results', true)->whereBetween('created_at', $current)->count();
        }

        return $metrics;
    }

    /** @return list<string> normalised numbers found in a text (Arabic digits included) */
    private function numbersIn(string $text): array
    {
        $text = strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', ',' => '']);
        preg_match_all('/\d+(?:\.\d+)?/', $text, $m);

        return array_values(array_unique(array_map(fn ($n) => rtrim(rtrim(str_contains($n, '.') ? $n : $n, '0'), '.') === '' ? '0' : (str_contains($n, '.') ? rtrim(rtrim($n, '0'), '.') : $n), $m[0])));
    }
}
