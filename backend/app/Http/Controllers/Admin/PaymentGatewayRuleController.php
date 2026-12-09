<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\PaymentGateway;
use App\Models\PaymentGatewayRule;
use App\Services\ActivityLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Client item 7: Admin → Payment gateways → Rules. Allow / block a gateway per cart-line sub-type
 * (Nawy Options, Global, vendor, marketer), optionally for one category subtree and / or one country.
 * Applied at checkout by PaymentGatewayRuleService.
 */
class PaymentGatewayRuleController extends Controller
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function index(): View
    {
        return view('admin.payment-gateways.rules', [
            'gateways' => PaymentGateway::query()->orderBy('sort_order')->get(['id', 'code', 'name', 'name_ar']),
            'rules' => PaymentGatewayRule::query()->with(['category:id,name_en,name_ar', 'country:id,name_en,name_ar'])->get()->groupBy('payment_gateway_id'),
            'categories' => Category::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'countries' => Country::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'scopes' => PaymentGatewayRule::SCOPES,
            'canEdit' => (bool) auth('admin')->user()?->can('settings.edit'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_gateway_id' => ['required', 'uuid', Rule::exists('payment_gateways', 'id')],
            'scope' => ['required', Rule::in(PaymentGatewayRule::SCOPES)],
            'category_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')],
            'country_id' => ['nullable', 'uuid', Rule::exists('countries', 'id')],
            'is_allowed' => ['required', 'boolean'],
        ]);

        $rule = PaymentGatewayRule::updateOrCreate(
            collect($data)->only(['payment_gateway_id', 'scope', 'category_id', 'country_id'])->all(),
            ['is_allowed' => (bool) $data['is_allowed']],
        );
        $this->activity->log('Payment gateway rule saved', $rule, auth('admin')->user(), $rule->only(['payment_gateway_id', 'scope', 'category_id', 'country_id', 'is_allowed']));

        return back()->with('success', __('admin.payment_gateway_rules.saved'));
    }

    public function destroy(PaymentGatewayRule $rule): RedirectResponse
    {
        $this->activity->log('Payment gateway rule deleted', null, auth('admin')->user(), $rule->only(['payment_gateway_id', 'scope', 'category_id', 'country_id', 'is_allowed']));
        $rule->delete();

        return back()->with('success', __('admin.payment_gateway_rules.deleted'));
    }
}
