<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Incident> */
class IncidentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'monitor_id' => fn (array $attributes) => Monitor::factory()->create(['workspace_id' => $attributes['workspace_id']])->id,
            'started_at' => now(),
        ];
    }
}
