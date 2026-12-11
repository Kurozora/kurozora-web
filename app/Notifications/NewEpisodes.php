<?php

namespace App\Notifications;

use App\Notifications\Concerns\BroadcastsAsNotification;
use App\Notifications\Concerns\SendsReleaseReminders;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

class NewEpisodes extends Notification implements ShouldQueue
{
    use BroadcastsAsNotification,
        Queueable,
        SendsReleaseReminders;

    /**
     * The slug of the anime the episodes belong to.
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
     * The poster image url of the anime the episodes belong to.
     *
     * @var string|null $posterImageURL
     */
    private ?string $posterImageURL;

    /**
     * The banner image url of the earliest episode.
     *
     * @var string|null $bannerImageURL
     */
    private ?string $bannerImageURL = null;

    /**
     * The aired episodes, each as an `episodeID` and `number` pair.
     *
     * @var array $episodes
     */
    private array $episodes;

    /**
     * Create a new notification instance.
     *
     * @param string      $animeSlug
     * @param array       $animeTitles
     * @param string      $fallbackTitle
     * @param string|null $posterImageURL
     * @param string|null $bannerImageURL
     * @param array       $episodes
     */
    public function __construct(string $animeSlug, array $animeTitles, string $fallbackTitle, ?string $posterImageURL, ?string $bannerImageURL, array $episodes)
    {
        $this->animeSlug = $animeSlug;
        $this->animeTitles = $animeTitles;
        $this->fallbackTitle = $fallbackTitle;
        $this->posterImageURL = $posterImageURL;
        $this->bannerImageURL = $bannerImageURL;
        $this->episodes = $episodes;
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
        $count = count($this->episodes);
        $episodeID = $this->episodes[0]['episodeID'];

        return $this->releaseReminder(
            trans_choice('{1} :count new episode of :title is out now.|[2,*] :count new episodes of :title are out now.', $count, [
                'count' => $count,
                'title' => $this->resolvedTitle(),
            ]),
            'episode-' . $episodeID,
            route('episodes.details', $episodeID),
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
            'animeSlug' => $this->animeSlug,
            'animeTitle' => $this->resolvedTitle(),
            'posterImageURL' => $this->posterImageURL,
            'episodes' => $this->episodes,
            'count' => count($this->episodes),
            // The earliest episode of the batch is the one a tap opens.
            'episodeID' => $this->episodes[0]['episodeID'] ?? null,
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
