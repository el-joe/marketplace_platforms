<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:255', Rule::unique('brands', 'name_en')->whereNull('deleted_at')],
            'name_ar' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', 'unique:brands,slug'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'is_verified' => ['boolean'],
            'is_restricted' => ['boolean'],
            'is_active' => ['boolean'],
            'has_authenticity_guarantee' => ['boolean'],
            'manufacturer_warranty_months' => ['nullable', 'integer', 'min:0'],
            'authenticity_notes_en' => ['nullable', 'string', 'max:2000'],
            'authenticity_notes_ar' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ];
    }
}
