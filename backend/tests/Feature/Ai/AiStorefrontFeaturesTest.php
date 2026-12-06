<?php

namespace Tests\Feature\Ai;

use App\Jobs\ProcessVirtualTryOnJob;
use App\Models\Admin;
use App\Models\Setting;
use App\Models\VirtualTryonSession;
use App\Services\Ai\AiBudgetService;
use App\Services\Ai\AiCostCalculator;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Data\AiResult;
use App\Services\Ai\MockAiProvider;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** QA NW-26 (virtual try-on) and NW-27 (Nawy AI assistant): storefront lifecycle, grounding and /ai admin controls. */
class AiStorefrontFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->s = MarketplaceScenario::make()->build();
        $this->s->country->update(['site_code' => 'ae-'.Str::lower(Str::random(6))]);
        config(['services.ai_provider' => 'mock', 'ai.enabled' => true, 'ai.monthly_budget_usd' => 0]);
    }

    private function api(string $path): string
    {
        return "/api/customer/v1/{$this->s->country->site_code}/ai/{$path}";
    }

    private function tryOnRequest(): TestResponse
    {
        return $this->actingAs($this->s->customer, 'customer')->post($this->api('try-on'), [
            'photo' => UploadedFile::fake()->image('me.jpg', 400, 600),
            'listing_type' => 'vendor',
            'listing_id' => $this->s->vendorListingFbp->id,
            'consent' => '1',
        ], ['Accept' => 'application/json']);
    }

    public function test_try_on_is_refused_when_the_category_is_not_enabled_for_try_on(): void
    {
        Storage::fake('private');
        Queue::fake();

        $this->tryOnRequest()->assertStatus(422);

        Queue::assertNothingPushed();
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_try_on_runs_queued_job_stores_privately_and_serves_a_signed_result(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        Queue::fake();
        $this->s->category->update(['supports_virtual_tryon' => true, 'tryon_type' => 'glasses']);

        $id = $this->tryOnRequest()->assertCreated()->assertJsonPath('data.status', 'queued')->json('data.id');

        $session = VirtualTryonSession::findOrFail($id);
        $this->assertStringStartsWith('tryon/uploads/', $session->customer_photo_path);
        Storage::disk('private')->assertExists($session->customer_photo_path);
        $this->assertNotNull($session->expires_at);
        Queue::assertPushedOn('ai', ProcessVirtualTryOnJob::class);

        (new ProcessVirtualTryOnJob($session, ''))->handle(app(AiGateway::class));

        $session->refresh();
        $this->assertSame('completed', $session->status->value);
        $this->assertNull($session->customer_photo_path, 'customer photo is deleted once the result exists');
        Storage::disk('private')->assertExists($session->result_image_path);

        $url = $this->actingAs($this->s->customer, 'customer')->getJson($this->api("try-on/{$id}"))
            ->assertOk()->assertJsonPath('data.status', 'completed')->json('data.result_url');
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringNotContainsString('/storage/', $url);
        $this->get($url)->assertOk();

        // Unsigned link is refused.
        $this->get(strtok($url, '?'))->assertForbidden();
    }

    public function test_try_on_daily_limit_blocks_extra_attempts(): void
    {
        Storage::fake('private');
        Queue::fake();
        config(['ai.limits.tryon_daily_per_customer' => 1]);
        $this->s->category->update(['supports_virtual_tryon' => true, 'tryon_type' => 'watch']);

        $this->tryOnRequest()->assertCreated();
        $this->tryOnRequest()->assertStatus(429);
    }

    public function test_try_on_type_that_is_not_live_is_not_offered(): void
    {
        $this->s->category->update(['supports_virtual_tryon' => true, 'tryon_type' => 'shoes']);

        $this->actingAs($this->s->customer, 'customer')
            ->getJson($this->api("try-on/availability/vendor/{$this->s->vendorListingFbp->id}"))
            ->assertOk()->assertJsonPath('data.available', false);

        config(['ai.tryon_types' => 'glasses,watch,shoes']);

        $this->actingAs($this->s->customer, 'customer')
            ->getJson($this->api("try-on/availability/vendor/{$this->s->vendorListingFbp->id}"))
            ->assertOk()->assertJsonPath('data.available', true)->assertJsonPath('data.type', 'shoes');
    }

    public function test_assistant_returns_only_real_catalog_products_with_database_prices(): void
    {
        // A provider whose reply also "recommends" a key that is not a candidate, as a hallucinating model would.
        $provider = new class extends MockAiProvider
        {
            public function generateJson(AiRequest $request): AiResult
            {
                $result = parent::generateJson($request);
                if ($request->task !== 'assistant_reply') {
                    return $result;
                }
                $data = $result->data;
                $data['items'][] = ['key' => 'p999', 'reason' => 'invented'];

                return new AiResult($data, $result->model);
            }
        };
        $gateway = Mockery::mock(AiGateway::class, [app(AiBudgetService::class), app(AiCostCalculator::class)])->makePartial();
        $gateway->shouldReceive('provider')->andReturn($provider);
        $this->app->instance(AiGateway::class, $gateway);

        $response = $this->postJson($this->api('assistant/messages'), ['text' => 'test smartphone'], ['X-Device-Id' => 'device-1'])
            ->assertOk();

        $items = $response->json('data.items');
        $this->assertNotEmpty($items);
        $this->assertSame([$this->s->product->id], array_values(array_unique(array_column($items, 'product_id'))));
        // The card price is a real listing price from the DB, never text from the model.
        $realPrices = array_map('floatval', [$this->s->vendorListingFbp->price, $this->s->vendorListingFbn->price, $this->s->adminListing->price]);
        $this->assertContains((float) $items[0]['price'], $realPrices);

        $this->assertDatabaseHas('assistant_conversations', ['id' => $response->json('data.conversation_id'), 'message_count' => 2]);
        $this->assertDatabaseCount('assistant_messages', 2);
    }

    public function test_assistant_is_off_when_the_admin_switch_is_off(): void
    {
        config(['ai.features.assistant' => false]);

        $this->postJson($this->api('assistant/messages'), ['text' => 'phone'], ['X-Device-Id' => 'device-1'])->assertStatus(503);
    }

    public function test_admin_without_settings_edit_cannot_change_try_on_types(): void
    {
        $this->seed(PermissionSeeder::class);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'ai.view', 'guard_name' => 'admin']));

        $this->actingAs($admin, 'admin')->get(route('admin.ai.index'))->assertOk()->assertSee(__('ai.dashboard.tryon_types_title'));
        $this->actingAs($admin, 'admin')->post(route('admin.ai.tryon-types.update'), ['types' => ['shoes']])->assertForbidden();
    }

    public function test_admin_switches_try_on_types_and_assistant_settings_on_the_ai_page(): void
    {
        $this->seed(PermissionSeeder::class);
        $admin = Admin::factory()->create();
        foreach (['ai.view', 'settings.edit'] as $name) {
            $admin->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']));
        }

        $this->actingAs($admin, 'admin')
            ->post(route('admin.ai.tryon-types.update'), ['types' => ['glasses', 'apparel', 'shoes']])
            ->assertRedirect();
        $this->assertSame('glasses,apparel,shoes', setting('ai_tryon_types'));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.ai.tryon-types.update'), ['types' => ['hats']])
            ->assertSessionHasErrors('types.0');

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.ai.storefront-settings.update'), ['settings' => [
                'ai_feature_assistant' => '0',
                'ai_assistant_daily_limit' => '20',
                'tryon_retention_hours' => '12',
                'openai_api_key' => 'sk-not-allowed-here',
            ]])->assertOk();

        $this->assertFalse((bool) Setting::where('key', 'ai_feature_assistant')->first()->value);
        $this->assertEquals(20, Setting::where('key', 'ai_assistant_daily_limit')->first()->value);
        $this->assertEquals(12, setting('tryon_retention_hours'));
    }
}
