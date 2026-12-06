<?php

use App\Actions\ResolveActiveWorkspace;
use App\Jobs\CheckAsset;
use App\Livewire\AssetInventory;
use App\Livewire\UptimeSummary;
use App\Models\Asset;
use App\Models\User;
use App\Uptime\CheckEndpoint;
use App\Uptime\DnsResolver;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('scheduler enqueues only due monitors and suppresses duplicate jobs', function () {
    $due = Asset::factory()->create(['monitor_enabled' => true]);
    Asset::factory()->create(['monitor_enabled' => true, 'last_checked_at' => now()]);
    Asset::factory()->create(['monitor_enabled' => false]);

    $this->artisan('uptime:dispatch')->assertSuccessful();
    $this->artisan('uptime:dispatch')->assertSuccessful();

    $this->assertDatabaseCount('jobs', 1);
    $job = DB::table('jobs')->where('queue', 'uptime')->sole();
    expect(json_decode($job->payload, true, flags: JSON_THROW_ON_ERROR)['displayName'])->toBe(CheckAsset::class);
    expect($due->uptimeChecks()->count())->toBe(0);

    $checker = Mockery::mock(CheckEndpoint::class);
    $checker->shouldReceive('check')->with($due->endpoint)->once()->andReturn(
        ['status' => 'healthy', 'http_status' => 204, 'response_ms' => 4, 'reason' => null],
    );
    $this->app->instance(CheckEndpoint::class, $checker);

    $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'uptime', '--once' => true])->assertSuccessful();
    $this->assertDatabaseEmpty('jobs');
    expect($due->refresh()->status)->toBe('healthy')->and($due->uptimeChecks()->count())->toBe(1);
});

test('checks persist transitions, skip repeat runs and scope counts to the active workspace', function () {
    $this->travelTo(now()->startOfMinute()->addSeconds(45));
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $asset = Asset::factory()->for($workspace)->create(['monitor_enabled' => true]);
    Asset::factory()->create(['status' => 'degraded']);

    $checker = Mockery::mock(CheckEndpoint::class);
    $checker->shouldReceive('check')->with($asset->endpoint)->twice()->andReturn(
        ['status' => 'healthy', 'http_status' => 200, 'response_ms' => 24, 'reason' => null],
        ['status' => 'down', 'http_status' => null, 'response_ms' => 8000, 'reason' => 'timeout'],
    );
    $job = new CheckAsset($asset->id);
    $job->handle($checker);
    $job->handle($checker);
    expect($asset->refresh()->status)->toBe('healthy')->and($asset->uptimeChecks()->count())->toBe(1);

    $this->travel(15)->seconds();
    $job->handle($checker);
    expect($asset->refresh()->status)->toBe('down')
        ->and($asset->uptimeChecks()->latest('id')->firstOrFail()->reason)->toBe('timeout');

    $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('Uptime status');
    $counts = Livewire::test(UptimeSummary::class)->viewData('statuses');
    expect($counts->get('down'))->toEqual(1)->and($counts->has('degraded'))->toBeFalse();
    $this->get(route('assets.index'))->assertOk()->assertSee('Down');
});

test('inventory validates monitoring without DNS and discards in-flight results after target edits', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $asset = Asset::factory()->for($workspace)->create(['monitor_enabled' => true, 'endpoint' => 'https://example.com/']);

    $this->actingAs($owner);
    $dns = Mockery::mock(DnsResolver::class);
    $dns->shouldNotReceive('addresses');
    $this->app->instance(DnsResolver::class, $dns);

    $editor = Livewire::test(AssetInventory::class)->call('edit', $asset->id)
        ->set('endpoint', 'http://127.0.0.1/')->call('save')->assertHasErrors('monitorEnabled');

    $checker = Mockery::mock(CheckEndpoint::class);
    $checker->shouldReceive('check')->once()->andReturnUsing(function () use ($editor): array {
        $editor->set('endpoint', 'https://example.org/')->call('save')->assertHasNoErrors();

        return ['status' => 'healthy', 'http_status' => 200, 'response_ms' => 25, 'reason' => null];
    });

    (new CheckAsset($asset->id))->handle($checker);
    expect($asset->refresh()->status)->toBe('unmonitored')
        ->and($asset->monitor_revision)->toBe(1)
        ->and($asset->last_checked_at)->toBeNull()
        ->and($asset->uptimeChecks()->count())->toBe(0);
});
