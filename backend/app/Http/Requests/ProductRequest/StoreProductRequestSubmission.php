<?php

namespace App\Http\Requests\ProductRequest;

use App\Http\Requests\Admin\StoreProductRequest;
use App\Models\Category;
use App\Models\MarketerAdmin;
use App\Models\ProductImage;
use App\Models\ProductRequest;
use App\Models\VendorAdmin;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for a vendor or marketer submitting a new product request.
 * Shared by the partner (vendor guard) and marketer (marketer guard) panels;
 * route middleware handles authentication and authorization.
 */
class StoreProductRequestSubmission extends FormRequest
{
    public const MAX_IMAGES = 20;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Client item 14: the same product-content rules as the admin product form
     * (StoreProductRequest::contentRules()), plus the seller category guard and the request extras.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...StoreProductRequest::contentRules(),
            // M1-11: Nawy-Options-only categories are reserved for Nawy's own products.
            'category_id' => ['required', 'uuid', Rule::exists('categories', 'id')->where('is_active', true)
                ->where(fn ($query) => $query->where('in_general', true)->orWhere('in_global', true)->orWhere('in_nawy_options', false))],
            // Client item 13: section the product belongs to; Nawy Options is reserved for Nawy's own products.
            'category_scope' => ['nullable', Rule::in([Category::SCOPE_GENERAL, Category::SCOPE_GLOBAL])],
            'brand_name' => ['nullable', 'string', 'max:120'],
            'description_en' => ['required', 'string', 'max:20000'],
            'description_ar' => ['nullable', 'string', 'max:20000'],
            'variants_note' => ['nullable', 'string', 'max:1000'],
            'reference_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'country_id' => ['nullable', 'uuid', Rule::exists('countries', 'id')],
            // Ids of images uploaded through the panel upload endpoint (checked for ownership below).
            'images' => ['required', 'array', 'min:1', 'max:'.self::MAX_IMAGES],
            'images.*' => ['uuid', 'distinct'],
            'variants.*.image_ids.*' => ['uuid'],
        ];
    }

    /**
     * Keys of the validated input kept as the request payload and replayed into the
     * admin product store on approval.
     *
     * @return list<string>
     */
    public static function payloadKeys(): array
    {
        return [
            ...array_values(array_filter(array_keys(StoreProductRequest::contentRules()), fn (string $key) => ! str_contains($key, '.'))),
            'category_id',
            'images',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gtin.unique' => __('product_requests.messages.gtin_exists'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name_en' => __('product_requests.fields.name_en'),
            'name_ar' => __('product_requests.fields.name_ar'),
            'category_id' => __('product_requests.fields.category'),
            'category_scope' => __('product_requests.fields.category_scope'),
            'brand_id' => __('product_requests.fields.brand'),
            'brand_name' => __('product_requests.fields.brand_name'),
            'gtin' => __('product_requests.fields.gtin'),
            'model_number' => __('product_requests.fields.model_number'),
            'description_en' => __('admin.products.description_en'),
            'description_ar' => __('admin.products.description_ar'),
            'variants_note' => __('product_requests.fields.variants_note'),
            'reference_url' => __('product_requests.fields.reference_url'),
            'notes' => __('product_requests.fields.notes'),
            'country_id' => __('product_requests.fields.country'),
            'images' => __('product_requests.fields.images'),
            'images.*' => __('product_requests.fields.images'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('category_scope') && ! Category::whereKey($this->input('category_id'))->inScope($this->input('category_scope'))->exists()) {
                $validator->errors()->add('category_id', __('product_requests.messages.category_not_in_scope'));
            }

            if ($this->boolean('has_variants') && count(array_filter((array) $this->input('variants', []))) === 0) {
                $validator->errors()->add('variants', __('product_requests.messages.variants_required'));
            }

            if (! $this->ownsImages()) {
                $validator->errors()->add('images', __('product_requests.messages.images_not_owned'));
            }

            if ($this->hasDuplicatePendingRequest()) {
                $validator->errors()->add(
                    $this->filled('gtin') ? 'gtin' : 'name_en',
                    __('product_requests.messages.duplicate_pending'),
                );
            }
        });
    }

    /**
     * The panel user submitting the request (vendor guard first, then marketer guard).
     */
    public function requester(): VendorAdmin|MarketerAdmin|null
    {
        $vendorAdmin = auth('vendor')->user();
        if ($vendorAdmin instanceof VendorAdmin) {
            return $vendorAdmin;
        }

        $marketerAdmin = auth('marketer')->user();

        return $marketerAdmin instanceof MarketerAdmin ? $marketerAdmin : null;
    }

    /**
     * Same owner already has a pending request for the same GTIN — or, without a GTIN,
     * for the same English name.
     */
    private function hasDuplicatePendingRequest(): bool
    {
        $requester = $this->requester();
        if (! $requester) {
            return false;
        }

        return ProductRequest::query()
            ->pending()
            ->when($this->route('productRequest'), fn ($query, string $editedId) => $query->whereKeyNot($editedId))
            ->when(
                $requester instanceof VendorAdmin,
                fn ($query) => $query->forVendor($requester->vendor_id),
                fn ($query) => $query->forMarketer($requester->marketer_id),
            )
            ->when(
                $this->filled('gtin'),
                fn ($query) => $query->where('gtin', $this->input('gtin')),
                fn ($query) => $query->where('name_en', trim((string) $this->input('name_en'))),
            )
            ->exists();
    }

    /**
     * Every referenced image is an unattached upload from the requester's own team folder.
     */
    private function ownsImages(): bool
    {
        $requester = $this->requester();
        $imageIds = collect((array) $this->input('images', []))
            ->merge(collect((array) $this->input('variants', []))->pluck('image_ids')->flatten())
            ->filter()
            ->unique();

        if (! $requester || $imageIds->isEmpty()) {
            return $imageIds->isEmpty();
        }

        return ProductImage::query()
            ->whereIn('id', $imageIds)
            ->whereNull('product_id')
            ->where('path', 'like', ProductRequest::uploadDirectoryFor($requester).'/%')
            ->count() === $imageIds->count();
    }
}
