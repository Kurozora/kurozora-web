<?php

namespace App\Support\Journal;

use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;

class JournalArrangement
{
    /**
     * The number of days without viewings after which an unfinished anime stops counting as ongoing.
     *
     * @var int
     */
    const int ONGOING_DAYS = 30;

    /**
     * The number of lane colors.
     *
     * @var int
     */
    const int COLOR_COUNT = 7;

    /**
     * The user's time zone.
     *
     * @var string $timezone
     */
    public string $timezone;

    /**
     * The current wall-clock time in the user's time zone.
     *
     * @var int $now
     */
    public int $now;

    /**
     * The days with viewings, newest first.
     *
     * @var JournalDay[] $days
     */
    public array $days = [];

    /**
     * The viewings logged without a date, one entry per anime, latest logged first.
     *
     * @var JournalEntry[] $undatedEntries
     */
    public array $undatedEntries = [];

    /**
     * The anime with dated viewings by anime id.
     *
     * @var JournalSeries[] $series
     */
    public array $series = [];

    /**
     * The day starts and sessions of the graph, newest first.
     *
     * @var array<int, JournalDay|JournalEntry> $graphRows
     */
    public array $graphRows = [];

    /**
     * The number of lanes in the graph.
     *
     * @var int $laneCount
     */
    public int $laneCount = 0;

    /**
     * The user's ratings of the watched anime by anime id.
     *
     * @var array<int, array{rating: float, hasReview: bool}> $ratings
     */
    public array $ratings = [];

    /**
     * The ids of the watched anime the user favorited.
     *
     * @var array<int, bool> $favoritedAnimeIDs
     */
    public array $favoritedAnimeIDs = [];

    /**
     * The duration of an episode in seconds by anime id.
     *
     * @var array<int, int> $episodeDurations
     */
    protected array $episodeDurations = [];

    /**
     * The graph rows each anime's lane spans by anime id.
     *
     * @var array<int, array{top: int, solidTop: int, dashedTop: ?int, bottom: int}> $laneSpans
     */
    protected array $laneSpans = [];

    /**
     * The time zone offsets in seconds by hour.
     *
     * @var array<int, int> $offsets
     */
    protected array $offsets = [];

    /**
     * The user's time zone.
     *
     * @var DateTimeZone $dateTimeZone
     */
    protected DateTimeZone $dateTimeZone;

    /**
     * Create the arrangement of the user's viewings.
     *
     * @param User   $user
     * @param string $timezone
     */
    public function __construct(User $user, string $timezone)
    {
        $this->timezone = $timezone;
        $this->dateTimeZone = new DateTimeZone($timezone);
        $this->now = $this->localTimestamp(time());

        [$viewingRows, $libraryEntries, $this->ratings, $this->favoritedAnimeIDs] = $this->rows($user);
        $viewings = $this->viewings($viewingRows);
        $this->markRewatches($viewings);

        $datedViewings = [];
        $undatedViewings = [];
        foreach ($viewings as $viewing) {
            if ($viewing->isDated()) {
                $datedViewings[] = $viewing;
            } else {
                $undatedViewings[] = $viewing;
            }
        }

        array_multisort(
            array_map(fn (JournalViewing $viewing) => $viewing->localTimestamp, $datedViewings), SORT_ASC, SORT_NUMERIC,
            array_map(fn (JournalViewing $viewing) => $viewing->animeID, $datedViewings), SORT_ASC, SORT_NUMERIC,
            array_map(fn (JournalViewing $viewing) => $viewing->seasonNumber, $datedViewings), SORT_ASC, SORT_NUMERIC,
            array_map(fn (JournalViewing $viewing) => $viewing->number, $datedViewings), SORT_ASC, SORT_NUMERIC,
            array_map(fn (JournalViewing $viewing) => $viewing->id, $datedViewings), SORT_ASC, SORT_NUMERIC,
            $datedViewings
        );

        $sessions = $this->sessions($datedViewings);
        $this->series = $this->makeSeries($sessions, $libraryEntries);

        $sessionsByDay = [];
        foreach ($sessions as $session) {
            $sessionsByDay[$session->dayKey()][] = $session;
        }

        $undatedViewingsByDay = [];
        foreach ($undatedViewings as $viewing) {
            $undatedViewingsByDay[$viewing->dayKey][] = $viewing;
        }

        $dayKeys = array_unique(array_merge(array_keys($sessionsByDay), array_keys($undatedViewingsByDay)));
        rsort($dayKeys);

        foreach ($dayKeys as $dayKey) {
            $daySessions = array_reverse($sessionsByDay[$dayKey] ?? []);
            $entries = array_merge(
                $this->entries($daySessions, $dayKey),
                self::undatedEntries($undatedViewingsByDay[$dayKey] ?? [], 'undated-' . $dayKey)
            );

            $this->days[] = new JournalDay($dayKey, CarbonImmutable::parse($dayKey, $timezone), $daySessions, $entries);
        }

        $this->undatedEntries = self::undatedEntries($undatedViewings, 'undated');

        foreach ($this->days as $day) {
            if (empty($day->sessions)) {
                continue;
            }

            $this->graphRows[] = $day;
            array_push($this->graphRows, ...$day->sessions);
        }

        $this->measureLaneSpans();
        $this->assignLanes();
        $this->assignColors();
    }

    /**
     * Returns the arrangement of the signed-in user's viewings, built once per request.
     *
     * @return self
     */
    public static function current(): self
    {
        return once(fn () => new self(auth()->user(), request()->attributes->get('formatTimezone', 'UTC')));
    }

    /**
     * Returns the given wall-clock time as a date in the user's time zone.
     *
     * @param int $localTimestamp
     *
     * @return CarbonImmutable
     */
    public function date(int $localTimestamp): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampUTC($localTimestamp)->shiftTimezone($this->timezone);
    }

    /**
     * Returns the total watch time of the given viewings in seconds.
     *
     * @param JournalViewing[] $viewings
     *
     * @return int
     */
    public function duration(array $viewings): int
    {
        $duration = 0;
        foreach ($viewings as $viewing) {
            $duration += $this->episodeDurations[$viewing->animeID] ?? 0;
        }

        return $duration;
    }

    /**
     * Returns the lanes passing through the graph row at the given index.
     *
     * @param int $index
     *
     * @return array<int, array{lane: int, colorIndex: int, top: ?string, bottom: ?string}>
     */
    public function laneSegments(int $index): array
    {
        $segments = [];

        foreach ($this->laneSpans as $animeID => $span) {
            $series = $this->series[$animeID] ?? null;

            if ($series === null || $span['top'] > $index || $index > $span['bottom']) {
                continue;
            }

            $isDashedAbove = $span['dashedTop'] !== null && $index <= $span['solidTop'];
            $isDashedBelow = $span['dashedTop'] !== null && $index < $span['solidTop'];
            $top = $span['top'] < $index ? ($isDashedAbove ? 'dashed' : 'solid') : null;
            $bottom = $index < $span['bottom'] ? ($isDashedBelow ? 'dashed' : 'solid') : null;

            if ($top === null && $bottom === null) {
                continue;
            }

            $segments[] = ['lane' => $series->lane, 'colorIndex' => $series->colorIndex, 'top' => $top, 'bottom' => $bottom];
        }

        usort($segments, fn (array $first, array $second) => $first['lane'] <=> $second['lane']);

        return $segments;
    }

    /**
     * Returns the node of the session at the given graph row.
     *
     * @param int $index
     *
     * @return array{lane: int, colorIndex: int, kind: string}|null
     */
    public function node(int $index): ?array
    {
        $session = $this->graphRows[$index] ?? null;

        if (!$session instanceof JournalEntry || !isset($this->series[$session->animeID])) {
            return null;
        }

        $series = $this->series[$session->animeID];
        $kind = match (true) {
            $session->isCompleted => 'completed',
            $session->isStarted => 'started',
            $session->isRewatch() && $series->isCompleted => 'rewatch',
            default => 'watched',
        };

        return ['lane' => $series->lane, 'colorIndex' => $series->colorIndex, 'kind' => $kind];
    }

    /**
     * Returns the rows of the timeline, latest start first.
     *
     * @return array<int, array{series: JournalSeries, viewings: JournalViewing[], watchTimestamps: int[], rewatchTimestamps: int[]}>
     */
    public function timelineRows(): array
    {
        $rows = [];

        foreach ($this->days as $day) {
            foreach ($day->sessions as $session) {
                $series = $this->series[$session->animeID] ?? null;

                if ($series === null) {
                    continue;
                }

                $rows[$session->animeID] ??= ['series' => $series, 'viewings' => [], 'watchTimestamps' => [], 'rewatchTimestamps' => []];
                array_push($rows[$session->animeID]['viewings'], ...$session->viewings);

                if ($session->isRewatch() && $series->isCompleted) {
                    $rows[$session->animeID]['rewatchTimestamps'][] = $session->startTimestamp();
                } else {
                    $rows[$session->animeID]['watchTimestamps'][] = $session->startTimestamp();
                }
            }
        }

        foreach ($rows as &$row) {
            usort($row['viewings'], fn (JournalViewing $first, JournalViewing $second) => [$first->localTimestamp, $first->numberTotal] <=> [$second->localTimestamp, $second->numberTotal]);
        }
        unset($row);

        usort($rows, fn (array $first, array $second) => [$second['series']->startTimestamp, $first['series']->animeID] <=> [$first['series']->startTimestamp, $second['series']->animeID]);

        return $rows;
    }

    /**
     * Returns the entry holding the viewings of the given timeline row.
     *
     * @param array{series: JournalSeries, viewings: JournalViewing[]} $row
     *
     * @return JournalEntry
     */
    public function timelineEntry(array $row): JournalEntry
    {
        return new JournalEntry('timeline-' . $row['series']->animeID, $row['series']->animeID, $row['viewings'], false);
    }

    /**
     * Returns the scale of a timeline of every anime.
     *
     * @return JournalTimelineScale
     */
    public function timelineScale(): JournalTimelineScale
    {
        return new JournalTimelineScale($this->series, $this->now);
    }

    /**
     * Returns the wall-clock time of the given Unix timestamp in the user's time zone.
     *
     * @param int $timestamp
     *
     * @return int
     */
    protected function localTimestamp(int $timestamp): int
    {
        $hour = intdiv($timestamp, 3600);
        $this->offsets[$hour] ??= $this->dateTimeZone->getOffset(new DateTimeImmutable('@' . ($hour * 3600)));

        return $timestamp + $this->offsets[$hour];
    }

    /**
     * Returns the rows of the user's completed viewings and of their library entries of the watched anime.
     *
     * @param User $user
     *
     * @return array{0: array<int, array>, 1: array<int, object>}
     */
    protected function rows(User $user): array
    {
        $tvRating = request()->tvRating();

        // The state version changes with every viewing and library change.
        return Cache::remember('journal:' . $user->id . ':' . $user->state_version . ':' . $tvRating, now()->addHour(), function () use ($user, $tvRating) {
            $viewingsTable = UserWatchedEpisode::TABLE_NAME;
            $viewingRows = UserWatchedEpisode::query()
                ->toBase()
                ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', $viewingsTable . '.episode_id')
                ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
                ->join(Anime::TABLE_NAME, Anime::TABLE_NAME . '.id', '=', Season::TABLE_NAME . '.anime_id')
                ->where($viewingsTable . '.user_id', '=', $user->id)
                ->whereNotNull($viewingsTable . '.completed_at')
                ->whereNull(Episode::TABLE_NAME . '.deleted_at')
                ->whereNull(Season::TABLE_NAME . '.deleted_at')
                ->whereNull(Anime::TABLE_NAME . '.deleted_at')
                ->when($tvRating > 0, fn ($query) => $query->where(Anime::TABLE_NAME . '.tv_rating_id', '<=', $tvRating))
                ->select([
                    $viewingsTable . '.id',
                    $viewingsTable . '.episode_id',
                    $viewingsTable . '.completed_at',
                    $viewingsTable . '.date_precision',
                    $viewingsTable . '.source',
                    Season::TABLE_NAME . '.anime_id',
                    Season::TABLE_NAME . '.number as season_number',
                    Episode::TABLE_NAME . '.number',
                    Episode::TABLE_NAME . '.number_total',
                    Anime::TABLE_NAME . '.duration',
                ])
                ->get()
                ->map(fn (object $row) => (array) $row)
                ->all();

            $animeIDs = array_values(array_unique(array_column($viewingRows, 'anime_id')));

            return [$viewingRows, $this->libraryEntries($user, $animeIDs), $this->ratings($user, $animeIDs), $this->favoritedAnimeIDs($user, $animeIDs)];
        });
    }

    /**
     * Returns the user's ratings of the given anime by anime id.
     *
     * @param User  $user
     * @param int[] $animeIDs
     *
     * @return array<int, array{rating: float, hasReview: bool}>
     */
    protected function ratings(User $user, array $animeIDs): array
    {
        return MediaRating::query()
            ->toBase()
            ->where('user_id', '=', $user->id)
            ->where('model_type', '=', (new Anime)->getMorphClass())
            ->whereIn('model_id', $animeIDs)
            ->get(['model_id', 'rating', 'description'])
            ->mapWithKeys(fn (object $row) => [(int) $row->model_id => ['rating' => (float) $row->rating, 'hasReview' => trim($row->description ?? '') !== '']])
            ->all();
    }

    /**
     * Returns the ids of the given anime the user favorited.
     *
     * @param User  $user
     * @param int[] $animeIDs
     *
     * @return array<int, bool>
     */
    protected function favoritedAnimeIDs(User $user, array $animeIDs): array
    {
        return UserFavorite::query()
            ->toBase()
            ->where('user_id', '=', $user->id)
            ->where('favorable_type', '=', (new Anime)->getMorphClass())
            ->whereIn('favorable_id', $animeIDs)
            ->pluck('favorable_id')
            ->mapWithKeys(fn ($animeID) => [(int) $animeID => true])
            ->all();
    }

    /**
     * Returns the viewings of the given rows.
     *
     * @param array<int, array> $rows
     *
     * @return JournalViewing[]
     */
    protected function viewings(array $rows): array
    {
        $offset = fn (int $timestamp) => $this->localTimestamp($timestamp) - $timestamp;
        $viewings = [];

        foreach ($rows as $row) {
            $this->episodeDurations[(int) $row['anime_id']] = (int) $row['duration'];
            $viewings[] = new JournalViewing((object) $row, $offset);
        }

        return $viewings;
    }

    /**
     * Marks the viewings of episodes the user watched before.
     *
     * @param JournalViewing[] $viewings
     *
     * @return void
     */
    protected function markRewatches(array $viewings): void
    {
        $viewingsByEpisode = [];
        foreach ($viewings as $viewing) {
            $viewingsByEpisode[$viewing->episodeID][] = $viewing;
        }

        foreach ($viewingsByEpisode as $episodeViewings) {
            if (count($episodeViewings) < 2) {
                continue;
            }

            // The first watch is unknown while any viewing lacks a date.
            $firstViewing = null;
            foreach ($episodeViewings as $viewing) {
                if (!$viewing->isDated()) {
                    continue 2;
                }

                if ($firstViewing === null || [$viewing->timestamp, $viewing->id] < [$firstViewing->timestamp, $firstViewing->id]) {
                    $firstViewing = $viewing;
                }
            }

            foreach ($episodeViewings as $viewing) {
                $viewing->isRewatch = $viewing !== $firstViewing;
            }
        }
    }

    /**
     * Returns the user's library entries of the given anime by anime id.
     *
     * @param User  $user
     * @param int[] $animeIDs
     *
     * @return array<int, object>
     */
    protected function libraryEntries(User $user, array $animeIDs): array
    {
        if (empty($animeIDs)) {
            return [];
        }

        return UserLibrary::query()
            ->toBase()
            ->where('user_id', '=', $user->id)
            ->where('trackable_type', '=', (new Anime)->getMorphClass())
            ->whereIn('trackable_id', $animeIDs)
            ->whereNull('deleted_at')
            ->get(['trackable_id', 'status', 'started_at', 'ended_at'])
            ->keyBy('trackable_id')
            ->map(fn (object $row) => (object) (array) $row)
            ->all();
    }

    /**
     * Groups consecutive viewings of the same anime on the same day into sessions.
     *
     * @param JournalViewing[] $viewings
     *
     * @return JournalEntry[]
     */
    protected function sessions(array $viewings): array
    {
        $groups = [];
        $lastIndex = -1;

        foreach ($viewings as $viewing) {
            $previous = $lastIndex >= 0 ? $groups[$lastIndex][count($groups[$lastIndex]) - 1] : null;

            if ($previous && $previous->animeID === $viewing->animeID && $previous->dayKey === $viewing->dayKey) {
                $groups[$lastIndex][] = $viewing;
            } else {
                $groups[] = [$viewing];
                $lastIndex++;
            }
        }

        return array_map(fn (array $viewings) => new JournalEntry('session-' . $viewings[0]->id, $viewings[0]->animeID, $viewings), $groups);
    }

    /**
     * Groups the given entries by anime.
     *
     * @param JournalEntry[] $entries
     *
     * @return array<int, JournalEntry[]>
     */
    protected function groupByAnime(array $entries): array
    {
        $groups = [];
        foreach ($entries as $entry) {
            $groups[$entry->animeID][] = $entry;
        }

        return $groups;
    }

    /**
     * Returns the entries of a day's sessions, one per anime.
     *
     * @param JournalEntry[] $sessions
     * @param string         $dayKey
     *
     * @return JournalEntry[]
     */
    protected function entries(array $sessions, string $dayKey): array
    {
        $entries = [];

        foreach ($this->groupByAnime($sessions) as $animeID => $animeSessions) {
            $animeSessions = array_reverse($animeSessions);
            $entry = new JournalEntry('entry-' . $dayKey . '-' . $animeID, $animeID, array_merge(...array_map(fn (JournalEntry $session) => $session->viewings, $animeSessions)));
            $entry->isStarted = array_any($animeSessions, fn (JournalEntry $session) => $session->isStarted);
            $entry->isCompleted = array_any($animeSessions, fn (JournalEntry $session) => $session->isCompleted);
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * Groups viewings logged without a date by anime, latest logged first.
     *
     * @param JournalViewing[] $viewings
     * @param string           $idPrefix
     *
     * @return JournalEntry[]
     */
    protected static function undatedEntries(array $viewings, string $idPrefix): array
    {
        $viewingsByAnime = [];
        foreach ($viewings as $viewing) {
            $viewingsByAnime[$viewing->animeID][] = $viewing;
        }

        $entries = [];
        foreach ($viewingsByAnime as $animeID => $animeViewings) {
            usort($animeViewings, fn (JournalViewing $first, JournalViewing $second) => [$first->numberTotal, $first->id] <=> [$second->numberTotal, $second->id]);
            $latestLoggedAt = max(array_map(fn (JournalViewing $viewing) => $viewing->timestamp, $animeViewings));

            $entries[] = ['latestLoggedAt' => $latestLoggedAt, 'entry' => new JournalEntry($idPrefix . '-' . $animeID, $animeID, $animeViewings, false)];
        }

        usort($entries, fn (array $first, array $second) => [$second['latestLoggedAt'], $first['entry']->animeID] <=> [$first['latestLoggedAt'], $second['entry']->animeID]);

        return array_column($entries, 'entry');
    }

    /**
     * Builds the anime of the given sessions and marks the sessions that start and finish each.
     *
     * @param JournalEntry[]     $sessions
     * @param array<int, object> $libraryEntries
     *
     * @return JournalSeries[]
     */
    protected function makeSeries(array $sessions, array $libraryEntries): array
    {
        $series = [];
        $ongoingSince = $this->now - self::ONGOING_DAYS * 86400;
        $parse = fn (?string $value) => $value === null ? null : $this->localTimestamp(strtotime($value . ' UTC'));

        foreach ($this->groupByAnime($sessions) as $animeID => $animeSessions) {
            $libraryEntry = $libraryEntries[$animeID] ?? null;
            $firstWatchSessions = array_values(array_filter($animeSessions, fn (JournalEntry $session) => !$session->isRewatch()));
            $sessionTimestamps = array_map(fn (JournalEntry $session) => $session->startTimestamp(), $animeSessions);
            $isCompleted = $libraryEntry !== null && (int) $libraryEntry->status === UserLibraryStatus::Completed;
            $earliestFirstWatch = ($firstWatchSessions[0] ?? null)?->startTimestamp() ?? min($sessionTimestamps);
            $latestFirstWatch = end($firstWatchSessions) ?: null;
            $lastActivity = max($sessionTimestamps);
            $isOngoing = !$isCompleted && $lastActivity >= $ongoingSince;
            $startedAt = $parse($libraryEntry?->started_at);

            if (!empty($firstWatchSessions)) {
                $firstWatchSessions[0]->isStarted = true;

                if ($isCompleted) {
                    $latestFirstWatch->isCompleted = true;
                }
            }

            $series[$animeID] = new JournalSeries(
                $animeID,
                $startedAt !== null ? min($startedAt, $earliestFirstWatch) : $earliestFirstWatch,
                $isCompleted ? ($latestFirstWatch?->startTimestamp() ?? $parse($libraryEntry?->ended_at)) : ($isOngoing ? null : $lastActivity),
                $lastActivity,
                $isCompleted,
                $isOngoing,
                array_sum(array_map(fn (JournalEntry $session) => count($session->viewings), $firstWatchSessions))
            );
        }

        return $series;
    }

    /**
     * Measures where each anime's lane starts and ends in the graph rows.
     *
     * @return void
     */
    protected function measureLaneSpans(): void
    {
        $lastIndex = count($this->graphRows);
        $rowsByAnime = [];
        $startRows = [];

        foreach ($this->graphRows as $index => $row) {
            if (!$row instanceof JournalEntry) {
                continue;
            }

            $rowsByAnime[$row->animeID][] = ['index' => $index, 'isRewatch' => $row->isRewatch()];

            if ($row->isStarted && !isset($startRows[$row->animeID])) {
                $startRows[$row->animeID] = $index;
            }
        }

        foreach ($rowsByAnime as $animeID => $rows) {
            $series = $this->series[$animeID] ?? null;

            if ($series === null) {
                continue;
            }

            $rowIndexes = array_column($rows, 'index');
            $firstWatchRows = array_column(array_filter($rows, fn (array $row) => !$row['isRewatch']), 'index');
            $bottom = $startRows[$animeID] ?? max($rowIndexes);

            if ($series->isCompleted) {
                $solidTop = empty($firstWatchRows) ? $lastIndex : min($firstWatchRows);
                $rewatchRows = array_column(array_filter($rows, fn (array $row) => $row['isRewatch'] && $row['index'] < $solidTop), 'index');
                $rewatchTop = empty($rewatchRows) ? null : min($rewatchRows);
                $top = $rewatchTop ?? $solidTop;

                $this->laneSpans[$animeID] = ['top' => $top, 'solidTop' => $solidTop, 'dashedTop' => $rewatchTop, 'bottom' => max($bottom, $top)];
            } else {
                $top = $series->isOngoing ? -1 : min($rowIndexes);

                $this->laneSpans[$animeID] = ['top' => $top, 'solidTop' => $top, 'dashedTop' => null, 'bottom' => max($bottom, $top)];
            }
        }
    }

    /**
     * Gives each anime the lowest lane free for its rows, from the top of the graph down.
     *
     * @return void
     */
    protected function assignLanes(): void
    {
        $spans = $this->laneSpans;
        uksort($spans, fn (int $first, int $second) => [$spans[$first]['top'], $spans[$first]['bottom'], $first] <=> [$spans[$second]['top'], $spans[$second]['bottom'], $second]);
        $laneBottoms = [];

        foreach ($spans as $animeID => $span) {
            $lane = count($laneBottoms);

            foreach ($laneBottoms as $index => $laneBottom) {
                if ($laneBottom < $span['top']) {
                    $lane = $index;
                    break;
                }
            }

            $laneBottoms[$lane] = $span['bottom'];
            $this->series[$animeID]->lane = $lane;
        }

        $this->laneCount = count($laneBottoms);
    }

    /**
     * Gives each anime the first color unused by anime within 30 days of it, newest first.
     *
     * @return void
     */
    protected function assignColors(): void
    {
        $padding = 30 * 86400;
        $ordered = array_values($this->series);
        usort($ordered, fn (JournalSeries $first, JournalSeries $second) => [$second->lastActivity, $first->animeID] <=> [$first->lastActivity, $second->animeID]);
        $colored = [];

        foreach ($ordered as $series) {
            $end = $series->isOngoing ? PHP_INT_MAX : $series->lastActivity + $padding;
            $takenColors = [];

            foreach ($colored as $other) {
                if ($other->startTimestamp - $padding <= $end && $series->startTimestamp - $padding <= $other->laneEnd()) {
                    $takenColors[$other->colorIndex] = true;
                }
            }

            $colorIndex = count($colored) % self::COLOR_COUNT;
            for ($index = 0; $index < self::COLOR_COUNT; $index++) {
                if (!isset($takenColors[$index])) {
                    $colorIndex = $index;
                    break;
                }
            }

            $series->colorIndex = $colorIndex;
            $colored[] = $series;
        }
    }
}
