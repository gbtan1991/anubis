<?php

namespace Database\Factories;

use App\Models\AlertChannel;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AlertChannel> */
class AlertChannelFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => 'Operations',
            'type' => 'email',
            'destination' => fake()->safeEmail(),
            'events' => ['monitor.down', 'monitor.recovered'],
        ];
    }
}
