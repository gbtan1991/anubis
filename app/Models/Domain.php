<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['hosting_account_id', 'name', 'registrar', 'registered_at', 'expires_at', 'auto_renew', 'manual_override', 'nameservers'])]
class Domain extends Model
{
    use BelongsToWorkspace;

    /** @use HasFactory<DomainFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'auto_renew' => 'boolean',
            'manual_override' => 'boolean',
            'nameservers' => 'array',
        ];
    }

    /** @return BelongsTo<HostingAccount, $this> */
    public function hostingAccount(): BelongsTo
    {
        return $this->belongsTo(HostingAccount::class);
    }

    /** @return HasOne<SslCertificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(SslCertificate::class);
    }
}
