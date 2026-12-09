<?php

namespace Database\Factories;

use App\Enums\BrandRequestStatus;
use App\Models\BrandRequest;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BrandRequest>
 */
class BrandRequestFactory extends Factory
{
    protected $model = BrandRequest::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'vendor_id' => Vendor::factory(),
            'name_en' => $name,
            'name_ar' => $name.' (ar)',
            'website' => fake()->url(),
            'notes' => fake()->sentence(),
            'status' => BrandRequestStatus::Pending,
        ];
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => BrandRequestStatus::Rejected,
            'rejection_reason' => 'Not an authorised distributor.',
            'reviewed_at' => now(),
        ]);
    }
}
