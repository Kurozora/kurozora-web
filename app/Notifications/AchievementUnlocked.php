<?php

namespace App\Notifications;

use App\Enums\MediaCollection;
use App\Models\Achievement;
use App\Models\User;
use App\Notifications\Concerns\BroadcastsAsNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Apn\ApnChannel;
use NotificationChannels\Apn\ApnMessage;

class AchievementUnlocked extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable;

    /**
     * The achievement the user unlocked.
     *
     * @var Achievement $achievement
     */
    private Achievement $achievement;

    /**
     * Create a new notification instance.
     *
     * @param Achievement $achievement
     */
    public function __construct(Achievement $achievement)
    {
        $this->achievement = $achievement;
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
        return [
            'achievementID' => (string) $this->achievement->id,
            'name' => $this->achievement->name,
            'description' => $this->achievement->description,
            'symbolURL' => $this->achievement->getFirstMediaFullUrl(MediaCollection::Symbol()),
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
            'achievementID' => (string) $this->achievement->id,
            'name' => $this->achievement->name,
            'description' => $this->achievement->description,
            'symbolURL' => $this->achievement->getFirstMediaFullUrl(MediaCollection::Symbol()),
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
            ->title(__('Achievement Unlocked!'))
            ->badge($notifiable->unreadNotifications()->count())
            ->body($this->achievement->name)
            ->custom([
                'notification_id' => $this->id,
                'path' => 'achievements/' . $this->achievement->id,
            ]);
    }
}
