<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\SslCertificate;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SslCertificate> */
class SslCertificateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'domain_id' => fn (array $attributes) => Domain::factory()->create(['workspace_id' => $attributes['workspace_id']])->id,
            'expires_at' => now()->addDays(30),
            'chain_valid' => true,
        ];
    }
}
