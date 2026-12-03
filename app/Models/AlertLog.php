<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AlertLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['alert_channel_id', 'event', 'deduplication_key', 'status', 'sent_at'])]
class AlertLog extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<AlertLogFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AlertChannel, $this> */
    public function alertChannel(): BelongsTo
    {
        return $this->belongsTo(AlertChannel::class);
    }
}
