<?php

namespace Database\Factories;

use App\Models\AlertChannel;
use App\Models\AlertLog;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AlertLog> */
class AlertLogFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'alert_channel_id' => fn (array $attributes) => AlertChannel::factory()->create(['workspace_id' => $attributes['workspace_id']])->id,
            'event' => 'monitor.down',
            'deduplication_key' => fake()->uuid(),
        ];
    }
}
