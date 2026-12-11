<?php

use App\Jobs\EvaluateLifecycleWatches;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('uptime:dispatch')->everyMinute()->withoutOverlapping(5);
Schedule::job(new EvaluateLifecycleWatches)->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:ensure-key', function (): int {
    if (app()->isProduction()) {
        $this->error('Provision the production application key through deployment configuration.');

        return 1;
    }

    if (filled(config('app.key'))) {
        return 0;
    }

    if (app()->configurationIsCached()) {
        $this->error('Clear the configuration cache before generating an application key.');

        return 1;
    }

    $this->call('key:generate');

    return filled(app('config')->get('app.key')) ? 0 : 1;
})->purpose('Generate a local application key if one is missing');
