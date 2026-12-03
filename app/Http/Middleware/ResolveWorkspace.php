<?php

namespace App\Http\Middleware;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $selected = $request->session()->get('workspace_id');
        $workspace = is_int($selected) ? $user->workspaces()->whereKey($selected)->first() : null;
        $workspace ??= $user->workspaces()->orderBy('workspaces.id')->first();
        $workspace ??= $this->provisionWorkspace($user);

        $request->session()->put('workspace_id', $workspace->getKey());
        $request->attributes->set('workspace', $workspace);

        return $next($request);
    }

    private function provisionWorkspace(User $user): Workspace
    {
        return DB::transaction(function () use ($user): Workspace {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $existing = $lockedUser->workspaces()->orderBy('workspaces.id')->first();

            return $existing ?? $lockedUser->workspaces()->create(
                ['name' => Str::limit($lockedUser->name, 243, '')."'s Workspace"],
                ['role' => WorkspaceRole::Owner->value],
            );
        }, attempts: 3);
    }
}
