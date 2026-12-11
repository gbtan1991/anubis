<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LocalLoginSeeder;
use Illuminate\Support\Facades\Hash;

test('testing seed runs are repeatable and provision a verified local owner', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->sole();
    expect($user->email)->toBe('admin@anubis.local')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->personalWorkspace->memberships()->sole()->role)->toBe('owner');
});

test('both seed entry points prohibit creation of the development account in production', function () {
    $this->app->instance('env', 'production');
    try {
        app(DatabaseSeeder::class)->run();
        app(LocalLoginSeeder::class)->run();
    } finally {
        $this->app->instance('env', 'testing');
    }

    $this->assertDatabaseEmpty('users');
    $this->assertDatabaseEmpty('workspaces');
});
