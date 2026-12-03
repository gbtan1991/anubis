<?php

use App\Enums\Plan;
use App\Enums\WorkspaceRole;
use App\Models\AlertLog;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\SslCertificate;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceResources;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

test('the dashboard provisions one personal workspace for an existing verified account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($user->name."'s Workspace");
    $this->get(route('dashboard'))->assertOk();

    expect($user->workspaces()->count())->toBe(1)
        ->and($user->workspaces()->firstOrFail()->roleFor($user))->toBe(WorkspaceRole::Owner);
});

test('only members can switch into a workspace and stale selections are discarded', function () {
    $user = User::factory()->create();
    $first = Workspace::factory()->create(['name' => 'First team']);
    $second = Workspace::factory()->create(['name' => 'Second team']);
    $external = Workspace::factory()->create(['name' => 'Private team']);
    $user->workspaces()->attach([$first->id, $second->id], ['role' => 'member']);

    $this->actingAs($user)
        ->post(route('workspaces.switch'), ['workspace_choice' => $second->id])
        ->assertRedirectToRoute('dashboard')
        ->assertSessionHas('workspace_id', $second->id);

    $this->post(route('workspaces.switch'), ['workspace_choice' => $external->id])
        ->assertNotFound()
        ->assertSessionHas('workspace_id', $second->id);

    $user->workspaces()->detach($second);
    $this->get(route('dashboard'))->assertOk()->assertSessionHas('workspace_id', $first->id)
        ->assertSee('First team')->assertDontSee('Second team')->assertDontSee('Private team');
});

test('scoped queries and composite references isolate workspace data', function () {
    $monitor = Monitor::factory()->create();
    $external = Monitor::factory()->create();

    expect(Monitor::forWorkspace($monitor->workspace)->pluck('id')->all())->toBe([$monitor->id]);

    expect(fn () => MonitorCheck::factory()->create([
        'workspace_id' => $monitor->workspace_id,
        'monitor_id' => $external->id,
    ]))->toThrow(QueryException::class);
});

test('child factories use parents in the same workspace', function () {
    $check = MonitorCheck::factory()->create();
    $incident = Incident::factory()->create();
    $certificate = SslCertificate::factory()->create();
    $log = AlertLog::factory()->create();

    expect($check->monitor->workspace_id)->toBe($check->workspace_id)
        ->and($incident->monitor->workspace_id)->toBe($incident->workspace_id)
        ->and($certificate->domain->workspace_id)->toBe($certificate->workspace_id)
        ->and($log->alertChannel->workspace_id)->toBe($log->workspace_id)
        ->and($log->alertChannel->toArray())->not->toHaveKey('destination');
});

test('starter limits apply to monitor intervals, monitor count and team seats', function () {
    $workspace = Workspace::factory()->create();
    $owner = User::factory()->create();
    $candidate = User::factory()->create();
    $workspace->users()->attach($owner, ['role' => 'owner']);
    $resources = app(WorkspaceResources::class);
    $attributes = ['name' => 'Example site', 'url' => 'https://example.com'];

    expect(fn () => $resources->createMonitor($owner, $workspace, $attributes, 1))
        ->toThrow(ValidationException::class, 'This check interval is unavailable');
    expect(fn () => $resources->addMember($owner, $workspace, $candidate))
        ->toThrow(ValidationException::class, 'The workspace has reached its seat limit');

    $monitor = $resources->createMonitor($owner, $workspace, $attributes);
    expect($monitor->workspace_id)->toBe($workspace->id);
    Monitor::factory()->count($workspace->plan->monitorLimit() - 1)->for($workspace)->create();

    expect(fn () => $resources->createMonitor($owner, $workspace, $attributes))
        ->toThrow(ValidationException::class, 'The workspace has reached its monitor limit');
});

test('pro workspaces permit shorter intervals and additional seats while members have read access', function () {
    $workspace = Workspace::factory()->create(['plan' => Plan::Pro]);
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $workspace->users()->attach($owner, ['role' => 'owner']);
    $workspace->users()->attach($admin, ['role' => 'admin']);
    $resources = app(WorkspaceResources::class);
    $attributes = ['name' => 'Example site', 'url' => 'https://example.com'];

    $resources->addMember($admin, $workspace, $member);
    $resources->addMember($admin, $workspace, $member);
    $monitor = $resources->createMonitor($admin, $workspace, $attributes, 1);

    expect($monitor->interval_minutes)->toBe(1)
        ->and($workspace->users()->count())->toBe(3)
        ->and(Gate::forUser($member)->allows('view', $workspace))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('manageBilling', $workspace))->toBeFalse();
    expect(fn () => $resources->createMonitor($member, $workspace, $attributes))
        ->toThrow(AuthorizationException::class);
});
