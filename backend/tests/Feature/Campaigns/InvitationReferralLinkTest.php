<?php

namespace Tests\Feature\Campaigns;

use App\Models\MarketerCampaignInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CampaignSampleFixtures as F;
use Tests\Support\MarketplaceScenario;
use Tests\Support\ReferralCodeFixtures as R;
use Tests\TestCase;

/** Extra-2: referral links in the marketer panel always use the configured storefront URL, never a stored old host. */
class InvitationReferralLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_referral_links_use_the_configured_storefront_url(): void
    {
        Queue::fake();
        Notification::fake();
        $this->withoutVite();
        config(['app.frontend_url' => 'https://nawyweb.test/']);
        $scenario = MarketplaceScenario::make()->build();

        $marketer = F::influencer($scenario);
        $invitation = R::invitationOf(R::pendingCampaign($scenario, $marketer), $marketer);
        $this->assertSame('https://nawyweb.test/r/'.$invitation->referral_code, $invitation->referral_link);

        // A link stored while another host was configured is never shown.
        MarketerCampaignInvitation::whereKey($invitation->id)->update([
            'referral_link' => 'https://noon.coefanz.com/r/'.$invitation->referral_code,
            'status' => 'accepted',
            'responded_at' => now(),
        ]);

        $this->actingAs(F::marketerLogin($marketer), 'marketer')->get(route('marketer.invitations.index'))
            ->assertOk()
            ->assertSee('https://nawyweb.test/r/'.$invitation->referral_code)
            ->assertDontSee('coefanz');
    }
}
