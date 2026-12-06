<?php

namespace Database\Seeders;

use App\Actions\ResolveActiveWorkspace;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalLoginSeeder extends Seeder
{
    /**
     * Seed a local development user and personal workspace.
     */
    public function run(): void
    {
        $attributes = User::factory()->raw([
            'name' => 'Local Admin',
            'email' => 'admin@anubis.local',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $user = User::query()->firstOrCreate(
            ['email' => 'admin@anubis.local'],
            $attributes
        );

        app(ResolveActiveWorkspace::class)->for($user);
    }
}