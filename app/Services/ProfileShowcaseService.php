<?php

namespace App\Services;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use App\Scopes\MorphTvRatingScope;
use App\Traits\LoadsTitles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ProfileShowcaseService
{
    use LoadsTitles;

    /**
     * The model classes of the library kinds.
     *
     * @var array
     */
    const array TYPES = [
        UserLibraryKind::Anime => Anime::class,
        UserLibraryKind::Manga => Manga::class,
        UserLibraryKind::Novel => Manga::class,
        UserLibraryKind::Game => Game::class,
        UserLibraryKind::LiveAction => LiveAction::class,
    ];

    /**
     * The library statuses in the order a showcase lists them.
     *
     * @var array
     */
    const array STATUSES = [
        UserLibraryStatus::InProgress,
        UserLibraryStatus::Completed,
        UserLibraryStatus::Planning,
        UserLibraryStatus::OnHold,
        UserLibraryStatus::Dropped,
        UserLibraryStatus::Interested,
    ];

    /**
     * The most titles the favorites shelf shows.
     *
     * @var int
     */
    const int MAXIMUM_FAVORITES = 10;

    /**
     * The most titles in progress a showcase shows.
     *
     * @var int
     */
    const int MAXIMUM_IN_PROGRESS = 2;

    /**
     * The most achievements a showcase shows.
     *
     * @var int
     */
    const int MAXIMUM_ACHIEVEMENTS = 5;

    /**
     * The user the showcase belongs to.
     *
     * @var User $user
     */
    protected User $user;

    /**
     * The user the showcase belongs to.
     *
     * @return User
     */
    public function user(): User
    {
        return $this->user;
    }

    /**
     * Create a new service instance.
     *
     * @param User      $user
     * @param User|null $viewer
     */
    public function __construct(User $user, ?User $viewer)
    {
        $this->user = $user;
        $this->viewer = $viewer;
    }

    /**
     * The titles the user favorited last.
     *
     * @return Collection
     */
    public function favorites(): Collection
    {
        return $this->titles(
            $this->withoutHiddenTitles($this->user->favorites(), 'favorable')
                ->whereIn('favorable_type', self::TYPES)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(self::MAXIMUM_FAVORITES)
                ->get(['favorable_type as type', 'favorable_id as key'])
        );
    }

    /**
     * The titles the user rated highest.
     *
     * @return Collection
     */
    public function highestRated(): Collection
    {
        return $this->titles(
            $this->withoutHiddenTitles($this->ratings(), 'model')
                ->orderBy('rating', 'desc')
                ->orderBy('id', 'desc')
                ->limit(self::MAXIMUM_FAVORITES)
                ->get(['model_type as type', 'model_id as key'])
        );
    }

    /**
     * The titles in progress the user updated last.
     *
     * @param int[]|null $kinds
     *
     * @return array{kind: int, titles: Collection, watchedCounts: Collection}
     */
    public function inProgress(?array $kinds = null): array
    {
        foreach (Arr::only(self::TYPES, $kinds ?? array_keys(self::TYPES)) as $kind => $type) {
            $titles = UserLibraryKind::constrain($this->user->whereTracked($type), $kind)
                ->withoutIgnoreList()
                ->wherePivot('status', '=', UserLibraryStatus::InProgress)
                ->when(!$this->isOwner(), function ($query) {
                    $query->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false);
                })
                ->tap(fn ($query) => $this->loadDetails($query, $type))
                ->orderBy(UserLibrary::TABLE_NAME . '.updated_at', 'desc')
                ->limit(self::MAXIMUM_IN_PROGRESS)
                ->get();

            if ($titles->isNotEmpty()) {
                return [
                    'kind' => $kind,
                    'titles' => $titles,
                    'watchedCounts' => $kind === UserLibraryKind::Anime
                        ? $this->user->watchedEpisodeCounts($titles->pluck('id'))
                        : collect(),
                ];
            }
        }

        return [
            'kind' => UserLibraryKind::Anime,
            'titles' => collect(),
            'watchedCounts' => collect(),
        ];
    }

    /**
     * The achievements the user unlocked first.
     *
     * @return Collection
     */
    public function achievements(): Collection
    {
        return Achievement::achievedByUser($this->user)
            ->whereNotNull(UserAchievement::TABLE_NAME . '.id')
            ->with('media')
            ->withExists('media as has_symbol')
            ->orderBy('has_symbol', 'desc')
            ->orderBy(UserAchievement::TABLE_NAME . '.created_at')
            ->orderBy(Achievement::TABLE_NAME . '.name')
            ->limit(self::MAXIMUM_ACHIEVEMENTS)
            ->get();
    }

    /**
     * The totals of the user's library keyed by library kind.
     *
     * @return array<int, array{duration: int, count: int, meanScore: float|null, statuses: array<int, int>}>
     */
    public function tracking(): array
    {
        $cacheKey = implode(':', ['profile-showcase', $this->user->id, $this->user->state_version, (int) $this->isOwner(), (int) UserLibraryKind::separatesNovels()]);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () {
            $statuses = $this->statusCounts();
            $meanScores = $this->groupByKind($this->ratings(), MediaRating::TABLE_NAME, 'model')
                ->selectRaw('AVG(' . MediaRating::TABLE_NAME . '.rating) as mean_score')
                ->toBase()
                ->get()
                ->mapWithKeys(fn (object $score) => [$this->kindOfRow($score) => $score->mean_score]);
            $liveActionColumns = 'COALESCE(SUM(' . LiveAction::TABLE_NAME . '.episode_count), 0) as total_count, COALESCE(SUM(' . LiveAction::TABLE_NAME . '.duration * ' . LiveAction::TABLE_NAME . '.episode_count), 0) as total_duration';
            $mangaColumns = 'COALESCE(SUM(' . Manga::TABLE_NAME . '.chapter_count), 0) as total_count, COALESCE(SUM(' . Manga::TABLE_NAME . '.duration * ' . Manga::TABLE_NAME . '.page_count), 0) as total_duration';
            $totals = [
                UserLibraryKind::Anime => $this->watchedTotals(),
                UserLibraryKind::Manga => $this->completedTotals(UserLibraryKind::Manga, $mangaColumns),
                UserLibraryKind::Novel => $this->completedTotals(UserLibraryKind::Novel, $mangaColumns),
                UserLibraryKind::Game => $this->completedTotals(
                    UserLibraryKind::Game,
                    'COUNT(*) as total_count, COALESCE(SUM(' . Game::TABLE_NAME . '.duration), 0) as total_duration'
                ),
                UserLibraryKind::LiveAction => $this->completedTotals(UserLibraryKind::LiveAction, $liveActionColumns),
            ];

            return collect(self::TYPES)
                ->map(fn (string $type, int $kind) => [
                    'duration' => (int) $totals[$kind]->total_duration,
                    'count' => (int) $totals[$kind]->total_count,
                    'meanScore' => isset($meanScores[$kind]) ? round((float) $meanScores[$kind], 1) : null,
                    'statuses' => $statuses[$kind] ?? [],
                ])
                ->all();
        });
    }

    /**
     * Whether the user looks at their own showcase.
     *
     * @return bool
     */
    protected function isOwner(): bool
    {
        return $this->viewer !== null && $this->viewer->is($this->user);
    }

    /**
     * The user's ratings of titles.
     *
     * @return Builder
     */
    protected function ratings(): Builder
    {
        return MediaRating::withoutGlobalScope(MorphTvRatingScope::class)
            ->where('user_id', '=', $this->user->id)
            ->whereIn('model_type', self::TYPES)
            ->where('rating', '>', 0);
    }

    /**
     * The number of titles in each library status keyed by library kind.
     *
     * @return array
     */
    protected function statusCounts(): array
    {
        $library = UserLibrary::TABLE_NAME;

        return $this->groupByKind($this->user->library(), $library, 'trackable')
            ->when(!$this->isOwner(), function ($query) use ($library) {
                $query->where($library . '.is_hidden', '=', false);
            })
            ->whereIn($library . '.status', self::STATUSES)
            ->groupBy($library . '.status')
            ->selectRaw($library . '.status, COUNT(*) as total_count')
            ->toBase()
            ->get()
            ->groupBy(fn (object $count) => $this->kindOfRow($count))
            ->map(fn (Collection $counts) => $counts
                ->sortBy(fn (object $count) => array_search((int) $count->status, self::STATUSES, true))
                ->pluck('total_count', 'status')
                ->all())
            ->all();
    }

    /**
     * Groups rows about titles by library kind.
     *
     * @param Builder|HasMany $query
     * @param string          $table
     * @param string          $morphName
     *
     * @return Builder|HasMany
     */
    protected function groupByKind(Builder|HasMany $query, string $table, string $morphName): Builder|HasMany
    {
        $typeColumn = $table . '.' . $morphName . '_type';

        return UserLibraryKind::selectKind($query, $typeColumn, $table . '.' . $morphName . '_id')
            ->groupBy($typeColumn, 'is_novel')
            ->selectRaw($typeColumn . ' as title_type');
    }

    /**
     * The library kind of a row grouped by kind.
     *
     * @param object $row
     *
     * @return int
     */
    protected function kindOfRow(object $row): int
    {
        return UserLibraryKind::fromRow($row, $row->title_type);
    }

    /**
     * The number and duration of the episodes the user watched.
     *
     * @return object
     */
    protected function watchedTotals(): object
    {
        return UserWatchedEpisode::completed()
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $this->user->id)
            ->join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(' . Episode::TABLE_NAME . '.duration), 0) as total_duration')
            ->toBase()
            ->first();
    }

    /**
     * The totals of the titles of a kind the user completed.
     *
     * @param int    $kind
     * @param string $columns
     *
     * @return object
     */
    protected function completedTotals(int $kind, string $columns): object
    {
        $type = self::TYPES[$kind];

        return UserLibraryKind::constrainMorph($this->user->library(), $kind, 'trackable_type', 'trackable_id')
            ->where('status', '=', UserLibraryStatus::Completed)
            ->join($type::TABLE_NAME, $type::TABLE_NAME . '.id', '=', UserLibrary::TABLE_NAME . '.trackable_id')
            ->selectRaw($columns)
            ->toBase()
            ->first();
    }

    /**
     * Leaves out titles hidden from other people's view of the library.
     *
     * @param Builder|HasMany $query
     * @param string          $morphName
     *
     * @return Builder|HasMany
     */
    protected function withoutHiddenTitles(Builder|HasMany $query, string $morphName): Builder|HasMany
    {
        return $query->when(!$this->isOwner(), function ($query) use ($morphName) {
            $query->whereNotExists(function ($query) use ($morphName) {
                $query->selectRaw('1')
                    ->from(UserLibrary::TABLE_NAME)
                    ->where(UserLibrary::TABLE_NAME . '.user_id', '=', $this->user->id)
                    ->whereColumn(UserLibrary::TABLE_NAME . '.trackable_type', '=', $morphName . '_type')
                    ->whereColumn(UserLibrary::TABLE_NAME . '.trackable_id', '=', $morphName . '_id')
                    ->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', true)
                    ->whereNull(UserLibrary::TABLE_NAME . '.deleted_at');
            });
        });
    }

    /**
     * The library kind of a title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return int
     */
    public static function kind(Anime|Manga|Game|LiveAction $title): int
    {
        return UserLibraryKind::fromTitle($title);
    }
}
