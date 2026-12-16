<?php

namespace Modules\Weather\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class LogNotificationChannel
{
    /**
     * Send the given notification by logging its structured alert payload.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toLog')) {
            return;
        }

        $payload = $notification->toLog($notifiable);

        Log::warning('BikePath weather alert notification dispatched.', [
            'notifiable_id' => method_exists($notifiable, 'getKey') ? $notifiable->getKey() : null,
            'payload' => $payload,
        ]);
    }
}
