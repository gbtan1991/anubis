<?php

namespace App\Lifecycle;

use App\Models\AlertDelivery;
use App\Notifications\LifecycleAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class QueueAlertDeliveries
{
    public function handle(): void
    {
        AlertDelivery::query()->whereNull('queued_at')->eachById(function (AlertDelivery $pending): void {
            DB::transaction(function () use ($pending): void {
                $delivery = AlertDelivery::query()->whereNull('queued_at')->lockForUpdate()->find($pending->id);
                if ($delivery === null) {
                    return;
                }

                Notification::route('mail', $delivery->recipient)
                    ->notify(new LifecycleAlert($delivery->id));

                $delivery->queued_at = now();
                $delivery->save();
            }, attempts: 3);
        });
    }
}
