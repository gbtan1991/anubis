<?php

namespace App\Livewire;

use App\Actions\ResolveActiveWorkspace;
use App\Models\Asset;
use App\Models\User;
use App\Models\Workspace;
use App\Uptime\ProbeFailure;
use App\Uptime\PublicEndpoint;
use Closure;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Assets')]
class AssetInventory extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingAssetId = null;

    #[Locked]
    public bool $showForm = false;

    public string $name = '';

    public string $type = 'website';

    public string $endpoint = '';

    public string $environment = '';

    public string $notes = '';

    public bool $monitorEnabled = false;

    public function startCreating(): void
    {
        Gate::authorize('create', [Asset::class, $this->workspace()]);

        $this->cancel();
        $this->showForm = true;
    }

    public function edit(int $assetId): void
    {
        $asset = $this->workspace()->assets()->findOrFail($assetId);
        Gate::authorize('update', $asset);

        $this->resetValidation();
        $this->editingAssetId = $asset->id;
        $this->name = $asset->name;
        $this->type = $asset->type;
        $this->endpoint = $asset->endpoint;
        $this->environment = $asset->environment ?? '';
        $this->notes = $asset->notes ?? '';
        $this->monitorEnabled = $asset->monitor_enabled;
        $this->showForm = true;
    }

    public function save(): void
    {
        $workspace = $this->workspace();
        $asset = $this->editingAssetId === null ? null : $workspace->assets()->findOrFail($this->editingAssetId);

        if ($asset === null) {
            Gate::authorize('create', [Asset::class, $workspace]);
            $workspace->assets()->create($this->validatedAsset());
            $this->resetPage();
        } else {
            Gate::authorize('update', $asset);
            $data = $this->validatedAsset();
            DB::transaction(function () use ($workspace, $asset, $data): void {
                $current = $workspace->assets()->whereKey($asset->id)->lockForUpdate()->firstOrFail();
                $current->fill($data);
                if ($current->isDirty(['endpoint', 'type', 'monitor_enabled'])) {
                    $current->monitor_revision++;
                    $current->status = 'unmonitored';
                    $current->last_checked_at = null;
                }
                $current->save();
            }, attempts: 3);
        }

        $this->cancel();
        Flux::toast(variant: 'success', text: __('Asset saved.'));
    }

    public function delete(int $assetId): void
    {
        $asset = $this->workspace()->assets()->findOrFail($assetId);
        Gate::authorize('delete', $asset);
        $asset->delete();

        if ($this->editingAssetId === $assetId) {
            $this->cancel();
        }

        $this->resetPage();
        Flux::toast(variant: 'success', text: __('Asset deleted.'));
    }

    public function cancel(): void
    {
        $this->reset('editingAssetId', 'showForm', 'name', 'type', 'endpoint', 'environment', 'notes', 'monitorEnabled');
        $this->resetValidation();
    }

    public function render(): View
    {
        $workspace = $this->workspace();

        return view('livewire.asset-inventory', [
            'workspace' => $workspace,
            'assets' => $workspace->assets()->orderByDesc('id')->paginate(15),
        ]);
    }

    private function workspace(): Workspace
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        $workspace = app(ResolveActiveWorkspace::class)->for($user);
        Gate::authorize('viewAny', [Asset::class, $workspace]);

        return $workspace;
    }

    /** @return array<string, mixed> */
    private function validatedAsset(): array
    {
        $this->name = trim($this->name);
        $this->type = trim($this->type);
        $this->endpoint = trim($this->endpoint);
        $this->environment = trim($this->environment);
        $this->notes = trim($this->notes);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Asset::TYPES))],
            'endpoint' => ['bail', 'required', 'string', 'max:2048', function (string $attribute, string $value, Closure $fail): void {
                $scheme = parse_url($value, PHP_URL_SCHEME);

                if (filter_var($value, FILTER_VALIDATE_IP)
                    || filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
                    || (is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true)
                        && filter_var($value, FILTER_VALIDATE_URL)
                        && parse_url($value, PHP_URL_USER) === null)) {
                    return;
                }

                $fail(__('Enter an HTTP or HTTPS URL, hostname, or IP address.'));
            }],
            'environment' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'monitorEnabled' => ['boolean', function (string $attribute, bool $enabled, Closure $fail): void {
                if (! $enabled) {
                    return;
                }

                if (! in_array($this->type, ['website', 'service'], true)) {
                    $fail(__('Monitoring is available for websites and services.'));

                    return;
                }

                try {
                    app(PublicEndpoint::class)->parse($this->endpoint);
                } catch (ProbeFailure|\InvalidArgumentException) {
                    $fail(__('Monitoring requires a public HTTP or HTTPS URL on its standard port.'));
                }
            }],
        ]);

        $data['environment'] = $this->environment === '' ? null : $this->environment;
        $data['notes'] = $this->notes === '' ? null : $this->notes;
        $data['monitor_enabled'] = $this->monitorEnabled;
        unset($data['monitorEnabled']);

        return $data;
    }
}
