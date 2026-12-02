<?php

namespace Tests\Feature\PageBuilder;

use App\Models\AdImageItem;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\File;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageBlockBrand;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\PaidAdBooking;
use App\Models\PaidAdSlot;
use App\Models\Vendor;
use App\Services\Ads\AdBookingService;
use App\Services\Customer\HomeService;
use App\Services\PageBuilder\PageSnapshotService;
use App\Services\PageBuilder\Presets\HomePresetInstaller;
use App\Services\PageBuilder\SectionInstanceService;
use App\Services\PageBuilderService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * SPEC §4 (snapshots with children, in-place restore) and §6 (default home preset).
 */
class SnapshotAndPresetTest extends PageBuilderV2TestCase
{
    private function sections(): SectionInstanceService
    {
        return app(SectionInstanceService::class);
    }

    /**
     * A paid-ad slot on the block (optionally bound to one of its items) with an active booking.
     */
    private function bookedSlot(PageBlock $block, ?int $itemPosition = null, ?string $boundItemId = null): PaidAdBooking
    {
        $slot = PaidAdSlot::create([
            'country_id' => $this->country->id,
            'created_by_admin_id' => $this->admin->id,
            'page_block_id' => $block->id,
            'item_position' => $itemPosition,
            'bound_item_id' => $boundItemId,
            'name' => 'Slot',
            'slot_code' => 'slot-'.Str::random(8),
            'pricing_model' => 'fixed_daily',
            'base_rate' => 1000,
            'currency' => $this->country->currency_code,
            'min_booking_days' => 1,
            'max_booking_days' => 30,
            'is_available' => true,
            'requires_approval' => false,
            'max_concurrent' => 1,
            'lead_time_days' => 0,
            'allowed_advertisers' => 'vendor',
        ]);

        $booking = app(AdBookingService::class)->createDraft(
            $slot,
            Vendor::factory()->create(['country_id' => $this->country->id]),
            now()->addDays(2)->startOfDay(),
            now()->addDays(5)->startOfDay(),
            null,
            'wallet',
        );
        $booking->forceFill(['status' => 'scheduled'])->save();

        return $booking;
    }

    public function test_publish_snapshot_holds_children_and_restore_keeps_block_ids(): void
    {
        $page = $this->homePage(['status' => 'draft', 'is_default' => false]);
        $duo = $this->sections()->create($page, 'banner_duo', null, $this->admin, ['settings' => ['title_en' => 'Offers']]);
        $strip = $this->sections()->create($page, 'brand_strip', null, $this->admin);
        $tiles = $duo->blocks()->sole();
        $brands = $strip->blocks()->sole();
        [$one, $two] = $tiles->adImageItems()->orderBy('position')->get()->all();
        $one->update(['title_en' => 'Original one', 'cta_label_en' => 'Shop']);
        $brand = Brand::create(['name_ar' => 'ب', 'name_en' => 'Brand', 'slug' => 'brand-'.uniqid(), 'is_active' => true]);
        $brandRow = PageBlockBrand::create(['page_block_id' => $brands->id, 'brand_id' => $brand->id, 'position' => 0]);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.publish', $page))->assertOk();

        $revision = PageRevision::where('page_id', $page->id)->sole();
        $this->assertCount(2, $revision->sections_snapshot);
        $this->assertSame('banner_duo', $revision->sections_snapshot[0]['template_key']);
        $this->assertSame('tiles', collect($revision->blocks_snapshot)->firstWhere('id', $tiles->id)['slot_key']);
        $this->assertCount(2, $revision->children_snapshot[$tiles->id]['ad_images']);
        $this->assertSame($brand->id, $revision->children_snapshot[$brands->id]['brands'][0]['brand_id']);
        $this->assertSame($page->id, $revision->page_snapshot['id']);

        // Change everything after the publish…
        $one->update(['title_en' => 'Changed']);
        $two->delete();
        $extra = AdImageItem::create(['page_block_id' => $tiles->id, 'position' => 5, 'title_en' => 'Added later', 'is_active' => true]);
        $brandRow->delete();
        $duo->update(['settings' => ['title_en' => 'Changed heading'], 'position' => 1]);
        $strip->update(['position' => 0]);
        $this->deleteJson(route('admin.page-builder.sections.delete', $strip))->assertOk();
        $added = $this->sections()->create($page, 'divider', null, $this->admin);

        // …and restore.
        $this->postJson(route('admin.page-builder.page-revisions.restore', $revision))->assertOk();

        $this->assertSame([$duo->id, $strip->id], PageSection::where('page_id', $page->id)->orderBy('position')->pluck('id')->all(), 'Sections come back under their original ids.');
        $this->assertSame('Offers', $duo->fresh()->settings['title_en']);
        $this->assertNull(PageSection::find($added->id));

        $this->assertNotNull(PageBlock::find($brands->id), 'A deleted block is restored in place, not recreated under a new id.');
        $this->assertSame($strip->id, PageBlock::find($brands->id)->section_id);
        $this->assertSame([$tiles->id, $brands->id], PageBlock::where('page_id', $page->id)->orderBy('created_at')->pluck('id')->all());
        $this->assertSame(1, PageBlock::onlyTrashed()->where('page_id', $page->id)->count(), 'Blocks added after the snapshot are soft-deleted.');

        $restored = $tiles->adImageItems()->orderBy('position')->get();
        $this->assertSame([$one->id, $two->id], $restored->pluck('id')->all(), 'Child rows come back under their original ids.');
        $this->assertSame(['Original one', 'Shop'], [$restored[0]->title_en, $restored[0]->cta_label_en]);
        $this->assertNull(AdImageItem::find($extra->id));
        $this->assertSame([$brand->id], $brands->blockBrands()->pluck('brand_id')->all());

        $page->refresh();
        $this->assertSame(3, $page->version);
        $this->assertSame('Restored from version 2', PageRevision::where('page_id', $page->id)->orderByDesc('version')->first()->publish_reason);
    }

    public function test_duplicating_a_page_copies_categories_brands_and_drops_the_schedule(): void
    {
        $page = $this->homePage(['publish_at' => now()->addDay(), 'unpublish_at' => now()->addWeek()]);
        $strip = $this->sections()->create($page, 'brand_strip', null, $this->admin);
        $brand = Brand::create(['name_ar' => 'ب', 'name_en' => 'Brand', 'slug' => 'brand-'.uniqid(), 'is_active' => true]);
        PageBlockBrand::create(['page_block_id' => $strip->blocks()->sole()->id, 'brand_id' => $brand->id, 'position' => 0]);

        $copy = app(PageBuilderService::class)->duplicatePage($page, $this->admin)->fresh();

        $this->assertNull($copy->publish_at);
        $this->assertNull($copy->unpublish_at);
        $this->assertSame('draft', $copy->status->value);
        $copyBlock = PageBlock::where('page_id', $copy->id)->sole();
        $this->assertSame('brands', $copyBlock->slot_key);
        $this->assertSame('brand_strip', $copyBlock->section->template_key);
        $this->assertSame([$brand->id], $copyBlock->blockBrands()->pluck('brand_id')->all());
    }

    public function test_reset_to_default_replaces_the_page_and_the_previous_version_can_be_restored(): void
    {
        Storage::fake('public');
        $page = $this->homePage();
        $old = $this->sections()->create($page, 'banner_duo', null, $this->admin, [], true);
        $oldBlock = $old->blocks()->sole();
        $oldItems = $oldBlock->adImageItems()->pluck('id')->sort()->values()->all();

        $response = $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get();
        $this->assertCount(20, $sections);
        $this->assertSame('hero_side_banner', $sections[0]->template_key);
        $this->assertSame('newsletter', $sections[19]->template_key);
        $this->assertTrue($sections->every(fn (PageSection $section) => $section->is_visible));
        $this->assertSame(range(0, 19), $sections->pluck('position')->all());
        $response->assertJsonCount(20, 'data.sections');

        // Default imagery is registered as File rows and attached; texts are bilingual.
        $slides = $sections[0]->blocks()->where('slot_key', 'slider')->sole()->slides()->orderBy('position')->get();
        $this->assertCount(3, $slides);
        $this->assertNotNull($slides[0]->desktop_file_id_en);
        $this->assertNotSame($slides[0]->desktop_file_id_en, $slides[0]->desktop_file_id_ar);
        $this->assertNotNull($slides[0]->mobile_file_id_en);
        $this->assertNotEmpty($slides[0]->title_ar);
        $file = File::findOrFail($slides[0]->desktop_file_id_en);
        $this->assertSame('page-builder/defaults/hero-1-desktop-en.webp', $file->path);
        Storage::disk('public')->assertExists($file->path);

        $banner = Banner::findOrFail($sections[0]->blocks()->where('slot_key', 'banner')->sole()->config['banner_id']);
        $this->assertSame($this->country->id, $banner->country_id);
        $this->assertSame(2, File::where('model_type', Banner::class)->where('model_id', $banner->id)->count());

        $cards = $sections->firstWhere('template_key', 'category_quad_cards')->blocks()->get();
        $this->assertCount(4, $cards);
        $this->assertCount(4, $cards[0]->config['tiles']);
        $this->assertStringContainsString('cat-electronics-1.webp', $cards[0]->config['tiles'][0]['image_url_en']);

        // The replaced content is one restore away, with its children and ids.
        $this->assertSame(0, PageBlock::whereKey($oldBlock->id)->count());
        $revision = PageRevision::where('page_id', $page->id)->where('publish_reason', 'Before reset to default')->sole();
        $this->postJson(route('admin.page-builder.page-revisions.restore', $revision))->assertOk();

        $this->assertSame([$old->id], PageSection::where('page_id', $page->id)->pluck('id')->all());
        $this->assertSame([$oldBlock->id], PageBlock::where('page_id', $page->id)->pluck('id')->all());
        $this->assertSame($oldItems, $oldBlock->adImageItems()->pluck('id')->sort()->values()->all());

        // A second reset reuses the default banner instead of piling up new ones.
        $this->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();
        $this->assertSame(1, Banner::where('name', 'Home side banner (default)')->count());
    }

    public function test_preset_side_banner_renders_in_its_section_but_never_as_a_placement_banner(): void
    {
        Storage::fake('public');
        $page = $this->homePage();

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        $block = PageSection::where('page_id', $page->id)->where('template_key', 'hero_side_banner')->sole()
            ->blocks()->where('slot_key', 'banner')->sole();
        $banner = Banner::findOrFail($block->config['banner_id']);
        $this->assertSame(Banner::PAGE_BUILDER_PLACEMENT, $banner->placement_code);

        $home = $this->getJson('/api/customer/v1/uae/home')->assertOk();
        $this->assertSame(
            ['hero' => null, 'secondary_left' => null, 'secondary_right' => null, 'midpage' => null],
            $home->json('data.placement_banners'),
        );
        $this->assertNotEmpty($home->json('data.page_builder.sections.0.slots.banner.banner.image_url.en'));

        $structure = $this->getJson(route('admin.page-builder.pages.structure', $page))->assertOk();
        $adminSlot = collect($structure->json('data.sections.0.slots'))->firstWhere('block_id', $block->id);
        $this->assertSame($banner->id, $adminSlot['banner']['id']);
        $this->assertNotEmpty($adminSlot['banner']['image_url']);
        $this->assertNotContains('banner_unavailable', array_column($adminSlot['issues'], 'code'));
    }

    public function test_migration_moves_only_installer_made_side_banners_off_the_homepage_placement(): void
    {
        $attributes = [
            'country_id' => $this->country->id,
            'placement_code' => 'homepage_secondary_right',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addYear(),
            'status' => 'active',
            'device_target' => 'all',
            'audience' => 'all',
            'priority' => 0,
            'created_by_admin_id' => $this->admin->id,
        ];
        $seeded = Banner::create(['name' => 'Home side banner (default)'] + $attributes);
        $sameNameByHand = Banner::create(['name' => 'Home side banner (default)'] + $attributes);
        $real = Banner::create(['name' => 'Ramadan offer'] + $attributes);

        foreach ([[$seeded, 'desktop_en_default.webp'], [$sameNameByHand, 'desktop_en.webp'], [$real, 'desktop_en_default.webp']] as [$banner, $fileName]) {
            File::create([
                'key' => "banners/{$banner->id}/{$fileName}",
                'path' => "banners/{$banner->id}/{$fileName}",
                'storage_type' => 'public',
                'file_type' => 'banner_desktop_en',
                'mime_type' => 'image/webp',
                'extension' => 'webp',
                'size' => 10,
                'model_type' => Banner::class,
                'model_id' => $banner->id,
            ]);
        }

        $migration = require database_path('migrations/2026_12_02_181725_add_page_builder_banner_placement.php');
        $migration->up();
        $migration->up();

        $this->assertSame(Banner::PAGE_BUILDER_PLACEMENT, $seeded->fresh()->placement_code);
        $this->assertSame('homepage_secondary_right', $sameNameByHand->fresh()->placement_code);
        $this->assertSame('homepage_secondary_right', $real->fresh()->placement_code);
        $this->assertContains(
            app(HomeService::class)->placementBanners($this->country)['secondary_right']['id'],
            [$sameNameByHand->id, $real->id],
            'Real banners keep their placement.',
        );
    }

    public function test_restore_that_removes_a_booked_block_needs_confirmation_and_then_cancels_only_those_bookings(): void
    {
        $page = $this->homePage();
        $kept = $this->sections()->create($page, 'banner_duo', null, $this->admin, [], true);
        $keptBooking = $this->bookedSlot($kept->blocks()->sole());
        $revision = app(PageSnapshotService::class)->record($page, $this->admin->id, 'Before the new section');

        $added = $this->sections()->create($page, 'banner_duo', null, $this->admin, [], true);
        $addedBlock = $added->blocks()->sole();
        $addedBooking = $this->bookedSlot($addedBlock);
        $both = app(PageSnapshotService::class)->record($page, $this->admin->id, 'With both sections');

        // Nothing booked disappears: no confirmation.
        $this->actingAsAdmin()->postJson(route('admin.page-builder.page-revisions.restore', $both))->assertOk();

        $this->postJson(route('admin.page-builder.page-revisions.restore', $revision))
            ->assertStatus(409)
            ->assertJsonPath('requires_confirmation', true)
            ->assertJsonPath('booking_count', 1)
            ->assertJsonPath('bookings.0.reference', $addedBooking->booking_reference)
            ->assertJsonStructure(['message', 'hint', 'bookings' => [['reference', 'advertiser', 'status', 'booked_until']]]);

        $this->assertSame(2, PageSection::where('page_id', $page->id)->count(), 'Nothing is restored before confirmation.');
        $this->assertSame('scheduled', $addedBooking->fresh()->status->value);

        $this->postJson(route('admin.page-builder.page-revisions.restore', $revision), ['confirm' => true])->assertOk();

        $this->assertSame([$kept->id], PageSection::where('page_id', $page->id)->pluck('id')->all());
        $this->assertSame('cancelled', $addedBooking->fresh()->status->value);
        $this->assertSame(0, PaidAdSlot::where('page_block_id', $addedBlock->id)->count(), 'Slots of the removed block are retired.');
        $this->assertSame('scheduled', $keptBooking->fresh()->status->value, 'Bookings on blocks that survive the restore are untouched.');
        $this->assertSame(1, PaidAdSlot::where('page_block_id', $kept->blocks()->sole()->id)->count());
    }

    public function test_restore_that_removes_the_item_a_slot_is_bound_to_needs_confirmation(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'image_carousel', null, $this->admin, [], true);
        $block = $section->blocks()->sole();
        $block->slides()->delete();
        $first = $this->slide($block, 0, 'First');
        $firstBooking = $this->bookedSlot($block, 1, $first->id);
        $revision = app(PageSnapshotService::class)->record($page, $this->admin->id, 'One slide');

        $second = $this->slide($block, 1, 'Second');
        $secondBooking = $this->bookedSlot($block, 2, $second->id);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.page-revisions.restore', $revision))
            ->assertStatus(409)
            ->assertJsonPath('booking_count', 1)
            ->assertJsonPath('bookings.0.reference', $secondBooking->booking_reference);

        $this->postJson(route('admin.page-builder.page-revisions.restore', $revision), ['confirm' => true])->assertOk();

        $this->assertSame([$first->id], $block->slides()->pluck('id')->all());
        $this->assertSame('cancelled', $secondBooking->fresh()->status->value);
        $this->assertSame('scheduled', $firstBooking->fresh()->status->value);
        $this->assertSame([1], PaidAdSlot::where('page_block_id', $block->id)->pluck('item_position')->all());
    }

    public function test_only_home_pages_can_be_reset_and_only_uncurated_homes_get_the_default_automatically(): void
    {
        Storage::fake('public');
        $category = Page::create(['country_id' => $this->country->id, 'page_type' => 'custom_page', 'name' => 'Landing', 'slug' => 'landing', 'status' => 'draft', 'version' => 1]);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $category))
            ->assertUnprocessable()->assertJsonValidationErrors('page');

        $curated = $this->homePage(['name' => 'Curated']);
        $this->sections()->create($curated, 'divider', null, $this->admin, [], true);
        $empty = $this->homePage(['name' => 'Empty', 'is_default' => false, 'status' => 'draft']);

        $this->artisan('page-builder:apply-default-home', ['--only-empty' => true])->assertSuccessful();

        $this->assertSame(1, PageSection::where('page_id', $curated->id)->count());
        $this->assertSame(20, PageSection::where('page_id', $empty->id)->count());
        $this->assertFalse(app(HomePresetInstaller::class)->isUncurated($empty->fresh()), 'The preset is applied once.');
    }

    public function test_a_new_home_page_starts_from_the_preset(): void
    {
        Storage::fake('public');

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.create'), [
            'name' => 'Second home', 'page_type' => 'home', 'country_id' => $this->country->id,
        ])->assertOk();

        $page = Page::where('name', 'Second home')->sole();
        $this->assertSame(20, PageSection::where('page_id', $page->id)->count());
        $this->assertTrue(PageSection::where('page_id', $page->id)->get()->every->is_visible, 'A draft page gets visible sections.');
    }
}
