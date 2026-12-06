<?php

namespace Tests\Feature\Marketer;

use App\Models\Country;
use App\Models\Marketer;
use App\Models\MarketerJob;
use Database\Seeders\MarketerJobSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CredentialMailFixtures;
use Tests\TestCase;

/**
 * QA NW-14: the influencer is an independent marketer role the admin switches on/off under Marketer jobs.
 * Registration offers only active roles; core role rows cannot be deleted or re-keyed.
 */
class InfluencerRoleConfigTest extends TestCase
{
    use CredentialMailFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketerJobSeeder::class);
    }

    private function payload(string $type): array
    {
        return [
            'name' => 'Inf One',
            'email' => 'inf'.uniqid().'@example.test',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'marketer_type' => $type,
            'country_id' => Country::factory()->create(['is_active' => true, 'is_launched' => true])->id,
            'gender' => 'female',
        ];
    }

    public function test_active_influencer_role_registers_with_influencer_job(): void
    {
        $this->post(route('marketer.register.post'), $this->payload('influencer'))->assertSessionHasNoErrors();

        $marketer = Marketer::where('name', 'Inf One')->firstOrFail();
        $this->assertSame(['influencer'], $marketer->marketerJobs()->pluck('key')->all());
    }

    public function test_inactive_influencer_role_is_hidden_and_rejected(): void
    {
        MarketerJob::where('key', 'influencer')->update(['is_active' => false]);

        $this->get(route('marketer.register'))->assertOk()
            ->assertViewHas('activeTypes', fn (array $types) => ! in_array('influencer', $types, true) && in_array('affiliate', $types, true));

        $this->post(route('marketer.register.post'), $this->payload('influencer'))->assertSessionHasErrors('marketer_type');
        $this->postJson('/api/marketer/register', $this->payload('influencer'))->assertJsonValidationErrors('marketer_type');
    }

    public function test_core_role_cannot_be_deleted_or_rekeyed_but_can_be_toggled(): void
    {
        $admin = $this->adminWith(['marketers.view', 'marketers.manage']);
        $job = MarketerJob::where('key', 'influencer')->firstOrFail();

        $this->actingAs($admin, 'admin')->delete(route('admin.marketer-jobs.destroy', $job));
        $this->assertDatabaseHas('marketer_jobs', ['id' => $job->id]);

        $this->actingAs($admin, 'admin')->put(route('admin.marketer-jobs.update', $job), [
            'key' => 'influencer_x', 'name_ar' => 'مؤثر', 'name_en' => 'Influencer', 'is_active' => 1,
        ])->assertSessionHasErrors('key');
        $this->assertSame('influencer', $job->fresh()->key);

        $job->update(['is_active' => false]);
        $this->actingAs($admin, 'admin')->post(route('admin.marketer-jobs.toggle-active', $job));
        $this->assertTrue($job->fresh()->is_active);

        $this->actingAs($admin, 'admin')->get(route('admin.marketer-jobs.index'))->assertOk()
            ->assertSee(__('admin.marketer_jobs.core_hint_influencer'));
    }
}
