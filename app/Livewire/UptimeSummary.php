<?php

namespace App\Livewire;

use App\Actions\ResolveActiveWorkspace;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class UptimeSummary extends Component
{
    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        $workspace = app(ResolveActiveWorkspace::class)->for($user);
        Gate::authorize('viewAny', [Asset::class, $workspace]);

        return view('livewire.uptime-summary', [
            'statuses' => $workspace->assets()->toBase()
                ->select('status')->selectRaw('COUNT(*) AS total')
                ->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
