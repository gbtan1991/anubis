<?php

namespace App\Http\Controllers;

use App\Actions\ResolveActiveWorkspace;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController
{
    public function __invoke(Request $request, ResolveActiveWorkspace $workspaces): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $workspace = $workspaces->for($user);
        Gate::authorize('viewAny', [Asset::class, $workspace]);

        $counts = $workspace->assets()->toBase()
            ->select('type')->selectRaw('COUNT(*) AS total')
            ->groupBy('type')->pluck('total', 'type');

        return view('dashboard', [
            'workspace' => $workspace,
            'counts' => $counts,
            'total' => $counts->sum(),
        ]);
    }
}
