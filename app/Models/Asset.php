<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonInterface|null $last_checked_at */
#[Fillable(['name', 'type', 'endpoint', 'environment', 'notes', 'monitor_enabled'])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    public const TYPES = [
        'website' => 'Website',
        'domain' => 'Domain',
        'hosting' => 'Hosting',
        'service' => 'Service',
    ];

    public const STATUSES = [
        'unmonitored' => 'Unmonitored',
        'healthy' => 'Healthy',
        'degraded' => 'Degraded',
        'down' => 'Down',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['monitor_enabled' => 'boolean', 'last_checked_at' => 'datetime', 'monitor_revision' => 'integer'];
    }

    public static function uptimeCutoff(): CarbonInterface
    {
        return now()->subMinutes((int) config('uptime.interval_minutes'))->endOfMinute();
    }

    /** @return HasMany<UptimeCheck, $this> */
    public function uptimeChecks(): HasMany
    {
        return $this->hasMany(UptimeCheck::class);
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
