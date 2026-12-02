<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PosAuth;
use App\Models\Customer;
use App\Services\Pos\PosCustomerLookupService;
use App\Services\Pos\PosOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** M1-02: identify the customer at the till (QR / phone / quick enrolment) and confirm with an OTP. */
class CustomerController extends Controller
{
    public function __construct(
        private readonly PosCustomerLookupService $lookup,
        private readonly PosOtpService $otp,
    ) {}

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'min:6', 'max:30']]);
        $store = PosAuth::store($request);
        $customer = $this->lookup->byPhone($request, $store, $request->user('store_staff'), $data['phone']);
        if (! $customer) {
            $this->lookup->forget($request);

            return response()->json(['found' => false, 'message' => __('pos.customer.not_found')]);
        }

        return response()->json(['found' => true, 'customer' => $this->lookup->cardPayload($customer, $store, $this->lookup->current($request))]);
    }

    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:500']]);
        $customer = $this->lookup->byToken($request, $data['token']);
        if (! $customer) {
            return response()->json(['found' => false, 'message' => __('pos.customer.qr_invalid')], 422);
        }

        return response()->json(['found' => true, 'customer' => $this->lookup->cardPayload($customer, PosAuth::store($request), $this->lookup->current($request))]);
    }

    public function enrol(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:6', 'max:30'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);
        $store = PosAuth::store($request);
        $customer = $this->lookup->enrol($request, $store, $data['phone'], $data['name'] ?? null);

        return response()->json(['found' => true, 'enrolled' => true, 'customer' => $this->lookup->cardPayload($customer, $store, $this->lookup->current($request))]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        $this->otp->send($customer, PosAuth::store($request), $request->user('store_staff'));

        return response()->json(['sent' => true, 'message' => __('pos.otp.sent', ['phone' => PosCustomerLookupService::maskPhone($customer->phone)])]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $customer = $this->currentCustomer($request);
        $this->otp->verify($customer, $request->user('store_staff'), $data['code']);
        $this->lookup->markVerified($request, $customer->id);

        return response()->json(['verified' => true, 'customer' => $this->lookup->cardPayload($customer, PosAuth::store($request), $this->lookup->current($request))]);
    }

    public function clear(Request $request): JsonResponse
    {
        $this->lookup->forget($request);

        return response()->json(['cleared' => true]);
    }

    private function currentCustomer(Request $request): Customer
    {
        $current = $this->lookup->current($request);
        abort_unless($current, 422, __('pos.errors.no_customer'));

        return Customer::findOrFail($current['id']);
    }
}
