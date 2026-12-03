<?php

namespace App\Services;

use App\Enums\WorkspaceRole;
use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class WorkspaceResources
{
    /** @param array<string, mixed> $attributes */
    public function createMonitor(User $actor, Workspace $workspace, array $attributes, int $intervalMinutes = 5): Monitor
    {
        return DB::transaction(function () use ($actor, $workspace, $attributes, $intervalMinutes): Monitor {
            $workspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('manage', $workspace);

            if (! $workspace->plan->allowsInterval($intervalMinutes)) {
                throw ValidationException::withMessages(['interval_minutes' => 'This check interval is unavailable on the workspace plan.']);
            }

            if ($workspace->monitors()->count() >= $workspace->plan->monitorLimit()) {
                throw ValidationException::withMessages(['monitor' => 'The workspace has reached its monitor limit.']);
            }

            return $workspace->monitors()->create(['interval_minutes' => $intervalMinutes] + $attributes);
        }, attempts: 3);
    }

    public function addMember(User $actor, Workspace $workspace, User $member): void
    {
        DB::transaction(function () use ($actor, $workspace, $member): void {
            $workspace = Workspace::query()->whereKey($workspace->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('manage', $workspace);

            if ($workspace->users()->whereKey($member->getKey())->exists()) {
                return;
            }

            if ($workspace->users()->count() >= $workspace->plan->seatLimit()) {
                throw ValidationException::withMessages(['member' => 'The workspace has reached its seat limit.']);
            }

            $workspace->users()->attach($member, ['role' => WorkspaceRole::Member->value]);
        }, attempts: 3);
    }
}
