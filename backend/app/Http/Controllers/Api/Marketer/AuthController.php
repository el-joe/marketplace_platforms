<?php

namespace App\Http\Controllers\Api\Marketer;

use App\Enums\MarketerGender;
use App\Enums\MarketerType;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Marketer;
use App\Models\MarketerAdmin;
use App\Models\MarketerJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /** jwt.ttl is null (cast to 0 minutes), so every token this API issues needs an explicit TTL. */
    private const ACCESS_TTL_MINUTES = 60;

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = [
            'email' => $request->email,
            'password' => $request->password,
            'is_active' => 1,
        ];

        if (! $token = Auth::guard('marketer_api')->setTTL(self::ACCESS_TTL_MINUTES)->attempt($credentials)) {
            return response()->json(['success' => false, 'message' => 'بيانات الدخول غير صحيحة.'], 401);
        }

        $marketerAdmin = Auth::guard('marketer_api')->user();
        $marketer = $marketerAdmin->marketer;

        // Pending marketers may log in only to finish onboarding; the
        // marketer.api.active middleware confines them to onboarding routes.
        $blocked = in_array($marketer->global_status?->value, ['suspended', 'blacklisted', 'rejected'], true)
            || (! $marketer->isActive() && ! $marketer->needsOnboarding());

        if ($blocked) {
            Auth::guard('marketer_api')->logout();

            return response()->json(['success' => false, 'message' => 'حسابك غير مفعّل بعد.'], 403);
        }

        $marketerAdmin->update(['last_login_at' => now(), 'last_login_ip' => $request->ip()]);

        return response()->json([
            'success' => true,
            'token' => $token,
            'marketer' => [
                'id' => $marketer->id,
                'name' => $marketer->name,
                'email' => $marketer->email,
                'marketer_type' => $marketer->marketerJobs->first()?->key,
                'global_status' => $marketer->global_status?->value,
                'country_id' => $marketer->country_id,
                'onboarding_completed_at' => $marketer->onboarding_completed_at,
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:marketer_admins,email',
            'password' => 'required|min:8',
            'marketer_type' => ['required', Rule::in(MarketerType::activeValues())],
            'country_id' => ['required', Country::availableForVendorsRule()],
            'gender' => ['required', Rule::enum(MarketerGender::class)],
            'phone' => 'nullable|string|max:30',
            'whatsapp_for_campaigns' => 'nullable|string|max:30',
        ]);

        $marketer = DB::transaction(function () use ($request) {
            $m = Marketer::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'whatsapp_for_campaigns' => $request->whatsapp_for_campaigns,
                'country_id' => $request->country_id,
                'global_status' => 'pending',
            ]);

            $m->marketerProfile()->create(['gender' => $request->gender]);

            $marketerJobId = MarketerJob::where('key', $request->marketer_type)->value('id');
            if ($marketerJobId) {
                $m->marketerJobs()->sync([$marketerJobId]);
            }

            MarketerAdmin::create([
                'marketer_id' => $m->id,
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'is_owner' => true,
                'is_active' => true,
            ]);

            return $m;
        });

        return response()->json([
            'success' => true,
            'message' => 'تم التسجيل. سيتم مراجعة حسابك والتواصل معك قريباً.',
        ], 201);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('marketer_api')->logout();

        return response()->json(['success' => true, 'message' => 'تم تسجيل الخروج.']);
    }

    public function refresh(): JsonResponse
    {
        $token = Auth::guard('marketer_api')->setTTL(self::ACCESS_TTL_MINUTES)->refresh();

        return response()->json(['success' => true, 'token' => $token]);
    }

    public function me(): JsonResponse
    {
        $marketerAdmin = Auth::guard('marketer_api')->user();
        $marketer = $marketerAdmin->marketer;

        return response()->json([
            'success' => true,
            'marketer' => [
                'id' => $marketer->id,
                'name' => $marketer->name,
                'email' => $marketer->email,
                'marketer_type' => $marketer->marketerJobs->first()?->key,
                'global_status' => $marketer->global_status?->value,
            ],
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);
        Password::broker('marketer_admins')
            ->sendResetLink($request->only('email'));

        return response()->json(['success' => true, 'message' => __('common.exceptions.auth.reset_link_sent')]);
    }
}
