<?php

use App\Actions\ResolveActiveWorkspace;
use App\Livewire\AssetInventory;
use App\Models\Asset;
use App\Models\User;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

test('existing verified users receive one workspace when opening dashboard or inventory', function () {
    $user = User::factory()->create();
    expect($user->personalWorkspace()->exists())->toBeFalse();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertViewHas('total', 0);
    $this->get(route('assets.index'))->assertOk()->assertSee('No assets in this workspace yet.');

    $membership = $user->personalWorkspace()->sole()->memberships()->sole();
    expect($membership->user_id)->toBe($user->id)
        ->and($membership->role)->toBe(WorkspaceMembership::OWNER);
});

test('guests and unverified users cannot enter the inventory', function () {
    $this->get(route('assets.index'))->assertRedirect(route('login'));

    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(route('assets.index'))->assertRedirect(route('verification.notice'));
    Livewire::test(AssetInventory::class)->assertForbidden();

    expect($user->personalWorkspace()->exists())->toBeFalse();
});

test('owners can create read update and delete inventory assets', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $inventory = Livewire::test(AssetInventory::class)->call('startCreating')
        ->set('name', '  Marketing site  ')
        ->set('endpoint', '  https://example.com/health  ')
        ->set('environment', ' production ')
        ->set('notes', '<script>alert(1)</script>')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Marketing site')
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');

    $asset = $user->personalWorkspace()->sole()->assets()->sole();
    expect($asset->name)->toBe('Marketing site')
        ->and($asset->endpoint)->toBe('https://example.com/health')
        ->and($asset->environment)->toBe('production')
        ->and($asset->status)->toBe('unmonitored');

    $inventory->call('edit', $asset->id)->assertSet('name', 'Marketing site')
        ->set('name', 'Public domain')->set('type', 'domain')->set('endpoint', 'example.com')
        ->set('environment', '')->call('save')->assertHasNoErrors()->assertSee('Public domain');

    expect($asset->refresh()->type)->toBe('domain')->and($asset->environment)->toBeNull();

    $inventory->call('delete', $asset->id)->assertDontSee('Public domain');
    $this->assertModelMissing($asset);
});

test('inventory rejects invalid endpoints and asset types', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(AssetInventory::class)->call('startCreating')
        ->set('name', ' ')->set('type', 'invalid')->set('endpoint', 'javascript:alert(1)')
        ->call('save')->assertHasErrors(['name', 'type', 'endpoint']);

    $this->assertDatabaseEmpty('assets');
});

test('inventory routes and actions cannot access another users workspace or assets', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $workspaces = app(ResolveActiveWorkspace::class);
    $workspace = $workspaces->for($user);
    $foreignWorkspace = $workspaces->for($other);
    $foreignWorkspace->update(['name' => 'Private workspace']);
    $foreignAsset = Asset::factory()->for($foreignWorkspace)->create(['name' => 'Private hosting', 'type' => 'hosting']);
    Asset::factory()->for($workspace)->create(['name' => 'Public site']);

    $this->actingAs($user)->get(route('assets.index', ['workspace' => $foreignWorkspace->id]))
        ->assertOk()->assertSee('Public site')->assertDontSee('Private hosting')->assertDontSee('Private workspace');
    $this->get(route('dashboard', ['workspace' => $foreignWorkspace->id]))->assertOk()
        ->assertViewHas('total', 1)
        ->assertViewHas('counts', fn ($counts) => $counts->get('website') == 1 && ! $counts->has('hosting'));

    $gate = Gate::forUser($user);
    expect($gate->denies('view', $foreignWorkspace))->toBeTrue()
        ->and($gate->denies('create', [Asset::class, $foreignWorkspace]))->toBeTrue();

    foreach (['view', 'update', 'delete'] as $ability) {
        expect($gate->denies($ability, $foreignAsset))->toBeTrue();
    }

    Livewire::test(AssetInventory::class)->call('edit', $foreignAsset->id)->assertNotFound();
    Livewire::test(AssetInventory::class)->call('delete', $foreignAsset->id)->assertNotFound();

    $this->withoutExceptionHandling();
    expect(fn () => Livewire::test(AssetInventory::class)->set('editingAssetId', $foreignAsset->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    expect($foreignAsset->refresh()->name)->toBe('Private hosting');
});

test('personal workspaces cannot be transferred or separately deleted and are removed with the account', function () {
    $owner = User::factory()->create();
    $workspace = app(ResolveActiveWorkspace::class)->for($owner);
    $membership = $workspace->memberships()->sole();
    $asset = Asset::factory()->for($workspace)->create();

    $gate = Gate::forUser($owner);
    expect($gate->denies('transfer', $workspace))->toBeTrue()
        ->and($gate->denies('delete', $workspace))->toBeTrue();

    $this->actingAs($owner);
    Livewire::test('pages::settings.delete-user-modal')->set('password', 'password')
        ->call('deleteUser')->assertRedirect('/');

    $this->assertModelMissing($workspace);
    $this->assertModelMissing($membership);
    $this->assertModelMissing($asset);
});
