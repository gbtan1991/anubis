<?php

use App\Lifecycle\LifecycleThresholds;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

test('lead windows include their exact boundary and expiry takes precedence', function () {
    config(['lifecycle.lead_days' => '30,7,14,1,7,0,invalid']);
    $at = CarbonImmutable::parse('2026-12-09 00:00:00', 'UTC');

    expect(LifecycleThresholds::leadDays())->toBe([1, 7, 14, 30])
        ->and(LifecycleThresholds::for($at, $at))->toBe('expired')
        ->and(LifecycleThresholds::for($at->addDay(), $at))->toBe('1d')
        ->and(LifecycleThresholds::for($at->addDay()->addSecond(), $at))->toBe('7d')
        ->and(LifecycleThresholds::for($at->addDays(14), $at))->toBe('14d')
        ->and(LifecycleThresholds::for($at->addDays(30), $at))->toBe('30d')
        ->and(LifecycleThresholds::for($at->addDays(30)->addSecond(), $at))->toBeNull();
});
