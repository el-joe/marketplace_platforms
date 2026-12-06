<?php

namespace App\Http\Requests\Admin\PageBuilder;

use App\Services\PageBuilder\SectionInstanceService;
use App\Services\PageBuilder\Templates\Field;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The section form: common columns at the top level, template settings under `settings.`.
 * Rules come from the section's template (SectionInstanceService::settingsRules()).
 */
class UpdateSectionRequest extends FormRequest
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
        return app(SectionInstanceService::class)->settingsRules($this->route('section'));
    }

    protected function prepareForValidation(): void
    {
        $this->replace(Field::normalizeLinks($this->all(), $this->rules()));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return Field::linkMessages($this->rules());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];
        foreach (array_keys($this->rules()) as $key) {
            $name = preg_replace('/_(en|ar)$/', '', str_replace('settings.', '', $key));
            $label = __("admin.page_builder.fields.{$name}");
            if ($label !== "admin.page_builder.fields.{$name}") {
                $attributes[$key] = $label.(preg_match('/_(en|ar)$/', $key, $m) ? ' ('.strtoupper($m[1]).')' : '');
            }
        }

        return $attributes;
    }
}
