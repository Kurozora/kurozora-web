<?php

namespace App\Console\Commands\Generators;

use App\Models\Anime;
use App\Models\AppStoreEvent;
use App\Services\AnimePremiereRanking;
use App\Services\AppStoreAnimeEventService;
use App\Services\AppStoreConnectService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use Throwable;

class GeneratePremiereAppStoreEvents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:premiere_app_store_events
                            {--submit : Submit new and queued events to App Review}
                            {--dry-run : Render the artwork and print the picks without calling App Store Connect}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create App Store in-app events for the biggest upcoming anime premieres';

    /**
     * The number of premieres promoted per season.
     *
     * @var int
     */
    const int PREMIERES_PER_SEASON = 5;

    /**
     * The days before the season's start from which a premiere counts toward the season.
     *
     * @var int
     */
    const int EARLY_PREMIERE_DAYS = 7;

    /**
     * The fewest days before a premiere at which its event is still created.
     *
     * @var int
     */
    const int MINIMUM_LEAD_DAYS = 3;

    /**
     * The most days before a premiere at which its event is created.
     *
     * @var int
     */
    const int MAXIMUM_LEAD_DAYS = 45;

    /**
     * The days Apple may show an event before it starts.
     *
     * @var int
     */
    const int PUBLISH_LEAD_DAYS = 14;

    /**
     * The days an event runs after the premiere.
     *
     * @var int
     */
    const int EVENT_DAYS = 30;

    /**
     * The most events kept in App Store Connect at once.
     *
     * @var int
     */
    const int MAXIMUM_ACTIVE_EVENTS = 10;

    /**
     * The event states that no longer count toward Apple's limits.
     *
     * @var array
     */
    const array INACTIVE_EVENT_STATES = ['REJECTED', 'PAST', 'ARCHIVED'];

    /**
     * The ranking that picks each season's premieres.
     *
     * @var AnimePremiereRanking
     */
    protected AnimePremiereRanking $ranking;

    /**
     * The builder of each premiere's copy and artwork.
     *
     * @var AppStoreAnimeEventService
     */
    protected AppStoreAnimeEventService $events;

    /**
     * Execute the console command.
     *
     * @param AnimePremiereRanking $ranking
     * @param AppStoreAnimeEventService $events
     *
     * @return int
     */
    public function handle(AnimePremiereRanking $ranking, AppStoreAnimeEventService $events): int
    {
        $this->ranking = $ranking;
        $this->events = $events;
        $picks = $this->upcomingPremieres();

        if ($this->option('dry-run')) {
            foreach ($picks as $anime) {
                [$cardPath, $detailsPath] = $this->events->renderArt($anime);
                $this->line(sprintf('%d %s, %s', $anime->id, $this->ranking->title($anime), $this->ranking->premiereDate($anime)->toDayDateTimeString()));
                $this->line('  ' . implode(' | ', array_column($this->events->copies($anime), 'name')));
                $this->line('  ' . $cardPath);
                $this->line('  ' . $detailsPath);
            }

            return Command::SUCCESS;
        }

        try {
            $connect = app(AppStoreConnectService::class);
            $existing = collect($connect->listAppEvents());
        } catch (Throwable $e) {
            $this->error('App Store Connect could not be read. ' . $e->getMessage());
            logger()->error('The premiere App Store events could not read App Store Connect.', ['error' => $e->getMessage()]);
            return Command::FAILURE;
        }

        $active = $existing->reject(fn (array $event): bool => in_array($event['attributes']['eventState'] ?? null, self::INACTIVE_EVENT_STATES, true));
        $promoted = $existing->pluck('attributes.deepLink')->filter()->all();
        $recorded = AppStoreEvent::where('model_type', (new Anime)->getMorphClass())->pluck('model_id')->all();
        $capacity = max(0, self::MAXIMUM_ACTIVE_EVENTS - $active->count());
        $created = 0;

        foreach ($picks as $anime) {
            if (in_array($this->events->deepLink($anime), $promoted, true) || in_array($anime->id, $recorded)) {
                continue;
            }

            if ($created >= $capacity) {
                $this->warn(sprintf('App Store Connect holds %d active events, so %s waits for a free slot.', $active->count() + $created, $this->ranking->title($anime)));
                break;
            }

            if ($this->createEvent($connect, $anime)) {
                $created++;
            }
        }

        if ($this->option('submit')) {
            $this->submitQueued($connect);
        }

        $this->info(sprintf('Created %d premiere event(s).', $created));

        return Command::SUCCESS;
    }

    /**
     * The best premieres of the seasons in the lead window that premiere inside it.
     *
     * @return Collection
     */
    protected function upcomingPremieres(): Collection
    {
        $from = now()->addDays(self::MINIMUM_LEAD_DAYS);
        $until = now()->addDays(self::MAXIMUM_LEAD_DAYS);
        $seasons = collect([$from, $until])
            ->map(fn (Carbon $date): Carbon => $date->copy()->addDays(self::EARLY_PREMIERE_DAYS)->utc()->startOfQuarter())
            ->unique(fn (Carbon $start): string => $start->toDateString());

        $premieres = $seasons
            ->flatMap(fn (Carbon $start): array => $this->ranking->top(
                $start->copy()->subDays(self::EARLY_PREMIERE_DAYS),
                $start->copy()->addQuarter()->subDays(self::EARLY_PREMIERE_DAYS),
                self::PREMIERES_PER_SEASON
            )->all())
            ->filter(fn (Anime $anime): bool => $this->ranking->premiereDate($anime)->between($from, $until))
            ->unique('id')
            ->sortBy(fn (Anime $anime): int => $this->ranking->premiereDate($anime)->timestamp);

        return Collection::make($premieres->values()->all());
    }

    /**
     * Create one premiere's event with its copy and artwork.
     *
     * @param AppStoreConnectService $connect
     * @param Anime $anime
     *
     * @return bool
     */
    protected function createEvent(AppStoreConnectService $connect, Anime $anime): bool
    {
        $startsAt = $this->ranking->premiereDate($anime);
        $endsAt = $startsAt->copy()->addDays(self::EVENT_DAYS);
        $publishesAt = $startsAt->copy()->subDays(self::PUBLISH_LEAD_DAYS)->max(now()->addDay()->startOfHour());
        $referenceName = sprintf('app.kurozora.tracker.event.anime%d', $anime->id);
        $copies = $this->events->copies($anime);
        $eventId = null;

        try {
            [$cardPath, $detailsPath] = $this->events->renderArt($anime);

            $event = $connect->createAppEvent([
                'referenceName' => $referenceName,
                'badge' => 'PREMIERE',
                'deepLink' => $this->events->deepLink($anime),
                'purchaseRequirement' => 'NO_COST_ASSOCIATED',
                'primaryLocale' => AppStoreAnimeEventService::PRIMARY_LOCALE,
                'priority' => 'NORMAL',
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

            $eventId = $event['id'] ?? null;

            if (empty($eventId)) {
                throw new RuntimeException('App Store Connect returned no event id.');
            }

            foreach ($copies as $locale => $copy) {
                $localization = $connect->createAppEventLocalization($eventId, $locale, $copy['name'], $copy['short'], $copy['long']);
                $localizationId = $localization['id'] ?? null;

                if (empty($localizationId)) {
                    throw new RuntimeException(sprintf('App Store Connect returned no %s localization id.', $locale));
                }

                $connect->uploadAppEventScreenshot($localizationId, 'EVENT_CARD', $cardPath);
                $connect->uploadAppEventScreenshot($localizationId, 'EVENT_DETAILS_PAGE', $detailsPath);
            }
        } catch (Throwable $e) {
            $message = $eventId === null
                ? sprintf('The premiere event of anime %d could not be created. %s', $anime->id, $e->getMessage())
                : sprintf('The premiere event %s of anime %d was created but is incomplete. %s', $eventId, $anime->id, $e->getMessage());

            $this->error($message);
            logger()->error($message);
            return false;
        }

        AppStoreEvent::create([
            'asc_event_id' => $eventId,
            'reference_name' => $referenceName,
            'badge' => 'PREMIERE',
            'model_type' => $anime->getMorphClass(),
            'model_id' => $anime->id,
            'deep_link' => $this->events->deepLink($anime),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'publishes_at' => $publishesAt,
            'locales' => array_keys($copies),
            'state' => $this->option('submit') ? 'QUEUED' : 'DRAFT',
        ]);

        $this->info(sprintf('Created the premiere event of %s as %s. It publishes on %s.', $copies[AppStoreAnimeEventService::PRIMARY_LOCALE]['name'], $eventId, $publishesAt->toFormattedDayDateString()));
        $this->linkNomination($connect, $eventId, $startsAt);

        return true;
    }

    /**
     * Link a premiere's event to the nomination of the season it opens.
     *
     * @param AppStoreConnectService $connect
     * @param string $eventId
     * @param Carbon $startsAt
     *
     * @return void
     */
    protected function linkNomination(AppStoreConnectService $connect, string $eventId, Carbon $startsAt): void
    {
        $seasonDate = $startsAt->copy()->addDays(self::EARLY_PREMIERE_DAYS);
        $name = sprintf(GenerateSeasonalAppStoreEvent::NOMINATION_NAME, season_of_year($seasonDate)->key, $seasonDate->year);

        try {
            if ($connect->addEventToNomination($name, $eventId)) {
                $this->info(sprintf('Linked it to the %s nomination.', $name));
            } else {
                $this->warn(sprintf('There is no %s nomination to link it to.', $name));
            }
        } catch (Throwable $e) {
            $message = sprintf('The premiere event %s could not be linked to the %s nomination. %s', $eventId, $name, $e->getMessage());
            $this->warn($message);
            logger()->warning($message);
        }
    }

    /**
     * Submit every queued event to App Review together.
     *
     * @param AppStoreConnectService $connect
     *
     * @return void
     */
    protected function submitQueued(AppStoreConnectService $connect): void
    {
        $queued = AppStoreEvent::where('state', 'QUEUED')
            ->whereNotNull('asc_event_id')
            ->get();

        if ($queued->isEmpty()) {
            return;
        }

        try {
            $submitted = $connect->submitAppEvents($queued->pluck('asc_event_id')->all());
        } catch (Throwable $e) {
            $this->error('The queued App Store events could not be submitted. ' . $e->getMessage());
            logger()->error('The queued App Store events could not be submitted.', ['error' => $e->getMessage()]);
            return;
        }

        if (!$submitted) {
            $this->warn(sprintf('App Review holds its limit of submissions, so %d event(s) stay queued.', $queued->count()));
            return;
        }

        AppStoreEvent::whereKey($queued->modelKeys())->update([
            'state' => 'WAITING_FOR_REVIEW',
            'submitted_at' => now(),
        ]);

        $this->info(sprintf('Submitted %d event(s) to App Review.', $queued->count()));
    }
}
