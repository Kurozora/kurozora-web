<?php

namespace App\Notifications;

use App\Enums\MediaCollection;
use App\Models\LiveAction;
use App\Notifications\Concerns\BroadcastsAsNotification;
use App\Notifications\Concerns\SendsReleaseReminders;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

class NewLiveActionEpisode extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable,
        SendsReleaseReminders;

    /**
     * The id of the live action.
     *
     * @var string $liveActionID
     */
    private string $liveActionID;

    /**
     * The slug of the live action.
     *
     * @var string $liveActionSlug
     */
    private string $liveActionSlug;

    /**
     * The live action's titles keyed by locale code.
     *
     * @var array $liveActionTitles
     */
    private array $liveActionTitles;

    /**
     * The live action's title to fall back to when no localized title exists.
     *
     * @var string $fallbackTitle
     */
    private string $fallbackTitle;

    /**
     * The poster image url of the live action.
     *
     * @var string|null $posterImageURL
     */
    private ?string $posterImageURL;

    /**
     * Whether the live action premieres with this release.
     *
     * @var bool $isPremiere
     */
    private bool $isPremiere;

    /**
     * Create a new notification instance.
     *
     * @param LiveAction $liveAction
     * @param bool       $isPremiere
     */
    public function __construct(LiveAction $liveAction, bool $isPremiere)
    {
        $this->liveActionID = (string) $liveAction->id;
        $this->liveActionSlug = $liveAction->slug;
        $this->liveActionTitles = $liveAction->translations()
            ->whereNotNull('title')
            ->pluck('title', 'locale')
            ->all();
        $this->fallbackTitle = $liveAction->original_title;
        $this->posterImageURL = $liveAction->getFirstMediaFullUrl(MediaCollection::Poster());
        $this->isPremiere = $isPremiere;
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
        return $this->releaseChannels($notifiable);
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
     * Get the web push representation of the notification.
     *
     * @param mixed $notifiable
     *
     * @return WebPushMessage
     */
    public function toWebPush(mixed $notifiable): WebPushMessage
    {
        $title = $this->resolvedTitle();

        $message = $this->releaseReminder(
            $this->isPremiere
                ? __(':title premieres today.', ['title' => $title])
                : __('A new episode of :title airs today.', ['title' => $title]),
            'live-action-' . $this->liveActionSlug,
            route('live-action.details', $this->liveActionSlug),
            $this->posterImageURL
        );

        return $this->isPremiere ? $message->title($title) : $message;
    }

    /**
     * The representation shared by the database and broadcast channels.
     *
     * @return array
     */
    private function payload(): array
    {
        return [
            'liveActionID' => $this->liveActionID,
            'liveActionSlug' => $this->liveActionSlug,
            'liveActionTitle' => $this->resolvedTitle(),
            'isPremiere' => $this->isPremiere,
            'posterImageURL' => $this->posterImageURL,
        ];
    }

    /**
     * The live action title in the recipient's locale.
     *
     * @return string
     */
    private function resolvedTitle(): string
    {
        return $this->liveActionTitles[app()->getLocale()]
            ?? $this->liveActionTitles[config('app.fallback_locale')]
            ?? $this->fallbackTitle;
    }
}
