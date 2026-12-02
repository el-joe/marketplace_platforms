<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CampaignProposal;
use App\Services\Promotions\CampaignProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin review of vendor campaign proposals (client note M2-18): list, detail with thread, start review, request
 * changes, accept (creates a draft campaign + charges the fixed fee) or reject.
 */
class CampaignProposalController extends Controller
{
    public function __construct(private readonly CampaignProposalService $proposals) {}

    public function index(Request $request): View
    {
        $proposals = CampaignProposal::query()
            ->with(['vendor:id,store_name', 'country'])
            ->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when(! $request->filled('status'), fn ($q) => $q->where('status', '!=', 'draft'))
            ->latest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.campaign-proposals.index', compact('proposals'));
    }

    public function show(CampaignProposal $proposal): View
    {
        $proposal->load(['vendor', 'country', 'items.vendorListing.productVariant.product', 'messages', 'fees', 'flashSale', 'adSlot']);

        return view('admin.campaign-proposals.show', compact('proposal'));
    }

    public function review(Request $request, CampaignProposal $proposal): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:under_review,changes_requested,accepted,rejected'],
            'admin_reply' => ['nullable', 'string', 'max:3000'],
        ]);

        $proposal = $this->proposals->review($proposal, $validated['decision'], $validated['admin_reply'] ?? null, auth('admin')->user());

        return redirect()->route('admin.campaign-proposals.show', $proposal)
            ->with('success', $validated['decision'] === 'accepted' ? __('promotions.admin.accepted') : __('promotions.admin.reviewed'));
    }

    public function message(Request $request, CampaignProposal $proposal): RedirectResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $this->proposals->addMessage($proposal, 'admin', auth('admin')->user(), $request->input('body'));

        return redirect()->route('admin.campaign-proposals.show', $proposal)->with('success', __('promotions.proposals.message_sent'));
    }
}
