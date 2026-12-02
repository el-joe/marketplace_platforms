<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\TrashEntry;
use App\Services\Trash\TrashRegistry;
use App\Services\Trash\TrashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * M2-25: admin trash bin — list, restore (with where-it-reappears, conflicts and financial-risk warnings), purge and
 * retention settings. Permissions: trash.view / trash.restore / trash.restore_sensitive / trash.purge / trash.settings.
 */
class TrashController extends Controller
{
    public function __construct(
        private readonly TrashService $trash,
        private readonly TrashRegistry $registry,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'open';

        $query = TrashEntry::query()->latest('deleted_at');
        match ($status) {
            'restored' => $query->whereNotNull('restored_at'),
            'purged' => $query->whereNotNull('purged_at'),
            'kept' => $query->open()->whereNotNull('purge_skipped_reason'),
            'all' => null,
            default => $query->open(),
        };

        if ($request->filled('type')) {
            $query->where('type_key', $request->string('type')->toString());
        }
        if ($request->filled('risk')) {
            $query->where('risk_class', $request->string('risk')->toString());
        }
        if ($request->filled('country_id')) {
            $query->where('country_id', $request->string('country_id')->toString());
        }
        if ($request->filled('deleted_by')) {
            $query->where('deleted_by_name', 'like', '%'.$request->string('deleted_by')->toString().'%');
        }
        if ($request->filled('from')) {
            $query->whereDate('deleted_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('deleted_at', '<=', $request->date('to'));
        }
        if ($request->filled('q')) {
            $query->where('label', 'like', '%'.$request->string('q')->toString().'%');
        }

        $typeCounts = TrashEntry::open()->selectRaw('type_key, COUNT(*) as total')->groupBy('type_key')->pluck('total', 'type_key');

        return view('admin.trash.index', [
            'entries' => $query->paginate(25)->withQueryString(),
            'status' => $status,
            'typeKeys' => array_keys($this->registry->keys()),
            'typeCounts' => $typeCounts,
            'countries' => Country::orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'retentionDays' => $this->trash->retentionDays(),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('admin.trash.title')],
            ],
        ]);
    }

    public function show(TrashEntry $entry): View
    {
        return view('admin.trash.show', [
            'entry' => $entry,
            'preview' => $entry->isOpen() ? $this->trash->preview($entry) : null,
            'location' => $this->trash->locationFor($entry),
            'canRestore' => $this->canRestore($entry),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('admin.trash.title'), 'url' => route('admin.trash.index')],
                ['label' => $entry->label],
            ],
        ]);
    }

    public function restore(Request $request, TrashEntry $entry): RedirectResponse
    {
        abort_unless($entry->isOpen(), 422, __('admin.trash.blocked_not_open'));
        abort_unless($this->canRestore($entry), 403, __('admin.trash.sensitive_permission'));

        $request->validate(['resolutions' => ['nullable', 'array'], 'resolutions.*' => ['nullable', 'string', 'max:255']]);

        if ($entry->isCaution()) {
            $typed = trim((string) $request->input('confirm_label'));
            if ($typed !== trim($entry->label)) {
                throw ValidationException::withMessages(['confirm_label' => __('admin.trash.confirm_mismatch')]);
            }
        }

        $this->trash->restore($entry, Auth::guard('admin')->user(), (array) $request->input('resolutions', []));
        $location = $this->trash->locationFor($entry);

        return redirect()
            ->route('admin.trash.index')
            ->with('success', __('admin.trash.restored_toast', ['label' => $entry->label, 'location' => $location['label']]))
            ->with('trash_restored_url', $location['url']);
    }

    public function purge(TrashEntry $entry): RedirectResponse
    {
        abort_unless($entry->isOpen(), 422, __('admin.trash.blocked_not_open'));
        if ($entry->isCaution()) {
            return back()->with('error', __('admin.trash.purge_caution_refused'));
        }

        return $this->trash->purge($entry, Auth::guard('admin')->user())
            ? redirect()->route('admin.trash.index')->with('success', __('admin.trash.purged_toast', ['label' => $entry->label]))
            : back()->with('error', __('admin.trash.purge_kept', ['reason' => __('admin.trash.reason_'.($entry->fresh()->purge_skipped_reason ?? 'referenced'))]));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate(['retention_days' => ['required', 'integer', 'min:0', 'max:3650']]);
        $this->trash->updateRetention((int) $data['retention_days'], Auth::guard('admin')->user());

        return back()->with('success', __('admin.trash.settings_saved', ['days' => $data['retention_days']]));
    }

    private function canRestore(TrashEntry $entry): bool
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin?->can('trash.restore')) {
            return false;
        }

        return ! $entry->isCaution() || $admin->can('trash.restore_sensitive');
    }
}
