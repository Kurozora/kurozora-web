<?php

namespace App\Notifications;

use App\Notifications\Concerns\BroadcastsAsNotification;
use App\Notifications\Concerns\SendsReleaseReminders;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

class NewEpisode extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable,
        SendsReleaseReminders;

    /**
     * The public id of the episode that aired.
     *
     * @var string $episodePublicID
     */
    private string $episodePublicID;

    /**
     * The number of the episode that aired.
     *
     * @var int $episodeNumber
     */
    private int $episodeNumber;

    /**
     * The slug of the anime the episode belongs to.
     *
     * @var string $animeSlug
     */
    private string $animeSlug;

    /**
     * The anime's title per locale, keyed by locale code.
     *
     * @var array $animeTitles
     */
    private array $animeTitles;

    /**
     * The anime's title to fall back to when no localized title exists.
     *
     * @var string $fallbackTitle
     */
    private string $fallbackTitle;

    /**
     * The poster image url of the anime the episode belongs to.
     *
     * @var string|null $posterImageURL
     */
    private ?string $posterImageURL;

    /**
     * The banner image url of the episode.
     *
     * @var string|null $bannerImageURL
     */
    private ?string $bannerImageURL = null;

    /**
     * Create a new notification instance.
     *
     * @param string      $episodePublicID
     * @param int         $episodeNumber
     * @param string      $animeSlug
     * @param array       $animeTitles
     * @param string      $fallbackTitle
     * @param string|null $posterImageURL
     * @param string|null $bannerImageURL
     */
    public function __construct(string $episodePublicID, int $episodeNumber, string $animeSlug, array $animeTitles, string $fallbackTitle, ?string $posterImageURL, ?string $bannerImageURL)
    {
        $this->episodePublicID = $episodePublicID;
        $this->episodeNumber = $episodeNumber;
        $this->animeSlug = $animeSlug;
        $this->animeTitles = $animeTitles;
        $this->fallbackTitle = $fallbackTitle;
        $this->posterImageURL = $posterImageURL;
        $this->bannerImageURL = $bannerImageURL;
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
        return $this->releaseReminder(
            __('Episode :number of :title is out now.', [
                'number' => $this->episodeNumber,
                'title' => $this->resolvedTitle(),
            ]),
            'episode-' . $this->episodePublicID,
            route('episodes.details', $this->episodePublicID),
            $this->bannerImageURL
        );
    }

    /**
     * The representation shared by the database and broadcast channels.
     *
     * @return array
     */
    private function payload(): array
    {
        return [
            'episodeID' => $this->episodePublicID,
            'number' => $this->episodeNumber,
            'animeSlug' => $this->animeSlug,
            'animeTitle' => $this->resolvedTitle(),
            'posterImageURL' => $this->posterImageURL,
        ];
    }

    /**
     * The anime title in the recipient's locale, falling back as needed.
     *
     * @return string
     */
    private function resolvedTitle(): string
    {
        return $this->animeTitles[app()->getLocale()]
            ?? $this->animeTitles[config('app.fallback_locale')]
            ?? $this->fallbackTitle;
    }
}
