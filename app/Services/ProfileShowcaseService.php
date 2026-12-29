<?php

namespace App\Services;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use App\Scopes\MorphTvRatingScope;
use App\Traits\Model\Remindable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ProfileShowcaseService
{
    /**
     * The model classes of the library kinds.
     *
     * @var array
     */
    const array TYPES = [
        UserLibraryKind::Anime => Anime::class,
        UserLibraryKind::Manga => Manga::class,
        UserLibraryKind::Game => Game::class,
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
     * The relations a title is shown with.
     *
     * @var array
     */
    const array TITLE_RELATIONS = ['genres', 'media', 'mediaLanguages', 'mediaStat', 'studios', 'themes', 'translation'];

    /**
     * The user the showcase belongs to.
     *
     * @var User $user
     */
    protected User $user;

    /**
     * The user who looks at the showcase.
     *
     * @var User|null $viewer
     */
    protected ?User $viewer;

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
     * @return array{kind: int, titles: Collection, watchedCounts: Collection}
     */
    public function inProgress(): array
    {
        foreach (self::TYPES as $kind => $type) {
            $titles = $this->user->whereTracked($type)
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
        $cacheKey = implode(':', ['profile-showcase', $this->user->id, $this->user->state_version, (int) $this->isOwner()]);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () {
            $statuses = $this->statusCounts();
            $meanScores = $this->ratings()
                ->groupBy('model_type')
                ->selectRaw('model_type, AVG(rating) as mean_score')
                ->pluck('mean_score', 'model_type');
            $totals = [
                UserLibraryKind::Anime => $this->watchedTotals(),
                UserLibraryKind::Manga => $this->completedTotals(
                    Manga::class,
                    'COALESCE(SUM(' . Manga::TABLE_NAME . '.chapter_count), 0) as total_count, COALESCE(SUM(' . Manga::TABLE_NAME . '.duration * ' . Manga::TABLE_NAME . '.page_count), 0) as total_duration'
                ),
                UserLibraryKind::Game => $this->completedTotals(
                    Game::class,
                    'COUNT(*) as total_count, COALESCE(SUM(' . Game::TABLE_NAME . '.duration), 0) as total_duration'
                ),
            ];

            return collect(self::TYPES)
                ->map(fn (string $type, int $kind) => [
                    'duration' => (int) $totals[$kind]->total_duration,
                    'count' => (int) $totals[$kind]->total_count,
                    'meanScore' => isset($meanScores[$type]) ? round((float) $meanScores[$type], 1) : null,
                    'statuses' => $statuses[$type] ?? [],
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
     * The number of titles in each library status keyed by model class.
     *
     * @return array
     */
    protected function statusCounts(): array
    {
        return $this->user->library()
            ->when(!$this->isOwner(), function ($query) {
                $query->where('is_hidden', '=', false);
            })
            ->whereIn('status', self::STATUSES)
            ->groupBy('trackable_type', 'status')
            ->selectRaw('trackable_type, status, COUNT(*) as total_count')
            ->toBase()
            ->get()
            ->groupBy('trackable_type')
            ->map(fn (Collection $counts) => $counts
                ->sortBy(fn (object $count) => array_search((int) $count->status, self::STATUSES, true))
                ->pluck('total_count', 'status')
                ->all())
            ->all();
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
     * The totals of the titles of a type the user completed.
     *
     * @param string $type
     * @param string $columns
     *
     * @return object
     */
    protected function completedTotals(string $type, string $columns): object
    {
        return $this->user->library()
            ->where('trackable_type', '=', $type)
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
     * The titles of the given rows in the order of the rows.
     *
     * @param Collection $rows
     *
     * @return Collection
     */
    protected function titles(Collection $rows): Collection
    {
        $titles = $rows->groupBy('type')
            ->map(fn (Collection $rows, string $type) => $type::whereKey($rows->pluck('key'))
                ->withoutIgnoreList()
                ->tap(fn ($query) => $this->loadDetails($query, $type))
                ->get()
                ->keyBy('id'));

        return $rows->toBase()
            ->map(fn ($row) => $titles[$row->type][$row->getAttribute('key')] ?? null)
            ->filter()
            ->values();
    }

    /**
     * Loads what a title is shown with onto the query.
     *
     * @param Builder|BelongsToMany $query
     * @param string                $type
     *
     * @return void
     */
    protected function loadDetails(Builder|BelongsToMany $query, string $type): void
    {
        $query->with(self::TITLE_RELATIONS)
            ->when($type === Anime::class, function ($query) {
                $query->with(['latestAiredEpisode', 'nextEpisode']);
            });

        if ($this->viewer === null) {
            return;
        }

        $belongsToViewer = function ($query) {
            $query->where('user_id', '=', $this->viewer->id);
        };

        $query->with(['library' => $belongsToViewer, 'mediaRatings' => $belongsToViewer])
            ->withExists(['favoriters as isFavorited' => $belongsToViewer])
            ->when(in_array(Remindable::class, class_uses_recursive($type)), function ($query) use ($belongsToViewer) {
                $query->withExists(['reminderers as isReminded' => $belongsToViewer]);
            });
    }

    /**
     * The library kind of a title.
     *
     * @param Anime|Manga|Game $title
     *
     * @return int
     */
    public static function kind(Anime|Manga|Game $title): int
    {
        return match ($title::class) {
            Manga::class => UserLibraryKind::Manga,
            Game::class => UserLibraryKind::Game,
            default => UserLibraryKind::Anime,
        };
    }
}
