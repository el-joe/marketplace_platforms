<?php

namespace Tests\Feature\Marketer;

use App\Services\Marketer\AffiliatePoolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CampaignSampleFixtures as F;
use Tests\Support\MarketerV3Fixtures as V;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/** QA NW-20: marketer list of classified ads to promote, sortable by commission / best-selling and filterable by section. */
class ClassifiedOpportunitiesListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_sorts_by_commission_and_best_selling_section_and_filters_by_section(): void
    {
        Queue::fake();
        Notification::fake();
        $this->withoutVite();
        $s = MarketplaceScenario::make()->build();
        V::classifiedVendor($s);
        $affiliate = F::affiliate($s);
        V::rule($affiliate, 'classified', rate: 10);

        $cheap = V::classifiedListing($s, ['price' => 1000]);
        $pricey = V::classifiedListing($s, ['price' => 50000]);
        V::classifiedCampaign($s, $cheap, [], open: true);
        V::classifiedCampaign($s, $pricey, [], open: true);

        // The cheap item's section sold recently => it leads "best-selling".
        V::classifiedListing($s, ['classified_category_id' => $cheap->classified_category_id, 'status' => 'sold', 'sold_at' => now()->subDays(3)]);

        $pool = app(AffiliatePoolService::class);
        $ids = fn (array $filters) => collect($pool->classifiedOpportunities($affiliate, $filters)->items())->pluck('listing.id')->all();

        $this->assertSame([$pricey->id, $cheap->id], $ids(['sort' => 'commission']));
        $this->assertSame([$cheap->id, $pricey->id], $ids(['sort' => 'best_selling']));
        $this->assertSame([$pricey->id], $ids(['category_id' => $pricey->classified_category_id]));

        $this->actingAs(F::marketerLogin($affiliate), 'marketer')
            ->get(route('marketer.offers.classifieds', ['sort' => 'best_selling']))
            ->assertOk()
            ->assertSee(__('affiliate_pool.classified.sorts.best_selling'));
    }
}
