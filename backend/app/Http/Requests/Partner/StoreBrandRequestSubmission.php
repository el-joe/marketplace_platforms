<?php

namespace App\Http\Requests\Partner;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Vendor submitting a request to add a brand (Partner\BrandRequestController::store).
 */
class StoreBrandRequestSubmission extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Gate handled at route level (vendor.can:listings.create)
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'website' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name_en' => __('brand_requests.fields.name_en'),
            'name_ar' => __('brand_requests.fields.name_ar'),
            'logo' => __('brand_requests.fields.logo'),
            'website' => __('brand_requests.fields.website'),
            'notes' => __('brand_requests.fields.notes'),
        ];
    }
}
