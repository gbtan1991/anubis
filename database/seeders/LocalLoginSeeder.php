<?php

namespace Database\Seeders;

use App\Actions\ResolveActiveWorkspace;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LocalLoginSeeder extends Seeder
{
    /**
     * Seed a local development user and personal workspace.
     */
    public function run(): void
    {
        if (! app()->isProduction() && app()->environment(['local', 'testing'])) {
            DB::transaction(function (): void {
                $user = User::query()->firstOrCreate(
                    ['email' => 'admin@anubis.local'],
                    ['name' => 'Local Admin', 'password' => Hash::make('password')],
                );

                if ($user->wasRecentlyCreated) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                app(ResolveActiveWorkspace::class)->for($user);
            }, attempts: 3);
        }
    }
}
