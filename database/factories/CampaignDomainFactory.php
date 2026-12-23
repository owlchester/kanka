<?php

namespace Database\Factories;

use App\Enums\CampaignDomainStatus;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignDomain>
 */
class CampaignDomainFactory extends Factory
{
    protected $model = CampaignDomain::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'user_id' => User::factory(),
            'domain' => fake()->unique()->domainName(),
            'status' => CampaignDomainStatus::Pending,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignDomainStatus::Active,
            'verified_at' => now(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignDomainStatus::Suspended,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignDomainStatus::Pending,
            'verified_at' => null,
        ]);
    }
}
