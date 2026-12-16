<?php

namespace Modules\Weather\Notifications;

use Illuminate\Notifications\Notification;
use Modules\Weather\Enums\WeatherSeverity;
use Modules\Weather\Models\WeatherAlert;
use Modules\Weather\Notifications\Channels\LogNotificationChannel;

class WeatherAlertNotification extends Notification
{
    public function __construct(
        public readonly WeatherAlert $alert,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        return [LogNotificationChannel::class];
    }

    /**
     * Get the log representation of the weather alert notification.
     *
     * @return array{
     *     alert_id: int|null,
     *     title: string,
     *     message: string,
     *     voice_text: string,
     *     severity: string,
     *     triggered_at: string|null,
     * }
     */
    public function toLog(object $notifiable): array
    {
        return [
            'alert_id' => $this->alert->id,
            'title' => (string) $this->alert->title,
            'message' => (string) $this->alert->message,
            'voice_text' => (string) $this->alert->voice_text,
            'severity' => $this->alert->severity instanceof WeatherSeverity
                ? $this->alert->severity->value
                : (string) $this->alert->severity,
            'triggered_at' => $this->alert->triggered_at?->toISOString(),
        ];
    }

    /**
     * Get the array representation of the weather alert notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toLog($notifiable);
    }
}
