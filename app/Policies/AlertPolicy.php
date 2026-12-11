<?php

namespace App\Policies;

use App\Models\Alert;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Gate;

class AlertPolicy
{
    public function viewAny(User $user, Workspace $workspace): bool
    {
        return Gate::forUser($user)->allows('view', $workspace);
    }

    public function acknowledge(User $user, Alert $alert): bool
    {
        $workspace = $alert->asset?->workspace;

        return $workspace !== null && $user->hasVerifiedEmail()
            && $user->id === $workspace->personal_user_id && $this->viewAny($user, $workspace);
    }
}
