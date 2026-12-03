<?php

namespace Database\Factories;

use App\Models\HostingAccount;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HostingAccount> */
class HostingAccountFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'provider' => fake()->company(),
            'hostname' => fake()->domainName(),
            'billing_cycle' => 'monthly',
        ];
    }
}
