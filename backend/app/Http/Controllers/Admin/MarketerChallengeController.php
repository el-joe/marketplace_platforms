<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MarketerType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\HomepageFeaturedMarketer;
use App\Models\Marketer;
use App\Models\MarketerChallenge;
use App\Services\Marketer\MarketerChallengeService;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * M2-02: Admin → Marketers → Challenges (tiered rewards): create a challenge per country and period with tier tables
 * per category, activate it, review the settlement preview and settle; manage homepage featured marketers.
 * Client defaults: marginal tiers, platform pays the uplift, affiliates / brokers / influencers all eligible.
 */
class MarketerChallengeController extends Controller
{
    public function __construct(private readonly MarketerChallengeService $challenges) {}

    public function index(): View
    {
        $challenges = MarketerChallenge::query()->with('country:id,name_en,name_ar,currency_code')->withCount('awards')->latest()->paginate(20);
        $countries = Country::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $featured = HomepageFeaturedMarketer::query()->live()->with('marketer:id,name')->latest('starts_at')->limit(50)->get();

        return view('admin.marketer-challenges.index', [
            'challenges' => $challenges,
            'countries' => $countries,
            'featured' => $featured,
            'sections' => $this->sectionOptions(),
            'canManage' => (bool) auth('admin')->user()?->can('marketer_challenges.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $country = Country::findOrFail($data['country_id']);

        $challenge = DB::transaction(function () use ($data, $country) {
            $challenge = MarketerChallenge::create($this->attributes($data) + [
                'country_id' => $country->id,
                'currency' => $country->currency_code,
                'status' => 'draft',
                'created_by_admin_id' => auth('admin')->id(),
            ]);
            $this->syncTiers($challenge, $data['tiers']);

            return $challenge;
        });

        return redirect()->route('admin.marketer-challenges.show', $challenge)->with('success', __('marketer_challenges.admin.saved'));
    }

    public function show(MarketerChallenge $marketerChallenge): View
    {
        $marketerChallenge->load(['tiers', 'country', 'awards.marketer:id,name']);
        $preview = in_array($marketerChallenge->status, ['active'], true) ? $this->challenges->computeAwards($marketerChallenge, false) : [];
        $marketers = Marketer::query()->whereIn('id', collect($preview)->pluck('marketer_id'))->pluck('name', 'id');

        return view('admin.marketer-challenges.show', [
            'challenge' => $marketerChallenge,
            'preview' => $preview,
            'marketers' => $marketers,
            'sections' => $this->sectionOptions(),
            'canManage' => (bool) auth('admin')->user()?->can('marketer_challenges.manage'),
            'canSettle' => (bool) auth('admin')->user()?->can('marketer_challenges.settle'),
        ]);
    }

    public function update(Request $request, MarketerChallenge $marketerChallenge): RedirectResponse
    {
        // Once active the tiers and scope are locked: only names, description and a later end date may change.
        if ($marketerChallenge->status !== 'draft') {
            $data = $request->validate([
                'name_ar' => ['required', 'string', 'max:255'],
                'name_en' => ['required', 'string', 'max:255'],
                'ends_at' => ['required', 'date', 'after_or_equal:'.$marketerChallenge->ends_at->toDateString()],
            ]);
            $ends = Carbon::parse($data['ends_at'])->endOfDay();
            $marketerChallenge->update(['name_ar' => $data['name_ar'], 'name_en' => $data['name_en'], 'ends_at' => $ends, 'settle_after_at' => $this->settleAfter($ends)]);

            return back()->with('success', __('marketer_challenges.admin.saved'));
        }

        $data = $this->validated($request);
        DB::transaction(function () use ($marketerChallenge, $data) {
            $marketerChallenge->update($this->attributes($data));
            $this->syncTiers($marketerChallenge, $data['tiers']);
        });

        return back()->with('success', __('marketer_challenges.admin.saved'));
    }

    public function activate(MarketerChallenge $marketerChallenge): RedirectResponse
    {
        abort_unless($marketerChallenge->status === 'draft', 422);
        if ($marketerChallenge->tiers()->doesntExist()) {
            return back()->withErrors(['tiers' => __('marketer_challenges.admin.errors.no_tiers')]);
        }

        $marketerChallenge->update(['status' => 'active', 'settle_after_at' => $this->settleAfter($marketerChallenge->ends_at)]);

        return back()->with('success', __('marketer_challenges.admin.activated'));
    }

    public function cancel(MarketerChallenge $marketerChallenge): RedirectResponse
    {
        abort_unless(in_array($marketerChallenge->status, ['draft', 'active'], true), 422);
        $marketerChallenge->update(['status' => 'cancelled']);

        return back()->with('success', __('marketer_challenges.admin.cancelled'));
    }

    public function settle(MarketerChallenge $marketerChallenge): RedirectResponse
    {
        if ($marketerChallenge->ends_at->isFuture()) {
            return back()->withErrors(['settle' => __('marketer_challenges.admin.errors.not_ended')]);
        }

        $count = $this->challenges->settle($marketerChallenge, true);

        return back()->with('success', __('marketer_challenges.admin.settled', ['count' => $count]));
    }

    public function storeFeatured(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'marketer_email' => ['required', 'string', 'max:255'],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        $marketer = Marketer::query()->where('email', $data['marketer_email'])->orWhere('name', $data['marketer_email'])->first();
        if (! $marketer) {
            return back()->withErrors(['marketer_email' => __('marketer_challenges.admin.errors.marketer_not_found')]);
        }

        HomepageFeaturedMarketer::create([
            'country_id' => $marketer->country_id,
            'marketer_id' => $marketer->id,
            'starts_at' => now(),
            'ends_at' => now()->addDays((int) $data['days']),
            'source_type' => 'manual',
            'is_active' => true,
        ]);

        return back()->with('success', __('marketer_challenges.admin.featured_added'));
    }

    public function destroyFeatured(HomepageFeaturedMarketer $featured): RedirectResponse
    {
        $featured->update(['is_active' => false]);

        return back()->with('success', __('marketer_challenges.admin.featured_removed'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'marketer_types' => ['nullable', 'array'],
            'marketer_types.*' => [Rule::in(MarketerType::values())],
            'category_scope_mode' => ['required', Rule::in([ScopeMatcher::ALL, ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT])],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['uuid', 'exists:categories,id'],
            'max_award_per_marketer' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'tiers' => ['required', 'array', 'min:1'],
            'tiers.*.category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'tiers.*.from_units' => ['required', 'integer', 'min:1'],
            'tiers.*.to_units' => ['nullable', 'integer', 'gte:tiers.*.from_units'],
            'tiers.*.commission_rate_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tiers.*.per_unit_bonus_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'tiers.*.fixed_bonus_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'tiers.*.homepage_feature_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        // Tiers of one category must not overlap; only the last may be open-ended.
        $errors = [];
        foreach (collect($data['tiers'])->groupBy(fn ($t) => $t['category_id'] ?? '_default') as $bucket => $tiers) {
            $sorted = $tiers->sortBy('from_units')->values();
            foreach ($sorted as $i => $tier) {
                $next = $sorted->get($i + 1);
                if ($next && ($tier['to_units'] === null || $tier['to_units'] === '' || (int) $tier['to_units'] >= (int) $next['from_units'])) {
                    $errors['tiers'] = __('marketer_challenges.admin.errors.overlap');
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function attributes(array $data): array
    {
        $ends = Carbon::parse($data['ends_at'])->endOfDay();

        return [
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'starts_at' => Carbon::parse($data['starts_at'])->startOfDay(),
            'ends_at' => $ends,
            'marketer_types' => array_values($data['marketer_types'] ?? MarketerType::values()),
            'category_scope_mode' => $data['category_scope_mode'],
            'category_ids' => $data['category_scope_mode'] === ScopeMatcher::ALL ? null : array_values($data['category_ids'] ?? []),
            'max_award_per_marketer' => $data['max_award_per_marketer'] ?? null,
            'settle_after_at' => $this->settleAfter($ends),
        ];
    }

    private function syncTiers(MarketerChallenge $challenge, array $tiers): void
    {
        $challenge->tiers()->delete();
        foreach (array_values($tiers) as $i => $tier) {
            $challenge->tiers()->create([
                'category_id' => $tier['category_id'] ?: null,
                'from_units' => (int) $tier['from_units'],
                'to_units' => isset($tier['to_units']) && $tier['to_units'] !== '' && $tier['to_units'] !== null ? (int) $tier['to_units'] : null,
                'commission_rate_pct' => ($tier['commission_rate_pct'] ?? '') !== '' ? $tier['commission_rate_pct'] : null,
                'per_unit_bonus_amount' => ($tier['per_unit_bonus_amount'] ?? '') !== '' ? $tier['per_unit_bonus_amount'] : null,
                'fixed_bonus_amount' => ($tier['fixed_bonus_amount'] ?? '') !== '' ? $tier['fixed_bonus_amount'] : null,
                'homepage_feature_days' => ($tier['homepage_feature_days'] ?? '') !== '' ? (int) $tier['homepage_feature_days'] : null,
                'sort_order' => $i,
            ]);
        }
    }

    private function settleAfter(\DateTimeInterface $ends): Carbon
    {
        return Carbon::instance($ends)->addDays(max(0, (int) setting('marketer_challenge_settle_after_days', 30)));
    }

    /** @return array<string, string> */
    private function sectionOptions(): array
    {
        $rows = Category::query()->get(['id', 'parent_id', 'name_en', 'name_ar'])->keyBy('id');
        $labels = [];
        foreach ($rows as $row) {
            $names = [];
            $current = $row;
            $guard = 0;
            while ($current && $guard++ < 8) {
                array_unshift($names, localized($current));
                $current = $current->parent_id ? $rows->get($current->parent_id) : null;
            }
            $labels[(string) $row->id] = implode(' › ', $names);
        }
        asort($labels);

        return $labels;
    }
}
