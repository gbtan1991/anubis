<?php

namespace App\Lifecycle;

use App\Models\Alert;
use App\Models\Asset;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class EvaluateAssetWatches
{
    public function handle(int $assetId, CarbonInterface $now): void
    {
        DB::transaction(function () use ($assetId, $now): void {
            $asset = Asset::query()->lockForUpdate()->find($assetId);
            if ($asset === null) {
                return;
            }

            foreach (WatchKind::cases() as $kind) {
                $this->evaluate($asset, $kind, $now);
            }
        }, attempts: 3);
    }

    private function evaluate(Asset $asset, WatchKind $kind, CarbonInterface $now): void
    {
        $deadline = $kind->deadline($asset);
        $threshold = $deadline === null ? null : LifecycleThresholds::for($deadline, $now);

        $alreadyActive = false;
        $active = $asset->alerts()->where('watch_kind', $kind->value)->whereNull('resolved_at')->get();
        foreach ($active as $alert) {
            if ($threshold === $alert->threshold_key && $deadline->eq($alert->deadline)) {
                $alreadyActive = true;

                continue;
            }

            $alert->resolved_at = $now;
            $alert->save();

            if ($threshold === null && $deadline?->gt($alert->deadline)) {
                $this->record($asset, $kind, $alert->deadline, Alert::RECOVERED, $now);
            }
        }

        if (! $alreadyActive && $deadline !== null && $threshold !== null) {
            $this->record($asset, $kind, $deadline, $threshold, $now);
        }
    }

    private function record(Asset $asset, WatchKind $kind, CarbonInterface $deadline, string $threshold, CarbonInterface $now): void
    {
        $alert = $asset->alerts()->firstOrCreate([
            'workspace_id' => $asset->workspace_id,
            'watch_kind' => $kind->value,
            'deadline' => $deadline->toDateTimeString(),
            'threshold_key' => $threshold,
        ]);

        if ($threshold === Alert::RECOVERED) {
            $alert->resolved_at = $now;
        } else {
            $alert->resolved_at = null;
        }
        $alert->save();

        if ($alert->wasRecentlyCreated) {
            foreach ($asset->workspace?->alertRecipients() ?? [] as $recipient) {
                $alert->deliveries()->create(['recipient' => $recipient]);
            }
        }
    }
}
