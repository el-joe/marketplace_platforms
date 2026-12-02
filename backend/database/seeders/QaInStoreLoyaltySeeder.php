<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AdminListing;
use App\Models\Country;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\VendorListing;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;
use Illuminate\Database\Seeder;

/**
 * M1-02 QA/E2E data (local / staging only): a UAE test store on the QA FBN warehouse, a cashier and a supervisor,
 * and two Nawy listings with stock so the POS can scan by SKU. Idempotent; everything is labelled "QA/E2E".
 *
 * Test sign-in on http://pos.{APP_DOMAIN}: cashier +971500000801 / QaCashier#2026,
 * supervisor +971500000802 / QaSupervisor#2026 (PIN 4321).
 *
 *   php artisan db:seed --class=QaInStoreLoyaltySeeder
 */
class QaInStoreLoyaltySeeder extends Seeder
{
    public const CASHIER_PHONE = '+971500000801';

    public const CASHIER_PASSWORD = 'QaCashier#2026';

    public const SUPERVISOR_PHONE = '+971500000802';

    public const SUPERVISOR_PASSWORD = 'QaSupervisor#2026';

    public const SUPERVISOR_PIN = '4321';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('QA seeder skipped in production.');

            return;
        }

        $uae = Country::where('iso_code_2', 'AE')->firstOrFail();
        $warehouse = Warehouse::where('country_id', $uae->id)->where('type', 'platform_fbn')->orderByRaw("code = 'QA-E2E-FBN' DESC")->first();

        $store = Store::firstOrCreate(['code' => 'QADXB1'], [
            'country_id' => $uae->id,
            'name_en' => 'QA/E2E Dubai Mall',
            'name_ar' => 'QA/E2E دبي مول',
            'address_text' => 'QA/E2E test branch — Dubai Mall, Dubai',
            'warehouse_id' => $warehouse?->id,
            'timezone' => 'Asia/Dubai',
            'receipt_footer_en' => 'Returns within 14 days with this receipt.',
            'receipt_footer_ar' => 'الاسترجاع خلال 14 يومًا مع هذا الإيصال.',
            'is_active' => true,
        ]);

        $cashier = StoreStaff::firstOrCreate(['phone' => self::CASHIER_PHONE], ['name' => 'QA/E2E Cashier', 'password' => self::CASHIER_PASSWORD, 'role' => StoreStaff::ROLE_CASHIER, 'status' => 'active']);
        $supervisor = StoreStaff::firstOrNew(['phone' => self::SUPERVISOR_PHONE]);
        if (! $supervisor->exists) {
            $supervisor->fill(['name' => 'QA/E2E Supervisor', 'password' => self::SUPERVISOR_PASSWORD, 'role' => StoreStaff::ROLE_SUPERVISOR, 'status' => 'active']);
            $supervisor->setPin(self::SUPERVISOR_PIN);
            $supervisor->save();
        }
        $cashier->stores()->syncWithoutDetaching([$store->id]);
        $supervisor->stores()->syncWithoutDetaching([$store->id]);

        if (! $warehouse) {
            return;
        }

        // Two existing UAE catalogue variants become Nawy (admin) listings with QA stock.
        $variantIds = VendorListing::where('country_id', $uae->id)->where('status', 'active')->orderBy('price')->limit(2)->pluck('price', 'product_variant_id');
        foreach ($variantIds as $variantId => $price) {
            $listing = AdminListing::firstOrCreate(
                ['product_variant_id' => $variantId, 'country_id' => $uae->id],
                ['warehouse_id' => $warehouse->id, 'created_by_admin_id' => Admin::query()->value('id'), 'price' => $price, 'currency' => $uae->currency_code, 'status' => 'active', 'sold_by_label_en' => 'Nawy (QA/E2E)', 'sold_by_label_ar' => 'ناوي (QA/E2E)']
            );
            WarehouseInventory::firstOrCreate(
                ['admin_listing_id' => $listing->id, 'warehouse_id' => $warehouse->id],
                ['quantity_on_hand' => 50, 'quantity_reserved' => 0, 'quantity_inbound' => 0, 'quantity_damaged' => 0, 'first_stocked_at' => now()]
            );
        }
    }
}
