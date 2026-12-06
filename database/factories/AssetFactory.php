<?php

namespace Database\Factories;

use App\Actions\ResolveActiveWorkspace;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asset> */
class AssetFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => fn () => app(ResolveActiveWorkspace::class)->for(User::factory()->create())->getKey(),
            'name' => fake()->company(),
            'type' => 'website',
            'endpoint' => fake()->url(),
            'environment' => 'production',
        ];
    }
}
