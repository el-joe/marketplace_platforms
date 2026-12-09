<?php

namespace Tests\Feature\Partner;

use App\Jobs\StampPromoVideoJob;
use App\Models\ProductImage;
use App\Models\VendorAdmin;
use App\Models\VendorListing;
use App\Models\WarehouseInventory;
use App\Services\ProductLink\PromoMediaService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\CountryContractFixtures;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;
use ZipArchive;

/** Client item 7: product images / videos stamped with the vendor's own share-link QR code. */
class ListingPromoMediaTest extends TestCase
{
    use CountryContractFixtures;
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    private VendorListing $listing;

    private VendorAdmin $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->scenario = MarketplaceScenario::make()->build();

        $vendor = $this->vendorIn($this->scenario->country, 'PromoSeller');
        $this->owner = $this->ownerFor($vendor);
        foreach (['listings.view', 'marketer_campaigns.create'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'vendor']);
        }
        $this->owner->givePermissionTo('listings.view');

        $this->listing = $this->scenario->vendorListingFbp->replicate();
        $this->listing->id = (string) Str::uuid();
        $this->listing->vendor_id = $vendor->id;
        $this->listing->save();
        WarehouseInventory::create(['vendor_listing_id' => $this->listing->id, 'warehouse_id' => $this->scenario->vendorWarehouse->id, 'quantity_on_hand' => 1, 'quantity_reserved' => 0]);
    }

    /** Writes a real JPEG for every image row of the listing; returns how many. */
    private function seedImageFiles(): int
    {
        $images = app(PromoMediaService::class)->media($this->listing)->reject(fn ($m) => PromoMediaService::isVideo($m));
        foreach ($images as $image) {
            $gd = imagecreatetruecolor(800, 600);
            imagefill($gd, 0, 0, imagecolorallocate($gd, 200, 30, 30));
            ob_start();
            imagejpeg($gd);
            Storage::disk('public')->put($image->path, ob_get_clean());
        }

        return $images->count();
    }

    public function test_the_vendor_downloads_a_zip_of_its_product_images_stamped_with_its_qr(): void
    {
        $count = $this->seedImageFiles();
        $this->assertGreaterThan(0, $count);

        $response = $this->actingAs($this->owner, 'vendor')
            ->get(route('partner.listings.promo-media.images', $this->listing))
            ->assertOk();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $this->assertSame($count + 1, $zip->numFiles);
        $this->assertNotFalse($zip->locateName('qr-end-card.png'));

        $stamped = imagecreatefromstring($zip->getFromName('image-01.jpg'));
        $zip->close();
        $this->assertSame([800, 600], [imagesx($stamped), imagesy($stamped)]);
        // The QR (white quiet zone) now sits in the bottom-right corner of a red photo; the top-left stays red.
        $corner = imagecolorsforindex($stamped, imagecolorat($stamped, 800 - 20, 600 - 20));
        $this->assertGreaterThan(200, $corner['green']);
        $this->assertLessThan(100, imagecolorsforindex($stamped, imagecolorat($stamped, 5, 5))['green']);

        // Cached: a second download reuses the stamped files.
        $cached = count(Storage::disk('public')->allFiles(PromoMediaService::DIR));
        $this->actingAs($this->owner, 'vendor')->get(route('partner.listings.promo-media.images', $this->listing))->assertOk();
        $this->assertSame($cached, count(Storage::disk('public')->allFiles(PromoMediaService::DIR)));
    }

    public function test_another_vendor_cannot_download_the_promo_media(): void
    {
        $other = $this->ownerFor($this->vendorIn($this->scenario->country, 'Other'));
        $other->givePermissionTo('listings.view');

        $this->actingAs($other, 'vendor')->get(route('partner.listings.promo-media.images', $this->listing))->assertForbidden();
    }

    public function test_preparing_a_product_video_queues_one_job_and_the_page_shows_the_section(): void
    {
        Queue::fake();
        $variantId = $this->listing->product_variant_id;
        $video = ProductImage::create(['product_id' => $this->listing->productVariant->product_id, 'product_variant_id' => $variantId, 'path' => 'products/clip.mp4', 'disk' => 'public', 'mime_type' => 'video/mp4', 'position' => 9]);

        $this->actingAs($this->owner, 'vendor')->get(route('partner.listings.show', $this->listing))
            ->assertOk()->assertSee(__('product_link.promo.download_images'));

        $url = route('partner.listings.promo-media.videos.stamp', [$this->listing, $video->id]);
        $this->actingAs($this->owner, 'vendor')->post($url)->assertRedirect();
        $this->actingAs($this->owner, 'vendor')->post($url)->assertRedirect();

        Queue::assertPushed(StampPromoVideoJob::class, 1);
    }

    public function test_the_video_job_overlays_the_qr_with_ffmpeg(): void
    {
        if (! Process::run('command -v ffmpeg')->successful()) {
            $this->markTestSkipped('ffmpeg is not installed.');
        }

        $video = ProductImage::create(['product_id' => $this->listing->productVariant->product_id, 'product_variant_id' => $this->listing->product_variant_id, 'path' => 'products/clip.mp4', 'disk' => 'public', 'mime_type' => 'video/mp4', 'position' => 9]);
        Storage::disk('public')->makeDirectory('products');
        Process::run(['ffmpeg', '-y', '-f', 'lavfi', '-i', 'testsrc=size=320x240:rate=10', '-t', '1', '-pix_fmt', 'yuv420p', Storage::disk('public')->path('products/clip.mp4')])->throw();

        (new StampPromoVideoJob($this->listing->id, $video->id))->handle(app(PromoMediaService::class));

        $service = app(PromoMediaService::class);
        Storage::disk('public')->assertExists($service->stampedVideoPath($this->listing, $video));
        $this->assertSame('ready', collect($service->videoStatuses($this->listing))->firstWhere('id', $video->id)['status']);
    }
}
