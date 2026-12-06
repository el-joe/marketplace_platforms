<?php

namespace Tests\Feature;

use App\Models\VirtualTryonSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** Virtual try-on privacy: owner-only status/result, private storage, retention purge. */
class TryOnPrivacyTest extends TestCase
{
    use RefreshDatabase;

    /** Sessions must point at exactly one listing (DB check chk_vts_listing_xor). */
    private function listingId(): string
    {
        return MarketplaceScenario::make()->build()->vendorListingFbp->id;
    }

    private function completedGuestSession(): VirtualTryonSession
    {
        Storage::fake('private');
        Storage::disk('private')->put('tryon/results/result.jpg', 'image-bytes');

        return VirtualTryonSession::create([
            'customer_id' => null,
            'vendor_listing_id' => $this->listingId(),
            'customer_photo_path' => null,
            'result_image_path' => 'tryon/results/result.jpg',
            'status' => 'completed',
        ]);
    }

    public function test_a_stranger_cannot_read_the_status_or_result_of_someone_elses_try_on(): void
    {
        $session = $this->completedGuestSession();

        $this->getJson("/uae/try-on/status/{$session->id}")->assertNotFound();
        $this->get("/uae/try-on/result/{$session->id}")->assertNotFound();
    }

    public function test_the_browser_that_created_the_try_on_gets_a_private_result_link(): void
    {
        $session = $this->completedGuestSession();

        $response = $this->withSession(['tryon_session_ids' => [$session->id]])
            ->getJson("/uae/try-on/status/{$session->id}")
            ->assertOk()
            ->assertJsonPath('status', 'completed');

        $this->assertStringContainsString("/uae/try-on/result/{$session->id}", $response->json('result_url'));
        $this->assertStringNotContainsString('/storage/', $response->json('result_url'));

        $this->withSession(['tryon_session_ids' => [$session->id]])
            ->get("/uae/try-on/result/{$session->id}")
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_failed_try_on_shows_a_generic_message_not_the_provider_error(): void
    {
        $session = VirtualTryonSession::create([
            'vendor_listing_id' => $this->listingId(),
            'customer_photo_path' => null,
            'status' => 'failed',
            'error_message' => 'Provider 500: internal stack details',
        ]);

        $this->withSession(['tryon_session_ids' => [$session->id]])
            ->getJson("/uae/try-on/status/{$session->id}")
            ->assertOk()
            ->assertJsonPath('error', __('common.tryon_failed'));
    }

    public function test_purge_deletes_photos_and_results_past_the_retention_period(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('tryon/uploads/me.jpg', 'photo');
        Storage::disk('private')->put('tryon/results/old.jpg', 'result');

        $old = VirtualTryonSession::create([
            'vendor_listing_id' => $this->listingId(),
            'customer_photo_path' => 'tryon/uploads/me.jpg',
            'result_image_path' => 'tryon/results/old.jpg',
            'status' => 'completed',
        ]);
        $old->forceFill(['created_at' => now()->subHours(25)])->save();

        $this->artisan('tryon:purge')->assertSuccessful();

        $old->refresh();
        $this->assertNull($old->customer_photo_path);
        $this->assertNull($old->result_image_path);
        Storage::disk('private')->assertMissing('tryon/uploads/me.jpg');
        Storage::disk('private')->assertMissing('tryon/results/old.jpg');
    }
}
