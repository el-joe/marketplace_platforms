<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Slug;
use App\Services\Catalog\CategoryMergeService;
use App\Services\Customer\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

/** X-04 merge tool and M1-11 scope helpers. */
class CategoryMergeAndScopesTest extends TestCase
{
    use RefreshDatabase;

    private function category(array $attributes = [], ?Category $parent = null): Category
    {
        $category = Category::factory()->make($attributes);
        $parent ? $category->appendToNode($parent)->save() : $category->save();
        Slug::upsertFor($category, $category->slug);
        Category::fixTree();

        return $category->fresh();
    }

    public function test_merge_moves_children_and_rows_and_keeps_the_old_slug_resolving(): void
    {
        $target = $this->category(['name_en' => 'Toys']);
        $source = $this->category(['name_en' => 'Toys']);
        $child = $this->category(['name_en' => 'Puzzles'], $source);
        $attributeId = (string) Str::uuid();
        DB::table('attributes')->insert(['id' => $attributeId, 'name_en' => 'Age', 'name_ar' => 'العمر', 'code' => 'age_'.Str::random(4), 'type' => 'select', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([$source, $target] as $category) {
            DB::table('category_attributes')->insert(['id' => (string) Str::uuid(), 'category_id' => $category->id, 'attribute_id' => $attributeId, 'is_required' => 0, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }

        $service = app(CategoryMergeService::class);
        $preview = $service->preview($source, $target);
        $this->assertNull($preview['blocked']);
        $this->assertSame(1, $preview['children']);

        $service->merge($source, $target);

        $this->assertSame($target->id, Category::find($child->id)?->parent_id, 'the child survives and moves under the target');
        $this->assertSoftDeleted('categories', ['id' => $source->id, 'merged_into_id' => $target->id]);
        $this->assertSame(1, DB::table('category_attributes')->where('category_id', $target->id)->count());
        $this->assertSame(0, Category::countErrors()['oddness']);
        $this->assertSame($target->id, app(CategoryService::class)->resolveSlug($source->slug)['model']->id);
    }

    public function test_merging_into_a_descendant_is_blocked(): void
    {
        $parent = $this->category();
        $child = $this->category([], $parent);

        $this->expectException(InvalidArgumentException::class);
        app(CategoryMergeService::class)->merge($parent, $child);
    }

    public function test_nawy_options_only_categories_are_not_vendor_selectable(): void
    {
        $nawyOnly = $this->category(['in_general' => false, 'in_nawy_options' => true]);
        $both = $this->category(['in_general' => true, 'in_nawy_options' => true]);

        $this->assertTrue($nawyOnly->isNawyOptionsOnly());
        $ids = Category::vendorSelectable()->pluck('id');
        $this->assertFalse($ids->contains($nawyOnly->id));
        $this->assertTrue($ids->contains($both->id));
        $this->assertSame(['general', 'nawy_options'], $both->storefrontScopes());
    }
}
