<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use App\Models\BannerPlacementDefinition;
use App\Models\Country;
use App\Models\Marketer;
use App\Models\Product;
use App\Services\BannerService;
use App\Services\Trash\TrashService;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Note: the `banners` table itself has no image column. Banner images (desktop/mobile)
 * are attached via the polymorphic `files` table (files.model_type = Banner::class,
 * file_type = banner_desktop|banner_mobile), resolved through BannerService. This is
 * unrelated to Page Builder's slider_slides/page_blocks, which back the homepage slider.
 */
class BannerController extends Controller
{
    use HasDataTable;
    use HasExport;

    public function __construct(private readonly BannerService $bannerService) {}

    // ─── Index ────────────────────────────────────────────────────────────────

    public function index(Request $request): View|StreamedResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.view'), 403);

        if ($request->filled('export')) {
            return $this->exportBanners($request);
        }

        $now = now();

        $stats = [
            'active' => Banner::where('status', 'active')->count(),
            'scheduled' => Banner::where('status', 'scheduled')->count(),
            'expired' => Banner::where('status', 'expired')->count(),
            'impressions_today' => (int) Banner::whereBetween('updated_at', admin_day_range())->sum('impressions_count'),
        ];

        $countries = Country::orderBy('name_en')->get(['id', 'name_en', 'flag_emoji']);
        $placements = BannerPlacementDefinition::where('is_active', true)->orderBy('sort_order')->get(['code', 'name']);

        return view('admin.banners.index', compact('stats', 'countries', 'placements'));
    }

    // ─── DataTable ────────────────────────────────────────────────────────────

    /**
     * Shared base query for the datatable and export, with request-driven filters applied.
     *
     * Note: `banners` has no `is_active` column — "active" is expressed via the `status`
     * string column (active|inactive|scheduled|expired), used for the is_active substitution
     * below. The view's search box currently posts as `search_value`; both param names are
     * accepted here so existing and new callers both work.
     */
    private function buildBannersQuery(Request $request): Builder
    {
        $query = Banner::query()->with(['country', 'files'])->withCount('marketers');

        return $this->applyFilters($query, $request, [
            'status' => fn ($q, $v) => $q->where('status', $v),
            'placement_code' => fn ($q, $v) => $q->where('placement_code', $v),
            'country_id' => fn ($q, $v) => $q->where('country_id', $v),
            'device_target' => fn ($q, $v) => $q->where('device_target', $v),
            'date_from' => fn ($q, $v) => $q->where('starts_at', '>=', admin_day_start($v)),
            'date_to' => fn ($q, $v) => $q->where('ends_at', '<=', admin_day_end($v)),
            // Substitution: no banners.is_active column exists; "active" maps to status = active.
            'is_active' => fn ($q, $v) => $v
                ? $q->where('banners.status', 'active')
                : $q->where('banners.status', '!=', 'active'),
            'search' => fn ($q, $v) => $q->where('banners.name', 'like', "%{$v}%"),
            'search_value' => fn ($q, $v) => $q->where('banners.name', 'like', "%{$v}%"),
        ]);
    }

    private function exportBanners(Request $request): StreamedResponse
    {
        $banners = $this->buildBannersQuery($request)->orderByDesc('starts_at')->get();

        $headers = ['Name', 'Placement', 'Active', 'Start', 'End'];

        $rows = $banners->map(fn (Banner $row) => [
            $row->name,
            $row->placement_code,
            $row->status?->value === 'active' ? 'Yes' : 'No',
            optional(admin_tz($row->starts_at))->translatedFormat('d M Y H:i'),
            optional(admin_tz($row->ends_at))->translatedFormat('d M Y H:i'),
        ]);

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('banners', $headers, $rows),
            'csv' => $this->exportCsv('banners', $headers, $rows),
            'word' => $this->exportWord('banners', 'Banners', $rows),
            'pdf' => $this->exportPdf('banners', 'Banners', $rows, $headers ?? []),
            default => abort(400, __('admin.common.invalid_export_format')),
        };
    }

    public function datatable(Request $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.view'), 403);

        $query = $this->buildBannersQuery($request);

        $columns = [
            ['searchable_columns' => [], 'orderable_column' => null],  // image
            ['searchable_columns' => ['banners.name'], 'orderable_column' => 'name'],
            ['searchable_columns' => [], 'orderable_column' => 'placement_code'],
            ['searchable_columns' => [], 'orderable_column' => null],  // country
            ['searchable_columns' => [], 'orderable_column' => 'status'],
            ['searchable_columns' => [], 'orderable_column' => 'device_target'],
            ['searchable_columns' => [], 'orderable_column' => 'audience'],
            ['searchable_columns' => [], 'orderable_column' => 'starts_at'],  // date range
            ['searchable_columns' => [], 'orderable_column' => 'impressions_count'],
            ['searchable_columns' => [], 'orderable_column' => 'clicks_count'],
            ['searchable_columns' => [], 'orderable_column' => null],  // CTR
            ['searchable_columns' => [], 'orderable_column' => 'priority'],
            ['searchable_columns' => [], 'orderable_column' => null],  // actions
        ];

        $statusColors = [
            'active' => 'success',
            'inactive' => 'gray',
            'scheduled' => 'primary',
            'expired' => 'danger',
        ];
        $deviceColors = ['all' => 'gray', 'desktop' => 'primary', 'mobile' => 'warning', 'app' => 'info'];
        $audienceColors = ['all' => 'gray', 'guest' => 'gray', 'logged_in' => 'primary', 'vip' => 'warning', 'new_user' => 'success'];

        $now = now();
        $canEdit = auth('admin')->user()->hasPermissionTo('banners.edit');
        $canDelete = auth('admin')->user()->hasPermissionTo('banners.delete');

        return $this->dataTableResponse($request, $query, $columns, function (Banner $row) use ($statusColors, $deviceColors, $audienceColors, $now, $canEdit, $canDelete) {
            // Desktop image thumbnail
            $desktopImg = $row->files->firstWhere('file_type', 'banner_desktop_en');
            $thumbUrl = $desktopImg ? Storage::disk($desktopImg->storage_type ?: 'public')->url($desktopImg->path) : null;

            // Status badge with expiry countdown
            $statusColor = $statusColors[$row->status->value] ?? 'gray';
            $statusLabel = $row->status->label();
            if ($row->status === BannerStatus::Active && $row->ends_at) {
                $diff = $now->diffInDays(Carbon::parse($row->ends_at), false);
                if ($diff >= 0 && $diff <= 3) {
                    $statusLabel .= ' (expires in '.$diff.'d)';
                }
            }

            // CTR
            $ctr = $row->impressions_count > 0
                ? round($row->clicks_count / $row->impressions_count * 100, 2)
                : 0;

            // Country
            $countryDisplay = $row->country
                ? ($row->country->flag_emoji ? $row->country->flag_emoji.' ' : '').e($row->country->name_en)
                : '<span class="text-gray-400 text-xs">All</span>';

            return [
                'image' => $thumbUrl,
                'name' => e($row->name).$this->marketerTargetBadge($row),
                'placement_code' => e($row->placement_code),
                'country' => $countryDisplay,
                'status' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-'.$statusColor.'-100 text-'.$statusColor.'-700">'.$statusLabel.'</span>',
                'device_target' => $this->badgeHtml($deviceColors[$row->device_target->value] ?? 'gray', $row->device_target->label()),
                'audience' => $this->badgeHtml($audienceColors[$row->audience->value] ?? 'gray', $row->audience->label()),
                'date_range' => admin_tz(Carbon::parse($row->starts_at))->format('d M').' – '.admin_tz(Carbon::parse($row->ends_at))->translatedFormat('d M Y'),
                'impressions' => number_format($row->impressions_count),
                'clicks' => number_format($row->clicks_count),
                'ctr' => $ctr.'%',
                'priority' => $row->priority,
                'actions' => $this->buildRowActions($row, $canEdit, $canDelete),
                'DT_RowData' => ['id' => $row->id, 'status' => $row->status?->value],
            ];
        });
    }

    private function marketerTargetBadge(Banner $row): string
    {
        if (! $row->isMarketerPlacement()) {
            return '';
        }

        if ($row->is_global) {
            $label = __('admin.banners.target_global').' ('.__('admin.banners.gender_scope_'.$row->gender_scope->value).')';

            return '<div class="mt-1">'.$this->badgeHtml('primary', e($label)).'</div>';
        }

        $label = __('admin.banners.target_n_marketers', ['count' => $row->marketers_count]);

        return '<div class="mt-1">'.$this->badgeHtml('gray', e($label)).'</div>';
    }

    /**
     * Normalise the marketer-targeting inputs. Non-marketer placements never keep targeting;
     * a global banner defaults to the Men scope and holds no selected marketers.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function normalizeMarketerTargeting(array $data): array
    {
        $ids = array_values(array_unique($data['marketer_ids'] ?? []));
        unset($data['marketer_ids']);

        $isMarketer = in_array($data['placement_code'] ?? null, Banner::MARKETER_PLACEMENTS, true);
        $isGlobal = $isMarketer && (bool) ($data['is_global'] ?? false);

        $data['is_global'] = $isGlobal;
        $data['gender_scope'] = $isGlobal ? ($data['gender_scope'] ?? 'male') : 'all';

        return [$data, $isMarketer && ! $isGlobal ? $ids : []];
    }

    public function marketersSearch(Request $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.view'), 403);

        $term = trim((string) $request->input('q', ''));

        $results = Marketer::query()
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            }))
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name', 'email', 'phone'])
            ->map(fn (Marketer $m) => [
                'id' => $m->id,
                'text' => trim($m->name.' ('.($m->phone ?: $m->email).')'),
            ]);

        return response()->json(['results' => $results]);
    }

    private function badgeHtml(string $color, string $label): string
    {
        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-'.$color.'-100 text-'.$color.'-700">'.$label.'</span>';
    }

    private function buildRowActions(Banner $banner, bool $canEdit, bool $canDelete): string
    {
        $editUrl = route('admin.banners.edit', $banner->id);
        $duplicateUrl = route('admin.banners.duplicate', $banner->id);
        $deleteUrl = route('admin.banners.destroy', $banner->id);

        $html = '<div class="flex items-center gap-1">';
        if ($canEdit) {
            $html .= '<a href="'.$editUrl.'" class="btn btn-xs btn-secondary">Edit</a>';
            $html .= '<button type="button" class="btn btn-xs btn-ghost js-duplicate-btn" data-url="'.$duplicateUrl.'" data-name="'.e($banner->name).'">Duplicate</button>';
        }
        if ($canDelete) {
            $html .= '<button type="button" class="btn btn-xs btn-danger js-delete-btn" data-url="'.$deleteUrl.'" data-name="'.e($banner->name).'">Delete</button>';
        }
        $html .= '</div>';

        return $html;
    }

    // ─── Placements (dropdown data) ───────────────────────────────────────────

    public function placements(): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.view'), 403);

        $placements = BannerPlacementDefinition::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json($placements);
    }

    // ─── Create ───────────────────────────────────────────────────────────────

    public function create(): View
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.create'), 403);

        $countries = Country::orderBy('name_en')->where('is_launched', true)->get(['id', 'name_en', 'flag_emoji']);
        $placements = BannerPlacementDefinition::where('is_active', true)->orderBy('sort_order')->get();
        $products = Product::select('id', 'name_en')->orderBy('name_en')->limit(500)->get();

        return view('admin.banners.create', compact('countries', 'placements', 'products'));
    }

    // ─── Store ────────────────────────────────────────────────────────────────

    public function store(StoreBannerRequest $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.create'), 403);

        $data = $request->validated();

        // Auto-schedule: if status=active but starts_at is in the future
        if (($data['status'] ?? 'inactive') === 'active' && Carbon::parse($data['starts_at'])->isFuture()) {
            $data['status'] = 'scheduled';
        }

        $data['created_by_admin_id'] = $admin->id;
        $data['priority'] = $data['priority'] ?? 0;

        // Remove file keys from data array
        unset($data['desktop_image_en'], $data['desktop_image_ar'], $data['mobile_image_en'], $data['mobile_image_ar']);

        [$data, $marketerIds] = $this->normalizeMarketerTargeting($data);

        $banner = Banner::create($data);
        $banner->marketers()->sync($marketerIds);

        // Handle image uploads
        foreach (['desktop_en', 'desktop_ar', 'mobile_en', 'mobile_ar'] as $slot) {
            [$device, $locale] = explode('_', $slot, 2);
            $fileField = "{$device}_image_{$locale}";
            if ($request->hasFile($fileField)) {
                $this->bannerService->storeImage($request->file($fileField), $banner, $slot);
            }
        }

        return response()->json([
            'message' => __('admin.banners.created_flash'),
            'redirect' => route('admin.banners.index'),
        ]);
    }

    // ─── Edit ─────────────────────────────────────────────────────────────────

    public function edit(Banner $banner): View
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.edit'), 403);

        $banner->load(['files', 'marketers:id,name,email,phone']);
        $desktopImageEn = $this->bannerService->getImage($banner, 'desktop_en');
        $desktopImageAr = $this->bannerService->getImage($banner, 'desktop_ar');
        $mobileImageEn = $this->bannerService->getImage($banner, 'mobile_en');
        $mobileImageAr = $this->bannerService->getImage($banner, 'mobile_ar');

        $countries = Country::orderBy('name_en')->where('is_launched', true)->get(['id', 'name_en', 'flag_emoji']);
        $placements = BannerPlacementDefinition::where('is_active', true)->orderBy('sort_order')->get();
        $products = Product::select('id', 'name_en')->orderBy('name_en')->limit(500)->get();

        return view('admin.banners.edit', compact('banner', 'countries', 'placements', 'products', 'desktopImageEn', 'desktopImageAr', 'mobileImageEn', 'mobileImageAr'));
    }

    // ─── Update ───────────────────────────────────────────────────────────────

    public function update(UpdateBannerRequest $request, Banner $banner): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.edit'), 403);

        $data = $request->validated();

        // Auto-schedule if status=active but starts_at is future
        if (($data['status'] ?? $banner->status->value) === 'active' && Carbon::parse($data['starts_at'])->isFuture()) {
            $data['status'] = 'scheduled';
        }

        $data['updated_by_admin_id'] = $admin->id;

        // Remove file keys from data array
        unset($data['desktop_image_en'], $data['desktop_image_ar'], $data['mobile_image_en'], $data['mobile_image_ar']);

        [$data, $marketerIds] = $this->normalizeMarketerTargeting($data);

        $banner->update($data);
        $banner->marketers()->sync($marketerIds);

        // Handle image uploads
        foreach (['desktop_en', 'desktop_ar', 'mobile_en', 'mobile_ar'] as $slot) {
            [$device, $locale] = explode('_', $slot, 2);
            $fileField = "{$device}_image_{$locale}";
            if ($request->hasFile($fileField)) {
                $this->bannerService->storeImage($request->file($fileField), $banner, $slot);
            }
        }

        return response()->json([
            'message' => __('admin.banners.updated_flash'),
            'redirect' => route('admin.banners.index'),
        ]);
    }

    // ─── Destroy ──────────────────────────────────────────────────────────────

    public function destroy(Banner $banner): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.delete'), 403);

        // M2-25: soft delete → admin trash bin. The images stay until the trash purges the banner
        // (TrashRegistry on_purge → BannerService::deleteAllImages), so a restore brings them back.
        $banner->delete();

        return response()->json(['message' => __('admin.trash.moved_to_trash', ['days' => app(TrashService::class)->retentionDays()])]);
    }

    // ─── Duplicate ────────────────────────────────────────────────────────────

    public function duplicate(Banner $banner): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.create'), 403);

        $copy = $this->bannerService->duplicate($banner, $admin->id);

        return response()->json([
            'message' => __('admin.banners.duplicated_flash'),
            'redirect' => route('admin.banners.edit', $copy->id),
        ]);
    }

    // ─── Upload Image ─────────────────────────────────────────────────────────

    public function uploadImage(Request $request, Banner $banner): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.edit'), 403);

        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:5120'],
            'slot' => ['required', 'in:desktop,mobile,desktop_en,desktop_ar,mobile_en,mobile_ar'],
        ]);

        $file = $this->bannerService->storeImage(
            $request->file('image'),
            $banner,
            $request->input('slot')
        );

        return response()->json([
            'message' => __('admin.banners.image_uploaded_flash'),
            'file_id' => $file->id,
            'url' => $file->full_path,
        ]);
    }

    // ─── Delete Image ─────────────────────────────────────────────────────────

    public function deleteImage(Request $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.edit'), 403);

        $request->validate(['file_id' => ['required', 'integer']]);

        $deleted = $this->bannerService->deleteFileRecord((int) $request->input('file_id'));

        if (! $deleted) {
            return response()->json(['message' => __('admin.banners.file_not_found')], 404);
        }

        return response()->json(['message' => __('admin.banners.image_deleted_flash')]);
    }

    // ─── Bulk Actions ─────────────────────────────────────────────────────────

    public function bulk(Request $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('banners.edit'), 403);

        $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete,duplicate'],
            'ids' => ['required', 'array'],
            'ids.*' => ['uuid'],
        ]);

        $ids = $request->input('ids');
        $action = $request->input('action');
        $count = 0;

        $banners = Banner::whereIn('id', $ids)->get();

        foreach ($banners as $banner) {
            match ($action) {
                'activate' => $banner->update(['status' => 'active']),
                'deactivate' => $banner->update(['status' => 'inactive']),
                'delete' => $this->doDelete($banner, $admin),
                'duplicate' => $this->bannerService->duplicate($banner, $admin->id),
            };
            $count++;
        }

        return response()->json(['message' => __('admin.banners.bulk_result', ['count' => $count, 'actioned' => $action.'d'])]);
    }

    private function doDelete(Banner $banner, $admin): void
    {
        if (! $admin->hasPermissionTo('banners.delete')) {
            return;
        }
        $this->bannerService->deleteAllImages($banner);
        $banner->delete();
    }
}
