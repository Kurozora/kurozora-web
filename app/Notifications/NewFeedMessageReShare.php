<?php

namespace App\Notifications;

use App\Enums\MediaCollection;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;

class NewFeedMessageReShare extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable;

    /**
     * The message that was replied to.
     *
     * @var Post $post
     */
    private Post $post;

    /**
     * Create a new notification instance.
     *
     * @param Post $post
     */
    public function __construct(Post $post)
    {
        $this->post = $post;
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

        return !$notifiable->hasBlocked($this->post->user) && !$notifiable->silences($this->post);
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
            'userID' => (string) $this->post->user->id,
            'username' => $this->post->user->username,
            'profileImageURL' => $this->post->user->getFirstMediaFullUrl(MediaCollection::Profile()),
            'feedMessageID' => (string) $this->post->id,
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
            'userID' => (string) $this->post->user->id,
            'username' => $this->post->user->username,
            'profileImageURL' => $this->post->user->getFirstMediaFullUrl(MediaCollection::Profile()),
            'postID' => (string) $this->post->id,
            // Read by app versions up to 1.16.0.
            'feedMessageID' => (string) $this->post->id,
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
        $username = $this->post->user->username;
        $isQuote = trim((string) $this->post->content) !== '';

        return ApnMessage::create()
            ->title($isQuote ? $username . ' quoted your post' : $username . ' reposted your post')
            ->badge($notifiable->unreadNotifications()->count())
            ->body($isQuote ? $this->post->notificationBody($notifiable) : '')
            ->custom([
                'notification_id' => $this->id,
                'path' => 'feed/' . $this->post->id,
            ]);
    }
}
