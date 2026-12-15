<?php

namespace App\Notifications;

use App\Models\Notification as KNotification;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;

class ContributionReviewed extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable;

    /**
     * What happened to the changes, as a `ContributionReviewOutcome` value.
     *
     * @var int $outcome
     */
    private int $outcome;

    /**
     * The title of the anime the changes were made to.
     *
     * @var string $title
     */
    private string $title;

    /**
     * The number of changes the notification is about.
     *
     * @var int $changeCount
     */
    private int $changeCount;

    /**
     * The reviewer's reason, when the changes were rejected.
     *
     * @var string|null $reason
     */
    private ?string $reason;

    /**
     * Create a new notification instance.
     *
     * @param int         $outcome
     * @param string      $title
     * @param int         $changeCount
     * @param string|null $reason
     */
    public function __construct(int $outcome, string $title, int $changeCount, ?string $reason = null)
    {
        $this->outcome = $outcome;
        $this->title = $title;
        $this->changeCount = $changeCount;
        $this->reason = $reason;
        $this->afterCommit();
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
     * Get the database representation of the notification.
     *
     * @param mixed $notifiable
     *
     * @return array
     */
    public function toDatabase(mixed $notifiable): array
    {
        return $this->payload();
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
        return new BroadcastMessage($this->payload());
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
        $notification = new KNotification([
            'type' => static::class,
            'data' => $this->payload(),
        ]);

        return ApnMessage::create()
            ->title(__('Contributions'))
            ->badge($notifiable->unreadNotifications()->count())
            ->body($notification->description)
            ->custom([
                'notification_id' => $this->id,
            ]);
    }

    /**
     * Returns the payload shared between the database and broadcast channels.
     *
     * @return array
     */
    private function payload(): array
    {
        return [
            'outcome' => $this->outcome,
            'title' => $this->title,
            'changeCount' => $this->changeCount,
            'reason' => $this->reason,
        ];
    }
}
