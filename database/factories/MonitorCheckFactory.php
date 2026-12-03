<?php

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MonitorCheck> */
class MonitorCheckFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'monitor_id' => fn (array $attributes) => Monitor::factory()->create(['workspace_id' => $attributes['workspace_id']])->id,
            'status' => 'up',
            'http_status' => 200,
            'checked_at' => now(),
        ];
    }
}
