<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->isProduction() && app()->environment(['local', 'testing'])) {
            $this->call(LocalLoginSeeder::class);
        }
    }
}
