<?php

namespace App\Notifications;

use App\Models\Notification as StoredNotification;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;
use NotificationChannels\Apn\ApnMessageInterruptionLevel;

class NewFeedMessageLike extends Notification
{
    use BroadcastsAsNotification;

    /**
     * The stored notification the like was added to.
     *
     * @var StoredNotification $storedNotification
     */
    private StoredNotification $storedNotification;

    /**
     * Whether the notification should light up the screen.
     *
     * @var bool $isNews
     */
    private bool $isNews;

    /**
     * Create a new notification instance.
     *
     * @param StoredNotification $storedNotification
     * @param bool               $isNews
     */
    public function __construct(StoredNotification $storedNotification, bool $isNews)
    {
        $this->id = $storedNotification->id;
        $this->storedNotification = $storedNotification;
        $this->isNews = $isNews;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     *
     * @return array
     */
    public function via(mixed $notifiable): array
    {
        return ['broadcast', ApnChannel::class];
    }

    /**
     * Get the broadcast representation of the notification.
     *
     * @param mixed $notifiable
     *
     * @return BroadcastMessage
     */
    public function toBroadcast(mixed $notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            ...Arr::only($this->storedNotification->data, ['userID', 'username', 'profileImageURL', 'feedMessageID']),
            'postID' => $this->storedNotification->getData('feedMessageID'),
        ]);
    }

    /**
     * Get the APN representation of the notification.
     *
     * @param User $notifiable
     *
     * @return ApnMessage
     */
    public function toApn(User $notifiable): ApnMessage
    {
        return ApnMessage::create()
            ->title($this->storedNotification->description)
            ->badge($notifiable->unreadNotifications()->count())
            ->body((string) $this->storedNotification->getData('excerpt'))
            ->collapseId($this->id)
            ->interruptionLevel($this->isNews ? ApnMessageInterruptionLevel::Active : ApnMessageInterruptionLevel::Passive)
            ->custom([
                'notification_id' => $this->id,
                'path' => 'feed/' . $this->storedNotification->getData('feedMessageID'),
            ]);
    }
}
