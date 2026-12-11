<?php

namespace App\Livewire;

use App\Actions\ResolveActiveWorkspace;
use App\Lifecycle\LifecycleThresholds;
use App\Lifecycle\WatchKind;
use App\Models\Alert;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class LifecycleSummary extends Component
{
    use WithPagination;

    public function acknowledge(int $alertId): void
    {
        $workspace = $this->workspace();
        $alert = $workspace->alerts()->findOrFail($alertId);
        Gate::authorize('acknowledge', $alert);

        $workspace->alerts()->whereKey($alert->id)->whereNull('acknowledged_at')->whereNull('resolved_at')
            ->update(['acknowledged_at' => now(), 'acknowledged_by' => Auth::id()]);
        $this->resetPage('lifecycleAlertsPage');
    }

    public function render(): View
    {
        $workspace = $this->workspace();

        return view('livewire.lifecycle-summary', [
            'workspace' => $workspace,
            'alerts' => $workspace->alerts()->with('asset.workspace')->whereNull('resolved_at')
                ->whereNull('acknowledged_at')->orderBy('deadline')->orderBy('id')->paginate(10, pageName: 'lifecycleAlertsPage'),
            'renewals' => $this->renewals($workspace, now()->toImmutable()),
        ]);
    }

    /** @return list<array{asset: string, kind: WatchKind, deadline: CarbonImmutable}> */
    private function renewals(Workspace $workspace, CarbonImmutable $now): array
    {
        $end = $now->addDays(max(LifecycleThresholds::leadDays()));
        $renewals = [];

        foreach (WatchKind::cases() as $kind) {
            $column = $kind->column();
            $query = $workspace->assets();
            if ($kind === WatchKind::Tls) {
                $query->where($column, '>', $now)->where($column, '<=', $end);
            } else {
                $query->where($column, '>=', $now->toDateString())
                    ->where($column, '<', $end->addDay()->toDateString());
            }

            foreach ($query->orderBy($column)->orderBy('id')->limit(10)->get() as $asset) {
                $deadline = $kind->deadline($asset);
                if ($deadline !== null && $deadline->gt($now) && $deadline->lte($end)) {
                    $renewals[] = ['asset' => $asset->name, 'kind' => $kind, 'deadline' => $deadline];
                }
            }
        }

        usort($renewals, fn (array $a, array $b): int => $a['deadline']->getTimestamp() <=> $b['deadline']->getTimestamp());

        return array_slice($renewals, 0, 10);
    }

    private function workspace(): Workspace
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        $workspace = app(ResolveActiveWorkspace::class)->for($user);
        Gate::authorize('viewAny', [Alert::class, $workspace]);

        return $workspace;
    }
}
