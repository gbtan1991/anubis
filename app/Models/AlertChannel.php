<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\AlertChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'destination', 'events', 'enabled'])]
#[Hidden(['destination'])]
class AlertChannel extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<AlertChannelFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'destination' => 'encrypted',
            'events' => 'array',
            'enabled' => 'boolean',
        ];
    }

    /** @return HasMany<AlertLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }
}
