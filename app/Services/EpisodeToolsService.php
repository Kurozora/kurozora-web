<?php

namespace App\Services;

use App\Enums\EpisodeFillerKind;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EpisodeToolsService
{
    /**
     * Adds several episodes after the last one.
     *
     * @var string
     */
    const string ADD = 'add';

    /**
     * Moves the air dates of an episode and every later one.
     *
     * @var string
     */
    const string SHIFT = 'shift';

    /**
     * Marks a range of episodes as filler or canon.
     *
     * @var string
     */
    const string FILLER = 'filler';

    /**
     * Marks the first episode as the premiere and the last as the finale.
     *
     * @var string
     */
    const string PREMIERE = 'premiere';

    /**
     * Gives every episode the same value of a field.
     *
     * @var string
     */
    const string COPY = 'copy';

    /**
     * Links each episode to the one before and after it.
     *
     * @var string
     */
    const string LINKS = 'links';

    /**
     * Moves a range of episodes to another or a new season.
     *
     * @var string
     */
    const string MOVE = 'move';

    /**
     * Moves the season to another anime.
     *
     * @var string
     */
    const string MOVE_SEASON = 'move_season';

    /**
     * Fills missing titles and synopses from TVDB.
     *
     * @var string
     */
    const string TVDB = 'tvdb';

    /**
     * Every tool.
     *
     * @var string[]
     */
    const array TOOLS = [self::ADD, self::SHIFT, self::FILLER, self::PREMIERE, self::COPY, self::LINKS, self::MOVE, self::MOVE_SEASON, self::TVDB];

    /**
     * The tools whose changes show in the episodes' history.
     *
     * @var string[]
     */
    const array RECORDED_TOOLS = [self::ADD, self::SHIFT, self::FILLER, self::PREMIERE, self::COPY, self::LINKS, self::MOVE, self::MOVE_SEASON];

    /**
     * The fields the copy tool gives every episode.
     *
     * @var string[]
     */
    const array COPYABLE_FIELDS = ['duration', 'tv_rating_id', 'is_nsfw'];

    /**
     * The target that moves episodes to a new season.
     *
     * @var string
     */
    const string NEW_SEASON = 'new';

    /**
     * The most episodes added at once.
     *
     * @var int
     */
    const int ADD_LIMIT = 100;

    /**
     * What the tool would do to the season.
     *
     * @param Season $season
     * @param string $tool
     * @param array  $options
     *
     * @return array
     */
    public function plan(Season $season, string $tool, array $options): array
    {
        $plan = [
            'blockers' => [],
            'changes' => [],
            'creates' => [],
            'seasonChanges' => [],
            'newSeason' => null,
            'newSeasonAnimeID' => $season->anime_id,
            'missing' => [],
            'linkChanges' => [],
            'rebuildsLinks' => in_array($tool, [self::ADD, self::MOVE, self::MOVE_SEASON], true),
            'linkedAnimeIDs' => [],
        ];

        return match ($tool) {
            self::ADD => $this->addPlan($season, $options) + $plan,
            self::SHIFT => $this->shiftPlan($season, $options) + $plan,
            self::FILLER => $this->fillerPlan($season, $options) + $plan,
            self::PREMIERE => $this->premierePlan($season) + $plan,
            self::COPY => $this->copyPlan($season, $options) + $plan,
            self::LINKS => ['linkChanges' => $this->linkChanges($season)] + $plan,
            self::MOVE => $this->movePlan($season, $options) + $plan,
            self::MOVE_SEASON => $this->moveSeasonPlan($season, $options) + $plan,
            self::TVDB => $this->tvdbPlan($season) + $plan,
            default => throw new InvalidArgumentException('Unknown tool ' . $tool . '.'),
        };
    }

    /**
     * Run the tool on the season.
     *
     * @param Season      $season
     * @param string      $tool
     * @param array       $options
     * @param User        $editor
     * @param string|null $note
     *
     * @return int The number of episodes it changed.
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function apply(Season $season, string $tool, array $options, User $editor, ?string $note): int
    {
        if (!$editor->can('edit-catalog')) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        if (in_array($tool, self::RECORDED_TOOLS, true) && blank($note)) {
            throw ValidationException::withMessages(['note' => __('Add a note saying why.')]);
        }

        return DB::transaction(function () use ($season, $tool, $options, $editor, $note) {
            Episode::withoutGlobalScopes()->where('season_id', '=', $season->id)->lockForUpdate()->get(['id']);
            $plan = $this->plan($season, $tool, $options);

            if (!empty($plan['blockers'])) {
                throw new ConflictHttpException($plan['blockers'][0]);
            }

            if ($tool === self::TVDB) {
                Artisan::queue('scrape:tvdb_episode', [
                    'tvdbID' => (string) Anime::withoutGlobalScopes()->whereKey($season->anime_id)->value('tvdb_id'),
                    '--kurozora-season' => (string) $season->id,
                    '--only-missing-text' => true,
                ])->onQueue('scrape');

                return count($plan['missing']);
            }

            if ($tool === self::LINKS) {
                $this->saveLinks($plan['linkChanges'], $editor, (string) $note);

                return count($plan['linkChanges']);
            }

            $contributionService = app(ContributionService::class);
            $severedLinks = $this->severedLinks($season, $tool, $plan);
            $this->park(Season::class, collect($plan['seasonChanges'])
                ->filter(fn (array $seasonChange) => array_key_exists('number', $seasonChange['values']))
                ->pluck('season'));

            foreach ($plan['seasonChanges'] as $seasonChange) {
                $contributionService->applyAsEditor($seasonChange['season'], $seasonChange['values'], $editor, $note);
            }

            $newSeasonID = null;

            if ($plan['newSeason'] !== null) {
                $newSeason = (new Season)->setAttribute('anime_id', $plan['newSeasonAnimeID']);
                $contributionService->createAsEditor($newSeason, array_map(fn (mixed $value) => [null, $value], $plan['newSeason']), $editor, $note);
                $newSeasonID = $newSeason->id;
            }

            $this->park(Episode::class, collect($plan['changes'])
                ->filter(fn (array $change) => array_key_exists('number', $change['values']) || array_key_exists('season_id', $change['values']))
                ->pluck('episode'));

            foreach ($plan['changes'] as $change) {
                $values = $change['values'];

                if (array_key_exists('season_id', $values) && $values['season_id'][1] === null) {
                    $values['season_id'][1] = $newSeasonID;
                }

                $contributionService->applyAsEditor($change['episode'], $values, $editor, $note);
            }

            foreach ($plan['creates'] as $values) {
                $episode = (new Episode)->setAttribute('season_id', $season->id)->setRelation('season', $season);
                $contributionService->createAsEditor($episode, array_map(fn (mixed $value) => [null, $value], $values), $editor, $note);
            }

            if ($plan['rebuildsLinks']) {
                $this->saveLinks($this->linkChanges($season, $severedLinks), $editor, (string) $note);

                foreach ($plan['linkedAnimeIDs'] as $animeID) {
                    $linkedSeason = Season::withoutGlobalScopes()
                        ->where('anime_id', '=', $animeID)
                        ->whereNull('deleted_at')
                        ->orderByRaw('tvdb_season IS NULL')
                        ->orderBy('number')
                        ->first();

                    if ($linkedSeason !== null) {
                        $this->saveLinks($this->linkChanges($linkedSeason, $severedLinks), $editor, (string) $note);
                    }
                }
            }

            return count($plan['changes']) + count($plan['creates']);
        });
    }

    /**
     * The previous and next links of the anime's episodes that differ from their order.
     *
     * @param Season $season
     * @param array  $severedLinks The linked episode IDs that stop linking.
     *
     * @return array The new previous and next episode IDs keyed by episode ID.
     */
    public function linkChanges(Season $season, array $severedLinks = []): array
    {
        $season = Season::withoutGlobalScopes()->findOrFail($season->id);
        $tvdbID = Anime::withoutGlobalScopes()->whereKey($season->anime_id)->value('tvdb_id');
        $isFranchise = filled($tvdbID) && $season->tvdb_season !== null;
        $animeIDs = $isFranchise
            ? Anime::withoutGlobalScopes()->where('tvdb_id', '=', $tvdbID)->pluck('id')->all()
            : [$season->anime_id];
        $episodes = Episode::withoutGlobalScopes()
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->whereIn(Season::TABLE_NAME . '.anime_id', $animeIDs)
            ->when($isFranchise, fn ($query) => $query->whereNotNull(Season::TABLE_NAME . '.tvdb_season'))
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->orderBy(Episode::TABLE_NAME . '.number_total')
            ->orderBy(Season::TABLE_NAME . '.number')
            ->orderBy(Episode::TABLE_NAME . '.number')
            ->get([Episode::TABLE_NAME . '.id', Episode::TABLE_NAME . '.previous_episode_id', Episode::TABLE_NAME . '.next_episode_id'])
            ->values();
        $episodeIDs = $episodes->pluck('id')->flip();
        $linkChanges = [];

        foreach ($episodes as $index => $episode) {
            $currentLinks = [
                'previous_episode_id' => $episode->previous_episode_id === null ? null : (int) $episode->previous_episode_id,
                'next_episode_id' => $episode->next_episode_id === null ? null : (int) $episode->next_episode_id,
            ];
            $links = [
                'previous_episode_id' => $episodes->get($index - 1)?->id,
                'next_episode_id' => $episodes->get($index + 1)?->id,
            ];

            // Links to a sequel or prequel outside the anime stay.
            foreach ($links as $key => $link) {
                if ($link === null && $currentLinks[$key] !== null && !$episodeIDs->has($currentLinks[$key]) && !in_array($currentLinks[$key], $severedLinks[$episode->id] ?? [], true)) {
                    $links[$key] = $currentLinks[$key];
                }
            }

            if ($links !== $currentLinks) {
                $linkChanges[$episode->id] = $links;
            }
        }

        return $linkChanges;
    }

    /**
     * The new episodes adding several after the last one would make.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function addPlan(Season $season, array $options): array
    {
        $count = (int) ($options['count'] ?? 0);
        $intervalDays = (int) ($options['interval_days'] ?? 7);

        if ($count < 1 || $count > self::ADD_LIMIT) {
            return ['blockers' => [__('Add between 1 and :x episodes.', ['x' => self::ADD_LIMIT])]];
        }

        if ($intervalDays < 0 || $intervalDays > 365) {
            return ['blockers' => [__('Air them 0 to 365 days apart.')]];
        }

        $lastEpisode = $this->liveEpisodes($season)->last();
        $lastNumberTotal = (int) Episode::withoutGlobalScopes()
            ->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $season->anime_id)->select('id'))
            ->whereNull('deleted_at')
            ->max('number_total');
        $duration = (int) ($lastEpisode?->duration ?: Anime::withoutGlobalScopes()->whereKey($season->anime_id)->value('duration'));
        $firstAiredAt = $this->firstAiredAt($options['first_aired_at'] ?? null, $lastEpisode, $intervalDays);
        $creates = [];

        for ($index = 0; $index < $count; $index++) {
            $numberTotal = $lastNumberTotal + $index + 1;
            $startedAt = $firstAiredAt?->copy()->addDays($index * $intervalDays);
            $creates[] = array_filter([
                'number' => ($lastEpisode?->number ?? 0) + $index + 1,
                'number_total' => $numberTotal,
                'duration' => $duration ?: null,
                'tv_rating_id' => $lastEpisode?->tv_rating_id ?? $season->tv_rating_id,
                'is_nsfw' => (bool) ($lastEpisode?->is_nsfw ?? $season->is_nsfw),
                'started_at' => $startedAt?->toDateTimeString(),
                'ended_at' => $startedAt?->copy()->addSeconds($duration)->toDateTimeString(),
                'translations.en.title' => 'Episode ' . $numberTotal,
                'translations.ja.title' => '第' . $numberTotal . '話',
            ], fn (mixed $value) => $value !== null);
        }

        return ['creates' => $creates];
    }

    /**
     * The air dates moving an episode and every later one would give.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function shiftPlan(Season $season, array $options): array
    {
        $fromNumber = (int) ($options['from_number'] ?? 0);
        $days = (int) ($options['days'] ?? 0);

        if ($days === 0 || abs($days) > 365) {
            return ['blockers' => [__('Move the air dates 1 to 365 days earlier or later.')]];
        }

        return ['changes' => $this->liveEpisodes($season)
            ->filter(fn (Episode $episode) => $episode->number >= $fromNumber && $episode->getRawOriginal('started_at') !== null)
            ->map(fn (Episode $episode) => $this->change($episode, array_filter([
                'started_at' => $this->shiftedDate($episode->getRawOriginal('started_at'), $days),
                'ended_at' => $this->shiftedDate($episode->getRawOriginal('ended_at'), $days),
            ], fn (?string $value) => $value !== null)))
            ->filter()
            ->values()
            ->all()];
    }

    /**
     * The filler kinds marking a range of episodes would give.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function fillerPlan(Season $season, array $options): array
    {
        $fillerKind = $options['filler_kind'] ?? null;

        if (!is_numeric($fillerKind) || !EpisodeFillerKind::hasValue((int) $fillerKind)) {
            return ['blockers' => [__('Pick what the episodes are.')]];
        }

        return ['changes' => $this->inRange($season, $options)
            ->map(fn (Episode $episode) => $this->change($episode, ['filler_kind' => (int) $fillerKind]))
            ->filter()
            ->values()
            ->all()];
    }

    /**
     * The premiere and finale flags marking the first and last episode would give.
     *
     * @param Season $season
     *
     * @return array
     */
    private function premierePlan(Season $season): array
    {
        $episodes = $this->liveEpisodes($season);
        $firstID = $episodes->first()?->id;
        $lastID = $episodes->count() > 1 ? $episodes->last()->id : null;

        return ['changes' => $episodes
            ->map(fn (Episode $episode) => $this->change($episode, [
                'is_premiere' => $episode->id === $firstID,
                'is_finale' => $episode->id === $lastID,
            ]))
            ->filter()
            ->values()
            ->all()];
    }

    /**
     * The values giving every episode the same value of a field would change.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function copyPlan(Season $season, array $options): array
    {
        $field = $options['field'] ?? null;
        $value = $options['value'] ?? null;

        if (!in_array($field, self::COPYABLE_FIELDS, true) || $value === null || $value === '') {
            return ['blockers' => [__('Pick a field and its value.')]];
        }

        $value = $field === 'is_nsfw' ? (bool) $value : (int) $value;

        try {
            app(ContributionService::class)->validateValues((new Episode)->setAttribute('season_id', $season->id), [$field => $value]);
        } catch (ValidationException $exception) {
            return ['blockers' => [collect($exception->errors())->flatten()->first()]];
        }

        return ['changes' => $this->liveEpisodes($season)
            ->map(fn (Episode $episode) => $this->change($episode, [$field => $value]))
            ->filter()
            ->values()
            ->all()];
    }

    /**
     * The seasons, numbers and TVDB mappings moving a range of episodes would give.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function movePlan(Season $season, array $options): array
    {
        $seasonEpisodes = $this->liveEpisodes($season);
        $moving = $this->inRange($season, $options)->values();
        $target = (string) ($options['target'] ?? '');
        $targetAnime = $this->targetAnime($season, $options);

        if ($moving->isEmpty()) {
            return ['blockers' => [__('No episodes are in that range.')]];
        }

        if ($targetAnime === null) {
            return ['blockers' => [__('Pick the anime to move them to.')]];
        }

        $isOtherAnime = $targetAnime->id !== $season->anime_id;
        $isSameSeries = !$isOtherAnime || $this->isSameTVDBSeries($season->anime_id, $targetAnime);
        $firstNumber = $moving->first()->number;
        $span = $moving->last()->number - $firstNumber + 1;
        $isHead = $moving->first()->id === $seasonEpisodes->first()->id;
        $isTail = $moving->last()->id === $seasonEpisodes->last()->id;
        $isMapped = $season->tvdb_season !== null;
        $firstTVDBNumber = (int) $season->tvdb_episode_offset + $firstNumber;
        $episodeValues = [];
        $seasonChanges = [];
        $newSeason = null;
        $targetSeason = null;

        if ($target === self::NEW_SEASON) {
            $newNumber = $isOtherAnime
                ? (int) Season::withoutGlobalScopes()->where('anime_id', '=', $targetAnime->id)->max('number') + 1
                : $season->number + 1;
            $laterSeasons = $isOtherAnime ? collect() : Season::withoutGlobalScopes()
                ->with('translations')
                ->where('anime_id', '=', $season->anime_id)
                ->where('number', '>', $season->number)
                ->orderBy('number')
                ->get();

            if ($laterSeasons->contains('number', $newNumber)) {
                foreach ($laterSeasons as $laterSeason) {
                    $seasonChanges[] = $this->seasonNumberChange($laterSeason, $laterSeason->number + 1);
                }
            }

            $takesMapping = $isMapped && $isSameSeries && ($isHead || $isTail);
            $newSeason = array_filter([
                'number' => $newNumber,
                'tv_rating_id' => $season->tv_rating_id,
                'is_nsfw' => (bool) $season->is_nsfw,
                'tvdb_season' => $takesMapping ? $season->tvdb_season : null,
                'tvdb_episode_offset' => $takesMapping ? $firstTVDBNumber - 1 : null,
                'translations.en.title' => 'Season ' . $newNumber,
                'translations.ja.title' => 'シーズン' . $newNumber,
            ], fn (mixed $value) => $value !== null);

            foreach ($moving as $episode) {
                $episodeValues[$episode->id] = [$episode, ['season_id' => null, 'number' => $episode->number - $firstNumber + 1]];
            }
        } else {
            $targetSeason = Season::withoutGlobalScopes()->whereNull('deleted_at')->find((int) $target);

            if ($targetSeason === null || $targetSeason->anime_id !== $targetAnime->id || $targetSeason->id === $season->id) {
                return ['blockers' => [__('Pick another season, or a new one.')]];
            }

            $targetEpisodes = $this->liveEpisodes($targetSeason);
            $isBefore = !$isOtherAnime && $targetEpisodes->isNotEmpty() && $moving->max('number_total') < $targetEpisodes->min('number_total');
            $lastTargetNumber = (int) Episode::withoutGlobalScopes()->where('season_id', '=', $targetSeason->id)->max('number');
            $firstNewNumber = $isBefore ? 1 : $lastTargetNumber + 1;

            foreach ($moving as $episode) {
                $episodeValues[$episode->id] = [$episode, ['season_id' => $targetSeason->id, 'number' => $firstNewNumber + $episode->number - $firstNumber]];
            }

            if ($isBefore) {
                foreach ($targetEpisodes as $episode) {
                    $episodeValues[$episode->id] = [$episode, ['number' => $episode->number + $span]];
                }
            }

            if ($targetSeason->tvdb_season !== null) {
                $targetOffset = (int) $targetSeason->tvdb_episode_offset;
                $newTargetOffset = $isBefore ? $targetOffset - $span : $targetOffset;
                $isLinedUp = $isMapped
                    && $isSameSeries
                    && (int) $targetSeason->tvdb_season === (int) $season->tvdb_season
                    && ($isBefore ? $newTargetOffset === $firstTVDBNumber - 1 : $targetOffset + $lastTargetNumber === $firstTVDBNumber - 1);
                $seasonChanges[] = $this->mappingChange($targetSeason, $isLinedUp ? $newTargetOffset : null);
            }
        }

        foreach ($seasonEpisodes->where('number', '>', $moving->last()->number) as $episode) {
            $episodeValues[$episode->id] = [$episode, ['number' => $episode->number - $span]];
        }

        // A mapped season keeps its TVDB mapping only while its episodes still line up with TVDB.
        if ($isMapped) {
            $seasonChanges[] = $this->mappingChange($season, match (true) {
                $isTail && !$isHead => (int) $season->tvdb_episode_offset,
                $isHead && !$isTail => (int) $season->tvdb_episode_offset + $span,
                default => null,
            });
        }

        if ($isOtherAnime) {
            $firstTotal = (int) $moving->min('number_total');
            $totalSpan = (int) $moving->max('number_total') - $firstTotal + 1;
            $targetAnimeEpisodes = $this->animeEpisodes($targetAnime->id);
            $baseTotal = (int) ($targetSeason === null
                ? $targetAnimeEpisodes->max('number_total')
                : $targetAnimeEpisodes
                    ->filter(fn (Episode $episode) => $episode->season_id === $targetSeason->id || $episode->season_number < $targetSeason->number)
                    ->max('number_total'));

            foreach ($moving as $episode) {
                $episodeValues[$episode->id][1]['number_total'] = $baseTotal + $episode->number_total - $firstTotal + 1;
            }

            foreach ($targetAnimeEpisodes->where('number_total', '>', $baseTotal) as $episode) {
                $episodeValues[$episode->id] = [$episode, ['number_total' => $episode->number_total + $totalSpan]];
            }

            foreach ($this->animeEpisodes($season->anime_id)->where('number_total', '>', $moving->max('number_total')) as $episode) {
                $episodeValues[$episode->id] ??= [$episode, []];
                $episodeValues[$episode->id][1]['number_total'] = $episode->number_total - $totalSpan;
            }
        }

        return [
            'newSeason' => $newSeason,
            'newSeasonAnimeID' => $targetAnime->id,
            'seasonChanges' => array_values(array_filter($seasonChanges)),
            'changes' => $this->changes($episodeValues),
            'linkedAnimeIDs' => $isOtherAnime ? [$targetAnime->id] : [],
        ];
    }

    /**
     * The anime, numbers and TVDB mapping moving the season to another anime would give.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return array
     */
    private function moveSeasonPlan(Season $season, array $options): array
    {
        $targetAnime = $this->targetAnime($season, $options);

        if ($targetAnime === null || $targetAnime->id === $season->anime_id) {
            return ['blockers' => [__('Pick the anime to move the season to.')]];
        }

        $targetSeasons = Season::withoutGlobalScopes()
            ->with('translations')
            ->where('anime_id', '=', $targetAnime->id)
            ->orderBy('number')
            ->get();
        $number = (int) ($options['number'] ?? 0);
        $number = $number > 0 ? $number : (int) $targetSeasons->max('number') + 1;
        $movedValues = $number === $season->number ? [] : $this->seasonNumberChange($season, $number)['values'];
        $movedValues = ['anime_id' => [$season->anime_id, $targetAnime->id]] + $movedValues;

        if ($season->tvdb_season !== null && !$this->isSameTVDBSeries($season->anime_id, $targetAnime)) {
            $movedValues += $this->mappingChange($season, null)['values'];
        }

        $seasonChanges = [['season' => $season, 'values' => $movedValues]];

        if ($targetSeasons->contains('number', $number)) {
            foreach ($targetSeasons->where('number', '>=', $number) as $laterSeason) {
                $seasonChanges[] = $this->seasonNumberChange($laterSeason, $laterSeason->number + 1);
            }
        }

        $sourceLaterSeasons = Season::withoutGlobalScopes()
            ->with('translations')
            ->where('anime_id', '=', $season->anime_id)
            ->where('number', '>', $season->number)
            ->orderBy('number')
            ->get();

        foreach ($sourceLaterSeasons as $laterSeason) {
            $seasonChanges[] = $this->seasonNumberChange($laterSeason, $laterSeason->number - 1);
        }

        $moving = $this->liveEpisodes($season);
        $episodeValues = [];

        if ($moving->isNotEmpty()) {
            $firstTotal = (int) $moving->min('number_total');
            $totalSpan = (int) $moving->max('number_total') - $firstTotal + 1;
            $targetAnimeEpisodes = $this->animeEpisodes($targetAnime->id);
            $baseTotal = (int) $targetAnimeEpisodes->where('season_number', '<', $number)->max('number_total');

            foreach ($moving as $episode) {
                $episodeValues[$episode->id] = [$episode, ['number_total' => $baseTotal + $episode->number_total - $firstTotal + 1]];
            }

            foreach ($targetAnimeEpisodes->where('season_number', '>=', $number) as $episode) {
                $episodeValues[$episode->id] = [$episode, ['number_total' => $episode->number_total + $totalSpan]];
            }

            foreach ($this->animeEpisodes($season->anime_id)->where('season_number', '>', $season->number) as $episode) {
                $episodeValues[$episode->id] = [$episode, ['number_total' => $episode->number_total - $totalSpan]];
            }
        }

        return [
            'seasonChanges' => $seasonChanges,
            'changes' => $this->changes($episodeValues),
            'linkedAnimeIDs' => [$season->anime_id],
        ];
    }

    /**
     * The anime the move tools move to.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return Anime|null
     */
    private function targetAnime(Season $season, array $options): ?Anime
    {
        $animeID = array_key_exists('anime', $options) ? (int) $options['anime'] : $season->anime_id;

        return $animeID > 0 ? Anime::withoutGlobalScopes()->whereNull('deleted_at')->find($animeID) : null;
    }

    /**
     * Whether the anime takes its episodes from the same TVDB series as the other one.
     *
     * @param int   $animeID
     * @param Anime $otherAnime
     *
     * @return bool
     */
    private function isSameTVDBSeries(int $animeID, Anime $otherAnime): bool
    {
        $tvdbID = Anime::withoutGlobalScopes()->whereKey($animeID)->value('tvdb_id');

        return filled($tvdbID) && (int) $tvdbID === (int) $otherAnime->tvdb_id;
    }

    /**
     * A season's change to a new TVDB episode offset, or to no TVDB mapping.
     *
     * @param Season   $season
     * @param int|null $offset
     *
     * @return array|null
     */
    private function mappingChange(Season $season, ?int $offset): ?array
    {
        if ($offset === null) {
            return ['season' => $season, 'values' => [
                'tvdb_season' => [$season->tvdb_season, null],
                'tvdb_episode_offset' => [$season->tvdb_episode_offset, null],
            ]];
        }

        if ($offset === (int) $season->tvdb_episode_offset) {
            return null;
        }

        return ['season' => $season, 'values' => ['tvdb_episode_offset' => [$season->tvdb_episode_offset, $offset]]];
    }

    /**
     * The live episodes of the anime's live seasons, with their season's number.
     *
     * @param int $animeID
     *
     * @return Collection
     */
    private function animeEpisodes(int $animeID): Collection
    {
        return Episode::withoutGlobalScopes()
            ->with('translations')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(Season::TABLE_NAME . '.anime_id', '=', $animeID)
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->get([Episode::TABLE_NAME . '.*', Season::TABLE_NAME . '.number AS season_number']);
    }

    /**
     * The links between the episodes a move takes and the episodes they leave behind.
     *
     * @param Season $season
     * @param string $tool
     * @param array  $plan
     *
     * @return array The linked episode IDs keyed by episode ID.
     */
    private function severedLinks(Season $season, string $tool, array $plan): array
    {
        $isMoved = match ($tool) {
            self::MOVE => collect($plan['changes'])
                ->filter(fn (array $change) => array_key_exists('season_id', $change['values']))
                ->mapWithKeys(fn (array $change) => [$change['episode']->id => true]),
            self::MOVE_SEASON => Episode::withoutGlobalScopes()
                ->where('season_id', '=', $season->id)
                ->whereNull('deleted_at')
                ->pluck('id')
                ->flip(),
            default => collect(),
        };

        if ($isMoved->isEmpty()) {
            return [];
        }

        $episodes = Episode::withoutGlobalScopes()
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(Season::TABLE_NAME . '.anime_id', '=', $season->anime_id)
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->get([Episode::TABLE_NAME . '.id', Episode::TABLE_NAME . '.previous_episode_id', Episode::TABLE_NAME . '.next_episode_id']);
        $episodeIDs = $episodes->pluck('id')->flip();
        $severedLinks = [];

        foreach ($episodes as $episode) {
            foreach ([$episode->previous_episode_id, $episode->next_episode_id] as $linkedID) {
                if ($linkedID !== null && $episodeIDs->has($linkedID) && $isMoved->has($episode->id) !== $isMoved->has($linkedID)) {
                    $severedLinks[$episode->id][] = (int) $linkedID;
                }
            }
        }

        return $severedLinks;
    }

    /**
     * The changes of the episodes to their new values.
     *
     * @param array $episodeValues Each episode with its new values.
     *
     * @return array
     */
    private function changes(array $episodeValues): array
    {
        return array_values(array_filter(array_map(fn (array $entry) => $this->change($entry[0], $entry[1]), $episodeValues)));
    }

    /**
     * The episodes missing a title or synopsis that TVDB could fill.
     *
     * @param Season $season
     *
     * @return array
     */
    private function tvdbPlan(Season $season): array
    {
        if (blank(Anime::withoutGlobalScopes()->whereKey($season->anime_id)->value('tvdb_id')) || $season->tvdb_season === null) {
            return ['blockers' => [__('Map the anime and this season to TVDB first.')]];
        }

        return ['missing' => $this->liveEpisodes($season)
            ->map(function (Episode $episode) {
                $translation = $episode->translate('en', false);
                $title = $translation?->title;
                $missingFields = array_keys(array_filter([
                    'title' => blank($title) || $title === 'Episode ' . $episode->number_total,
                    'synopsis' => blank($translation?->synopsis),
                ]));

                return empty($missingFields) ? null : ['episode' => $episode, 'fields' => $missingFields];
            })
            ->filter()
            ->values()
            ->all()];
    }

    /**
     * A season's change to a new number, with a placeholder title following it.
     *
     * @param Season $season
     * @param int    $number
     *
     * @return array
     */
    private function seasonNumberChange(Season $season, int $number): array
    {
        $values = ['number' => [$season->number, $number]];

        foreach (['en' => 'Season ', 'ja' => 'シーズン'] as $locale => $prefix) {
            $title = $season->translate($locale, false)?->title;

            if ($title === $prefix . $season->number) {
                $values['translations.' . $locale . '.title'] = [$title, $prefix . $number];
            }
        }

        return ['season' => $season, 'values' => $values];
    }

    /**
     * Move the entries' numbers out of the way.
     *
     * @param string     $modelClass
     * @param Collection $entries
     *
     * @return void
     */
    private function park(string $modelClass, Collection $entries): void
    {
        if ($entries->isEmpty()) {
            return;
        }

        $modelClass::withoutGlobalScopes()
            ->whereKey($entries->pluck('id')->all())
            ->update(['number' => DB::raw('number + ' . EpisodeRenumberingService::TEMPORARY_OFFSET)]);

        foreach ($entries as $entry) {
            $entry->setAttribute('number', $entry->getOriginal('number') + EpisodeRenumberingService::TEMPORARY_OFFSET);
            $entry->syncOriginalAttribute('number');
        }
    }

    /**
     * Save new previous and next links in the episodes' history.
     *
     * @param array  $linkChanges
     * @param User   $editor
     * @param string $note
     *
     * @return void
     */
    private function saveLinks(array $linkChanges, User $editor, string $note): void
    {
        if (empty($linkChanges)) {
            return;
        }

        $contributionService = app(ContributionService::class);

        foreach (Episode::withoutGlobalScopes()->whereKey(array_keys($linkChanges))->get() as $episode) {
            $values = collect($linkChanges[$episode->id])
                ->map(fn (?int $episodeID, string $key) => [$episode->getAttribute($key) === null ? null : (int) $episode->getAttribute($key), $episodeID])
                ->filter(fn (array $value) => $value[0] !== $value[1])
                ->all();

            if (!empty($values)) {
                $contributionService->applyAsEditor($episode, $values, $editor, $note);
            }
        }
    }

    /**
     * The live episodes of the season in number order.
     *
     * @param Season $season
     *
     * @return Collection
     */
    private function liveEpisodes(Season $season): Collection
    {
        return Episode::withoutGlobalScopes()
            ->with('translations')
            ->where('season_id', '=', $season->id)
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->get();
    }

    /**
     * The live episodes of the season numbered within the range.
     *
     * @param Season $season
     * @param array  $options
     *
     * @return Collection
     */
    private function inRange(Season $season, array $options): Collection
    {
        $fromNumber = (int) ($options['from_number'] ?? 0);
        $toNumber = (int) ($options['to_number'] ?? 0);

        return $this->liveEpisodes($season)
            ->filter(fn (Episode $episode) => $episode->number >= $fromNumber && $episode->number <= $toNumber);
    }

    /**
     * An episode's change to the values.
     *
     * @param Episode $episode
     * @param array   $newValues
     *
     * @return array|null
     */
    private function change(Episode $episode, array $newValues): ?array
    {
        $contributionService = app(ContributionService::class);
        $values = [];

        foreach ($newValues as $key => $newValue) {
            $oldValue = $episode->contributionValue($key);

            if ($newValue === null || !$contributionService->isSameValue($oldValue, Episode::contributionField($key)->normalize($newValue))) {
                $values[$key] = [$oldValue, $newValue];
            }
        }

        return empty($values) ? null : ['episode' => $episode, 'values' => $values];
    }

    /**
     * The first air date of added episodes.
     *
     * @param string|null  $firstAiredAt The date and time in Japan.
     * @param Episode|null $lastEpisode
     * @param int          $intervalDays
     *
     * @return Carbon|null
     */
    private function firstAiredAt(?string $firstAiredAt, ?Episode $lastEpisode, int $intervalDays): ?Carbon
    {
        foreach (['Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d'] as $format) {
            if (filled($firstAiredAt) && Carbon::hasFormat($firstAiredAt, $format)) {
                return Carbon::createFromFormat($format, $firstAiredAt, 'Asia/Tokyo')->setTimezone(config('app.timezone'));
            }
        }

        $lastStartedAt = $lastEpisode?->getRawOriginal('started_at');

        return $lastStartedAt === null ? null : Carbon::parse($lastStartedAt, config('app.timezone'))->addDays(max($intervalDays, 1));
    }

    /**
     * A stored date and time moved by days.
     *
     * @param string|null $value
     * @param int         $days
     *
     * @return string|null
     */
    private function shiftedDate(?string $value, int $days): ?string
    {
        return $value === null ? null : Carbon::parse($value, config('app.timezone'))->addDays($days)->toDateTimeString();
    }
}
