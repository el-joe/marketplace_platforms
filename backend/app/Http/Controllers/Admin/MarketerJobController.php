<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MarketerType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\MarketerJob;
use App\Models\MarketerJobCategory;
use App\Models\MarketerJobScope;
use App\Services\Marketer\MarketerScopeService;
use App\Support\Bilingual;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketerJobController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth('admin')->user()->can('marketers.view'), 403);

        $search = trim((string) $request->query('search', ''));

        $marketerJobs = MarketerJob::withCount('marketers')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => Bilingual::whereLike($q, 'name', $search)
                ->orWhere('key', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when($request->query('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        return view('admin.marketer-jobs.index', compact('marketerJobs'));
    }

    public function store(Request $request)
    {
        abort_unless(auth('admin')->user()->can('marketers.manage'), 403);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:marketer_jobs,key'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        MarketerJob::create([
            'key' => $validated['key'],
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.marketer-jobs.index')->with('success', 'تم إنشاء الوظيفة بنجاح.');
    }

    public function edit(MarketerJob $marketerJob)
    {
        abort_unless(auth('admin')->user()->can('marketers.view'), 403);

        $marketerJob->load('categories');

        $scopeService = app(MarketerScopeService::class);
        $scopes = collect(MarketerJobScope::CATEGORY_TYPES)->mapWithKeys(fn (string $type) => [$type => $scopeService->jobScope($marketerJob, $type)]);

        $productCategories = Category::orderBy('name_en')->get();
        $classifiedCategories = ClassifiedCategory::orderBy('name_en')->get();

        return view('admin.marketer-jobs.edit', compact('marketerJob', 'productCategories', 'classifiedCategories', 'scopes'));
    }

    public function update(Request $request, MarketerJob $marketerJob)
    {
        abort_unless(auth('admin')->user()->can('marketers.manage'), 403);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:marketer_jobs,key,'.$marketerJob->id],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        // Core type keys are referenced by MarketerType and commission code; renaming one would orphan it.
        if (MarketerType::tryFrom($marketerJob->key) && $validated['key'] !== $marketerJob->key) {
            return back()->withErrors(['key' => __('admin.marketer_jobs.core_locked')])->withInput();
        }

        $marketerJob->update([
            'key' => $validated['key'],
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('admin.marketer-jobs.edit', $marketerJob)->with('success', 'تم تحديث الوظيفة بنجاح.');
    }

    public function toggleActive(MarketerJob $marketerJob)
    {
        abort_unless(auth('admin')->user()->can('marketers.manage'), 403);

        $marketerJob->update(['is_active' => ! $marketerJob->is_active]);

        return back()->with('success', 'تم تحديث حالة الوظيفة.');
    }

    public function destroy(MarketerJob $marketerJob)
    {
        abort_unless(auth('admin')->user()->can('marketers.manage'), 403);

        if (MarketerType::tryFrom($marketerJob->key)) {
            return back()->with('error', __('admin.marketer_jobs.core_locked'));
        }

        if ($marketerJob->marketers()->exists()) {
            return back()->with('error', 'لا يمكن حذف وظيفة مرتبطة بماركترز، يمكنك تعطيلها بدلاً من ذلك.');
        }

        $marketerJob->delete();

        return redirect()->route('admin.marketer-jobs.index')->with('success', 'تم حذف الوظيفة.');
    }

    /**
     * M2-29: save the job's sections per category type (product / classified / travel) as
     * all / selected / all except / none. The ids for selected and all except are stored as
     * marketer_job_categories rows; the mode in marketer_job_scopes. Default (nothing picked) = all.
     */
    public function syncCategoryTypes(Request $request, MarketerJob $marketerJob)
    {
        abort_unless(auth('admin')->user()->can('marketers.manage'), 403);

        $validated = $request->validate([
            'modes' => ['required', 'array'],
            'modes.*' => ['in:'.implode(',', ScopeMatcher::modes())],
            'categories' => ['nullable', 'array'],
            'categories.product' => ['nullable', 'array'],
            'categories.product.*' => ['uuid', 'exists:categories,id'],
            'categories.classified' => ['nullable', 'array'],
            'categories.classified.*' => ['uuid', 'exists:classified_categories,id'],
        ]);

        $errors = [];
        foreach (['product', 'classified'] as $type) {
            $mode = $validated['modes'][$type] ?? ScopeMatcher::ALL;
            if (in_array($mode, [ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT], true) && empty($validated['categories'][$type])) {
                $errors['categories.'.$type] = __('admin.marketer_jobs.scope_ids_required');
            }
        }
        if ($errors !== []) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($validated, $marketerJob) {
            foreach (MarketerJobScope::CATEGORY_TYPES as $type) {
                $mode = $validated['modes'][$type] ?? ScopeMatcher::ALL;
                // Travel has no section picker: only all or none.
                if ($type === 'travel' && ! in_array($mode, [ScopeMatcher::ALL, ScopeMatcher::NONE], true)) {
                    $mode = ScopeMatcher::ALL;
                }
                $ids = in_array($mode, [ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT], true)
                    ? array_values(array_unique($validated['categories'][$type] ?? []))
                    : [];

                MarketerJobScope::updateOrCreate(
                    ['marketer_job_id' => $marketerJob->id, 'category_type' => $type],
                    ['mode' => $mode],
                );

                MarketerJobCategory::where('marketer_job_id', $marketerJob->id)
                    ->where('category_type', $type)
                    ->when($ids !== [], fn ($q) => $q->where(fn ($q2) => $q2->whereNull('category_id')->orWhereNotIn('category_id', $ids)))
                    ->delete();

                foreach ($ids as $categoryId) {
                    MarketerJobCategory::firstOrCreate([
                        'marketer_job_id' => $marketerJob->id,
                        'category_type' => $type,
                        'category_id' => $categoryId,
                    ]);
                }

                // Keep the legacy "whole type" row so older readers (eligibleCategories) still see the type as enabled.
                if ($mode === ScopeMatcher::ALL || $mode === ScopeMatcher::ALL_EXCEPT) {
                    MarketerJobCategory::firstOrCreate([
                        'marketer_job_id' => $marketerJob->id,
                        'category_type' => $type,
                        'category_id' => null,
                    ]);
                }
            }
        });

        return back()->with('success', __('admin.marketer_jobs.scope_saved'));
    }
}
