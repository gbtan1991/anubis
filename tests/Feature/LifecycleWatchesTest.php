<?php

use App\Actions\ResolveActiveWorkspace;
use App\Jobs\CheckAsset;
use App\Jobs\EvaluateLifecycleWatches;
use App\Lifecycle\EvaluateAssetWatches;
use App\Livewire\AssetInventory;
use App\Livewire\LifecycleAlertSettings;
use App\Livewire\LifecycleSummary;
use App\Models\Alert;
use App\Models\AlertDelivery;
use App\Models\Asset;
use App\Models\User;
use App\Notifications\LifecycleAlert;
use App\Uptime\CheckEndpoint;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('a missed lead window produces one tier and acknowledgment leaves escalation and recovery eligible', function () {
    $this->travelTo(now()->setDate(2026, 12, 9)->startOfDay());
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $asset = Asset::factory()->for($workspace)->create(['domain_expires_at' => '2026-12-13']);
    $evaluate = app(EvaluateAssetWatches::class);

    $evaluate->handle($asset->id, now());
    $evaluate->handle($asset->id, now());
    $alert = $asset->alerts()->sole();
    expect($alert->threshold_key)->toBe('7d')
        ->and($alert->deadline->toDateTimeString())->toBe('2026-12-13 23:59:59');

    $this->actingAs($owner);
    Livewire::test(LifecycleSummary::class)->assertSee('Within 7d')->call('acknowledge', $alert->id)
        ->assertSee('No active lifecycle alerts.');
    expect($alert->refresh()->acknowledged_by)->toBe($owner->id);

    $this->travel(4)->days();
    $evaluate->handle($asset->id, now());
    expect($asset->alerts()->whereNull('resolved_at')->sole()->threshold_key)->toBe('1d');
    expect($alert->refresh()->resolved_at)->not->toBeNull();

    $this->travel(1)->days();
    $evaluate->handle($asset->id, now());
    expect($asset->alerts()->whereNull('resolved_at')->sole()->threshold_key)->toBe('expired');

    $asset->update(['domain_expires_at' => '2027-03-01']);
    $evaluate->handle($asset->id, now());
    $evaluate->handle($asset->id, now());
    expect($asset->alerts()->pluck('threshold_key')->all())->toEqualCanonicalizing(['7d', '1d', 'expired', Alert::RECOVERED]);
    expect($asset->alerts()->whereNull('resolved_at')->exists())->toBeFalse();
});

test('the scheduler and dashboard include calendar dates on the exact outer threshold boundary', function () {
    $this->travelTo(now()->setDate(2026, 12, 9)->endOfDay()->startOfSecond());
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $asset = Asset::factory()->for($workspace)->create(['domain_expires_at' => now()->addDays(30)->toDateString()]);
    $this->actingAs($owner);

    Livewire::test(LifecycleSummary::class)->assertSee($asset->name);
    app()->call([new EvaluateLifecycleWatches, 'handle']);
    expect($asset->alerts()->sole()->threshold_key)->toBe('30d');
});

test('the scoped dashboard hides foreign watches and rejects foreign acknowledgments and owner settings', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $other = Asset::factory()->create(['name' => 'Other tenant renewal', 'hosting_renews_at' => now()->toDateString()]);
    $own = Asset::factory()->for($workspace)->create(['name' => 'My tenant renewal', 'hosting_renews_at' => now()->toDateString()]);
    foreach ([$own, $other] as $asset) {
        app(EvaluateAssetWatches::class)->handle($asset->id, now());
    }
    $otherAlert = $other->alerts()->sole();
    $otherWorkspace = $other->workspace;
    $otherWorkspace->memberships()->create(['user_id' => $owner->id, 'role' => 'member']);

    $this->actingAs($owner)->get(route('dashboard'))->assertOk()
        ->assertSee('My tenant renewal')->assertDontSee('Other tenant renewal');
    Livewire::test(LifecycleSummary::class)->call('acknowledge', $otherAlert->id)->assertNotFound();
    expect(Gate::forUser($owner)->denies('updateAlertSettings', $otherWorkspace))->toBeTrue();
    expect(Gate::forUser($owner)->denies('acknowledge', $otherAlert))->toBeTrue();
    expect($otherAlert->refresh()->acknowledged_at)->toBeNull();

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('lifecycle-alerts.edit'))->assertRedirect(route('verification.notice'));
});

test('owners save date-only lifecycle fields and manage normalized alert recipients', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $this->actingAs($owner)->get(route('lifecycle-alerts.edit'))->assertOk();

    Livewire::test(LifecycleAlertSettings::class)->set('enabled', true)->call('save')
        ->assertHasErrors('recipientList')
        ->set('recipientList', "Owner@example.com, owner@example.com\nops@example.net")
        ->call('save')->assertHasNoErrors();

    expect($workspace->refresh()->alertRecipients())->toBe(['owner@example.com', 'ops@example.net']);

    Livewire::test(AssetInventory::class)->call('startCreating')
        ->set('name', 'Hosting account')->set('endpoint', 'example.com')->set('type', 'hosting')
        ->set('domainExpiresAt', '2026-02-30')->call('save')->assertHasErrors('domainExpiresAt')
        ->set('domainExpiresAt', '2027-02-28')->set('hostingRenewsAt', '2028-02-29')->call('save')->assertHasNoErrors();

    $asset = $workspace->assets()->sole();
    expect($asset->domain_expires_at->toDateString())->toBe('2027-02-28')
        ->and($asset->hosting_renews_at->toDateString())->toBe('2028-02-29');

    Livewire::test(AssetInventory::class)->call('edit', $asset->id)
        ->set('domainExpiresAt', '')->call('save')->assertHasNoErrors();
    expect($asset->refresh()->domain_expires_at)->toBeNull();
});

test('evaluation queues one real database notification per recipient and ignores removed recipients', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $workspace->update(['lifecycle_email_enabled' => true, 'lifecycle_recipients' => ['ops@example.com', 'former@example.com']]);
    $asset = Asset::factory()->for($workspace)->create(['hosting_renews_at' => now()->subDay()->toDateString()]);

    dispatch(new EvaluateLifecycleWatches);
    dispatch(new EvaluateLifecycleWatches);
    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', ['connection' => 'lifecycle', '--queue' => 'alerts', '--once' => true])->assertSuccessful();
    app()->call([new EvaluateLifecycleWatches, 'handle']);

    $delivery = AlertDelivery::query()->where('recipient', 'former@example.com')->sole();
    expect($delivery->queued_at)->not->toBeNull();
    expect(DB::table('jobs')->where('queue', 'alerts')->count())->toBe(2);
    $job = DB::table('jobs')->where('queue', 'alerts')->first();
    $payload = json_decode($job->payload, true, flags: JSON_THROW_ON_ERROR);
    expect($payload['job'])->toBe('Illuminate\\Queue\\CallQueuedHandler@call')
        ->and($payload['data']['commandName'])->toBe(SendQueuedNotifications::class);

    $notification = new LifecycleAlert($delivery->id);
    $notifiable = (new AnonymousNotifiable)->route('mail', $delivery->recipient);
    expect($notification->shouldSend($notifiable, 'mail'))->toBeTrue();
    expect($notification->toMail($notifiable)->introLines)->toContain('Hosting renewal for '.$asset->name);

    $workspace->update(['lifecycle_recipients' => ['ops@example.com']]);
    expect($notification->shouldSend($notifiable, 'mail'))->toBeFalse();
    $sent = [];
    Event::listen(NotificationSent::class, function (NotificationSent $event) use (&$sent): void {
        $sent[] = $event->notifiable->routeNotificationFor('mail');
    });
    $this->artisan('queue:work', ['connection' => 'lifecycle', '--queue' => 'alerts', '--once' => true])->assertSuccessful();
    $this->artisan('queue:work', ['connection' => 'lifecycle', '--queue' => 'alerts', '--once' => true])->assertSuccessful();
    $this->assertDatabaseEmpty('jobs');
    $this->assertDatabaseEmpty('failed_jobs');
    expect($sent)->toBe(['ops@example.com']);
});

test('the database rejects a duplicate alert from another writer and a cross-workspace asset association', function () {
    $asset = Asset::factory()->create(['domain_expires_at' => now()->toDateString()]);
    $foreignAsset = Asset::factory()->create();
    app(EvaluateAssetWatches::class)->handle($asset->id, now());
    $alert = $asset->alerts()->sole();
    $attributes = [
        'workspace_id' => $asset->workspace_id,
        'asset_id' => $asset->id,
        'watch_kind' => $alert->watch_kind,
        'deadline' => $alert->deadline,
        'threshold_key' => $alert->threshold_key,
    ];

    expect(fn () => DB::transaction(fn () => Alert::query()->create($attributes)))
        ->toThrow(UniqueConstraintViolationException::class);
    expect(fn () => DB::transaction(fn () => Alert::query()->create(['asset_id' => $foreignAsset->id] + $attributes)))
        ->toThrow(QueryException::class);
    $this->assertDatabaseCount('alerts', 1);
});

test('clearing a deadline resolves its alert without a recovery and deleting an asset cascades its deliveries', function () {
    $asset = Asset::factory()->create(['domain_expires_at' => now()->toDateString()]);
    $asset->workspace->update(['lifecycle_email_enabled' => true, 'lifecycle_recipients' => ['ops@example.com']]);
    $evaluate = app(EvaluateAssetWatches::class);
    $evaluate->handle($asset->id, now());
    $asset->update(['domain_expires_at' => null]);
    $evaluate->handle($asset->id, now());
    expect($asset->alerts()->sole()->resolved_at)->not->toBeNull();
    $this->assertDatabaseCount('alert_deliveries', 1);

    $asset->delete();
    $this->assertDatabaseEmpty('alerts');
    $this->assertDatabaseEmpty('alert_deliveries');
});

test('certificate expiry survives a failed probe but is cleared on a host edit and a stale probe cannot restore it', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $asset = Asset::factory()->for($workspace)->create(['endpoint' => 'https://example.com', 'monitor_enabled' => true]);
    $this->actingAs($owner);
    $checked = ['status' => 'healthy', 'http_status' => 200, 'response_ms' => 12, 'reason' => null];
    $expiry = now()->addDays(6)->timestamp;
    $checker = Mockery::mock(CheckEndpoint::class);
    $checker->shouldReceive('check')->with('https://example.com')->twice()->andReturn(
        $checked + ['ssl_expires_at' => $expiry],
        ['status' => 'down', 'http_status' => null, 'response_ms' => 2000, 'reason' => 'transport_error'],
    );

    (new CheckAsset($asset->id))->handle($checker);
    $this->travel(2)->minutes();
    (new CheckAsset($asset->id))->handle($checker);
    expect($asset->refresh()->ssl_expires_at->timestamp)->toBe($expiry);

    $this->travel(2)->minutes();
    $checker->shouldReceive('check')->once()->andReturnUsing(function () use ($asset, $checked, $expiry): array {
        Livewire::test(AssetInventory::class)->call('edit', $asset->id)
            ->set('endpoint', 'https://example.org')->call('save')->assertHasNoErrors();

        return $checked + ['ssl_expires_at' => $expiry];
    });
    (new CheckAsset($asset->id))->handle($checker);

    expect($asset->refresh()->ssl_expires_at)->toBeNull()
        ->and($asset->uptimeChecks()->count())->toBe(2);
});
