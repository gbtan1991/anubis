<?php

namespace App\Console\Commands;

use App\Jobs\CheckAsset;
use App\Models\Asset;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class DispatchUptimeChecks extends Command
{
    protected $signature = 'uptime:dispatch';

    protected $description = 'Queue HTTP uptime checks for due assets';

    public function handle(): int
    {
        $cutoff = Asset::uptimeCutoff();

        Asset::query()->where('monitor_enabled', true)
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereNull('last_checked_at')->orWhere('last_checked_at', '<=', $cutoff);
            })->select('id')->eachById(function (Asset $asset): void {
                CheckAsset::dispatch($asset->id);
            });

        return self::SUCCESS;
    }
}
