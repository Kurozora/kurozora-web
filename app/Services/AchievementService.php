<?php

namespace App\Services;

use App\Enums\ContributorTier;
use App\Enums\ReactionType;
use App\Enums\StoreProductType;
use App\Enums\TitleType;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\Comment;
use App\Models\Episode;
use App\Models\FeedMessage;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\MediaRelation;
use App\Models\MediaTheme;
use App\Models\PatreonConnection;
use App\Models\Reaction;
use App\Models\Season;
use App\Models\Theme;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserAppTheme;
use App\Models\UserEntitlement;
use App\Models\UserWatchedEpisode;
use App\Notifications\AchievementUnlocked;
use App\Observers\UserStateObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    /**
     * The cached Tip Jar product IDs.
     *
     * @var Collection|null
     */
    private ?Collection $cachedTipProductIDs = null;

    /**
     * The fewest episodes of a season that count as a binge.
     *
     * @var int
     */
    const int MARATHON_MIN_EPISODES = 3;

    /**
     * The longest gap, in minutes, between two episodes of the same sitting.
     *
     * @var int
     */
    const int MARATHON_MAX_GAP_MINUTES = 240;

    /**
     * The fewest episodes watched before sunrise that count as a night owl session.
     *
     * @var int
     */
    const int NIGHT_OWL_MIN_EPISODES = 3;

    /**
     * The local hour, exclusive, that a night owl session must end before.
     *
     * @var int
     */
    const int NIGHT_OWL_END_HOUR = 5;

    /**
     * The fewest episodes of an anime that count as long-running.
     *
     * @var int
     */
    const int LOYALIST_MIN_EPISODES = 100;

    /**
     * The fewest written reviews that count as a critic.
     *
     * @var int
     */
    const int CRITIC_MIN_REVIEWS = 100;

    /**
     * The fewest reviews that led a reactor to the title that count as a critic.
     *
     * @var int
     */
    const int CRITIC_MIN_CONVERSIONS = 3;

    /**
     * The fewest episodes of an anime that count as a speedrun candidate.
     *
     * @var int
     */
    const int SPEEDRUN_MIN_EPISODES = 12;

    /**
     * The longest span, in hours, from first to last episode of a speedrun.
     *
     * @var int
     */
    const int SPEEDRUN_MAX_SPAN_HOURS = 48;

    /**
     * The longest gap, in hours, between an episode airing and finishing it, for a simulcaster.
     *
     * @var int
     */
    const int SIMULCASTER_MAX_HOURS = 24;

    /**
     * The fewest days a trendsetter must track a title before it catches on.
     *
     * @var int
     */
    const int TRENDSETTER_LEAD_DAYS = 30;

    /**
     * The first day a title can catch on.
     *
     * @var string
     */
    const string TRENDSETTER_START_DATE = '2026-12-24';

    /**
     * The anime library count that counts as having caught on.
     *
     * @var int
     */
    const int TRENDSETTER_ANIME_THRESHOLD = 250;

    /**
     * The manga library count that counts as having caught on.
     *
     * @var int
     */
    const int TRENDSETTER_MANGA_THRESHOLD = 40;

    /**
     * The game library count that counts as having caught on.
     *
     * @var int
     */
    const int TRENDSETTER_GAME_THRESHOLD = 20;

    /**
     * Grant the achievement to the user, if they haven't already earned it.
     *
     * @param User        $user
     * @param Achievement $achievement
     * @param bool        $isSilent
     * @param Carbon|null $unlockedAt
     *
     * @return bool
     */
    public function grant(User $user, Achievement $achievement, bool $isSilent = false, ?Carbon $unlockedAt = null): bool
    {
        $unlockedAt ??= now();

        $inserted = DB::table(UserAchievement::TABLE_NAME)->insertOrIgnore([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'created_at' => $unlockedAt,
            'updated_at' => $unlockedAt,
        ]) > 0;

        if ($inserted && !$isSilent) {
            $user->notify(new AchievementUnlocked($achievement));
        }

        return $inserted;
    }

    /**
     * Grant every achievement linked to the given trackable model.
     *
     * @param User  $user
     * @param Model $trackable
     *
     * @return bool
     */
    public function grantForTrackable(User $user, Model $trackable): bool
    {
        $achievements = Achievement::whereHas('trackables', function ($query) use ($trackable) {
            $query->where('trackable_type', $trackable->getMorphClass())
                ->where('trackable_id', $trackable->getKey());
        })->get();

        $unlocked = false;

        foreach ($achievements as $achievement) {
            $unlocked = $this->grant($user, $achievement) || $unlocked;
        }

        return $unlocked;
    }

    /**
     * Grants every automatic achievement the user newly qualifies for.
     *
     * @param User $user
     *
     * @return void
     */
    public function evaluate(User $user): void
    {
        // A bulk write evaluates once at the end.
        if (UserStateObserver::isSuppressed($user->id)) {
            return;
        }

        $achievements = Achievement::where(fn ($query) => $query->whereNotNull('metric')->orWhereNotNull('code'))
            ->whereDoesntHave('users', fn ($query) => $query->where(User::TABLE_NAME . '.id', '=', $user->id))
            ->get();

        foreach ($achievements as $achievement) {
            if ($this->qualifies($achievement, $user)) {
                $this->grant($user, $achievement);
            }
        }
    }

    /**
     * Whether the user currently qualifies for the achievement.
     *
     * @param Achievement $achievement
     * @param User        $user
     *
     * @return bool
     */
    public function qualifies(Achievement $achievement, User $user): bool
    {
        if ($achievement->metric !== null && $achievement->threshold !== null) {
            return $this->currentMetricValue($user, $achievement->metric) >= $achievement->threshold;
        }

        return match ($achievement->code) {
            'newcomer' => true,
            'marathoner' => $this->qualifiesForMarathoner($user),
            'night_owl' => $this->qualifiesForNightOwl($user),
            'vip' => (bool) $user->is_pro || (bool) $user->is_subscribed,
            'customizer' => UserAppTheme::where('user_id', '=', $user->id)->exists(),
            'cinephile' => $this->qualifiesForCinephile($user),
            'loyalist' => $this->completedAnimeCount($user, null, self::LOYALIST_MIN_EPISODES) > 0,
            'gearhead' => $this->qualifiesForGearhead($user),
            'simulcaster' => $this->qualifiesForSimulcaster($user),
            'speedrunner' => $this->qualifiesForSpeedrunner($user),
            'otaku_master' => ($user->contributor_tier?->value ?? ContributorTier::Newcomer) >= ContributorTier::Contributor,
            'completionist_extraordinaire' => $this->qualifiesForCompletionistExtraordinaire($user),
            'rockstar' => $this->qualifiesForRockstar($user),
            'critic' => $this->qualifiesForCritic($user),
            'patron' => PatreonConnection::where('user_id', '=', $user->id)->where('is_active_patron', '=', true)->exists(),
            'trendsetter' => $this->qualifiesForTrendsetter($user),
            default => false,
        };
    }

    /**
     * Returns the date the user actually first met the achievement's condition.
     *
     * @param Achievement $achievement
     * @param User        $user
     *
     * @return Carbon|null
     */
    public function inferredUnlockDate(Achievement $achievement, User $user): ?Carbon
    {
        if ($achievement->metric !== null && $achievement->threshold !== null) {
            return $this->inferredMetricUnlockDate($user, $achievement->metric, $achievement->threshold);
        }

        return match ($achievement->code) {
            'newcomer' => $user->created_at,
            'marathoner' => $this->marathonerUnlockDate($user),
            'night_owl' => $this->nightOwlUnlockDate($user),
            'vip' => $this->vipUnlockDate($user),
            'customizer' => UserAppTheme::where('user_id', '=', $user->id)->oldest()->value('created_at'),
            'cinephile' => $this->cinephileUnlockDate($user),
            'loyalist' => $this->nthDate($this->animeCompletionDates($user, null, self::LOYALIST_MIN_EPISODES)->values(), 1),
            'gearhead' => $this->gearheadUnlockDate($user),
            'simulcaster' => $this->simulcasterUnlockDate($user),
            'speedrunner' => $this->speedrunnerUnlockDate($user),
            'completionist_extraordinaire' => $this->completionistExtraordinaireUnlockDate($user),
            'rockstar' => $this->rockstarUnlockDate($user),
            'critic' => $this->criticUnlockDate($user),
            'trendsetter' => $this->trendsetterUnlockDate($user),
            default => null,
        };
    }

    /**
     * Returns the IDs of the given users who currently qualify for the achievement.
     *
     * @param Achievement $achievement
     * @param Collection  $userIDs
     *
     * @return Collection
     */
    public function qualifyingUserIDs(Achievement $achievement, Collection $userIDs): Collection
    {
        if ($userIDs->isEmpty()) {
            return collect();
        }

        if ($achievement->metric !== null && $achievement->threshold !== null) {
            return $this->metricQualifyingUserIDs($achievement->metric, $achievement->threshold, $userIDs);
        }

        return match ($achievement->code) {
            'newcomer' => User::query()->whereIn('id', $userIDs)->pluck('id'),
            'marathoner' => $this->marathonerQualifyingUserIDs($userIDs),
            'night_owl' => $this->nightOwlQualifyingUserIDs($userIDs),
            'vip' => User::query()
                ->whereIn('id', $userIDs)
                ->where(fn ($query) => $query->where('is_pro', '=', true)->orWhere('is_subscribed', '=', true))
                ->pluck('id'),
            'customizer' => DB::table(UserAppTheme::TABLE_NAME)->whereIn('user_id', $userIDs)->distinct()->pluck('user_id'),
            'cinephile' => $this->cinephileQualifyingUserIDs($userIDs),
            'loyalist' => $this->completedAnimeQualifyingUserIDs($userIDs, 1, null, self::LOYALIST_MIN_EPISODES),
            'gearhead' => $this->gearheadQualifyingUserIDs($userIDs),
            'simulcaster' => $this->simulcasterQualifyingUserIDs($userIDs),
            'speedrunner' => $this->speedrunnerQualifyingUserIDs($userIDs),
            'otaku_master' => User::query()->whereIn('id', $userIDs)->where('contributor_tier', '>=', ContributorTier::Contributor)->pluck('id'),
            'completionist_extraordinaire' => $this->completionistExtraordinaireQualifyingUserIDs($userIDs),
            'rockstar' => $this->rockstarQualifyingUserIDs($userIDs),
            'critic' => $this->criticQualifyingUserIDs($userIDs),
            'patron' => DB::table('patreon_connections')->whereIn('user_id', $userIDs)->where('is_active_patron', '=', true)->pluck('user_id'),
            'trendsetter' => $this->trendsetterQualifyingUserIDs($userIDs),
            default => collect(),
        };
    }

    /**
     * Returns the user's current value for the given metric.
     *
     * @param User   $user
     * @param string $metric
     *
     * @return int
     */
    public function currentMetricValue(User $user, string $metric): int
    {
        return match ($metric) {
            'library_completed_count' => $this->completedAnimeCount($user),
            'library_count' => $user->library()->count(),
            'active_days_count' => $this->activeDaysCount($user),
            'interaction_count' => Comment::where('user_id', '=', $user->id)->count() + Reaction::where('user_id', '=', $user->id)->count(),
            'review_count' => MediaRating::withoutGlobalScopes()->where('user_id', '=', $user->id)->whereNotNull('description')->where('description', '!=', '')->count(),
            'reputation_count' => (int) $user->reputation_count,
            'feed_hearts_received' => DB::table('reactions')
                ->join(FeedMessage::TABLE_NAME, FeedMessage::TABLE_NAME . '.id', '=', 'reactions.reactable_id')
                ->where('reactions.reactable_type', '=', FeedMessage::class)
                ->where('reactions.reaction_type', '=', ReactionType::Heart)
                ->where(FeedMessage::TABLE_NAME . '.user_id', '=', $user->id)
                ->count(),
            default => 0,
        };
    }

    /**
     * Returns the IDs of the given users whose metric value meets the threshold.
     *
     * @param string     $metric
     * @param int        $threshold
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function metricQualifyingUserIDs(string $metric, int $threshold, Collection $userIDs): Collection
    {
        return match ($metric) {
            'library_completed_count' => $this->completedAnimeQualifyingUserIDs($userIDs, $threshold),
            'library_count' => DB::table('user_libraries')
                ->whereIn('user_id', $userIDs)
                ->whereNull('deleted_at')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) >= ?', [$threshold])
                ->pluck('user_id'),
            'active_days_count' => $this->activeDaysCounts($userIDs)
                ->filter(fn (int $count) => $count >= $threshold)
                ->keys(),
            'interaction_count' => $this->interactionCounts($userIDs)
                ->filter(fn (int $count) => $count >= $threshold)
                ->keys(),
            'review_count' => DB::table(MediaRating::TABLE_NAME)
                ->whereIn('user_id', $userIDs)
                ->whereNotNull('description')
                ->where('description', '!=', '')
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) >= ?', [$threshold])
                ->pluck('user_id'),
            'reputation_count' => DB::table(User::TABLE_NAME)
                ->whereIn('id', $userIDs)
                ->where('reputation_count', '>=', $threshold)
                ->pluck('id'),
            'feed_hearts_received' => DB::table('reactions')
                ->join(FeedMessage::TABLE_NAME, FeedMessage::TABLE_NAME . '.id', '=', 'reactions.reactable_id')
                ->whereIn(FeedMessage::TABLE_NAME . '.user_id', $userIDs)
                ->where('reactions.reactable_type', '=', FeedMessage::class)
                ->where('reactions.reaction_type', '=', ReactionType::Heart)
                ->groupBy(FeedMessage::TABLE_NAME . '.user_id')
                ->havingRaw('COUNT(*) >= ?', [$threshold])
                ->pluck(FeedMessage::TABLE_NAME . '.user_id'),
            default => collect(),
        };
    }

    /**
     * Returns the date the user's metric actually first reached the threshold.
     *
     * @param User   $user
     * @param string $metric
     * @param int    $threshold
     *
     * @return Carbon|null
     */
    private function inferredMetricUnlockDate(User $user, string $metric, int $threshold): ?Carbon
    {
        return match ($metric) {
            'library_completed_count' => $this->nthDate($this->animeCompletionDates($user)->values(), $threshold),
            'library_count' => $this->nthLibraryEntryDate($user, $threshold),
            'active_days_count' => $this->nthActiveDayDate($user, $threshold),
            'interaction_count' => $this->nthDate(
                Comment::where('user_id', '=', $user->id)->pluck('created_at')
                    ->merge(Reaction::where('user_id', '=', $user->id)->pluck('created_at')),
                $threshold
            ),
            'feed_hearts_received' => $this->nthDate(
                DB::table('reactions')
                    ->join(FeedMessage::TABLE_NAME, FeedMessage::TABLE_NAME . '.id', '=', 'reactions.reactable_id')
                    ->where('reactions.reactable_type', '=', FeedMessage::class)
                    ->where('reactions.reaction_type', '=', ReactionType::Heart)
                    ->where(FeedMessage::TABLE_NAME . '.user_id', '=', $user->id)
                    ->pluck('reactions.created_at'),
                $threshold
            ),
            default => null,
        };
    }

    /**
     * Returns the Nth earliest of the given timestamps, or null if there are fewer.
     *
     * @param Collection $timestamps
     * @param int        $n
     *
     * @return Carbon|null
     */
    private function nthDate(Collection $timestamps, int $n): ?Carbon
    {
        $sorted = $timestamps->map(fn (mixed $value) => Carbon::parse((string) $value))->sort()->values();

        return $sorted->get($n - 1);
    }

    /**
     * Returns the number of comments and reactions combined, by user.
     *
     * @param Collection $userIDs
     *
     * @return Collection Keyed by user ID.
     */
    private function interactionCounts(Collection $userIDs): Collection
    {
        $counts = [];

        foreach (DB::table(Comment::TABLE_NAME)->whereIn('user_id', $userIDs)->whereNull('deleted_at')->groupBy('user_id')->selectRaw('user_id, COUNT(*) as count')->pluck('count', 'user_id') as $userID => $count) {
            $counts[$userID] = ($counts[$userID] ?? 0) + $count;
        }

        foreach (DB::table(Reaction::TABLE_NAME)->whereIn('user_id', $userIDs)->groupBy('user_id')->selectRaw('user_id, COUNT(*) as count')->pluck('count', 'user_id') as $userID => $count) {
            $counts[$userID] = ($counts[$userID] ?? 0) + $count;
        }

        return collect($counts);
    }

    /**
     * Returns the IDs of the given users who have completed enough anime.
     *
     * @param Collection $userIDs
     * @param int        $threshold
     * @param int|null   $mediaTypeID
     * @param int|null   $minEpisodeCount
     *
     * @return Collection
     */
    private function completedAnimeQualifyingUserIDs(Collection $userIDs, int $threshold, ?int $mediaTypeID = null, ?int $minEpisodeCount = null): Collection
    {
        $completions = $this->animeCompletionQuery($mediaTypeID, $minEpisodeCount)
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->select(UserWatchedEpisode::TABLE_NAME . '.user_id');

        return DB::query()
            ->fromSub($completions, 'completions')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [$threshold])
            ->pluck('user_id');
    }

    /**
     * Returns the IDs of the given users who have ever binged a season in one sitting.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function marathonerQualifyingUserIDs(Collection $userIDs): Collection
    {
        $completions = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->where(UserWatchedEpisode::TABLE_NAME . '.date_precision', '=', ViewingDatePrecision::Exact)
            ->where(UserWatchedEpisode::TABLE_NAME . '.source', '!=', ViewingSource::Import)
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->groupBy(UserWatchedEpisode::TABLE_NAME . '.user_id', Episode::TABLE_NAME . '.season_id', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->selectRaw(UserWatchedEpisode::TABLE_NAME . '.user_id as user_id, ' . Episode::TABLE_NAME . '.season_id as season_id, MIN(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at');

        $gaps = DB::query()
            ->fromSub($completions, 'completions')
            ->selectRaw('user_id, season_id, TIMESTAMPDIFF(SECOND, LAG(completed_at) OVER (PARTITION BY user_id, season_id ORDER BY completed_at), completed_at) as gap');

        $sittings = DB::query()
            ->fromSub($gaps, 'gaps')
            ->groupBy('user_id', 'season_id')
            ->havingRaw('COUNT(*) >= ? AND MAX(gap) <= ?', [self::MARATHON_MIN_EPISODES, self::MARATHON_MAX_GAP_MINUTES * 60])
            ->selectRaw('user_id, season_id, COUNT(*) as watched_count');

        return DB::query()
            ->fromSub($sittings, 'sittings')
            ->whereRaw('watched_count >= (SELECT COUNT(*) FROM ' . Episode::TABLE_NAME . ' WHERE ' . Episode::TABLE_NAME . '.season_id = sittings.season_id)')
            ->distinct()
            ->pluck('user_id');
    }

    /**
     * Returns the IDs of the given users who have ever had a night owl session.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function nightOwlQualifyingUserIDs(Collection $userIDs): Collection
    {
        $completions = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->whereNotNull('completed_at')
            ->groupBy('user_id', 'episode_id')
            ->selectRaw('user_id, MIN(completed_at) as completed_at')
            ->cursor();

        $timezones = User::query()->whereIn('id', $userIDs)->pluck('timezone', 'id');
        $nightCounts = [];

        foreach ($completions as $row) {
            $timezone = ($timezones[$row->user_id] ?? null) ?: 'UTC';
            $local = Carbon::parse((string) $row->completed_at)->setTimezone($timezone);

            if ((int) $local->format('G') >= self::NIGHT_OWL_END_HOUR) {
                continue;
            }

            $key = $row->user_id . ':' . $local->toDateString();
            $nightCounts[$key] = ($nightCounts[$key] ?? 0) + 1;
        }

        $qualifyingUserIDs = [];

        foreach ($nightCounts as $key => $count) {
            if ($count >= self::NIGHT_OWL_MIN_EPISODES) {
                [$userID] = explode(':', $key, 2);
                $qualifyingUserIDs[(int) $userID] = true;
            }
        }

        return collect(array_keys($qualifyingUserIDs));
    }

    /**
     * Whether the user has ever watched every episode of a season within one sitting.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForMarathoner(User $user): bool
    {
        return $this->marathonerQualifyingUserIDs(collect([$user->id]))->isNotEmpty();
    }

    /**
     * Whether the user has ever watched enough episodes before sunrise in one night.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForNightOwl(User $user): bool
    {
        $timezone = $user->timezone ?: 'UTC';

        $completions = $user->userWatchedEpisodes()
            ->completed()
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->selectRaw('episode_id, MIN(completed_at) as completed_at')
            ->groupBy('episode_id')
            ->toBase()
            ->pluck('completed_at');

        $nightCounts = [];

        foreach ($completions as $value) {
            $local = Carbon::parse((string) $value)->setTimezone($timezone);

            if ((int) $local->format('G') >= self::NIGHT_OWL_END_HOUR) {
                continue;
            }

            $dateKey = $local->toDateString();
            $nightCounts[$dateKey] = ($nightCounts[$dateKey] ?? 0) + 1;
        }

        return !empty(array_filter($nightCounts, fn (int $count) => $count >= self::NIGHT_OWL_MIN_EPISODES));
    }

    /**
     * Returns the number of anime the user has watched every episode of.
     *
     * @param User $user
     *
     * @return int
     */
    private function completedAnimeCount(User $user, ?int $mediaTypeID = null, ?int $minEpisodeCount = null): int
    {
        return $this->animeCompletionQuery($mediaTypeID, $minEpisodeCount)
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->pluck(Anime::TABLE_NAME . '.id')
            ->count();
    }

    /**
     * The base query of completed anime.
     *
     * @param int|null $mediaTypeID
     * @param int|null $minEpisodeCount
     *
     * @return Builder
     */
    private function animeCompletionQuery(?int $mediaTypeID = null, ?int $minEpisodeCount = null): Builder
    {
        $query = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->join(Anime::TABLE_NAME, Anime::TABLE_NAME . '.id', '=', Season::TABLE_NAME . '.anime_id')
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->where(Anime::TABLE_NAME . '.episode_count', '>', 0);

        if ($mediaTypeID !== null) {
            $query->where(Anime::TABLE_NAME . '.media_type_id', '=', $mediaTypeID);
        }

        if ($minEpisodeCount !== null) {
            $query->where(Anime::TABLE_NAME . '.episode_count', '>=', $minEpisodeCount);
        }

        return $query
            ->groupBy(UserWatchedEpisode::TABLE_NAME . '.user_id', Anime::TABLE_NAME . '.id', Anime::TABLE_NAME . '.episode_count')
            ->havingRaw('COUNT(DISTINCT ' . UserWatchedEpisode::TABLE_NAME . '.episode_id) >= ' . Anime::TABLE_NAME . '.episode_count');
    }

    /**
     * Returns the date each anime the user completed was finished.
     *
     * @param User     $user
     * @param int|null $mediaTypeID
     * @param int|null $minEpisodeCount
     *
     * @return Collection Keyed by anime ID.
     */
    private function animeCompletionDates(User $user, ?int $mediaTypeID = null, ?int $minEpisodeCount = null): Collection
    {
        return $this->animeCompletionQuery($mediaTypeID, $minEpisodeCount)
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->selectRaw(Anime::TABLE_NAME . '.id as anime_id, MAX(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at')
            ->pluck('completed_at', 'anime_id');
    }

    /**
     * Whether the user has completed every anime movie on the platform.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForCinephile(User $user): bool
    {
        $totalMovies = Anime::withoutGlobalScopes()->where('media_type_id', '=', TitleType::AnimeMovie)->count();

        return $totalMovies > 0 && $this->completedAnimeCount($user, TitleType::AnimeMovie) >= $totalMovies;
    }

    /**
     * Returns the IDs of the given users who have completed every anime movie on the platform.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function cinephileQualifyingUserIDs(Collection $userIDs): Collection
    {
        $totalMovies = Anime::withoutGlobalScopes()->where('media_type_id', '=', TitleType::AnimeMovie)->count();

        if ($totalMovies === 0) {
            return collect();
        }

        return $this->completedAnimeQualifyingUserIDs($userIDs, $totalMovies, TitleType::AnimeMovie);
    }

    /**
     * Whether the user has completed an anime tagged with the given theme.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForGearhead(User $user): bool
    {
        $animeIDs = $this->themeAnimeIDs('mecha');

        if ($animeIDs->isEmpty()) {
            return false;
        }

        return $this->animeCompletionQuery()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->whereIn(Anime::TABLE_NAME . '.id', $animeIDs)
            ->select(UserWatchedEpisode::TABLE_NAME . '.user_id')
            ->exists();
    }

    /**
     * Returns the IDs of the given users who have completed a mecha anime.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function gearheadQualifyingUserIDs(Collection $userIDs): Collection
    {
        $animeIDs = $this->themeAnimeIDs('mecha');

        if ($animeIDs->isEmpty()) {
            return collect();
        }

        return $this->animeCompletionQuery()
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->whereIn(Anime::TABLE_NAME . '.id', $animeIDs)
            ->pluck(UserWatchedEpisode::TABLE_NAME . '.user_id')
            ->unique()
            ->values();
    }

    /**
     * Returns the IDs of the anime tagged with the theme of the given slug.
     *
     * @param string $slug
     *
     * @return Collection
     */
    private function themeAnimeIDs(string $slug): Collection
    {
        $themeID = Theme::where('slug', '=', $slug)->value('id');

        if ($themeID === null) {
            return collect();
        }

        return DB::table(MediaTheme::TABLE_NAME)
            ->where('model_type', '=', Anime::class)
            ->where('theme_id', '=', $themeID)
            ->whereNull('deleted_at')
            ->pluck('model_id');
    }

    /**
     * Whether the user has ever finished an episode within a day of it airing.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForSimulcaster(User $user): bool
    {
        return $this->simulcasterCompletionsQuery()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->exists();
    }

    /**
     * Returns the IDs of the given users who have ever finished an episode within a day of it airing.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function simulcasterQualifyingUserIDs(Collection $userIDs): Collection
    {
        return $this->simulcasterCompletionsQuery()
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->distinct()
            ->pluck(UserWatchedEpisode::TABLE_NAME . '.user_id');
    }

    /**
     * The base query of episode completions that finished soon after airing.
     *
     * @return Builder
     */
    private function simulcasterCompletionsQuery(): Builder
    {
        return DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->where(UserWatchedEpisode::TABLE_NAME . '.date_precision', '=', ViewingDatePrecision::Exact)
            ->where(UserWatchedEpisode::TABLE_NAME . '.source', '!=', ViewingSource::Import)
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->whereNotNull(Episode::TABLE_NAME . '.started_at')
            ->whereColumn(UserWatchedEpisode::TABLE_NAME . '.completed_at', '>=', Episode::TABLE_NAME . '.started_at')
            ->whereRaw('TIMESTAMPDIFF(HOUR, ' . Episode::TABLE_NAME . '.started_at, ' . UserWatchedEpisode::TABLE_NAME . '.completed_at) <= ?', [self::SIMULCASTER_MAX_HOURS]);
    }

    /**
     * Whether the user has ever finished a long anime within a short span.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForSpeedrunner(User $user): bool
    {
        return $this->speedrunnerQualifyingUserIDs(collect([$user->id]))->isNotEmpty();
    }

    /**
     * Returns the IDs of the given users who have ever finished a long anime within a short span.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function speedrunnerQualifyingUserIDs(Collection $userIDs): Collection
    {
        $completions = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->join(Anime::TABLE_NAME, Anime::TABLE_NAME . '.id', '=', Season::TABLE_NAME . '.anime_id')
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->where(UserWatchedEpisode::TABLE_NAME . '.date_precision', '=', ViewingDatePrecision::Exact)
            ->where(UserWatchedEpisode::TABLE_NAME . '.source', '!=', ViewingSource::Import)
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->where(Anime::TABLE_NAME . '.episode_count', '>=', self::SPEEDRUN_MIN_EPISODES)
            ->groupBy(UserWatchedEpisode::TABLE_NAME . '.user_id', Anime::TABLE_NAME . '.id', Anime::TABLE_NAME . '.episode_count', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->selectRaw(UserWatchedEpisode::TABLE_NAME . '.user_id as user_id, ' . Anime::TABLE_NAME . '.id as anime_id, ' . Anime::TABLE_NAME . '.episode_count as episode_count, MIN(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at');

        return DB::query()
            ->fromSub($completions, 'completions')
            ->groupBy('user_id', 'anime_id', 'episode_count')
            ->havingRaw('COUNT(*) >= episode_count AND TIMESTAMPDIFF(SECOND, MIN(completed_at), MAX(completed_at)) <= ?', [self::SPEEDRUN_MAX_SPAN_HOURS * 3600])
            ->pluck('user_id')
            ->unique()
            ->values();
    }

    /**
     * Returns the number of distinct local days the user was active on.
     *
     * @param User $user
     *
     * @return int
     */
    private function activeDaysCount(User $user): int
    {
        $timezone = $user->timezone ?: 'UTC';
        $dates = [];

        $accumulate = function (iterable $timestamps) use (&$dates, $timezone) {
            foreach ($timestamps as $timestamp) {
                $dates[Carbon::parse((string) $timestamp)->setTimezone($timezone)->toDateString()] = true;
            }
        };

        $accumulate($user->userWatchedEpisodes()
            ->completed()
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->toBase()
            ->pluck('completed_at'));
        $accumulate(Comment::where('user_id', '=', $user->id)->pluck('created_at'));
        $accumulate(Reaction::where('user_id', '=', $user->id)->pluck('created_at'));

        return count($dates);
    }

    /**
     * Returns the number of distinct local active days, by each of the given users with at least one.
     *
     * @param Collection $userIDs
     *
     * @return Collection Keyed by user ID.
     */
    private function activeDaysCounts(Collection $userIDs): Collection
    {
        $timezones = User::query()->whereIn('id', $userIDs)->pluck('timezone', 'id');
        $datesByUser = [];

        $accumulate = function (iterable $rows) use (&$datesByUser, $timezones) {
            foreach ($rows as $row) {
                $timezone = ($timezones[$row->user_id] ?? null) ?: 'UTC';
                $date = Carbon::parse((string) $row->at)->setTimezone($timezone)->toDateString();
                $datesByUser[$row->user_id][$date] = true;
            }
        };

        $accumulate(DB::table(UserWatchedEpisode::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->whereNotNull('completed_at')
            ->selectRaw('user_id, completed_at as at')
            ->cursor());
        $accumulate(DB::table(Comment::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->whereNull('deleted_at')
            ->selectRaw('user_id, created_at as at')
            ->cursor());
        $accumulate(DB::table(Reaction::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->selectRaw('user_id, created_at as at')
            ->cursor());

        return collect($datesByUser)->map(fn (array $dates) => count($dates));
    }

    /**
     * Whether the user has completed a title's main content and every related entry.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForCompletionistExtraordinaire(User $user): bool
    {
        return $this->completionistExtraordinaireQualifyingUserIDs(collect([$user->id]))->isNotEmpty();
    }

    /**
     * Returns the IDs of the given users who have completed a title and every related entry.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function completionistExtraordinaireQualifyingUserIDs(Collection $userIDs): Collection
    {
        $completed = $this->animeCompletionQuery()
            ->whereIn(UserWatchedEpisode::TABLE_NAME . '.user_id', $userIDs)
            ->select([UserWatchedEpisode::TABLE_NAME . '.user_id as user_id', Anime::TABLE_NAME . '.id as anime_id']);

        $rows = DB::select('
            WITH completed AS (' . $completed->toSql() . '),
            relations AS (
                SELECT model_id AS anime_id, related_id
                FROM ' . MediaRelation::TABLE_NAME . '
                WHERE model_type = ? AND related_type = ? AND deleted_at IS NULL
                  AND model_id IN (SELECT anime_id FROM completed)
                UNION
                SELECT related_id, model_id
                FROM ' . MediaRelation::TABLE_NAME . '
                WHERE model_type = ? AND related_type = ? AND deleted_at IS NULL
                  AND related_id IN (SELECT anime_id FROM completed)
            )
            SELECT DISTINCT finished.user_id
            FROM (
                SELECT completed.user_id, completed.anime_id
                FROM completed
                JOIN relations ON relations.anime_id = completed.anime_id
                LEFT JOIN completed AS related
                    ON related.user_id = completed.user_id
                   AND related.anime_id = relations.related_id
                GROUP BY completed.user_id, completed.anime_id
                HAVING COUNT(*) = COUNT(related.anime_id)
            ) AS finished
        ', [...$completed->getBindings(), Anime::class, Anime::class, Anime::class, Anime::class]);

        return collect($rows)->pluck('user_id');
    }

    /**
     * Returns the anime directly related to each of the given anime.
     *
     * @param Collection $animeIDs
     *
     * @return Collection Keyed by anime ID.
     */
    private function animeRelationMap(Collection $animeIDs): Collection
    {
        $rows = DB::table(MediaRelation::TABLE_NAME)
            ->where('model_type', '=', Anime::class)
            ->where('related_type', '=', Anime::class)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->whereIn('model_id', $animeIDs)->orWhereIn('related_id', $animeIDs))
            ->get(['model_id', 'related_id']);

        $map = [];

        foreach ($rows as $row) {
            $map[$row->model_id][] = $row->related_id;
            $map[$row->related_id][] = $row->model_id;
        }

        return collect($map)->only($animeIDs)->map(fn (array $ids) => collect($ids)->unique()->values());
    }

    /**
     * Whether the user has ever bought one of the Tip Jar products.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForRockstar(User $user): bool
    {
        if ($user->uuid === null) {
            return false;
        }

        return DB::table('consumable_purchases')
            ->where('user_id', '=', $user->uuid)
            ->whereNull('revoked_at')
            ->whereIn('product_id', $this->tipProductIDs())
            ->exists();
    }

    /**
     * Returns the IDs of the given users who have ever bought one of the Tip Jar products.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function rockstarQualifyingUserIDs(Collection $userIDs): Collection
    {
        $tipProductIDs = $this->tipProductIDs();

        if ($tipProductIDs->isEmpty()) {
            return collect();
        }

        $uuids = DB::table('consumable_purchases')
            ->whereIn('user_id', User::query()->whereIn('id', $userIDs)->whereNotNull('uuid')->pluck('uuid'))
            ->whereNull('revoked_at')
            ->whereIn('product_id', $tipProductIDs)
            ->distinct()
            ->pluck('user_id');

        if ($uuids->isEmpty()) {
            return collect();
        }

        return User::query()->whereIn('uuid', $uuids)->pluck('id');
    }

    /**
     * Returns the product IDs of the Tip Jar's consumable products.
     *
     * @return Collection
     */
    private function tipProductIDs(): Collection
    {
        if ($this->cachedTipProductIDs !== null) {
            return $this->cachedTipProductIDs;
        }

        return $this->cachedTipProductIDs = DB::table('store_products')
            ->where('type', '=', StoreProductType::Consumable)
            ->where('product_id', 'like', '%Tip')
            ->pluck('product_id');
    }

    /**
     * Whether the user has written enough reviews that led reactors to the title.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForCritic(User $user): bool
    {
        if (MediaRating::withoutGlobalScopes()->where('user_id', '=', $user->id)->whereNotNull('description')->where('description', '!=', '')->count() < self::CRITIC_MIN_REVIEWS) {
            return false;
        }

        return $this->criticConversionCount($user) >= self::CRITIC_MIN_CONVERSIONS;
    }

    /**
     * Returns the IDs of the given users who have written enough reviews that led reactors to the title.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function criticQualifyingUserIDs(Collection $userIDs): Collection
    {
        $reviewerIDs = DB::table(MediaRating::TABLE_NAME)
            ->whereIn('user_id', $userIDs)
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) >= ?', [self::CRITIC_MIN_REVIEWS])
            ->pluck('user_id');

        if ($reviewerIDs->isEmpty()) {
            return collect();
        }

        return DB::table('reactions')
            ->join(MediaRating::TABLE_NAME, function ($join) {
                $join->on(MediaRating::TABLE_NAME . '.id', '=', 'reactions.reactable_id')
                    ->where('reactions.reactable_type', '=', MediaRating::class);
            })
            ->join('user_libraries', function ($join) {
                $join->on('user_libraries.user_id', '=', 'reactions.user_id')
                    ->on('user_libraries.trackable_type', '=', MediaRating::TABLE_NAME . '.model_type')
                    ->on('user_libraries.trackable_id', '=', MediaRating::TABLE_NAME . '.model_id');
            })
            ->where('reactions.reaction_type', '=', ReactionType::Helpful)
            ->where('user_libraries.status', '=', UserLibraryStatus::Completed)
            ->whereNull('user_libraries.deleted_at')
            ->whereNotNull('user_libraries.ended_at')
            ->whereColumn('user_libraries.ended_at', '>', 'reactions.created_at')
            ->whereIn(MediaRating::TABLE_NAME . '.user_id', $reviewerIDs)
            ->groupBy(MediaRating::TABLE_NAME . '.user_id')
            ->havingRaw('COUNT(*) >= ?', [self::CRITIC_MIN_CONVERSIONS])
            ->pluck(MediaRating::TABLE_NAME . '.user_id');
    }

    /**
     * Returns the number of the user's reviews that led a reactor to the title.
     *
     * @param User $user
     *
     * @return int
     */
    private function criticConversionCount(User $user): int
    {
        $ratings = MediaRating::withoutGlobalScopes()
            ->where('user_id', '=', $user->id)
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->get(['id', 'model_type', 'model_id']);

        $count = 0;

        foreach ($ratings as $rating) {
            $count += DB::table('reactions')
                ->join('user_libraries', function ($join) use ($rating) {
                    $join->on('user_libraries.user_id', '=', 'reactions.user_id')
                        ->where('user_libraries.trackable_type', '=', $rating->model_type)
                        ->where('user_libraries.trackable_id', '=', $rating->model_id);
                })
                ->where('reactions.reactable_type', '=', MediaRating::class)
                ->where('reactions.reactable_id', '=', $rating->id)
                ->where('reactions.reaction_type', '=', ReactionType::Helpful)
                ->where('user_libraries.status', '=', UserLibraryStatus::Completed)
                ->whereNull('user_libraries.deleted_at')
                ->whereNotNull('user_libraries.ended_at')
                ->whereColumn('user_libraries.ended_at', '>', 'reactions.created_at')
                ->count();
        }

        return $count;
    }

    /**
     * Returns the date the user's Nth library entry was added.
     *
     * @param User $user
     * @param int  $threshold
     *
     * @return Carbon|null
     */
    private function nthLibraryEntryDate(User $user, int $threshold): ?Carbon
    {
        $dates = DB::table('user_libraries')
            ->where('user_id', '=', $user->id)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->limit($threshold)
            ->pluck('created_at');

        return $dates->count() >= $threshold ? Carbon::parse((string) $dates->last()) : null;
    }

    /**
     * Returns the date of the user's Nth distinct local active day.
     *
     * @param User $user
     * @param int  $threshold
     *
     * @return Carbon|null
     */
    private function nthActiveDayDate(User $user, int $threshold): ?Carbon
    {
        $timezone = $user->timezone ?: 'UTC';
        $firstEventByDate = [];

        $accumulate = function (iterable $timestamps) use (&$firstEventByDate, $timezone) {
            foreach ($timestamps as $timestamp) {
                $local = Carbon::parse((string) $timestamp)->setTimezone($timezone);
                $date = $local->toDateString();

                if (!isset($firstEventByDate[$date]) || $local->lt($firstEventByDate[$date])) {
                    $firstEventByDate[$date] = $local;
                }
            }
        };

        $accumulate($user->userWatchedEpisodes()
            ->completed()
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->toBase()
            ->pluck('completed_at'));
        $accumulate(Comment::where('user_id', '=', $user->id)->pluck('created_at'));
        $accumulate(Reaction::where('user_id', '=', $user->id)->pluck('created_at'));

        ksort($firstEventByDate);
        $sortedDates = array_values($firstEventByDate);
        $unlockDate = $sortedDates[$threshold - 1] ?? null;

        return $unlockDate?->setTimezone(config('app.timezone'));
    }

    /**
     * Returns the date of the user's earliest qualifying binge.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function marathonerUnlockDate(User $user): ?Carbon
    {
        $completionsBySeason = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->where(UserWatchedEpisode::TABLE_NAME . '.date_precision', '=', ViewingDatePrecision::Exact)
            ->where(UserWatchedEpisode::TABLE_NAME . '.source', '!=', ViewingSource::Import)
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->groupBy(Episode::TABLE_NAME . '.season_id', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->selectRaw(Episode::TABLE_NAME . '.season_id as season_id, MIN(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at')
            ->get()
            ->groupBy('season_id')
            ->filter(fn (Collection $group) => $group->count() >= self::MARATHON_MIN_EPISODES);

        $seasonEpisodeCounts = $this->seasonEpisodeCounts($completionsBySeason->keys());
        $earliestEnd = null;

        foreach ($completionsBySeason as $seasonID => $group) {
            if ($group->count() < $seasonEpisodeCounts[(int) $seasonID]) {
                continue;
            }

            $timestamps = $group->pluck('completed_at')->map(fn (mixed $value) => Carbon::parse((string) $value))->sort()->values();
            $isBinged = true;

            for ($index = 1; $index < $timestamps->count(); $index++) {
                if ($timestamps[$index - 1]->diffInMinutes($timestamps[$index]) > self::MARATHON_MAX_GAP_MINUTES) {
                    $isBinged = false;
                    break;
                }
            }

            if (!$isBinged) {
                continue;
            }

            $end = $timestamps->last();

            if ($earliestEnd === null || $end->lt($earliestEnd)) {
                $earliestEnd = $end;
            }
        }

        return $earliestEnd;
    }

    /**
     * Returns the episode count of each of the given seasons.
     *
     * @param Collection $seasonIDs
     *
     * @return Collection Keyed by season ID.
     */
    private function seasonEpisodeCounts(Collection $seasonIDs): Collection
    {
        return DB::table(Episode::TABLE_NAME)
            ->whereIn('season_id', $seasonIDs)
            ->selectRaw('season_id, COUNT(*) as episode_count')
            ->groupBy('season_id')
            ->pluck('episode_count', 'season_id');
    }

    /**
     * Returns the date of the user's earliest qualifying night owl session.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function nightOwlUnlockDate(User $user): ?Carbon
    {
        $timezone = $user->timezone ?: 'UTC';

        $completions = $user->userWatchedEpisodes()
            ->completed()
            ->where('date_precision', '=', ViewingDatePrecision::Exact)
            ->where('source', '!=', ViewingSource::Import)
            ->selectRaw('episode_id, MIN(completed_at) as completed_at')
            ->groupBy('episode_id')
            ->toBase()
            ->pluck('completed_at');

        $byNight = [];

        foreach ($completions as $value) {
            $local = Carbon::parse((string) $value)->setTimezone($timezone);

            if ((int) $local->format('G') >= self::NIGHT_OWL_END_HOUR) {
                continue;
            }

            $byNight[$local->toDateString()][] = $value;
        }

        ksort($byNight);

        foreach ($byNight as $nightTimestamps) {
            if (count($nightTimestamps) >= self::NIGHT_OWL_MIN_EPISODES) {
                sort($nightTimestamps);

                return Carbon::parse($nightTimestamps[self::NIGHT_OWL_MIN_EPISODES - 1]);
            }
        }

        return null;
    }

    /**
     * Returns the date the user's first pro or plus entitlement was granted.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function vipUnlockDate(User $user): ?Carbon
    {
        if ($user->uuid === null) {
            return $user->subscribed_at;
        }

        $grantedAt = DB::table(UserEntitlement::TABLE_NAME)
            ->where('user_id', '=', $user->uuid)
            ->whereIn('key', ['pro', 'plus'])
            ->orderBy('granted_at')
            ->value('granted_at');

        return $grantedAt !== null ? Carbon::parse((string) $grantedAt) : $user->subscribed_at;
    }

    /**
     * Returns the date the user finished the last movie they needed to complete them all.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function cinephileUnlockDate(User $user): ?Carbon
    {
        $totalMovies = Anime::withoutGlobalScopes()->where('media_type_id', '=', TitleType::AnimeMovie)->count();
        $dates = $this->animeCompletionDates($user, TitleType::AnimeMovie);

        if ($totalMovies === 0 || $dates->count() < $totalMovies) {
            return null;
        }

        return $dates->map(fn (mixed $value) => Carbon::parse((string) $value))->sort()->last();
    }

    /**
     * Returns the date the user completed their earliest qualifying mecha anime.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function gearheadUnlockDate(User $user): ?Carbon
    {
        $animeIDs = $this->themeAnimeIDs('mecha');

        if ($animeIDs->isEmpty()) {
            return null;
        }

        $dates = $this->animeCompletionQuery()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->whereIn(Anime::TABLE_NAME . '.id', $animeIDs)
            ->selectRaw(Anime::TABLE_NAME . '.id as anime_id, MAX(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at')
            ->pluck('completed_at', 'anime_id');

        return $this->nthDate($dates->values(), 1);
    }

    /**
     * Returns the date of the user's earliest qualifying simulcast watch.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function simulcasterUnlockDate(User $user): ?Carbon
    {
        $completedAt = $this->simulcasterCompletionsQuery()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->orderBy(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->value(UserWatchedEpisode::TABLE_NAME . '.completed_at');

        return $completedAt !== null ? Carbon::parse((string) $completedAt) : null;
    }

    /**
     * Returns the date of the user's earliest qualifying speedrun.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function speedrunnerUnlockDate(User $user): ?Carbon
    {
        $completions = DB::table(UserWatchedEpisode::TABLE_NAME)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->join(Anime::TABLE_NAME, Anime::TABLE_NAME . '.id', '=', Season::TABLE_NAME . '.anime_id')
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->where(UserWatchedEpisode::TABLE_NAME . '.date_precision', '=', ViewingDatePrecision::Exact)
            ->where(UserWatchedEpisode::TABLE_NAME . '.source', '!=', ViewingSource::Import)
            ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at')
            ->where(Anime::TABLE_NAME . '.episode_count', '>=', self::SPEEDRUN_MIN_EPISODES)
            ->groupBy(Anime::TABLE_NAME . '.id', Anime::TABLE_NAME . '.episode_count', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->selectRaw(Anime::TABLE_NAME . '.id as anime_id, ' . Anime::TABLE_NAME . '.episode_count as episode_count, MIN(' . UserWatchedEpisode::TABLE_NAME . '.completed_at) as completed_at')
            ->get()
            ->groupBy('anime_id');

        $earliestEnd = null;

        foreach ($completions as $group) {
            if ($group->count() < $group->first()->episode_count) {
                continue;
            }

            $timestamps = $group->pluck('completed_at')->map(fn (mixed $value) => Carbon::parse((string) $value));

            if ($timestamps->min()->diffInHours($timestamps->max()) > self::SPEEDRUN_MAX_SPAN_HOURS) {
                continue;
            }

            $end = $timestamps->max();

            if ($earliestEnd === null || $end->lt($earliestEnd)) {
                $earliestEnd = $end;
            }
        }

        return $earliestEnd;
    }

    /**
     * Returns the date the user finished the last entry of their earliest qualifying set.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function completionistExtraordinaireUnlockDate(User $user): ?Carbon
    {
        $dates = $this->animeCompletionDates($user);

        if ($dates->isEmpty()) {
            return null;
        }

        $completedSet = $dates->keys()->flip();
        $relationMap = $this->animeRelationMap($dates->keys());
        $earliestEnd = null;

        foreach ($dates as $animeID => $completedAt) {
            $relatedIDs = $relationMap->get($animeID, collect());

            if ($relatedIDs->isEmpty() || !$relatedIDs->every(fn (int $relatedID) => $completedSet->has($relatedID))) {
                continue;
            }

            $end = $relatedIDs->concat([$animeID])
                ->map(fn (int $id) => Carbon::parse((string) $dates[$id]))
                ->max();

            if ($earliestEnd === null || $end->lt($earliestEnd)) {
                $earliestEnd = $end;
            }
        }

        return $earliestEnd;
    }

    /**
     * Returns the date of the user's first Tip Jar purchase.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function rockstarUnlockDate(User $user): ?Carbon
    {
        if ($user->uuid === null) {
            return null;
        }

        $purchasedAt = DB::table('consumable_purchases')
            ->where('user_id', '=', $user->uuid)
            ->whereNull('revoked_at')
            ->whereIn('product_id', $this->tipProductIDs())
            ->orderBy('purchased_at')
            ->value('purchased_at');

        return $purchasedAt !== null ? Carbon::parse((string) $purchasedAt) : null;
    }

    /**
     * Returns the date the user's review and conversion counts both first met their thresholds.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function criticUnlockDate(User $user): ?Carbon
    {
        $reviewDates = MediaRating::withoutGlobalScopes()
            ->where('user_id', '=', $user->id)
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->pluck('created_at');

        $reviewThresholdDate = $this->nthDate($reviewDates, self::CRITIC_MIN_REVIEWS);

        if ($reviewThresholdDate === null) {
            return null;
        }

        $conversionThresholdDate = $this->nthDate($this->criticConversionDates($user), self::CRITIC_MIN_CONVERSIONS);

        if ($conversionThresholdDate === null) {
            return null;
        }

        return $reviewThresholdDate->greaterThan($conversionThresholdDate) ? $reviewThresholdDate : $conversionThresholdDate;
    }

    /**
     * Returns the date of every one of the user's reviews that led a reactor to the title.
     *
     * @param User $user
     *
     * @return Collection
     */
    private function criticConversionDates(User $user): Collection
    {
        return DB::table('reactions')
            ->join(MediaRating::TABLE_NAME, function ($join) {
                $join->on(MediaRating::TABLE_NAME . '.id', '=', 'reactions.reactable_id')
                    ->where('reactions.reactable_type', '=', MediaRating::class);
            })
            ->join('user_libraries', function ($join) {
                $join->on('user_libraries.user_id', '=', 'reactions.user_id')
                    ->on('user_libraries.trackable_type', '=', MediaRating::TABLE_NAME . '.model_type')
                    ->on('user_libraries.trackable_id', '=', MediaRating::TABLE_NAME . '.model_id');
            })
            ->where(MediaRating::TABLE_NAME . '.user_id', '=', $user->id)
            ->whereNotNull(MediaRating::TABLE_NAME . '.description')
            ->where(MediaRating::TABLE_NAME . '.description', '!=', '')
            ->where('reactions.reaction_type', '=', ReactionType::Helpful)
            ->where('user_libraries.status', '=', UserLibraryStatus::Completed)
            ->whereNull('user_libraries.deleted_at')
            ->whereNotNull('user_libraries.ended_at')
            ->whereColumn('user_libraries.ended_at', '>', 'reactions.created_at')
            ->pluck('user_libraries.ended_at');
    }

    /**
     * Whether the user has ever tracked a title long before it caught on.
     *
     * @param User $user
     *
     * @return bool
     */
    private function qualifiesForTrendsetter(User $user): bool
    {
        return $this->trendsetterUnlockDate($user) !== null;
    }

    /**
     * Returns the date the user was first a trendsetter on some title.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function trendsetterUnlockDate(User $user): ?Carbon
    {
        $trendingDate = $this->trendsetterDates(collect([$user->id]))->get($user->id);

        return $trendingDate === null ? null : Carbon::parse($trendingDate);
    }

    /**
     * Returns the IDs of the given users who have ever tracked a title long before it caught on.
     *
     * @param Collection $userIDs
     *
     * @return Collection
     */
    private function trendsetterQualifyingUserIDs(Collection $userIDs): Collection
    {
        return $this->trendsetterDates($userIDs)->keys();
    }

    /**
     * Returns the date each of the given users was first a trendsetter on some title.
     *
     * @param Collection $userIDs
     *
     * @return Collection Keyed by user ID.
     */
    private function trendsetterDates(Collection $userIDs): Collection
    {
        $trendsetterDates = [];

        foreach ($this->trendingDates() as $trackableType => $trendingDates) {
            if (empty($trendingDates)) {
                continue;
            }

            $entries = DB::table('user_libraries')
                ->whereIn('user_id', $userIDs)
                ->where('trackable_type', '=', $trackableType)
                ->whereIn('trackable_id', array_keys($trendingDates))
                ->whereNull('deleted_at')
                ->whereNotNull('created_at')
                ->get(['user_id', 'trackable_id', 'created_at']);

            foreach ($entries as $entry) {
                $trendingDate = $trendingDates[$entry->trackable_id];

                if (Carbon::parse($entry->created_at)->addDays(self::TRENDSETTER_LEAD_DAYS)->greaterThan($trendingDate)) {
                    continue;
                }

                $trendsetterDates[$entry->user_id] = min($trendsetterDates[$entry->user_id] ?? $trendingDate, $trendingDate);
            }
        }

        return collect($trendsetterDates);
    }

    /**
     * Returns the date each title caught on since the achievement launched.
     *
     * @return array Keyed by model type and model ID.
     */
    private function trendingDates(): array
    {
        return Cache::remember('achievements:trending-dates', now()->addMinutes(30), function () {
            $thresholds = [
                Anime::class => self::TRENDSETTER_ANIME_THRESHOLD,
                Manga::class => self::TRENDSETTER_MANGA_THRESHOLD,
                Game::class => self::TRENDSETTER_GAME_THRESHOLD,
            ];
            $trendingDates = [];

            foreach ($thresholds as $trackableType => $threshold) {
                $trackableIDs = DB::table('user_libraries')
                    ->where('trackable_type', '=', $trackableType)
                    ->whereNull('deleted_at')
                    ->whereNotNull('created_at')
                    ->groupBy('trackable_id')
                    ->havingRaw('COUNT(*) >= ? AND SUM(created_at < ?) < ?', [$threshold, self::TRENDSETTER_START_DATE, $threshold])
                    ->pluck('trackable_id');

                $rankedEntries = DB::table('user_libraries')
                    ->where('trackable_type', '=', $trackableType)
                    ->whereIn('trackable_id', $trackableIDs)
                    ->whereNull('deleted_at')
                    ->whereNotNull('created_at')
                    ->selectRaw('trackable_id, created_at, ROW_NUMBER() OVER (PARTITION BY trackable_id ORDER BY created_at, id) as position');

                $trendingDates[$trackableType] = DB::query()
                    ->fromSub($rankedEntries, 'ranked_entries')
                    ->where('position', '=', $threshold)
                    ->pluck('created_at', 'trackable_id')
                    ->all();
            }

            return $trendingDates;
        });
    }
}
