<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonImmutable $deadline */
#[Fillable(['workspace_id', 'asset_id', 'watch_kind', 'deadline', 'threshold_key'])]
class Alert extends Model
{
    public const RECOVERED = 'recovered';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'deadline' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Asset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /** @return HasMany<AlertDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(AlertDelivery::class);
    }
}
