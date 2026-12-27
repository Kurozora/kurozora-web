<?php
namespace App\Notifications;

use App\Models\Comment;
use App\Models\FeedMessage;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;

class NewUserMention extends Notification
{
    use BroadcastsAsNotification,
        Queueable;

    /**
     * The model instance.
     *
     * @var Comment|FeedMessage $model
     */
    public Comment|FeedMessage $model;

    /**
     * Create a new notification instance.
     *
     * @param Comment|FeedMessage $model
     */
    public function __construct(Comment|FeedMessage $model)
    {
        $this->model = $model;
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
     * Suppresses delivery when block-related conditions apply.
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

        $actor = $this->model->user;

        if ($actor instanceof User && ($notifiable->hasBlocked($actor) || $notifiable->hasMuted($actor))) {
            return false;
        }

        if ($this->model instanceof FeedMessage) {
            if ($notifiable->silences($this->model)) {
                return false;
            }

            $rootAuthor = $this->resolveRootAuthor($this->model);

            if ($rootAuthor instanceof User
                && $actor instanceof User
                && $rootAuthor->id !== $actor->id
                && $notifiable->hasBlocked($rootAuthor)
            ) {
                return $notifiable->isFollowing($actor);
            }
        }

        return true;
    }

    /**
     * Walks the parent chain and returns the author of the root message.
     *
     * @param FeedMessage $feedMessage
     *
     * @return User|null
     */
    private function resolveRootAuthor(FeedMessage $feedMessage): ?User
    {
        $current = $feedMessage;

        while ($current->parent_feed_message_id !== null) {
            $parent = $current->parentMessage()->first();

            if ($parent === null) {
                break;
            }

            $current = $parent;
        }

        return $current->user;
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     *
     * @return array
     */
    public function toDatabase(mixed $notifiable): array
    {
        $modelID = $this->model->getKey();

        if ($this->model instanceof Comment) {
            $link = route('comment', $modelID);
        } else {
            $link = route('api.feed.messages.details', $modelID);
        }

        return [
            'title' => $this->model->user->username . ' mentioned you',
            'message' => $this->model->content,
            'link' => $link,
            'type' => 'mention'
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
        $modelID = $this->model->getKey();

        if ($this->model instanceof Comment) {
            $link = route('comment', $modelID);
        } else {
            $link = route('api.feed.messages.details', $modelID);
        }

        return new BroadcastMessage([
            'title' => $this->model->user->username . ' mentioned you',
            'message' => $this->model->content,
            'link' => $link,
            'type' => 'mention',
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
        $customValues = ['notification_id' => $this->id];

        if ($this->model instanceof FeedMessage) {
            $customValues['path'] = 'feed/' . $this->model->getKey();
        }

        return ApnMessage::create()
            ->title($this->model->user->username . ' mentioned you')
            ->badge($notifiable->unreadNotifications()->count())
            ->body($this->model->content)
            ->custom($customValues);
    }
}
