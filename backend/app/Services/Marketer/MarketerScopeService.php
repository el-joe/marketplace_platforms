<?php

namespace App\Services\Marketer;

use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\Marketer;
use App\Models\MarketerCampaign;
use App\Models\MarketerJob;
use App\Models\MarketerMarketerJob;
use App\Models\TravelCategory;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * M2-29: which product / classified / travel sections a marketer may promote.
 *
 *  - Each active job has a scope per category type (all / selected / all except / none; MarketerJobScope).
 *  - The marketer's own section rows (marketer_marketer_job_category, set by the admin per marketer) narrow the
 *    job scope for that job.
 *  - A marketer holding several jobs may promote the union of their scopes.
 *  - A marketer without any job (legacy) is not restricted.
 *
 * Job sections decide WHAT can be promoted; the fixed-commission exceptions on Marketer Settings decide HOW MUCH is
 * earned inside allowed sections.
 */
class MarketerScopeService
{
    /** @var array<string, array{mode: string, ids: list<string>}> */
    private array $jobScopes = [];

    /**
     * The job's scope for a category type. A job + type without a saved scope row keeps the legacy reading of
     * marketer_job_categories: a NULL row or no rows = all, id rows = selected.
     *
     * @return array{mode: string, ids: list<string>}
     */
    public function jobScope(MarketerJob $job, string $categoryType): array
    {
        $key = $job->id.'|'.$categoryType;
        if (isset($this->jobScopes[$key])) {
            return $this->jobScopes[$key];
        }

        $rows = $job->relationLoaded('categories') ? $job->categories : $job->categories()->get();
        $ids = $rows->where('category_type', $categoryType)->pluck('category_id')->filter()->values()->all();

        $mode = $job->scopes()->where('category_type', $categoryType)->value('mode');
        if ($mode === null) {
            $mode = $ids === [] ? ScopeMatcher::ALL : ScopeMatcher::SELECTED;
        }

        return $this->jobScopes[$key] = ['mode' => $mode, 'ids' => $ids];
    }

    /** Whether the marketer may promote an item of this category type and category. */
    public function allows(Marketer $marketer, string $categoryType, ?string $categoryId): bool
    {
        $assignments = MarketerMarketerJob::query()
            ->where('marketer_id', $marketer->id)
            ->with(['marketerJob', 'categoryScopes'])
            ->get()
            ->filter(fn (MarketerMarketerJob $a) => $a->marketerJob !== null);

        if ($assignments->isEmpty()) {
            return true;
        }

        // A deactivated job no longer contributes; when every held job is inactive the held jobs still apply.
        $active = $assignments->filter(fn (MarketerMarketerJob $a) => $a->marketerJob->is_active);
        $assignments = $active->isNotEmpty() ? $active : $assignments;

        $chain = ScopeMatcher::chain($this->categoryModel($categoryType), $categoryId);

        foreach ($assignments as $assignment) {
            $scope = $this->jobScope($assignment->marketerJob, $categoryType);
            if (! ScopeMatcher::matches($scope['mode'], $scope['ids'], $chain)) {
                continue;
            }

            $own = $assignment->categoryScopes->where('category_type', $categoryType)->pluck('category_id')->filter()->values()->all();
            if ($own === [] || ScopeMatcher::matches(ScopeMatcher::SELECTED, $own, $chain)) {
                return true;
            }
        }

        return false;
    }

    /** Whether the marketer may promote this campaign's item. */
    public function allowsCampaign(Marketer $marketer, MarketerCampaign $campaign): bool
    {
        [$type, $categoryId] = $this->campaignTarget($campaign);

        return $this->allows($marketer, $type, $categoryId);
    }

    /**
     * @throws ValidationException out_of_scope
     */
    public function assertAllows(Marketer $marketer, string $categoryType, ?string $categoryId): void
    {
        if (! $this->allows($marketer, $categoryType, $categoryId)) {
            throw ValidationException::withMessages(['marketer' => __('marketer_jobs.errors.out_of_scope')]);
        }
    }

    /**
     * Keep only the marketers allowed for the category.
     *
     * @param  Collection<int, Marketer>  $marketers
     * @return Collection<int, Marketer>
     */
    public function filterAllowed(Collection $marketers, string $categoryType, ?string $categoryId): Collection
    {
        return $marketers->filter(fn (Marketer $m) => $this->allows($m, $categoryType, $categoryId))->values();
    }

    /**
     * The category type and category id of a campaign's promoted item.
     *
     * @return array{0: string, 1: ?string}
     */
    public function campaignTarget(MarketerCampaign $campaign): array
    {
        $type = in_array($campaign->campaign_category, ['classified', 'travel'], true) ? $campaign->campaign_category : 'product';

        return [$type, app(MarketerCommissionCalculator::class)->categoryIdFor($campaign)];
    }

    /** @return class-string<Model> */
    public function categoryModel(string $categoryType): string
    {
        return match ($categoryType) {
            'classified' => ClassifiedCategory::class,
            'travel' => TravelCategory::class,
            default => Category::class,
        };
    }
}
