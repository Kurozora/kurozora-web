<?php

namespace App\Notifications;

use App\Enums\MediaCollection;
use App\Models\FeedMessage;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;

class NewFeedMessageReply extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable;

    /**
     * The message that was replied to.
     *
     * @var FeedMessage $feedMessage
     */
    private FeedMessage $feedMessage;

    /**
     * Create a new notification instance.
     *
     * @param FeedMessage $feedMessage
     */
    public function __construct(FeedMessage $feedMessage)
    {
        $this->feedMessage = $feedMessage;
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
        return ['database', 'broadcast', ApnChannel::class];
    }

    /**
     * Suppress delivery if the notifiable user has blocked or muted the message.
     *
     * @param mixed  $notifiable
     * @param string $channel
     *
     * @return bool
     */
    public function shouldSend(mixed $notifiable, string $channel): bool
    {
        if (!($notifiable instanceof User)) {
            return true;
        }

        return !$notifiable->hasBlocked($this->feedMessage->user) && !$notifiable->silences($this->feedMessage);
    }

    /**
     * Get the database representation of the notification.
     *
     * @param mixed $notifiable
     *
     * @return array
     */
    public function toDatabase(mixed $notifiable): array
    {
        return [
            'userID' => (string) $this->feedMessage->user->id,
            'username' => $this->feedMessage->user->username,
            'profileImageURL' => $this->feedMessage->user->getFirstMediaFullUrl(MediaCollection::Profile()),
            'feedMessageID' => (string) $this->feedMessage->id,
        ];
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
            'userID' => (string) $this->feedMessage->user->id,
            'username' => $this->feedMessage->user->username,
            'profileImageURL' => $this->feedMessage->user->getFirstMediaFullUrl(MediaCollection::Profile()),
            'feedMessageID' => (string) $this->feedMessage->id,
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
            ->title($this->feedMessage->user->username . ' Replied to Your Message')
            ->badge($notifiable->unreadNotifications()->count())
            ->body($this->feedMessage->content)
            ->custom([
                'notification_id' => $this->id,
                'path' => 'feed/' . $this->feedMessage->id,
            ]);
    }
}
