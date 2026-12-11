<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property list<string>|null $lifecycle_recipients */
#[Fillable(['name', 'lifecycle_email_enabled', 'lifecycle_recipients'])]
class Workspace extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['lifecycle_email_enabled' => 'boolean', 'lifecycle_recipients' => 'array'];
    }

    /** @return list<string> */
    public function alertRecipients(): array
    {
        return $this->lifecycle_email_enabled ? ($this->lifecycle_recipients ?? []) : [];
    }

    /** @return HasMany<WorkspaceMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(WorkspaceMembership::class);
    }

    /** @return HasMany<Asset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /** @return HasMany<Alert, $this> */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }
}
