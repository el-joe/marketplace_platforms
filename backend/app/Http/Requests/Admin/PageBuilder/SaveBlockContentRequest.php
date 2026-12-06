<?php

namespace App\Http\Requests\Admin\PageBuilder;

use App\Services\PageBuilder\BlockContentService;
use App\Services\PageBuilder\Templates\Field;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Content of one block: `{config, items, products, categories, brands}` validated against the
 * block kind's schema and its template slot (item counts).
 */
class SaveBlockContentRequest extends FormRequest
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
        return app(BlockContentService::class)->rules($this->route('block')) + ['confirm' => ['nullable', 'boolean']];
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
            $name = preg_replace('/_(en|ar)$/', '', (string) preg_replace('/^(config|items\.\*)\./', '', $key));
            $label = __("admin.page_builder.fields.{$name}");
            if ($label !== "admin.page_builder.fields.{$name}" && is_string($label)) {
                $attributes[$key] = $label.(preg_match('/_(en|ar)$/', $key, $m) ? ' ('.strtoupper($m[1]).')' : '');
            }
        }

        return $attributes;
    }
}
