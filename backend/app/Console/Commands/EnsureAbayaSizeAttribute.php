<?php

namespace App\Console\Commands;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * M2-34: the abaya size is chosen on the product page as a variant (one SKU + stock per size),
 * not typed in the cart. Creates (or completes) the select variant attribute `abaya_size` with the
 * sizes from Admin → Settings → `abaya_sizes` (default 50–62) and attaches it, required, to the
 * abaya categories and their sub-categories. Idempotent: existing values and links are kept.
 */
class EnsureAbayaSizeAttribute extends Command
{
    protected $signature = 'catalog:ensure-abaya-size-attribute
        {--category=* : Category id or slug to attach (default: setting abaya_category_slugs, else categories named abaya / عباية)}
        {--dry-run : Show what would change without writing}';

    protected $description = 'Create the "Abaya size" variant attribute (sizes from settings) and require it on the abaya categories.';

    public const CODE = 'abaya_size';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $sizes = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) setting('abaya_sizes', '50,52,54,56,58,60,62'))))));

        $categories = $this->targetCategories();
        $this->info('Sizes: '.implode(', ', $sizes));
        $this->info('Categories: '.($categories->isEmpty() ? '— none found (use --category=slug)' : $categories->map(fn ($c) => $c->name_en.' ('.$c->slug.')')->implode(', ')));

        if ($dryRun) {
            $this->comment('Dry run: nothing written.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($sizes, $categories) {
            // `id` is not fillable and the models do not generate UUIDs: set it explicitly.
            $attribute = Attribute::where('code', self::CODE)->first() ?? (new Attribute)->forceFill(['id' => (string) Str::uuid()]);
            $attribute->fill([
                'code' => self::CODE,
                'name_en' => $attribute->name_en ?: 'Abaya size',
                'name_ar' => $attribute->name_ar ?: 'مقاس العباية',
                'type' => 'select',
                'is_variant_attribute' => true,
                'is_filterable' => true,
                'sort_order' => $attribute->sort_order ?? 0,
            ])->save();

            $existing = AttributeValue::where('attribute_id', $attribute->id)->pluck('value_en')->map(fn ($v) => (string) $v)->all();
            foreach ($sizes as $position => $size) {
                if (in_array($size, $existing, true)) {
                    continue;
                }
                (new AttributeValue)->forceFill([
                    'id' => (string) Str::uuid(),
                    'attribute_id' => $attribute->id,
                    'value_en' => $size,
                    'value_ar' => strtr($size, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']),
                    'slug' => 'abaya-size-'.Str::slug($size),
                    'sort_order' => $position,
                ])->save();
                $this->line("  + size {$size}");
            }

            foreach ($categories as $category) {
                $linked = DB::table('category_attributes')->where('category_id', $category->id)->where('attribute_id', $attribute->id);
                if ($linked->exists()) {
                    $linked->update(['is_required' => true, 'updated_at' => now()]);

                    continue;
                }
                DB::table('category_attributes')->insert([
                    'id' => (string) Str::uuid(),
                    'category_id' => $category->id,
                    'attribute_id' => $attribute->id,
                    'is_required' => true,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->line("  + required on {$category->name_en}");
            }
        });

        Category::flushNavCaches();
        $this->info('Done.');

        return self::SUCCESS;
    }

    /**
     * The chosen categories plus all their sub-categories.
     *
     * @return Collection<int, Category>
     */
    private function targetCategories(): Collection
    {
        $wanted = array_filter((array) $this->option('category'))
            ?: array_filter(array_map('trim', explode(',', (string) setting('abaya_category_slugs', ''))));

        $roots = $wanted !== []
            ? Category::whereIn('slug', $wanted)->orWhereIn('id', $wanted)->get()
            : Category::where(fn ($q) => $q->where('name_en', 'like', '%abaya%')->orWhere('name_ar', 'like', '%عباي%')->orWhere('name_ar', 'like', '%عبايات%'))->get();

        return $roots->flatMap(fn (Category $root) => collect([$root])->merge($root->descendants()->get()))->unique('id')->values();
    }
}
