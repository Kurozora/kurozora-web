<?php

namespace App\Notifications\Concerns;

use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

trait SendsReleaseReminders
{
    /**
     * The number of seconds a push service keeps a release reminder for an offline browser.
     *
     * @var int
     */
    private const int RELEASE_REMINDER_TTL = 60 * 60 * 24;

    /**
     * The delivery channels of a release notification.
     *
     * @param mixed $notifiable
     *
     * @return array
     */
    protected function releaseChannels(mixed $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if ($notifiable->push_subscriptions_exists ?? $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    /**
     * The release reminder shown by the user's browsers.
     *
     * @param string      $body
     * @param string      $tag
     * @param string      $url
     * @param string|null $imageURL
     *
     * @return WebPushMessage
     */
    protected function releaseReminder(string $body, string $tag, string $url, ?string $imageURL): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(__('New Episode'))
            ->body($body)
            ->icon($imageURL ?? asset('images/static/icon/app_icon.webp'))
            ->tag($tag)
            ->data(['url' => $url])
            ->options(['TTL' => self::RELEASE_REMINDER_TTL]);
    }
}
