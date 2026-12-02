<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\LoyaltyEarnRule;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTier;
use App\Models\Store;
use App\Services\ActivityLoggerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * M1-02: Admin → In-store & Loyalty → Loyalty program. One program per country (rates in that country's currency),
 * its tiers, and bonus earn rules. Replaces the old global loyalty_* settings for earn/redeem/tiers.
 */
class LoyaltyProgramController extends Controller
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function index(Request $request): View
    {
        $countries = Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $selected = $countries->firstWhere('id', $request->query('country_id')) ?? $countries->firstWhere('currency_code', 'AED') ?? $countries->first();
        $program = $selected ? LoyaltyProgram::firstOrNew(['country_id' => $selected->id], ['is_enabled' => false]) : null;

        return view('admin.loyalty.index', [
            'countries' => $countries,
            'country' => $selected,
            'program' => $program,
            'tiers' => $selected ? LoyaltyTier::where('country_id', $selected->id)->orderBy('min_qualifying_points')->get() : collect(),
            'rules' => $selected ? LoyaltyEarnRule::where('country_id', $selected->id)->orderByDesc('is_active')->orderByDesc('priority')->get() : collect(),
            'canManage' => (bool) auth('admin')->user()?->can('loyalty.settings'),
            'targets' => [
                'category' => Category::orderBy('name_en')->limit(1000)->get(['id', 'name_en', 'name_ar'])->mapWithKeys(fn ($c) => [$c->id => localized($c)]),
                'brand' => Brand::orderBy('name_en')->limit(1000)->get(['id', 'name_en', 'name_ar'])->mapWithKeys(fn ($b) => [$b->id => localized($b)]),
                'store' => $selected ? Store::where('country_id', $selected->id)->orderBy('name_en')->get()->mapWithKeys(fn ($s) => [$s->id => $s->code.' — '.$s->localizedName()]) : collect(),
            ],
        ]);
    }

    public function update(Request $request, Country $country): RedirectResponse
    {
        $data = $request->validate([
            'earn_points_per_unit' => ['required', 'numeric', 'min:0', 'max:1000'],
            'instore_earn_points_per_unit' => ['required', 'numeric', 'min:0', 'max:1000'],
            'point_value' => ['required', 'numeric', 'min:0', 'max:100000'],
            'min_redeem_points' => ['required', 'integer', 'min:0', 'max:10000000'],
            'max_redeem_pct' => ['required', 'integer', 'min:1', 'max:100'],
            'pending_days_online' => ['required', 'integer', 'min:0', 'max:365'],
            'pending_days_instore' => ['required', 'integer', 'min:0', 'max:365'],
            'expiry_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'rounding' => ['required', Rule::in(LoyaltyProgram::ROUNDING)],
            'signup_bonus' => ['nullable', 'numeric', 'min:0'],
            'referral_bonus' => ['nullable', 'numeric', 'min:0'],
            'referee_bonus' => ['nullable', 'numeric', 'min:0'],
            'daily_earn_cap_points' => ['nullable', 'numeric', 'min:0'],
            'instore_otp_above_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $program = LoyaltyProgram::firstOrNew(['country_id' => $country->id]);
        $before = $program->exists ? $program->only(array_keys($data)) : null;
        $program->fill($data + [
            'is_enabled' => $request->boolean('is_enabled'),
            'allow_vendor_stores' => $request->boolean('allow_vendor_stores'),
            'charge_commission_instore' => $request->boolean('charge_commission_instore'),
            'updated_by_admin_id' => auth('admin')->id(),
        ])->save();
        app(LoyaltyProgramResolver::class)->flush();

        $this->activity->log('loyalty_program_saved', $program, auth('admin')->user(), ['country_id' => $country->id, 'before' => $before, 'after' => $program->only(array_keys($data))], 'loyalty', 'loyalty_program_saved');

        return redirect()->route('admin.loyalty.index', ['country_id' => $country->id])->with('success', __('loyalty.admin.program.saved', ['country' => localized($country)]));
    }

    public function updateTiers(Request $request, Country $country): RedirectResponse
    {
        $data = $request->validate([
            'tiers' => ['required', 'array', 'min:1', 'max:10'],
            'tiers.*.id' => ['nullable', 'uuid'],
            'tiers.*.code' => ['required', 'alpha_dash', 'max:30', 'distinct'],
            'tiers.*.name_en' => ['required', 'string', 'max:60'],
            'tiers.*.name_ar' => ['required', 'string', 'max:60'],
            'tiers.*.min_qualifying_points' => ['required', 'numeric', 'min:0', 'distinct'],
            'tiers.*.earn_multiplier' => ['required', 'numeric', 'min:1', 'max:10'],
            'tiers.*.badge_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'tiers.*.benefits_en' => ['nullable', 'string', 'max:1000'],
            'tiers.*.benefits_ar' => ['nullable', 'string', 'max:1000'],
            'tiers.*.delete' => ['nullable', 'boolean'],
        ]);

        foreach ($data['tiers'] as $index => $row) {
            $tier = ! empty($row['id']) ? LoyaltyTier::where('country_id', $country->id)->find($row['id']) : null;
            if ($tier && ! empty($row['delete'])) {
                $tier->delete();

                continue;
            }
            if (! $tier && ! empty($row['delete'])) {
                continue;
            }
            ($tier ?? new LoyaltyTier(['country_id' => $country->id]))->fill([
                'code' => strtolower($row['code']),
                'name_en' => $row['name_en'],
                'name_ar' => $row['name_ar'],
                'min_qualifying_points' => $row['min_qualifying_points'],
                'earn_multiplier' => $row['earn_multiplier'],
                'badge_color' => $row['badge_color'] ?? '#F8B200',
                'benefits_en' => $row['benefits_en'] ?? null,
                'benefits_ar' => $row['benefits_ar'] ?? null,
                'sort_order' => $index,
            ])->save();
        }

        $this->activity->log('loyalty_tiers_saved', null, auth('admin')->user(), ['country_id' => $country->id, 'tiers' => $data['tiers']], 'loyalty', 'loyalty_tiers_saved');

        return redirect()->route('admin.loyalty.index', ['country_id' => $country->id, 'tab' => 'tiers'])->with('success', __('loyalty.admin.tiers.saved'));
    }

    public function storeRule(Request $request, Country $country): RedirectResponse
    {
        $rule = LoyaltyEarnRule::create($this->validatedRule($request) + ['country_id' => $country->id]);
        $this->activity->log('loyalty_rule_created', $rule, auth('admin')->user(), $rule->toArray(), 'loyalty', 'loyalty_rule_created');

        return redirect()->route('admin.loyalty.index', ['country_id' => $country->id, 'tab' => 'rules'])->with('success', __('loyalty.admin.rules.saved'));
    }

    public function updateRule(Request $request, LoyaltyEarnRule $rule): RedirectResponse
    {
        $rule->update($this->validatedRule($request));
        $this->activity->log('loyalty_rule_updated', $rule, auth('admin')->user(), $rule->toArray(), 'loyalty', 'loyalty_rule_updated');

        return redirect()->route('admin.loyalty.index', ['country_id' => $rule->country_id, 'tab' => 'rules'])->with('success', __('loyalty.admin.rules.saved'));
    }

    public function destroyRule(LoyaltyEarnRule $rule): RedirectResponse
    {
        $countryId = $rule->country_id;
        $this->activity->log('loyalty_rule_deleted', $rule, auth('admin')->user(), $rule->toArray(), 'loyalty', 'loyalty_rule_deleted');
        $rule->delete();

        return redirect()->route('admin.loyalty.index', ['country_id' => $countryId, 'tab' => 'rules'])->with('success', __('loyalty.admin.rules.deleted'));
    }

    /** @return array<string, mixed> */
    private function validatedRule(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', Rule::in(LoyaltyEarnRule::CHANNELS)],
            'target_type' => ['required', Rule::in(LoyaltyEarnRule::TARGETS)],
            'target_id' => ['nullable', 'uuid', Rule::requiredIf(fn () => $request->input('target_type') !== 'all')],
            'multiplier' => ['nullable', 'numeric', 'min:1', 'max:10'],
            'bonus_points' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'min_spend' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);
        if (empty($data['multiplier']) && empty($data['bonus_points'])) {
            throw ValidationException::withMessages(['multiplier' => __('loyalty.admin.rules.needs_effect')]);
        }
        $data['target_id'] = $data['target_type'] === 'all' ? null : $data['target_id'];
        $data['priority'] = (int) ($data['priority'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
