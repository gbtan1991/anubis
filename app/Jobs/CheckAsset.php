<?php

namespace App\Jobs;

use App\Models\Asset;
use App\Uptime\CheckEndpoint;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CheckAsset implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, Queueable;

    public int $timeout = 25;

    public int $tries = 1;

    public int $uniqueFor = 300;

    public function __construct(public readonly int $assetId)
    {
        $this->onConnection('database')->onQueue('uptime');
    }

    public function uniqueId(): string
    {
        return (string) $this->assetId;
    }

    public function uniqueVia(): Repository
    {
        return Cache::store('database');
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->uniqueId()))->dontRelease()->expireAfter(45)];
    }

    public function handle(CheckEndpoint $checker): void
    {
        $asset = Asset::query()->whereKey($this->assetId)->first();
        if ($asset === null || ! $asset->monitor_enabled || $asset->last_checked_at?->gt(Asset::uptimeCutoff())) {
            return;
        }

        $outcome = $checker->check($asset->endpoint);
        $sslExpiresAt = $outcome['ssl_expires_at'] ?? null;
        unset($outcome['ssl_expires_at']);

        DB::transaction(function () use ($asset, $outcome, $sslExpiresAt): void {
            $current = Asset::query()->whereKey($asset->id)->lockForUpdate()->first();
            if ($current === null || ! $current->monitor_enabled || $current->monitor_revision !== $asset->monitor_revision
                || $current->last_checked_at?->gt(Asset::uptimeCutoff())) {
                return;
            }

            $checkedAt = now();
            $current->uptimeChecks()->create($outcome + ['checked_at' => $checkedAt]);
            $current->status = $outcome['status'];
            $current->last_checked_at = $checkedAt;
            if ($sslExpiresAt !== null) {
                $current->ssl_expires_at = CarbonImmutable::createFromTimestampUTC($sslExpiresAt);
            }
            $current->save();
        }, attempts: 3);
    }
}
