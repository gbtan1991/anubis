<?php

namespace App\Lifecycle;

use App\Models\Asset;
use Carbon\CarbonImmutable;

enum WatchKind: string
{
    case Domain = 'domain';
    case Tls = 'tls';
    case Hosting = 'hosting';

    public function label(): string
    {
        return match ($this) {
            self::Domain => __('Domain expiry'),
            self::Tls => __('TLS expiry'),
            self::Hosting => __('Hosting renewal'),
        };
    }

    public function deadline(Asset $asset): ?CarbonImmutable
    {
        return match ($this) {
            self::Domain => $asset->domain_expires_at?->endOfDay()->startOfSecond(),
            self::Tls => $asset->ssl_expires_at,
            self::Hosting => $asset->hosting_renews_at?->endOfDay()->startOfSecond(),
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::Domain => 'domain_expires_at',
            self::Tls => 'ssl_expires_at',
            self::Hosting => 'hosting_renews_at',
        };
    }
}
