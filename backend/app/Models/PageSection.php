<?php

namespace App\Models;

use App\Services\PageBuilder\Templates\SectionTemplate;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageSection extends Model
{
    use HasUuids;

    protected $fillable = [
        'page_id',
        'name',
        'name_en',
        'name_ar',
        'position',
        'is_visible',
        'background_color',
        'background_image_url',
        'background_image_url_en',
        'background_image_url_ar',
        'background_image_type',
        'padding_top',
        'padding_bottom',
        'max_width',
        'layout',
        'columns_config',
        'template_key',
        'template_version',
        'settings',
        'device_target',
        'visible_from',
        'visible_until',
        'legacy_source',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'position' => 'integer',
        'padding_top' => 'integer',
        'padding_bottom' => 'integer',
        'columns_config' => 'json',
        'template_version' => 'integer',
        'settings' => 'array',
        'visible_from' => 'datetime',
        'visible_until' => 'datetime',
        'legacy_source' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * The code-defined template this section is an instance of (null for rows not converted to v2 yet).
     */
    public function template(): ?SectionTemplate
    {
        return $this->template_key ? app(SectionTemplateRegistry::class)->find($this->template_key) : null;
    }

    public function isTemplateManaged(): bool
    {
        return $this->template_key !== null && $this->template_key !== '';
    }

    /**
     * `columns_config` is a varchar holding JSON; older rows were double-encoded.
     *
     * @return array<string, mixed>|null
     */
    public function columnsConfigArray(): ?array
    {
        $value = $this->columns_config;

        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : null;
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class, 'section_id')->orderBy('position');
    }
}
