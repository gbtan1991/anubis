<?php

namespace App\Jobs;

use App\Lifecycle\EvaluateAssetWatches;
use App\Lifecycle\LifecycleThresholds;
use App\Lifecycle\QueueAlertDeliveries;
use App\Models\Asset;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

class EvaluateLifecycleWatches implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 900;

    public int $timeout = 240;

    public int $tries = 1;

    public function __construct()
    {
        $this->onConnection('lifecycle')->onQueue('alerts');
    }

    public function handle(EvaluateAssetWatches $evaluate, QueueAlertDeliveries $deliveries): void
    {
        $now = now()->toImmutable();
        $cutoff = $now->addDays(max(LifecycleThresholds::leadDays()));
        $nextDate = $cutoff->addDay()->toDateString();

        Asset::query()->where(function (Builder $assets) use ($cutoff, $nextDate): void {
            $assets->where('domain_expires_at', '<', $nextDate)
                ->orWhere('ssl_expires_at', '<=', $cutoff)
                ->orWhere('hosting_renews_at', '<', $nextDate)
                ->orWhereHas('alerts', fn (Builder $alerts) => $alerts->whereNull('resolved_at'));
        })->select('id')
            ->eachById(fn (Asset $asset) => $evaluate->handle($asset->id, $now));

        $deliveries->handle();
    }
}
