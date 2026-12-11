<?php

namespace App\Notifications;

use App\Lifecycle\LifecycleThresholds;
use App\Lifecycle\WatchKind;
use App\Models\Alert;
use App\Models\AlertDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LifecycleAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public readonly int $deliveryId)
    {
        $this->onConnection('lifecycle')->onQueue('alerts')->beforeCommit();
    }

    /** @return list<string> */
    public function via(AnonymousNotifiable $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(AnonymousNotifiable $notifiable, string $channel): bool
    {
        $delivery = AlertDelivery::query()->find($this->deliveryId);
        if ($delivery === null || $notifiable->routeNotificationFor('mail') !== $delivery->recipient) {
            return false;
        }

        $alert = $delivery->alert;
        $asset = $alert?->asset;
        if ($alert === null || $asset === null
            || ! in_array($delivery->recipient, $asset->workspace?->alertRecipients() ?? [], true)) {
            return false;
        }

        $deadline = WatchKind::from($alert->watch_kind)->deadline($asset);
        if ($deadline === null) {
            return false;
        }

        $threshold = LifecycleThresholds::for($deadline, now());

        return $alert->threshold_key === Alert::RECOVERED
            ? $deadline->gt($alert->deadline) && $threshold === null
            : $alert->resolved_at === null && $deadline->eq($alert->deadline) && $threshold === $alert->threshold_key;
    }

    public function toMail(AnonymousNotifiable $notifiable): MailMessage
    {
        $alert = AlertDelivery::query()->find($this->deliveryId)?->alert;
        $asset = $alert?->asset;
        $kind = $alert === null ? null : WatchKind::from($alert->watch_kind);
        $recovered = $alert?->threshold_key === Alert::RECOVERED;

        return (new MailMessage)
            ->subject($recovered ? __('Anubis lifecycle watch recovered') : __('Anubis lifecycle alert'))
            ->line(__(':watch for :asset', ['watch' => $kind?->label() ?? __('Lifecycle watch'), 'asset' => $asset->name ?? __('Asset')]))
            ->line($recovered ? __('A later deadline moved this watch outside the warning window.') : __('Deadline (UTC): :deadline', ['deadline' => $alert?->deadline->toDateTimeString()]))
            ->action(__('Open Anubis dashboard'), route('dashboard'));
    }
}
