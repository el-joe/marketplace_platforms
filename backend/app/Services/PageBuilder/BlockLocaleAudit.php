<?php

namespace App\Services\PageBuilder;

use App\Models\PageBlock;
use Illuminate\Database\Eloquent\Model;

/**
 * X-03: flags page-builder blocks whose content exists in only one language (e.g. an Egypt banner
 * with an Arabic image and no English one), which rendered empty on /egy-en. Looks at every
 * `<field>_en` / `<field>_ar` pair in the block config (nested items included), its slides and
 * its ad images. The storefront falls back to the other language; the editor shows a badge.
 */
class BlockLocaleAudit
{
    /**
     * @return array{en: bool, ar: bool} true = that language is missing somewhere
     */
    public function missing(PageBlock $block): array
    {
        $missing = ['en' => false, 'ar' => false];

        $this->scan((array) ($block->config ?? []), $missing);

        foreach (['slides', 'adImageItems'] as $relation) {
            if (method_exists($block, $relation)) {
                $block->loadMissing($relation)->{$relation}->each(fn (Model $row) => $this->scan($row->getAttributes(), $missing));
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{en: bool, ar: bool}  $missing
     */
    private function scan(array $data, array &$missing): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $this->scan($value, $missing);

                continue;
            }
            if (! is_string($key) || ! str_ends_with($key, '_en')) {
                continue;
            }
            $arKey = substr($key, 0, -3).'_ar';
            if (! array_key_exists($arKey, $data)) {
                continue;
            }
            $hasEn = trim((string) $value) !== '';
            $hasAr = is_scalar($data[$arKey]) && trim((string) $data[$arKey]) !== '';
            if ($hasEn && ! $hasAr) {
                $missing['ar'] = true;
            } elseif ($hasAr && ! $hasEn) {
                $missing['en'] = true;
            }
        }
    }
}
