<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Support\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * M2-20: the platform promotion fee per country x section (category_id NULL = the country default).
 * On a line Nawy brought: percent of the line + fixed per unit (fee_type percent | fixed | both).
 */
class PlatformPromotionFeeRule extends Model
{
    use HasUuids;

    public const TYPES = ['percent', 'fixed', 'both'];

    protected $fillable = [
        'country_id', 'category_type', 'category_id', 'fee_type', 'fee_percent', 'fee_fixed', 'is_active', 'updated_by_admin_id',
    ];

    protected $casts = [
        'fee_percent' => 'decimal:4',
        'fee_fixed' => DecimalMoney::class,
        'is_active' => 'boolean',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Nearest section rule in the chain, else the country default.
     *
     * @param  Collection<int, self>  $rules  active rules of one country
     * @param  list<string>  $chain
     */
    public static function resolveFrom(Collection $rules, array $chain): ?self
    {
        foreach ($chain as $categoryId) {
            if ($match = $rules->firstWhere('category_id', $categoryId)) {
                return $match;
            }
        }

        return $rules->first(fn (self $r) => $r->category_id === null);
    }

    /** Fee on one line, never more than $cap. */
    public function feeOn(int|float $lineAmount, int $quantity, int|float $cap): int|float
    {
        $percent = in_array($this->fee_type, ['percent', 'both'], true) ? (float) $lineAmount * (float) $this->fee_percent / 100 : 0.0;
        $fixed = in_array($this->fee_type, ['fixed', 'both'], true) ? (float) $this->fee_fixed * max(1, $quantity) : 0.0;

        return Money::number(max(0.0, min((float) $cap, round($percent + $fixed, 2))));
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'rule_id' => (string) $this->id,
            'category_id' => $this->category_id,
            'fee_type' => $this->fee_type,
            'fee_percent' => (float) $this->fee_percent,
            'fee_fixed' => (float) $this->fee_fixed,
        ];
    }

    public function describe(?string $currency = null): string
    {
        $pct = rtrim(rtrim(number_format((float) $this->fee_percent, 4, '.', ''), '0'), '.');
        $fixed = Money::format($this->fee_fixed).' '.($currency ?? $this->country?->currency_code ?? '');

        return match ($this->fee_type) {
            'fixed' => __('platform_promo.describe.fixed', ['amount' => $fixed]),
            'both' => __('platform_promo.describe.both', ['percent' => $pct, 'amount' => $fixed]),
            default => __('platform_promo.describe.percent', ['percent' => $pct]),
        };
    }
}
