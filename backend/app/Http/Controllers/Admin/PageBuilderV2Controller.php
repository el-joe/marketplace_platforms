<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageBuilder\ReorderSectionsRequest;
use App\Http\Requests\Admin\PageBuilder\SaveBlockContentRequest;
use App\Http\Requests\Admin\PageBuilder\StoreSectionRequest;
use App\Http\Requests\Admin\PageBuilder\UpdateSectionRequest;
use App\Models\Admin;
use App\Models\Banner;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Services\BannerService;
use App\Services\PageBuilder\BlockContentService;
use App\Services\PageBuilder\BuilderStructureService;
use App\Services\PageBuilder\PagePreviewLink;
use App\Services\PageBuilder\Presets\HomePresetInstaller;
use App\Services\PageBuilder\SectionInstanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Page Builder v2 JSON endpoints (docs/page-builder-v2/SPEC.md §8): template library, page structure,
 * section instances and block content. Reads need `pages.view` (route group), writes `pages.manage`
 * (route middleware). Pre-v2 child endpoints (slides, ad images, pickers) stay on PageBuilderController.
 */
class PageBuilderV2Controller extends Controller
{
    public function __construct(
        private readonly BuilderStructureService $structure,
        private readonly SectionInstanceService $sections,
        private readonly BlockContentService $content,
    ) {}

    public function templates(Request $request): JsonResponse
    {
        $data = $request->validate(['page_type' => ['nullable', 'string', 'max:30']]);

        return response()->json(['success' => true, 'data' => $this->structure->library($data['page_type'] ?? null)]);
    }

    public function structure(Page $page): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->structure->structure($page)]);
    }

    public function showSection(PageSection $section): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['section' => $this->structure->section($section)]]);
    }

    public function storeSection(StoreSectionRequest $request, Page $page): JsonResponse
    {
        $data = $request->validated();

        $section = $this->sections->create($page, $data['template_key'], $data['position'] ?? null, $this->admin());

        return response()->json([
            'success' => true,
            'data' => ['section' => $this->structure->section($section)],
            'message' => __($section->is_visible ? 'admin.page_builder.v2.messages.section_added' : 'admin.page_builder.v2.messages.section_added_hidden'),
        ], 201);
    }

    public function updateSection(Request $request, PageSection $section): JsonResponse
    {
        // Rows that were not converted to v2 yet keep the pre-v2 behaviour.
        if (! $section->isTemplateManaged()) {
            return app(PageBuilderController::class)->updateSection($request, $section);
        }

        // Structure comes from the template: the pre-v2 layout fields are rejected, not silently dropped.
        if ($request->hasAny(['layout', 'columns_config'])) {
            return response()->json([
                'success' => false,
                'message' => __('admin.page_builder.v2.errors.layout_locked'),
                'errors' => ['layout' => [__('admin.page_builder.v2.errors.layout_locked')]],
            ], 422);
        }

        $data = app(UpdateSectionRequest::class)->validated();
        $section = $this->sections->updateSettings($section, $data, $this->admin());

        return response()->json([
            'success' => true,
            'data' => ['section' => $this->structure->section($section)],
            'message' => __('admin.page_builder.v2.messages.section_saved'),
        ]);
    }

    public function duplicateSection(PageSection $section): JsonResponse
    {
        $copy = $this->sections->duplicate($section, $this->admin());

        return response()->json([
            'success' => true,
            'data' => ['section' => $this->structure->section($copy)],
            'message' => __($copy->is_visible ? 'admin.page_builder.v2.messages.section_duplicated_visible' : 'admin.page_builder.v2.messages.section_duplicated'),
        ], 201);
    }

    public function toggleSection(Request $request, PageSection $section): JsonResponse
    {
        $data = $request->validate([
            'is_visible' => ['nullable', 'boolean'],
            'confirm' => ['nullable', 'boolean'],
        ]);

        $visible = array_key_exists('is_visible', $data) && $data['is_visible'] !== null
            ? (bool) $data['is_visible']
            : ! $section->is_visible;

        $section = $this->sections->setVisibility($section, $visible, $this->admin(), $request->boolean('confirm'));

        return response()->json([
            'success' => true,
            'data' => ['section' => $this->structure->section($section)],
            'message' => __($section->is_visible ? 'admin.page_builder.v2.messages.section_enabled' : 'admin.page_builder.v2.messages.section_disabled'),
        ]);
    }

    public function destroySection(Request $request, PageSection $section): JsonResponse
    {
        if (! $section->isTemplateManaged()) {
            return app(PageBuilderController::class)->deleteSection($section);
        }

        $this->sections->delete($section, $this->admin(), $request->boolean('confirm'));

        return response()->json(['success' => true, 'message' => __('admin.page_builder.v2.messages.section_deleted')]);
    }

    public function reorderSections(ReorderSectionsRequest $request, Page $page): JsonResponse
    {
        $this->sections->reorder($page, $request->validated('sections'), $this->admin());

        return response()->json(['success' => true, 'message' => __('admin.page_builder.v2.messages.sections_reordered')]);
    }

    public function showBlockContent(PageBlock $block): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['block' => $this->structure->block($block)]]);
    }

    public function saveBlockContent(SaveBlockContentRequest $request, PageBlock $block): JsonResponse
    {
        $block = $this->content->save($block, $request->safe()->except('confirm'), $this->admin(), $request->boolean('confirm'));

        return response()->json([
            'success' => true,
            'data' => [
                'block' => $this->structure->block($block),
                'section' => $block->section ? $this->structure->section($block->section) : null,
            ],
            'message' => __('admin.page_builder.v2.messages.content_saved'),
        ]);
    }

    public function removeExtraItems(Request $request, PageBlock $block): JsonResponse
    {
        $removed = $this->content->removeExtraItems($block, $this->admin(), $request->boolean('confirm'));
        $block->refresh();

        return response()->json([
            'success' => true,
            'data' => ['removed' => $removed, 'block' => $this->structure->block($block)],
            'message' => __('admin.page_builder.v2.messages.extra_removed'),
        ]);
    }

    public function resetDefault(Request $request, Page $page, HomePresetInstaller $installer): JsonResponse
    {
        $installer->apply($page, $this->admin(), $request->boolean('confirm'));

        return response()->json([
            'success' => true,
            'data' => $this->structure->structure($page->refresh()),
            'message' => __('admin.page_builder.v2.messages.reset_done'),
        ]);
    }

    public function previewUrl(Request $request, Page $page, PagePreviewLink $links): JsonResponse
    {
        $data = $request->validate([
            'hidden' => ['nullable', 'boolean'],
            'device' => ['nullable', 'in:desktop,tablet,mobile'],
            'lang' => ['nullable', 'in:en,ar'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $links->make(
                $page,
                (bool) ($data['hidden'] ?? true),
                $data['device'] ?? 'desktop',
                $data['lang'] ?? app()->getLocale(),
            ),
        ]);
    }

    /**
     * Select2-shaped banner search for the `banner` field (Banners module rows of the page's country).
     */
    public function searchBanners(Request $request, BannerService $banners): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'country_id' => ['nullable', 'uuid'],
        ]);
        $term = trim((string) ($data['q'] ?? ''));

        $rows = Banner::query()
            ->with('files')
            ->when(! empty($data['country_id']), fn ($query) => $query->where(
                fn ($inner) => $inner->where('country_id', $data['country_id'])->orWhereNull('country_id')->orWhere('is_global', true),
            ))
            ->when($term !== '', fn ($query) => $query->where('name', 'like', "%{$term}%"))
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        return response()->json([
            'results' => $rows->map(function (Banner $banner) use ($banners) {
                $urls = $banners->resolvedImageUrls($banner);

                return [
                    'id' => $banner->id,
                    'text' => $banner->name,
                    'status' => $banner->status?->value,
                    'image_url' => $urls['desktop_image_url'] ?? ($urls['mobile_image_url'] ?? null),
                ];
            })->values(),
        ]);
    }

    private function admin(): Admin
    {
        return auth('admin')->user();
    }
}
