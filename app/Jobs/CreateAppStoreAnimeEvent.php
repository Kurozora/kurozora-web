<?php

namespace App\Jobs;

use App\Exceptions\AppStoreConnectException;
use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Services\AppStoreAnimeEventService;
use App\Services\AppStoreConnectService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CreateAppStoreAnimeEvent implements ShouldQueue
{
    use Queueable;

    /**
     * The longest reference name App Store Connect accepts.
     *
     * @var int
     */
    const int REFERENCE_NAME_LIMIT = 64;

    /**
     * The most days an event can run.
     *
     * @var int
     */
    const int MAX_EVENT_DAYS = 31;

    /**
     * The most days an event can publish before it starts.
     *
     * @var int
     */
    const int MAX_PUBLISH_LEAD_DAYS = 14;

    /**
     * The badges Apple draws on event cards.
     *
     * @var string[]
     */
    const array BADGES = ['PREMIERE', 'NEW_SEASON', 'SPECIAL_EVENT', 'MAJOR_UPDATE', 'LIVE_EVENT', 'CHALLENGE', 'COMPETITION'];

    /**
     * The locales an event can be written in.
     *
     * @var string[]
     */
    const array LOCALES = ['en-US', 'ja', 'pt-BR', 'es-MX', 'es-ES', 'ar-SA'];

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 1;

    /**
     * The ID of the anime the event is about.
     *
     * @var int
     */
    protected int $animeID;

    /**
     * The values of the event.
     *
     * @var array
     */
    protected array $values;

    /**
     * The ID of the person who asked for the event.
     *
     * @var int|null
     */
    protected ?int $userID;

    /**
     * Create a new job instance.
     *
     * @param int      $animeID
     * @param array    $values
     * @param int|null $userID
     */
    public function __construct(int $animeID, array $values, ?int $userID)
    {
        $this->animeID = $animeID;
        $this->values = $values;
        $this->userID = $userID;
    }

    /**
     * Execute the job.
     *
     * @param AppStoreConnectService    $connect
     * @param AppStoreAnimeEventService $events
     *
     * @return void
     * @throws Throwable
     */
    public function handle(AppStoreConnectService $connect, AppStoreAnimeEventService $events): void
    {
        $anime = Anime::withoutGlobalScopes()->findOrFail($this->animeID);

        try {
            $this->create($anime, $connect, $events);
        } catch (Throwable $exception) {
            Log::error('Creating an App Store event failed.', [
                'anime_id' => $anime->id,
                'error' => $exception instanceof AppStoreConnectException ? ($exception->detail ?? $exception->getMessage()) : $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * Create the event in App Store Connect and keep a copy of it.
     *
     * @param Anime                     $anime
     * @param AppStoreConnectService    $connect
     * @param AppStoreAnimeEventService $events
     *
     * @return void
     */
    private function create(Anime $anime, AppStoreConnectService $connect, AppStoreAnimeEventService $events): void
    {
        $badge = $this->values['badge'];
        $locales = $this->values['locales'];
        $deepLink = filled($this->values['deep_link'] ?? null) ? $this->values['deep_link'] : $events->deepLink($anime);
        $startsAt = Carbon::parse($this->values['starts_at']);
        $endsAt = Carbon::parse($this->values['ends_at']);
        $publishesAt = Carbon::parse($this->values['publishes_at']);
        $referenceName = Str::limit(sprintf('anime-%d-%s-%s', $anime->id, strtolower($badge), now()->format('Y-m-d')), self::REFERENCE_NAME_LIMIT, '');
        $copies = $events->copies($anime, $locales);
        $copies[AppStoreAnimeEventService::PRIMARY_LOCALE] = [
            'name' => $events->fit((string) $this->values['name'], AppStoreAnimeEventService::COPY_LIMITS['name']),
            'short' => $events->fit((string) $this->values['short_description'], AppStoreAnimeEventService::COPY_LIMITS['short']),
            'long' => $events->fit((string) $this->values['long_description'], AppStoreAnimeEventService::COPY_LIMITS['long']),
        ];

        [$cardPath, $detailsPath] = $events->renderArt($anime);

        $event = $connect->createAppEvent([
            'referenceName' => $referenceName,
            'badge' => $badge,
            'deepLink' => $deepLink,
            'purchaseRequirement' => ($this->values['is_purchase_required'] ?? false) ? 'IN_APP_PURCHASE' : 'NO_COST_ASSOCIATED',
            'primaryLocale' => AppStoreAnimeEventService::PRIMARY_LOCALE,
            'priority' => $this->values['priority'],
            'purpose' => 'APPROPRIATE_FOR_ALL_USERS',
            'territorySchedules' => [
                [
                    'territories' => $connect->listTerritoryIds(),
                    'publishStart' => $publishesAt->toIso8601ZuluString(),
                    'eventStart' => $startsAt->toIso8601ZuluString(),
                    'eventEnd' => $endsAt->toIso8601ZuluString(),
                ],
            ],
        ]);
        $eventID = $event['id'] ?? null;

        if (empty($eventID)) {
            throw new RuntimeException('App Store Connect returned no event id.');
        }

        foreach ($copies as $locale => $copy) {
            $localization = $connect->createAppEventLocalization($eventID, $locale, $copy['name'], $copy['short'], $copy['long']);
            $localizationID = $localization['id'] ?? null;

            if (empty($localizationID)) {
                throw new RuntimeException(sprintf('App Store Connect returned no localization id for %s.', $locale));
            }

            $connect->uploadAppEventScreenshot($localizationID, 'EVENT_CARD', $cardPath);
            $connect->uploadAppEventScreenshot($localizationID, 'EVENT_DETAILS_PAGE', $detailsPath);
        }

        $isSubmitted = (bool) ($this->values['is_submitted'] ?? false);
        $isQueued = $isSubmitted && !$connect->submitAppEvent($eventID);

        AppStoreEvent::create([
            'asc_event_id' => $eventID,
            'reference_name' => $referenceName,
            'badge' => $badge,
            'model_type' => $anime->getMorphClass(),
            'model_id' => $anime->id,
            'deep_link' => $deepLink,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'publishes_at' => $publishesAt,
            'locales' => array_keys($copies),
            'state' => match (true) {
                $isQueued => 'QUEUED',
                $isSubmitted => 'WAITING_FOR_REVIEW',
                default => 'DRAFT',
            },
            'submitted_at' => $isSubmitted && !$isQueued ? now() : null,
            'created_by' => $this->userID,
        ]);
    }
}
