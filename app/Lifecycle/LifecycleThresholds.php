<?php

namespace App\Lifecycle;

use Carbon\CarbonInterface;

class LifecycleThresholds
{
    /** @return non-empty-list<int> */
    public static function leadDays(): array
    {
        $days = [];
        foreach (explode(',', (string) config('lifecycle.lead_days')) as $value) {
            $day = filter_var(trim($value), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]);
            if ($day !== false) {
                $days[$day] = $day;
            }
        }
        sort($days);

        return $days ?: [1, 7, 14, 30];
    }

    public static function for(CarbonInterface $deadline, CarbonInterface $now): ?string
    {
        if ($deadline->lte($now)) {
            return 'expired';
        }

        foreach (self::leadDays() as $days) {
            if ($deadline->getTimestamp() - $now->getTimestamp() <= $days * 86400) {
                return $days.'d';
            }
        }

        return null;
    }
}
