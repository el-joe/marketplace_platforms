<?php

namespace Tests\Feature\PageBuilder;

use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\Presets\DefaultImageLibrary;
use App\Services\PageBuilder\Presets\HomePagePreset;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\Layout;
use App\Services\PageBuilder\Templates\SectionSettings;
use App\Services\PageBuilder\Templates\SectionTemplate;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

/**
 * Integrity of the code-defined catalogue (SPEC §2/§3): a broken template must fail here, not in the builder.
 */
class SectionTemplateRegistryTest extends TestCase
{
    private function registry(): SectionTemplateRegistry
    {
        return app(SectionTemplateRegistry::class);
    }

    private function kinds(): BlockKindRegistry
    {
        return app(BlockKindRegistry::class);
    }

    private function assertTranslated(string $key, string $context): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->assertTrue(Lang::hasForLocale($key, $locale), "Missing {$locale} translation [{$key}] ({$context}).");
        }
    }

    public function test_catalogue_holds_the_33_library_templates_and_2_legacy_ones_with_unique_keys(): void
    {
        $templates = $this->registry()->all();

        $this->assertCount(35, $templates);
        $this->assertCount(35, SectionTemplateRegistry::TEMPLATES);
        $this->assertSame(['legacy_stack', 'legacy_columns'], array_keys(array_filter($templates, fn (SectionTemplate $t) => $t->isLegacy())));

        foreach ($templates as $key => $template) {
            $this->assertSame($key, $template->key());
            $this->assertContains($template->category(), SectionTemplate::CATEGORIES);
            $this->assertContains($template->origin(), SectionTemplate::ORIGINS);
        }

        $library = $this->registry()->library();
        $this->assertArrayNotHasKey('legacy', $library);
        $this->assertSame(33, array_sum(array_map('count', $library)));
    }

    public function test_every_slot_uses_a_registered_kind_and_has_unique_keys(): void
    {
        foreach ($this->registry()->all() as $template) {
            $keys = [];
            foreach ($template->slots() as $slot) {
                $this->assertTrue($this->kinds()->has($slot->kind), "{$template->key()}.{$slot->key} uses unknown kind [{$slot->kind}].");
                $this->assertNotContains($slot->key, $keys, "{$template->key()} declares slot [{$slot->key}] twice.");
                $keys[] = $slot->key;

                $kind = $this->kinds()->get($slot->kind);
                if ($slot->fixedItems !== null || $slot->minItems !== null) {
                    $this->assertTrue($kind->hasItems(), "{$template->key()}.{$slot->key} fixes items on a kind without items.");
                }
                foreach (array_keys($slot->fieldOverrides) as $fieldName) {
                    $this->assertContains($fieldName, array_map(fn (Field $f) => $f->name, $kind->fields()), "{$template->key()}.{$slot->key} overrides unknown field [{$fieldName}].");
                }
            }

            if (! $template->isLegacy()) {
                $this->assertNotEmpty($keys, "{$template->key()} has no slots.");
            }
        }
    }

    public function test_layouts_cover_three_devices_and_only_reference_existing_slots_and_items(): void
    {
        foreach ($this->registry()->all() as $template) {
            $layout = $template->layout();
            $this->assertSame(['desktop', 'tablet', 'mobile'], array_keys($layout), $template->key());

            foreach ($layout as $device => $grid) {
                $context = "{$template->key()} / {$device}";
                $this->assertGreaterThan(0, $grid['cols'], $context);
                $this->assertGreaterThan(0, $grid['rows'], $context);

                $drawn = [];
                foreach ($grid['cells'] as $cell) {
                    $slot = $template->slot($cell['slot']);
                    $this->assertNotNull($slot, "{$context}: cell references unknown slot [{$cell['slot']}].");
                    $this->assertContains($cell['role'], Layout::ROLES, $context);
                    $this->assertGreaterThan(0, $cell['w'], $context);
                    $this->assertGreaterThan(0, $cell['h'], $context);
                    $this->assertLessThanOrEqual($grid['rows'], $cell['y'] + $cell['h'], "{$context}: cell overflows the rows.");
                    if (empty($grid['scroll'])) {
                        $this->assertLessThanOrEqual($grid['cols'], $cell['x'] + $cell['w'], "{$context}: cell overflows the columns.");
                    }
                    if (isset($cell['item']) && $slot->fixedItems !== null) {
                        $this->assertLessThan($slot->fixedItems, $cell['item'], "{$context}: item index beyond the fixed count.");
                    }
                    $drawn[$cell['slot']] = true;
                }

                if (! $template->isLegacy()) {
                    foreach ($template->slots() as $slot) {
                        $this->assertArrayHasKey($slot->key, $drawn, "{$context}: slot [{$slot->key}] is not drawn.");
                    }
                }
            }
        }
    }

    public function test_fixed_item_slots_draw_every_item_on_desktop(): void
    {
        foreach ($this->registry()->library() as $templates) {
            foreach ($templates as $template) {
                foreach ($template->slots() as $slot) {
                    $cells = array_filter($template->layout()['desktop']['cells'], fn (array $cell) => $cell['slot'] === $slot->key);
                    $items = array_filter(array_column($cells, 'item'), fn ($item) => $item !== null);

                    if ($slot->fixedItems !== null && $items !== []) {
                        $this->assertEqualsCanonicalizing(range(0, $slot->fixedItems - 1), array_values($items), "{$template->key()}.{$slot->key}");
                    }
                }
            }
        }
    }

    public function test_legacy_projection_maps_every_slot_to_a_column(): void
    {
        foreach ($this->registry()->library() as $templates) {
            foreach ($templates as $template) {
                $projection = $template->legacyProjection();
                $this->assertContains($projection['layout'], ['stack', 'columns'], $template->key());

                if ($projection['layout'] !== 'columns') {
                    continue;
                }

                $this->assertCount(count($projection['columns']), preg_split('/\s+/', trim($projection['widths'])), $template->key());
                $this->assertEqualsCanonicalizing(
                    array_map(fn ($slot) => $slot->key, $template->slots()),
                    array_merge(...$projection['columns']),
                    "{$template->key()}: projection columns must cover every slot exactly once.",
                );
            }
        }
    }

    public function test_every_label_exists_in_english_and_arabic(): void
    {
        $checkField = function (Field $field, string $context): void {
            $this->assertTranslated($field->labelKey(), $context);
            if ($field->helpKey()) {
                $this->assertTranslated($field->helpKey(), $context);
            }
            foreach ($field->optionKeys() as $key) {
                $this->assertTranslated($key, $context);
            }
        };

        foreach ($this->registry()->all() as $template) {
            $this->assertTranslated($template->name(), $template->key());
            $this->assertTranslated($template->description(), $template->key());
            $this->assertTranslated("admin.page_builder.v2.categories.{$template->category()}", $template->key());
            $this->assertTranslated("admin.page_builder.v2.origins.{$template->origin()}", $template->key());

            foreach ($template->slots() as $slot) {
                $this->assertTranslated($slot->labelKey(), "{$template->key()}.{$slot->key}");
            }
            foreach ($template->settingsSchema() as $field) {
                $checkField($field, "{$template->key()} settings");
            }
        }

        foreach ($this->kinds()->all() as $kind) {
            $this->assertTranslated($kind->labelKey(), $kind->code());
            $this->assertTranslated($kind->needsKey(), $kind->code());
            foreach ([...$kind->fields(), ...$kind->itemFields()] as $field) {
                $checkField($field, "kind {$kind->code()}");
            }
        }

        foreach (SectionSettings::commonFields() as $field) {
            $checkField($field, 'section fields');
        }
    }

    public function test_template_defaults_only_use_declared_slots_and_fields(): void
    {
        foreach ($this->registry()->library() as $templates) {
            foreach ($templates as $template) {
                foreach ($template->defaults()['slots'] ?? [] as $slotKey => $defaults) {
                    $slot = $template->slot($slotKey);
                    $this->assertNotNull($slot, "{$template->key()} defaults reference unknown slot [{$slotKey}].");

                    $kind = $this->kinds()->get($slot->kind);
                    foreach (array_keys($defaults['config'] ?? []) as $key) {
                        $this->assertContains($key, $kind->configKeys(), "{$template->key()}.{$slotKey} default config key [{$key}].");
                    }
                    foreach ($defaults['items'] ?? [] as $item) {
                        foreach (array_keys($item) as $key) {
                            $this->assertContains($key, $kind->itemKeys(), "{$template->key()}.{$slotKey} default item key [{$key}].");
                        }
                    }
                    if (isset($defaults['items']) && $slot->fixedItems !== null) {
                        $this->assertCount($slot->fixedItems, $defaults['items'], "{$template->key()}.{$slotKey}");
                    }
                }
            }
        }
    }

    public function test_home_preset_follows_the_documented_order_and_references_real_templates_and_images(): void
    {
        $preset = new HomePagePreset;

        $this->assertSame([
            'hero_side_banner', 'quick_entries', 'category_circles', 'deals_cluster', 'flash_sale', 'banner_trio',
            'product_carousel', 'category_quad_cards', 'product_spotlight', 'placement_banner', 'featured_mosaic',
            'product_carousel', 'brand_strip', 'featured_marketers', 'classifieds_showcase', 'banner_quad',
            'product_grid', 'value_props', 'app_download', 'newsletter',
        ], array_column($preset->sections(), 'template'));

        foreach ($preset->sections() as $section) {
            $template = $this->registry()->get($section['template']);
            foreach ($section['slots'] ?? [] as $slotKey => $definition) {
                $slot = $template->slot($slotKey);
                $this->assertNotNull($slot, "{$section['template']}: unknown slot [{$slotKey}].");
                if (isset($definition['items']) && $slot->fixedItems !== null) {
                    $this->assertCount($slot->fixedItems, $definition['items'], "{$section['template']}.{$slotKey}");
                }
            }
        }

        // The designer's manifest covers every image the preset asks for.
        $images = new DefaultImageLibrary;
        foreach ($preset->imageKeys() as $key) {
            $this->assertNotNull($images->entry($key, 'en', 'desktop'), "Default image [{$key}] is missing from resources/page-builder/defaults.");
        }
    }

    public function test_missing_default_image_degrades_to_null(): void
    {
        $images = new DefaultImageLibrary(sys_get_temp_dir().'/no-such-page-builder-defaults');

        $this->assertNull($images->entry('hero-1', 'en', 'desktop'));
        $this->assertNull($images->fileId('hero-1'));
        $this->assertNull($images->url('hero-1'));
    }
}
