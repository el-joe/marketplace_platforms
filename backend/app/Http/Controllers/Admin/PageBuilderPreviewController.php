<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockType;
use App\Models\Page;
use App\Services\Shared\PageBuilderService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * R5: target of the page-builder "Preview" button (`/preview/page/{page}` on the admin host).
 *
 * Shows any page — draft included — in block order using the storefront resolver's
 * filtering and hydration, as a read-only outline with images, titles and items.
 */
class PageBuilderPreviewController extends Controller
{
    private const DEVICES = ['desktop', 'mobile', 'app'];

    private const AUDIENCES = ['guest', 'logged_in'];

    /** @var array<string, string> block type code => label in the preview language */
    private array $blockLabels = [];

    public function show(Request $request, Page $page, PageBuilderService $pageBuilder): View
    {
        $device = in_array($request->query('device'), self::DEVICES, true) ? $request->query('device') : 'desktop';
        $audience = in_array($request->query('audience'), self::AUDIENCES, true) ? $request->query('audience') : 'guest';
        $lang = in_array($request->query('lang'), ['ar', 'en'], true) ? $request->query('lang') : app()->getLocale();

        $page->loadMissing('country');
        $this->blockLabels = BlockType::pluck($lang === 'ar' ? 'label_ar' : 'label_en', 'code')->filter()->all();
        $skeleton = $pageBuilder->previewSkeleton($page, $device, $audience);

        $summarise = fn (array $block): array => $this->summariseBlock($block, $lang);

        $sections = collect($skeleton['sections'])->map(fn (array $section) => [
            'name' => $section['name_i18n'][$lang] ?? $section['name'] ?? null,
            'layout' => $section['layout'],
            'background_color' => $section['background_color'] ?? null,
            'blocks' => array_map($summarise, $section['blocks']),
            'columns' => array_map(fn (array $column) => array_map($summarise, $column), $section['columns']),
        ])->all();

        return view('admin.page-builder.preview', [
            'page' => $page,
            'lang' => $lang,
            'device' => $device,
            'audience' => $audience,
            'devices' => self::DEVICES,
            'audiences' => self::AUDIENCES,
            'sections' => $sections,
            'ungrouped' => array_map($summarise, $skeleton['blocks']),
            'blockCount' => $skeleton['total_block_count'],
        ]);
    }

    /**
     * Reduce a hydrated block to what the preview shows: label, title, images, item names
     * and (text_block only) its HTML, which the resolver has already sanitised.
     *
     * @param  array<string, mixed>  $block
     * @return array{type: string, label: string, device: string, title: ?string, html: ?string, images: list<string>, items: list<string>}
     */
    private function summariseBlock(array $block, string $lang): array
    {
        $config = $block['config'] ?? [];
        $images = [];
        $items = [];

        array_walk_recursive($block, function ($value, $key) use (&$images) {
            if (is_string($value) && preg_match('/\.(avif|webp|png|jpe?g|gif|svg)(\?.*)?$/i', $value) && preg_match('#^(https?:)?/#', $value)) {
                $images[] = $value;
            }
        });

        foreach (['products', 'items', 'categories', 'sellers', 'brands', 'tiles', 'slides'] as $listKey) {
            foreach ((array) ($block[$listKey] ?? []) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $name = $row['name'] ?? $row['title'] ?? $row['label'] ?? null;
                $name = is_array($name) ? ($name[$lang] ?? Arr::first(array_filter($name))) : $name;
                if (is_string($name) && $name !== '') {
                    $items[] = $name;
                }
            }
        }
        foreach ((array) ($block['terms'] ?? []) as $term) {
            if (is_string($term)) {
                $items[] = $term;
            }
        }

        $title = $config["title_{$lang}"] ?? $config['title_en'] ?? $config['title_ar'] ?? null;
        if (! $title && is_array($block['title'] ?? null)) {
            $title = $block['title'][$lang] ?? null;
        }

        return [
            'type' => $block['block_type'],
            'label' => $this->blockLabels[$block['block_type']] ?? str($block['block_type'])->replace('_', ' ')->title()->toString(),
            'device' => $block['device_target'] ?? 'all',
            'title' => is_string($title) && $title !== '' ? $title : null,
            'html' => $block['block_type'] === 'text_block'
                ? (($config["content_html_{$lang}"] ?? '') ?: ($config['content_html_en'] ?? null))
                : null,
            'images' => array_values(array_unique($images)),
            'items' => array_values(array_unique($items)),
        ];
    }
}
