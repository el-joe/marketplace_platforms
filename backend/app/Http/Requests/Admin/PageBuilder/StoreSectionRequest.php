<?php

namespace App\Http\Requests\Admin\PageBuilder;

use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->hasPermissionTo('pages.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'template_key' => ['required', 'string', Rule::in(array_keys(app(SectionTemplateRegistry::class)->all()))],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['template_key.in' => __('admin.page_builder.v2.errors.unknown_template')];
    }
}
