<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Gate;

class AssetPolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return Gate::forUser($user)->allows('view', $workspace);
    }

    public function view(User $user, Asset $asset): bool
    {
        return $asset->workspace !== null && $this->viewAny($user, $asset->workspace);
    }

    public function create(User $user, Workspace $workspace): bool
    {
        return $this->viewAny($user, $workspace);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset);
    }
}
