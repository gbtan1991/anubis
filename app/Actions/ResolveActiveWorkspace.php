<?php

namespace App\Actions;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;

class ResolveActiveWorkspace
{
    public function for(User $user): Workspace
    {
        return $user->personalWorkspace()->first() ?? DB::transaction(function () use ($user): Workspace {
            $owner = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $workspace = $owner->personalWorkspace()->firstOrCreate([], ['name' => 'Personal workspace']);

            $workspace->memberships()->firstOrCreate(
                ['user_id' => $owner->getKey()],
                ['role' => WorkspaceMembership::OWNER],
            );

            return $workspace;
        }, attempts: 3);
    }
}
