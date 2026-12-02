<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WishlistGroup;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WishlistOverviewController extends Controller
{
    use HasDataTable;
    use HasExport;

    // ─── Index ────────────────────────────────────────────────────────────────

    public function index(Request $request): View|StreamedResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('wishlists.view'), 403);

        if ($request->filled('export')) {
            return $this->exportGroups($request);
        }

        return view('admin.wishlist.index');
    }

    // ─── DataTable ────────────────────────────────────────────────────────────

    private function buildGroupsQuery(Request $request): Builder
    {
        $query = WishlistGroup::query()
            ->select('wishlist_groups.*')
            ->join('customers', 'customers.id', '=', 'wishlist_groups.customer_id')
            ->with('customer')
            ->withCount('items');

        return $this->applyFilters($query, $request, [
            'is_public' => fn ($q, $v) => $q->where('wishlist_groups.is_public', (bool) (int) $v),
            'date_from' => fn ($q, $v) => $q->where('wishlist_groups.created_at', '>=', admin_day_start($v)),
            'date_to' => fn ($q, $v) => $q->where('wishlist_groups.created_at', '<=', admin_day_end($v)),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('wishlists.view'), 403);

        $query = $this->buildGroupsQuery($request)->latest('wishlist_groups.created_at');

        $columns = [
            ['searchable_columns' => ['customers.name', 'customers.email'], 'orderable_column' => null],  // customer
            ['searchable_columns' => ['wishlist_groups.name'], 'orderable_column' => 'name'],
            ['searchable_columns' => [], 'orderable_column' => 'is_default'],
            ['searchable_columns' => [], 'orderable_column' => 'is_public'],
            ['searchable_columns' => [], 'orderable_column' => 'items_count'],
            ['searchable_columns' => [], 'orderable_column' => 'created_at'],
            ['searchable_columns' => [], 'orderable_column' => null],  // actions
        ];

        return $this->dataTableResponse($request, $query, $columns, function (WishlistGroup $row) {
            return [
                'customer' => $row->customer
                    ? e($row->customer->name).'<br><span class="text-xs text-gray-500">'.e($row->customer->email).'</span>'
                    : '—',
                'name' => e($row->name),
                'is_default' => $row->is_default
                    ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-700">Default</span>'
                    : '—',
                'is_public' => $row->is_public
                    ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-700">Public</span>'
                    : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Private</span>',
                'items_count' => $row->items_count,
                'created_at' => admin_tz($row->created_at)?->translatedFormat('d M Y'),
                'actions' => '<a href="'.route('admin.wishlist.show', $row->id).'" class="btn btn-xs btn-secondary">View Items</a>',
            ];
        });
    }

    // ─── Export ───────────────────────────────────────────────────────────────

    private function exportGroups(Request $request): StreamedResponse
    {
        $groups = $this->buildGroupsQuery($request)->latest('wishlist_groups.created_at')->get();

        $headers = [
            __('admin.wishlist_section.customer_column'),
            __('admin.email'),
            __('admin.wishlist_section.group_name_column'),
            __('admin.wishlist_section.default_column'),
            __('admin.wishlist_section.public_column'),
            __('admin.wishlist_section.items_column'),
            __('admin.wishlist_section.created_column'),
        ];

        $rows = $groups->map(fn (WishlistGroup $row) => [
            $row->customer?->name ?? '—',
            $row->customer?->email ?? '—',
            $row->name,
            $row->is_default ? __('admin.yes') : __('admin.no'),
            $row->is_public ? __('admin.yes') : __('admin.no'),
            $row->items_count,
            admin_tz($row->created_at)?->translatedFormat('d M Y'),
        ]);

        $title = __('admin.wishlist_section.title');

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('wishlists', $headers, $rows),
            'csv' => $this->exportCsv('wishlists', $headers, $rows),
            'word' => $this->exportWord('wishlists', $title, $rows),
            'pdf' => $this->exportPdf('wishlists', $title, $rows, $headers),
            default => abort(400, __('common.invalid_export_format')),
        };
    }

    // ─── Show ─────────────────────────────────────────────────────────────────

    public function show(string $groupId): View
    {
        $admin = auth('admin')->user();
        abort_unless($admin->hasPermissionTo('wishlists.view'), 403);

        $group = WishlistGroup::with('customer')->findOrFail($groupId);

        $items = $group->items()
            ->with([
                'vendorListing.productVariant.product',
                'adminListing.productVariant.product',
                'productVariant.product',
                'productVariant.images',
                'classifiedListing',
            ])
            ->latest('added_at')
            ->paginate(20);

        return view('admin.wishlist.show', compact('group', 'items'));
    }
}
