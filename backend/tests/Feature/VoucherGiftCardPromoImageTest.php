<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\GiftCard;
use App\Models\GiftCardBatch;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * M2-19: admin uploads a promotional image for vouchers / gift card batches,
 * every code gets a scannable (QR) image, and the customer API exposes both.
 */
class VoucherGiftCardPromoImageTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->withoutVite();

        $permissions = ['vouchers.view', 'vouchers.create', 'vouchers.edit', 'gift_cards.view', 'gift_cards.edit'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo($permissions);
    }

    /** @return array<string, mixed> */
    private function voucherPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'PROMO'.Str::upper(Str::random(6)),
            'name' => 'Promo voucher',
            'amount' => 50,
            'currency_code' => 'AED',
            'customer_eligibility' => 'all',
            'usage_limit_per_customer' => 1,
            'valid_from' => now()->subDay()->toDateTimeString(),
            'valid_until' => now()->addMonth()->toDateTimeString(),
            'is_active' => 1,
        ], $overrides);
    }

    public function test_admin_can_upload_voucher_promo_image(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->voucherPayload([
                'image' => UploadedFile::fake()->image('promo.png', 600, 300),
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $voucher = Voucher::latest()->firstOrFail();
        $this->assertNotNull($voucher->image_path);
        Storage::disk('public')->assertExists($voucher->image_path);
    }

    public function test_voucher_image_must_be_an_image_within_size_limit(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->voucherPayload([
                'image' => UploadedFile::fake()->create('promo.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->voucherPayload([
                'image' => UploadedFile::fake()->image('huge.png')->size(3000),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Voucher::count());
    }

    public function test_admin_can_remove_voucher_image_on_update(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.vouchers.store'), $this->voucherPayload([
                'image' => UploadedFile::fake()->image('promo.png'),
            ]));
        $voucher = Voucher::latest()->firstOrFail();
        $oldPath = $voucher->image_path;

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.vouchers.update', $voucher->id), $this->voucherPayload([
                'code' => $voucher->code,
                'remove_image' => 1,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull($voucher->refresh()->image_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_voucher_barcode_is_a_png_and_downloadable(): void
    {
        $voucher = Voucher::create($this->voucherPayload(['created_by_admin_id' => $this->admin->id]));

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.vouchers.barcode', $voucher->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $download = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.vouchers.barcode', ['voucher' => $voucher->id, 'download' => 1]))
            ->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\x89PNG", $download->getContent());
    }

    public function test_voucher_show_page_renders_image_and_barcode(): void
    {
        $voucher = Voucher::create($this->voucherPayload([
            'created_by_admin_id' => $this->admin->id,
            'image_path' => 'vouchers/promo.png',
        ]));

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.vouchers.show', $voucher->id))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url('vouchers/promo.png'), false)
            ->assertSee(route('admin.vouchers.barcode', $voucher->id), false);
    }

    public function test_admin_can_upload_gift_card_batch_image_and_get_card_barcode(): void
    {
        $batch = GiftCardBatch::create([
            'name' => 'Eid batch',
            'amount' => 100,
            'currency_code' => 'AED',
            'quantity' => 1,
            'created_by_admin_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.gift-cards.batches.update', $batch->id), [
                'name' => 'Eid batch',
                'image' => UploadedFile::fake()->image('card.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $batch->refresh();
        Storage::disk('public')->assertExists($batch->image_path);
        $this->assertSame(Storage::disk('public')->url($batch->image_path), $batch->display_image_url);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.gift-cards.batches.update', $batch->id), [
                'name' => 'Eid batch',
                'image' => UploadedFile::fake()->create('card.txt', 5, 'text/plain'),
            ])
            ->assertSessionHasErrors('image');

        $card = $this->makeCard($batch);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.gift-cards.show', $card->id))
            ->assertOk()
            ->assertSee(route('admin.gift-cards.barcode', $card->id), false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.gift-cards.barcode', $card->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_customer_gift_cards_expose_promo_image_and_barcode(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        $scenario->country->update(['site_code' => 'ae-'.Str::lower(Str::random(6))]);

        $batch = GiftCardBatch::create([
            'name' => 'Eid batch',
            'amount' => 100,
            'currency_code' => 'AED',
            'quantity' => 1,
            'image_path' => 'gift-cards/eid.png',
            'created_by_admin_id' => $this->admin->id,
        ]);
        $card = $this->makeCard($batch, ['purchased_by_customer_id' => $scenario->customer->id]);

        $otherCustomer = Customer::create([
            'name' => 'Other',
            'email' => 'other-'.Str::lower(Str::random(8)).'@example.test',
            'phone' => '+9715'.fake()->numerify('########'),
            'password' => Hash::make('password'),
            'country_id' => $scenario->country->id,
            'status' => 'active',
        ]);
        $this->makeCard($batch, ['purchased_by_customer_id' => $otherCustomer->id]);

        $response = $this->actingAs($scenario->customer, 'customer')
            ->getJson("/api/customer/v1/{$scenario->country->site_code}/gift-cards/mine")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', $card->code)
            ->assertJsonPath('data.0.image_url', Storage::disk('public')->url('gift-cards/eid.png'));

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $response->json('data.0.barcode'));
    }

    /** @param  array<string, mixed>  $overrides */
    private function makeCard(GiftCardBatch $batch, array $overrides = []): GiftCard
    {
        return GiftCard::create(array_merge([
            'gift_card_batch_id' => $batch->id,
            'source' => 'batch',
            'code' => GiftCard::generateUniqueCode(),
            'pin_hash' => Hash::make('1234'),
            'amount' => 100,
            'remaining_balance' => 100,
            'currency_code' => 'AED',
            'status' => 'active',
        ], $overrides));
    }
}
