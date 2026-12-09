<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** Client note 11 (2026-12-09): vendors cannot set or adjust stock of FBN listings. */
class VendorFbnStockLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_controls_stock_only_outside_fbn(): void
    {
        $s = MarketplaceScenario::make()->build();

        $this->assertFalse($s->vendorListingFbn->vendorControlsStock($s->vendorListingFbnInventory->warehouse));
        $this->assertFalse($s->vendorListingFbp->vendorControlsStock($s->platformWarehouse), 'stock in a Nawy warehouse is locked');
        $this->assertTrue($s->vendorListingFbp->vendorControlsStock($s->vendorListingFbpInventory->warehouse));
    }
}
