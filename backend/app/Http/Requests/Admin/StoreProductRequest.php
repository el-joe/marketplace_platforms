<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductRequest;
use App\Services\Catalog\ProductRequestService;
use App\Services\Shared\PromoBadgeSyncService;
use App\Services\Vendor\ContractAssignmentService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * products.create is enforced at route level. Saving the form for a vendor/marketer
     * product request approves that request, which additionally needs the review permission.
     */
    public function authorize(): bool
    {
        if (! $this->filled('product_request_id')) {
            return true;
        }

        return (bool) $this->user('admin')?->can(ProductRequestService::REVIEW_PERMISSION);
    }

    /**
     * The form auto-fills the slug from the English name, so two products with the same name collide.
     * A taken slug is dropped and the controller generates a unique one instead of rejecting silently.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('slug') && Product::where('slug', $this->input('slug'))->exists()) {
            $this->merge(['slug' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'gtin' => ['nullable', 'string', 'regex:/^\d{8}$|^\d{12}$|^\d{13}$|^\d{14}$/', 'unique:products,gtin'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'description_en' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'short_desc_en' => ['nullable', 'string', 'max:500'],
            'short_desc_ar' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'has_variants' => ['boolean'],
            'is_featured' => ['boolean'],
            'requires_brand_auth' => ['boolean'],
            'is_age_restricted' => ['boolean'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:99', 'required_if:is_age_restricted,1'],
            'is_hazardous' => ['boolean'],
            'is_cod_only' => ['boolean'],
            'has_custom_attributes' => ['boolean'],
            ...app(ContractAssignmentService::class)->rules('product'),
            'contract_requirement' => ['nullable', Rule::in(Product::contractRequirements())],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],

            // Set when the admin is completing a vendor/marketer product request (approves it on save)
            'product_request_id' => ['nullable', 'uuid', 'exists:product_requests,id'],

            // Promo badges (product-level defaults)
            ...array_merge(PromoBadgeSyncService::rules(), [
                // Blank rows are tolerated (dropped by the sync); half-filled rows are not.
                'promo_badges.*.label_en' => ['required_with:promo_badges.*.label_ar', 'nullable', 'string', 'max:100'],
                'promo_badges.*.label_ar' => ['required_with:promo_badges.*.label_en', 'nullable', 'string', 'max:100'],
            ]),

            // Variants (when has_variants = true)
            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.barcode' => ['nullable', 'string', 'max:50'],
            'variants.*.variant_name' => ['nullable', 'string', 'max:255'],
            'variants.*.variant_name_ar' => ['nullable', 'string', 'max:255'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_default' => ['nullable', 'boolean'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.image_ids' => ['nullable', 'array'],
            'variants.*.image_ids.*' => ['string'],

            // Country settings
            'countries' => ['nullable', 'array'],
            'countries.*.is_available' => ['nullable', 'boolean'],
            'countries.*.name_override_en' => ['nullable', 'string', 'max:255'],
            'countries.*.name_override_ar' => ['nullable', 'string', 'max:255'],
            'countries.*.requires_local_cert' => ['nullable', 'boolean'],

            // Highlights
            'highlights' => ['nullable', 'array'],
            'highlights.*.text_en' => ['required_with:highlights.*.text_ar', 'nullable', 'string', 'max:500'],
            'highlights.*.text_ar' => ['required_with:highlights.*.text_en', 'nullable', 'string', 'max:500'],

            // Specifications
            'specifications' => ['nullable', 'array'],
            'specifications.*.key_en' => ['required_with:specifications.*.value_en', 'nullable', 'string', 'max:255'],
            'specifications.*.key_ar' => ['required_with:specifications.*.value_ar', 'nullable', 'string', 'max:255'],
            'specifications.*.value_en' => ['required_with:specifications.*.key_en', 'nullable', 'string', 'max:500'],
            'specifications.*.value_ar' => ['required_with:specifications.*.key_ar', 'nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name_en' => 'English name',
            'name_ar' => 'Arabic name',
            'category_id' => 'category',
            'brand_id' => 'brand',
            'gtin' => 'barcode (GTIN)',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->boolean('has_variants') && count(array_filter((array) $this->input('variants', []))) === 0) {
                $validator->errors()->add('variants', 'Please add at least one variant, or turn off "Has Variant".');
            }

            if ($this->filled('product_request_id')
                && ! $validator->errors()->has('product_request_id')
                && ! ProductRequest::query()->whereKey($this->input('product_request_id'))->pending()->exists()) {
                $validator->errors()->add('product_request_id', __('product_requests.messages.not_pending'));
            }
        });
    }
}
