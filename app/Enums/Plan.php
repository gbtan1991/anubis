<?php

namespace App\Enums;

enum Plan: string
{
    case Starter = 'starter';
    case Pro = 'pro';
    case Agency = 'agency';

    public function monitorLimit(): int
    {
        return match ($this) {
            self::Starter => 10,
            self::Pro => 50,
            self::Agency => 250,
        };
    }

    public function seatLimit(): int
    {
        return match ($this) {
            self::Starter => 1,
            self::Pro => 5,
            self::Agency => 25,
        };
    }

    public function allowsInterval(int $minutes): bool
    {
        return in_array($minutes, [1, 5, 15, 60], true)
            && ($minutes !== 1 || $this !== self::Starter);
    }
}
