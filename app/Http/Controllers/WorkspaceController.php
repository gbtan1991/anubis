<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request): View
    {
        $workspace = $request->attributes->get('workspace');
        $user = $request->user();
        abort_unless($workspace instanceof Workspace && $user instanceof User, 403);

        return view('dashboard', [
            'workspace' => $workspace,
            'workspaces' => $user->workspaces()->orderBy('name')->get(),
        ]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $selection = $request->validate(['workspace_choice' => ['required', 'integer', 'min:1']]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $workspace = $user->workspaces()->whereKey($selection['workspace_choice'])->firstOrFail();
        $request->session()->put('workspace_id', $workspace->getKey());

        return to_route('dashboard');
    }
}
