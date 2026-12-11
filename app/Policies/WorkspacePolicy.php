<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $this->ownsWorkspace($user, $workspace);
    }

    public function updateAlertSettings(User $user, Workspace $workspace): bool
    {
        return $user->hasVerifiedEmail() && $this->ownsWorkspace($user, $workspace);
    }

    private function ownsWorkspace(User $user, Workspace $workspace): bool
    {
        return $workspace->personal_user_id === $user->id
            && $workspace->memberships()->where('user_id', $user->id)->where('role', WorkspaceMembership::OWNER)->exists();
    }

    public function transfer(User $user, Workspace $workspace): bool
    {
        return false;
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return false;
    }
}
