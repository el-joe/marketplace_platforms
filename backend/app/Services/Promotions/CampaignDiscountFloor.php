<?php

namespace App\Services\Promotions;

use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleCategoryRule;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Minimum discount a seller must give on a campaign listing (client note M2-13, PROMO-ENGINE P-4):
 * the listing category's rule, else its nearest ancestor with a rule, else the campaign-wide minimum
 * (min_discount_pct, or min_discount_amount when min_discount_type = amount). Each rule is % or an amount.
 */
class CampaignDiscountFloor
{
    /** @var array<string, Collection<string, FlashSaleCategoryRule>> */
    private array $rules = [];

    /**
     * @return array{type: string, value: float, amount: float, category_id: ?string, category_name: ?string, label: string}
     */
    public function minimumFor(FlashSale $sale, ?string $categoryId, float $regularPrice): array
    {
        $rules = $this->rules[$sale->id] ??= FlashSaleCategoryRule::where('flash_sale_id', $sale->id)->get()->keyBy('category_id');

        $rule = null;
        foreach (ScopeMatcher::chain(Category::class, $categoryId) as $id) {
            if ($rules->has($id)) {
                $rule = $rules->get($id);
                break;
            }
        }

        if ($rule) {
            $type = $rule->min_discount_type;
            $value = (float) $rule->min_discount_value;
        } elseif (($sale->min_discount_type ?? 'percent') === 'amount' && $sale->min_discount_amount !== null) {
            $type = 'amount';
            $value = (float) $sale->min_discount_amount;
        } else {
            $type = 'percent';
            $value = (float) $sale->min_discount_pct;
        }

        $amount = $type === 'amount' ? $value : round($regularPrice * $value / 100, 2);
        $categoryName = $rule ? localized(Category::find($rule->category_id)) : null;
        $currency = $sale->country?->currency_code ?? '';

        return [
            'type' => $type,
            'value' => $value,
            'amount' => $amount,
            'category_id' => $rule?->category_id,
            'category_name' => $categoryName,
            'label' => $type === 'amount' ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.').' '.$currency : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.').'%',
        ];
    }

    /** Throws a 422 naming the category and the minimum when $flashPrice does not discount $listing enough. */
    public function assertMeets(FlashSale $sale, Model $listing, float $flashPrice, string $field = 'flash_price'): void
    {
        $regular = ListingRef::regularPrice($listing);
        $minimum = $this->minimumFor($sale, ListingRef::categoryId($listing), $regular);
        $discount = round($regular - $flashPrice, 2);

        if ($discount + 0.00001 < $minimum['amount']) {
            throw ValidationException::withMessages([
                $field => __('promotions.floor.below_minimum', [
                    'category' => $minimum['category_name'] ?? __('promotions.floor.campaign_wide'),
                    'minimum' => $minimum['label'],
                ]),
            ]);
        }
    }

    /** Highest flash price that still meets the minimum. */
    public function maxFlashPrice(FlashSale $sale, Model $listing): float
    {
        $regular = ListingRef::regularPrice($listing);

        return round($regular - $this->minimumFor($sale, ListingRef::categoryId($listing), $regular)['amount'], 2);
    }

    /**
     * Replace the campaign's per-category rules.
     *
     * @param  array<int, array{category_id: string, min_discount_type: string, min_discount_value: numeric}>  $rows
     */
    public function syncRules(FlashSale $sale, array $rows): void
    {
        $keep = [];
        foreach ($rows as $row) {
            if (empty($row['category_id'])) {
                continue;
            }
            $keep[] = $row['category_id'];
            FlashSaleCategoryRule::updateOrCreate(
                ['flash_sale_id' => $sale->id, 'category_id' => $row['category_id']],
                ['min_discount_type' => $row['min_discount_type'] === 'amount' ? 'amount' : 'percent', 'min_discount_value' => (float) $row['min_discount_value']]
            );
        }
        FlashSaleCategoryRule::where('flash_sale_id', $sale->id)->whereNotIn('category_id', $keep ?: ['__none__'])->delete();
        unset($this->rules[$sale->id]);
    }
}
