<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\Profile\UpdateAvatarRequest;
use App\Http\Requests\Customer\Profile\UpdatePasswordRequest;
use App\Http\Requests\Customer\Profile\UpdateProfileRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Services\Media\ImageOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function show($country): JsonResponse
    {
        return ApiResponse::success(
            new CustomerResource(auth('customer')->user()),
            __('common.exceptions.profile.retrieved')
        );
    }

    public function update(UpdateProfileRequest $request, $country): JsonResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $data = $request->only(['name', 'date_of_birth', 'gender', 'nationality', 'is_tourist']);

        // Phone change: if new phone differs from stored, clear verification
        if ($request->filled('phone') && $request->phone !== $customer->phone) {
            $data['phone'] = $request->phone;
            $data['phone_verified_at'] = null;
        }

        $customer->update($data);

        return ApiResponse::success(new CustomerResource($customer->fresh()), __('common.exceptions.profile.updated'));
    }

    /**
     * Profile photo: stored through the AVIF image pipeline (icon size box); the previous photo is removed.
     */
    public function updateAvatar(UpdateAvatarRequest $request, ImageOptimizer $imageOptimizer, $country): JsonResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $previousPath = $customer->avatar_path;
        $stored = $imageOptimizer->storeUpload($request->file('avatar'), 'customers/'.$customer->id.'/avatar', 'icon', 'public', 'avatar_'.Str::lower(Str::random(10)));

        $customer->update(['avatar_path' => $stored->path]);

        if ($previousPath && $previousPath !== $stored->path) {
            Storage::disk('public')->delete($previousPath);
        }

        return ApiResponse::success(new CustomerResource($customer->fresh()), __('common.exceptions.profile.avatar_updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request, $country): JsonResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $customer->update(['password' => $request->password]);

        // Invalidate all existing JWT tokens for this customer
        auth('customer')->logout(true);

        return ApiResponse::success(null, __('common.exceptions.profile.password_updated'));
    }

    public function destroy($country): JsonResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        // customers has no deleted_at column — use status transition
        $customer->update(['status' => 'deleted']);

        auth('customer')->logout(true);

        return ApiResponse::success(null, __('common.exceptions.profile.account_deleted'));
    }
}
