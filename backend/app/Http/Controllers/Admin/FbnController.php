<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FbnInboundRequestStatus;
use App\Enums\FbnStorageFeeStatus;
use App\Enums\InventoryMovementReferenceType;
use App\Enums\MarketplaceShippingRuleCommissionType;
use App\Exceptions\StorageFeeStatusChangeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveStorageFeeFreePeriodRuleRequest;
use App\Jobs\GenerateFbnStorageFeesJob;
use App\Models\FbnInboundRequest;
use App\Models\FbnStorageFee;
use App\Models\MarketplaceShippingRule;
use App\Models\StorageFeeFreePeriodRule;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;
use App\Services\Fbn\InboundProcessingFeeService;
use App\Services\Fbn\StorageFeeRecalculationService;
use App\Services\Fbn\StorageFeeStatusService;
use App\Services\Inventory\InventoryService;
use App\Support\Bilingual;
use App\Support\Money;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FbnController extends Controller
{
    use HasDataTable;
    use HasExport;

    // ══════════════════════════════════════════════════════════════════════════
    // FBN INBOUND REQUESTS
    // ══════════════════════════════════════════════════════════════════════════

    public function inboundIndex(Request $request): View|StreamedResponse
    {
        if ($request->filled('export')) {
            return $this->exportInbound($request);
        }

        $stats = [
            'total' => FbnInboundRequest::count(),
            'draft' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Draft)->count(),
            'submitted' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Submitted)->count(),
            'approved' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Approved)->count(),
            'shipped' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Shipped)->count(),
            'received' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Received)->count(),
            'rejected' => FbnInboundRequest::where('status', FbnInboundRequestStatus::Rejected)->count(),
        ];

        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.fbn.inbound.index', [
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'FBN / Fulfillment'],
                ['label' => 'Inbound Requests'],
            ],
            'stats' => $stats,
            'warehouses' => $warehouses,
        ]);
    }

    public function inboundDatatable(Request $request): JsonResponse
    {
        $query = $this->buildInboundQuery($request);

        return $this->dataTableResponse($request, $query, $this->datatableColumns([
            'fbn_inbound_requests.request_number',
            'vendors.store_name',
            'fbn_inbound_requests.tracking_number',
            'warehouses.name',
        ], 8, 'fbn_inbound_requests.created_at'), function ($row) {
            $product = $row->vendorListing?->productVariant?->product;
            $statusBadge = '<span class="badge badge-'.$row->statusColor().'">'.$row->statusLabel().'</span>';

            $actions = '<div class="flex gap-1 flex-wrap">';
            if ($row->canBeApproved()) {
                $actions .= '<button class="btn btn-xs btn-success btn-approve-inbound" data-id="'.$row->id.'">'.e(__('admin.fbn_section.action_approve')).'</button>';
            }
            if ($row->canBeRejected()) {
                $actions .= '<button class="btn btn-xs btn-danger btn-reject-inbound" data-id="'.$row->id.'" data-number="'.$row->request_number.'">'.e(__('admin.fbn_section.action_reject')).'</button>';
            }
            if ($row->canMarkShipped()) {
                $actions .= '<button class="btn btn-xs btn-primary btn-update-tracking" data-id="'.$row->id.'">'.e(__('admin.fbn_section.action_tracking')).'</button>';
            }
            if ($row->canMarkReceived()) {
                $actions .= '<button class="btn btn-xs btn-success btn-mark-received" data-id="'.$row->id.'" data-max="'.$row->quantity_requested.'">'.e(__('admin.fbn_section.action_receive')).'</button>';
            }
            $actions .= '</div>';

            return [
                'request_number' => '<span class="font-mono text-xs">'.$row->request_number.'</span>',
                'vendor' => e($row->vendor_name),
                'product' => $product ? '<div class="text-xs">'.e($product->name_en).'</div>' : '—',
                'warehouse' => '<span class="text-xs">'.e($row->warehouse_name).' <span class="badge badge-secondary">'.$row->warehouse_code.'</span></span>',
                'qty' => $row->quantity_requested.' / <span class="text-green-600 font-semibold">'.$row->quantity_received.'</span>',
                'status' => $statusBadge,
                'expected' => $row->expected_arrival?->translatedFormat('d M Y') ?? '—',
                'tracking' => $row->tracking_number ? '<span class="font-mono text-xs">'.e($row->tracking_number).'</span>' : '—',
                'created_at' => admin_tz($row->created_at)?->translatedFormat('d M Y'),
                'processing_fee' => $this->inboundFeeCell($row),
                'actions' => $actions,
            ];
        });
    }

    /** M1-04: "Processing fee" cell — amount, "Free window" badge, or a dash when no fee applied. */
    private function inboundFeeCell(FbnInboundRequest $row): string
    {
        $fee = $row->processingFee;
        if (! $fee) {
            return '<span class="text-gray-400">—</span>';
        }
        if ($fee->waived) {
            return '<span class="badge badge-info">'.e($fee->statusLabel()).'</span>';
        }

        return '<span class="font-semibold" dir="ltr">'.e(Money::format($fee->amount).' '.$fee->currency).'</span>'
            .' <span class="badge badge-'.$fee->statusColor().'">'.e($fee->statusLabel()).'</span>';
    }

    public function approveInbound(Request $request, FbnInboundRequest $inboundRequest): JsonResponse
    {
        if (! $inboundRequest->canBeApproved()) {
            return response()->json(['success' => false, 'message' => 'Request cannot be approved in its current state.'], 422);
        }

        $data = $request->validate([
            'expected_arrival' => 'nullable|date|after_or_equal:today',
        ]);

        $inboundRequest->update([
            'status' => FbnInboundRequestStatus::Approved,
            'admin_approved_by' => Auth::guard('admin')->id(),
            'approved_at' => now(),
            'expected_arrival' => $data['expected_arrival'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Inbound request approved.']);
    }

    public function rejectInbound(Request $request, FbnInboundRequest $inboundRequest): JsonResponse
    {
        if (! $inboundRequest->canBeRejected()) {
            return response()->json(['success' => false, 'message' => 'Request cannot be rejected in its current state.'], 422);
        }

        $data = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $inboundRequest->update([
            'status' => FbnInboundRequestStatus::Rejected,
            'rejection_reason' => $data['rejection_reason'],
        ]);

        return response()->json(['success' => true, 'message' => 'Inbound request rejected.']);
    }

    public function updateTracking(Request $request, FbnInboundRequest $inboundRequest): JsonResponse
    {
        if (! $inboundRequest->canMarkShipped()) {
            return response()->json(['success' => false, 'message' => 'Request must be in approved status to update tracking.'], 422);
        }

        $data = $request->validate([
            'tracking_number' => 'required|string|max:100',
            'expected_arrival' => 'nullable|date',
        ]);

        $inboundRequest->update([
            'status' => FbnInboundRequestStatus::Shipped,
            'tracking_number' => $data['tracking_number'],
            'expected_arrival' => $data['expected_arrival'] ?? $inboundRequest->expected_arrival,
        ]);

        return response()->json(['success' => true, 'message' => 'Tracking updated and status set to Shipped.']);
    }

    public function receiveInbound(Request $request, FbnInboundRequest $inboundRequest): JsonResponse
    {
        if (! $inboundRequest->canMarkReceived()) {
            return response()->json(['success' => false, 'message' => 'Request must be in shipped status to mark received.'], 422);
        }

        $data = $request->validate([
            'quantity_received' => 'required|integer|min:1|max:'.$inboundRequest->quantity_requested,
        ]);

        $arrivedAt = now();
        $fee = null;

        DB::transaction(function () use ($inboundRequest, $data, $arrivedAt, &$fee) {
            $inboundRequest->update([
                'status' => FbnInboundRequestStatus::Received,
                'quantity_received' => $data['quantity_received'],
                'received_at' => $arrivedAt,
            ]);

            $inventory = WarehouseInventory::where('vendor_listing_id', $inboundRequest->vendor_listing_id)
                ->where('warehouse_id', $inboundRequest->warehouse_id)
                ->first();

            if ($inventory) {
                // Route through InventoryService so the receipt is logged as an
                // InventoryMovement (type=inbound) and ListingStockChanged fires.
                app(InventoryService::class)->restock(
                    warehouseInventoryId: $inventory->id,
                    qty: $data['quantity_received'],
                    referenceType: InventoryMovementReferenceType::FbnInboundRequest->value,
                    referenceId: $inboundRequest->id,
                    actorType: 'admin',
                    actorId: Auth::guard('admin')->id(),
                    reason: 'FBN inbound received: '.$inboundRequest->request_number,
                );

                // Decrement inbound-in-transit quantity and stamp first_stocked_at
                // as the storage-fee day-count anchor (saving observer fires here).
                $inventory->refresh();
                $inventory->quantity_inbound = max(0, $inventory->quantity_inbound - $data['quantity_received']);
                if ($inventory->first_stocked_at === null) {
                    $inventory->first_stocked_at = $arrivedAt;
                }
                $inventory->save();
            }

            // M1-04: charge the inbound processing fee (or record the free-window receipt) in the same transaction.
            $fee = app(InboundProcessingFeeService::class)->chargeForReceipt($inboundRequest->refresh());
        });

        $message = __('admin.fbn_inbound_fees.received_message');
        if ($fee) {
            $message .= ' '.($fee->waived
                ? __('admin.fbn_inbound_fees.received_fee_free')
                : __('admin.fbn_inbound_fees.received_fee_charged', ['amount' => Money::format($fee->amount), 'currency' => $fee->currency]));
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'fee' => $fee ? ['amount' => (float) $fee->amount, 'currency' => $fee->currency, 'waived' => $fee->waived, 'waive_reason' => $fee->waive_reason] : null,
        ]);
    }

    /**
     * M1-04: the processing fee the receive modal shows before the admin confirms the receipt.
     */
    public function inboundFeePreview(Request $request, FbnInboundRequest $inboundRequest, InboundProcessingFeeService $fees): JsonResponse
    {
        $quantity = max(1, min((int) $request->query('qty', $inboundRequest->quantity_requested), (int) $inboundRequest->quantity_requested));
        $setting = $inboundRequest->vendor_id ? $fees->settingFor($inboundRequest->warehouse) : null;

        if (! $setting || ! $setting->is_enabled) {
            return response()->json(['text' => __('admin.fbn_inbound_fees.preview_none')]);
        }

        $probe = $inboundRequest->replicate();
        $probe->received_at = now();
        $quote = $fees->quote($setting, $inboundRequest, $quantity, $fees->windowDateFor($setting, $probe));

        return response()->json([
            'text' => $quote['free']
                ? __('admin.fbn_inbound_fees.preview_free')
                : __('admin.fbn_inbound_fees.preview_amount', ['amount' => Money::format($quote['amount']), 'currency' => $quote['currency']]),
            'quote' => $quote,
        ]);
    }

    /**
     * Inbound requests query shared by the datatable and the export.
     */
    private function buildInboundQuery(Request $request): Builder
    {
        $query = FbnInboundRequest::query()
            ->select([
                'fbn_inbound_requests.*',
                'vendors.store_name as vendor_name',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
            ])
            ->join('vendors', 'vendors.id', '=', 'fbn_inbound_requests.vendor_id')
            ->join('warehouses', 'warehouses.id', '=', 'fbn_inbound_requests.warehouse_id')
            ->with(['vendorListing.productVariant.product', 'processingFee']);

        if ($request->filled('status')) {
            $query->where('fbn_inbound_requests.status', $request->status);
        }
        if ($request->filled('warehouse_id')) {
            $query->where('fbn_inbound_requests.warehouse_id', $request->warehouse_id);
        }

        return $query;
    }

    private function exportInbound(Request $request): StreamedResponse
    {
        $requests = $this->buildInboundQuery($request)->orderByDesc('fbn_inbound_requests.created_at')->get();

        $headers = [
            __('admin.fbn_section.export_request_number'),
            __('admin.fbn_section.export_vendor'),
            __('admin.fbn_section.export_product'),
            __('admin.fbn_section.export_warehouse'),
            __('admin.fbn_section.export_qty_requested'),
            __('admin.fbn_section.export_qty_received'),
            __('admin.fbn_section.export_status'),
            __('admin.fbn_section.export_expected_arrival'),
            __('admin.fbn_section.export_tracking'),
            __('admin.fbn_section.export_created_at'),
        ];

        $rows = $requests->map(fn (FbnInboundRequest $row) => [
            $row->request_number,
            $row->vendor_name,
            $row->vendorListing?->productVariant?->product?->name_en ?? '—',
            trim($row->warehouse_name.' '.$row->warehouse_code),
            $row->quantity_requested,
            $row->quantity_received,
            $row->statusLabel(),
            $row->expected_arrival?->translatedFormat('d M Y') ?? '—',
            $row->tracking_number ?? '—',
            admin_tz($row->created_at)?->translatedFormat('d M Y'),
        ]);

        $title = __('admin.fbn_section.export_inbound_title');

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('fbn_inbound_requests', $headers, $rows),
            'csv' => $this->exportCsv('fbn_inbound_requests', $headers, $rows),
            'word' => $this->exportWord('fbn_inbound_requests', $title, $rows),
            'pdf' => $this->exportPdf('fbn_inbound_requests', $title, $rows, $headers),
            default => abort(400, __('common.invalid_export_format')),
        };
    }

    // ══════════════════════════════════════════════════════════════════════════
    // FBN STORAGE FEES
    // ══════════════════════════════════════════════════════════════════════════

    public function storageFeesIndex(Request $request): View|StreamedResponse
    {
        if ($request->filled('export')) {
            return $this->exportStorageFees($request);
        }

        $stats = $this->storageFeeStats();

        // Distinct months for filter
        $months = FbnStorageFee::selectRaw('DATE_FORMAT(month, "%Y-%m-01") as month_key')
            ->groupBy('month_key')
            ->orderByDesc('month_key')
            ->get()
            ->each(fn ($month) => $month->month_label = Carbon::parse($month->month_key)->translatedFormat('F Y'));

        return view('admin.fbn.storage-fees.index', [
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'FBN / Fulfillment'],
                ['label' => 'Storage Fees'],
            ],
            'stats' => $stats,
            'months' => $months,
        ]);
    }

    /**
     * KPI figures shown above the storage fees table.
     *
     * @return array{total: int, pending: int, invoiced: int, paid: int, pending_revenue: float|int|string, paid_revenue: float|int|string, currency: string}
     */
    private function storageFeeStats(): array
    {
        return [
            'total' => FbnStorageFee::count(),
            'pending' => FbnStorageFee::where('status', FbnStorageFeeStatus::Pending)->count(),
            'invoiced' => FbnStorageFee::where('status', FbnStorageFeeStatus::Invoiced)->count(),
            'paid' => FbnStorageFee::where('status', FbnStorageFeeStatus::Paid)->count(),
            'pending_revenue' => FbnStorageFee::where('status', FbnStorageFeeStatus::Pending)->sum('total_fee'),
            'paid_revenue' => FbnStorageFee::where('status', FbnStorageFeeStatus::Paid)->sum('total_fee'),
            'currency' => FbnStorageFee::query()->value('currency') ?? '',
        ];
    }

    /**
     * KPI figures formatted exactly like the Blade cards, keyed by `data-stat` attribute.
     *
     * @return array<string, string>
     */
    private function storageFeeStatsDisplay(): array
    {
        $stats = $this->storageFeeStats();
        $currency = $stats['currency'] ? ' '.$stats['currency'] : '';

        return [
            'total' => number_format($stats['total']),
            'pending' => number_format($stats['pending']),
            'invoiced' => number_format($stats['invoiced']),
            'paid' => number_format($stats['paid']),
            'pending_revenue' => Money::format($stats['pending_revenue']).$currency,
            'paid_revenue' => Money::format($stats['paid_revenue']).$currency,
        ];
    }

    public function storageFeesDatatable(Request $request): JsonResponse
    {
        $query = $this->buildStorageFeesQuery($request);

        $canRevert = (bool) $request->user('admin')?->can(StorageFeeStatusService::REVERT_PERMISSION);

        return $this->dataTableResponse($request, $query, $this->datatableColumns(
            ['vendors.store_name', 'products.name_en', 'products.name_ar'],
            2,
            'fbn_storage_fees.month',
        ), function ($row) use ($canRevert) {
            $actions = match ($row->status) {
                FbnStorageFeeStatus::Pending => '<button class="btn btn-xs btn-primary btn-mark-invoiced" data-id="'.$row->id.'">'.e(__('admin.fbn_section.mark_invoiced')).'</button>',
                FbnStorageFeeStatus::Invoiced => '<button class="btn btn-xs btn-success btn-mark-fee-paid" data-id="'.$row->id.'">'.e(__('admin.fbn_section.mark_paid')).'</button>',
                default => '',
            };
            if ($canRevert && $row->status !== FbnStorageFeeStatus::Pending) {
                $revertLabel = $row->status === FbnStorageFeeStatus::Paid
                    ? __('admin.fbn_section.revert_to_invoiced')
                    : __('admin.fbn_section.revert_to_pending');
                $actions .= ' <button class="btn btn-xs btn-ghost btn-revert-fee" data-id="'.$row->id.'" data-label="'.e($revertLabel).'">'.e($revertLabel).'</button>';
            }

            return [
                'vendor' => e($row->vendor_name),
                'product_name' => $row->product_name ? e($row->product_name) : '—',
                'month' => $row->monthLabel(),
                'units_stored' => number_format($row->units_stored),
                'actual_weight' => number_format($row->declared_weight_grams),
                'volumetric_weight' => number_format($row->volumetric_weight_grams),
                'chargeable_weight' => number_format($row->chargeable_weight_grams),
                'free_days' => number_format($row->free_days_applied),
                'days_in_storage' => number_format($row->days_in_storage),
                'stored_since' => $row->stored_since ? $row->stored_since->translatedFormat('d M Y') : '—',
                'in_free_period' => $row->within_free_period
                    ? '<span class="badge badge-success">'.__('admin.yes').'</span>'
                    : '<span class="badge badge-secondary">'.__('admin.no').'</span>',
                'rate' => number_format($row->rate_per_unit, 2).' '.$row->currency,
                'total_fee' => '<span class="font-semibold">'.$row->totalFormatted().'</span>',
                'status' => '<span class="badge badge-'.$row->statusColor().'">'.$row->status->label().'</span>',
                'actions' => $actions,
            ];
        });
    }

    /**
     * Storage fees query shared by the datatable and the export.
     */
    private function buildStorageFeesQuery(Request $request): Builder
    {
        $query = FbnStorageFee::query()
            ->select([
                'fbn_storage_fees.*',
                'vendors.store_name as vendor_name',
                Bilingual::column('products.name', null, 'product_name'),
            ])
            ->join('vendors', 'vendors.id', '=', 'fbn_storage_fees.vendor_id')
            ->leftJoin('warehouse_inventories', 'warehouse_inventories.id', '=', 'fbn_storage_fees.warehouse_inventory_id')
            ->leftJoin('vendor_listings', 'vendor_listings.id', '=', 'warehouse_inventories.vendor_listing_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'vendor_listings.product_variant_id')
            ->leftJoin('products', 'products.id', '=', 'product_variants.product_id');

        if ($request->filled('status')) {
            $query->where('fbn_storage_fees.status', $request->status);
        }
        if ($request->filled('month')) {
            $query->whereDate('fbn_storage_fees.month', $request->month);
        }

        return $query;
    }

    private function exportStorageFees(Request $request): StreamedResponse
    {
        $fees = $this->buildStorageFeesQuery($request)->orderByDesc('fbn_storage_fees.month')->get();

        $headers = [
            __('admin.fbn_section.export_vendor'),
            __('admin.fbn_section.export_product'),
            __('admin.fbn_section.export_month'),
            __('admin.fbn_section.export_units_stored'),
            __('admin.fbn_section.export_chargeable_weight'),
            __('admin.fbn_section.export_days_in_storage'),
            __('admin.fbn_section.export_free_days'),
            __('admin.fbn_section.export_rate'),
            __('admin.fbn_section.export_total_fee'),
            __('admin.fbn_section.export_currency'),
            __('admin.fbn_section.export_status'),
        ];

        $rows = $fees->map(fn (FbnStorageFee $row) => [
            $row->vendor_name,
            $row->product_name ?? '—',
            $row->monthLabel(),
            $row->units_stored,
            $row->chargeable_weight_grams,
            $row->days_in_storage,
            $row->free_days_applied,
            number_format((float) $row->rate_per_unit, 2),
            number_format((float) $row->total_fee, 2),
            $row->currency,
            $row->status->label(),
        ]);

        $title = __('admin.fbn_section.export_storage_fees_title');

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('fbn_storage_fees', $headers, $rows),
            'csv' => $this->exportCsv('fbn_storage_fees', $headers, $rows),
            'word' => $this->exportWord('fbn_storage_fees', $title, $rows),
            'pdf' => $this->exportPdf('fbn_storage_fees', $title, $rows, $headers),
            default => abort(400, __('common.invalid_export_format')),
        };
    }

    public function storageFeesGenerationStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        $status = Cache::get(GenerateFbnStorageFeesJob::statusCacheKey($data['month']));

        return response()->json($status ?? ['state' => 'unknown']);
    }

    public function updateStorageFeeStatus(Request $request, FbnStorageFee $fee, StorageFeeStatusService $statusService): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(FbnStorageFeeStatus::class)->only([
                FbnStorageFeeStatus::Invoiced,
                FbnStorageFeeStatus::Paid,
            ])],
        ]);

        try {
            $statusService->advance($fee, FbnStorageFeeStatus::from($data['status']), $request->user('admin'));
        } catch (StorageFeeStatusChangeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.status_updated'),
            'stats' => $this->storageFeeStatsDisplay(),
        ]);
    }

    public function revertStorageFeeStatus(Request $request, FbnStorageFee $fee, StorageFeeStatusService $statusService): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], [
            'reason' => __('admin.fbn_section.revert_reason'),
        ]);

        try {
            $fee = $statusService->revert($fee, $data['reason'], $request->user('admin'));
        } catch (StorageFeeStatusChangeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.status_reverted', ['status' => $fee->status->label()]),
            'status' => $fee->status->value,
            'stats' => $this->storageFeeStatsDisplay(),
        ]);
    }

    public function generateMonthlyFees(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        GenerateFbnStorageFeesJob::dispatch($data['month']);

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.generation_queued', ['month' => $data['month']]),
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // STORAGE FEE FREE-PERIOD RULES
    // ══════════════════════════════════════════════════════════════════════════

    public function freePeriodRulesIndex(): View
    {
        $rules = StorageFeeFreePeriodRule::orderBy('min_weight_grams')->orderBy('effective_from')->get();

        return view('admin.fbn.storage-fees.free-period-rules', [
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'FBN / Fulfillment'],
                ['label' => 'Storage Fees', 'url' => route('admin.fbn.storage-fees.index')],
                ['label' => 'Free Period Rules'],
            ],
            'rules' => $rules,
        ]);
    }

    public function storeFreePeriodRule(SaveStorageFeeFreePeriodRuleRequest $request, StorageFeeRecalculationService $recalculation): JsonResponse
    {
        $rule = StorageFeeFreePeriodRule::create($request->ruleAttributes());

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.rule_saved'),
            'id' => $rule->id,
            'pending_impact' => $recalculation->preview(),
        ]);
    }

    public function updateFreePeriodRule(SaveStorageFeeFreePeriodRuleRequest $request, StorageFeeFreePeriodRule $freePeriodRule, StorageFeeRecalculationService $recalculation): JsonResponse
    {
        $freePeriodRule->update($request->ruleAttributes($freePeriodRule));

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.rule_saved'),
            'pending_impact' => $recalculation->preview(),
        ]);
    }

    public function destroyFreePeriodRule(StorageFeeFreePeriodRule $freePeriodRule, StorageFeeRecalculationService $recalculation): JsonResponse
    {
        $freePeriodRule->delete();

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.rule_deleted'),
            'pending_impact' => $recalculation->preview(),
        ]);
    }

    /**
     * How many PENDING fees the current rules would re-price (never invoiced/paid).
     */
    public function freePeriodRulesPendingImpact(StorageFeeRecalculationService $recalculation): JsonResponse
    {
        return response()->json(['success' => true, 'pending_impact' => $recalculation->preview()]);
    }

    /**
     * Explicit, admin-confirmed re-pricing of PENDING fees under the current rules.
     */
    public function recalculatePendingStorageFees(Request $request, StorageFeeRecalculationService $recalculation): JsonResponse
    {
        $request->validate(['confirm' => ['accepted']]);

        $summary = $recalculation->recalculate($request->user('admin'));

        return response()->json([
            'success' => true,
            'message' => __('admin.fbn_section.pending_recalculated', ['count' => $summary['count']]),
            'summary' => $summary,
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // MARKETPLACE SHIPPING RULES
    // ══════════════════════════════════════════════════════════════════════════

    public function marketplaceIndex(): View
    {
        $stats = [
            'total' => MarketplaceShippingRule::count(),
            'special_vehicle' => MarketplaceShippingRule::where('requires_special_vehicle', 1)->count(),
            'refrigerated' => MarketplaceShippingRule::where('requires_refrigeration', 1)->count(),
            'fixed_commission' => MarketplaceShippingRule::where('commission_type', MarketplaceShippingRuleCommissionType::Fixed)->count(),
        ];

        return view('admin.fbn.marketplace-rules.index', [
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                ['label' => 'FBN / Fulfillment'],
                ['label' => 'Marketplace Rules'],
            ],
            'stats' => $stats,
        ]);
    }

    public function marketplaceDatatable(Request $request): JsonResponse
    {
        $query = MarketplaceShippingRule::query()
            ->select([
                'marketplace_shipping_rules.*',
                'vendors.store_name as vendor_name',
            ])
            ->join('vendor_listings', 'vendor_listings.id', '=', 'marketplace_shipping_rules.vendor_listing_id')
            ->join('vendors', 'vendors.id', '=', 'vendor_listings.vendor_id')
            ->with('vendorListing.productVariant.product');

        if ($request->filled('commission_type')) {
            $query->where('marketplace_shipping_rules.commission_type', $request->commission_type);
        }

        return $this->dataTableResponse($request, $query, $this->datatableColumns(
            ['vendors.store_name'],
            0,
            'marketplace_shipping_rules.created_at',
        ), function ($row) {
            $product = $row->vendorListing?->productVariant?->product;
            $flags = '';
            if ($row->requires_special_vehicle) {
                $flags .= '<span class="badge badge-warning text-xs me-1">'.e(__('admin.fbn_section.flag_special_vehicle')).'</span>';
            }
            if ($row->requires_refrigeration) {
                $flags .= '<span class="badge badge-primary text-xs me-1">'.e(__('admin.fbn_section.flag_refrigerated')).'</span>';
            }

            $actions = '<div class="flex gap-1">'
                .'<button class="btn btn-xs btn-ghost btn-edit-rule" data-rule=\''.htmlspecialchars(json_encode($row), ENT_QUOTES).'\'>'.e(__('admin.fbn_section.action_edit')).'</button>'
                .'<button class="btn btn-xs btn-danger btn-delete-rule" data-id="'.$row->id.'">'.e(__('admin.fbn_section.action_delete')).'</button>'
                .'</div>';

            return [
                'listing_id' => '<span class="font-mono text-xs">'.substr($row->vendor_listing_id, 0, 8).'…</span>',
                'vendor' => e($row->vendor_name),
                'product' => $product ? e($product->name_en) : '—',
                'flags' => $flags ?: '<span class="text-gray-300">—</span>',
                'weight' => $row->max_weight_kg ? $row->max_weight_kg.' kg' : '—',
                'commission' => $row->commissionLabel(),
                'extra_fee' => $row->extra_delivery_fee > 0 ? $row->extraFeeFormatted() : '—',
                'actions' => $actions,
            ];
        });
    }

    public function storeMarketplaceRule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vendor_listing_id' => 'required|exists:vendor_listings,id',
            'requires_special_vehicle' => 'boolean',
            'requires_refrigeration' => 'boolean',
            'max_weight_kg' => 'nullable|numeric|min:0',
            'max_dimensions_cm' => 'nullable|string|max:50',
            'special_handling_notes' => 'nullable|string',
            'commission_type' => ['required', Rule::enum(MarketplaceShippingRuleCommissionType::class)],
            'commission_value' => 'required|numeric|min:0',
            'extra_delivery_fee' => 'numeric|decimal:0,2|min:0',
        ]);

        if (MarketplaceShippingRule::where('vendor_listing_id', $data['vendor_listing_id'])->exists()) {
            return response()->json(['success' => false, 'message' => 'A rule already exists for this listing. Edit the existing one.'], 422);
        }

        $rule = MarketplaceShippingRule::create($data);

        return response()->json(['success' => true, 'message' => 'Marketplace rule created.', 'id' => $rule->id]);
    }

    public function updateMarketplaceRule(Request $request, MarketplaceShippingRule $rule): JsonResponse
    {
        $data = $request->validate([
            'requires_special_vehicle' => 'boolean',
            'requires_refrigeration' => 'boolean',
            'max_weight_kg' => 'nullable|numeric|min:0',
            'max_dimensions_cm' => 'nullable|string|max:50',
            'special_handling_notes' => 'nullable|string',
            'commission_type' => ['required', Rule::enum(MarketplaceShippingRuleCommissionType::class)],
            'commission_value' => 'required|numeric|min:0',
            'extra_delivery_fee' => 'numeric|decimal:0,2|min:0',
        ]);

        $rule->update($data);

        return response()->json(['success' => true, 'message' => 'Marketplace rule updated.']);
    }

    public function destroyMarketplaceRule(MarketplaceShippingRule $rule): JsonResponse
    {
        $rule->delete();

        return response()->json(['success' => true, 'message' => 'Marketplace rule deleted.']);
    }

    /**
     * Column map for the FBN DataTables: HasDataTable expects one definition per
     * column index, so the global search columns sit on the first column and the
     * sort column on the index the table orders by.
     *
     * @param  array<int, string>  $searchableColumns
     * @return array<int, array<string, mixed>>
     */
    private function datatableColumns(array $searchableColumns, int $orderIndex, string $orderColumn): array
    {
        $columns = [0 => ['searchable_columns' => $searchableColumns]];
        $columns[$orderIndex] = ($columns[$orderIndex] ?? []) + ['orderable_column' => $orderColumn];

        return $columns;
    }
}
