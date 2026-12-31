<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Enums\SpoilerSubjectType;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Season;
use App\Models\User;
use App\Models\UserLibrary;
use App\Models\UserWatchedEpisode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

class SpoilerSubjects
{
    // Number of suggestions of each kind
    const int MAX_RECENT_EPISODES = 6;
    const int MAX_RECENT_TITLES = 3;
    const int MAX_RESULTS = 5;
    const int MAX_EPISODES = 100;
    const int MAX_NEXT_EPISODES = 12;

    // Number of viewings in which recent anime are looked for
    const int RECENT_VIEWINGS = 100;

    /**
     * Returns the eager load of what a post spoils and how far the user is.
     *
     * @param User|null $user
     *
     * @return callable
     */
    public static function loader(?User $user): callable
    {
        $loadsTitle = fn (Builder $query) => $query->with('translations')
            ->when($user, fn (Builder $query, User $user) => $query->addSelect([
                'is_finished' => static::finishedEntries($user, $query->getModel()::class)
                    ->whereColumn('trackable_id', '=', $query->qualifyColumn('id')),
            ]));

        return fn (MorphTo $morphTo) => $morphTo->constrain([
            Anime::class => $loadsTitle,
            Manga::class => $loadsTitle,
            Game::class => $loadsTitle,
            Episode::class => fn (Builder $query) => $query->with(['translations', 'season.anime.translations'])
                ->when($user, fn (Builder $query, User $user) => $query->addSelect([
                    'is_reached' => static::reachedEpisodes($user),
                    'is_finished' => static::finishedEntries($user, Anime::class)
                        ->where('trackable_id', '=', static::animeOfEpisode()),
                ])),
        ]);
    }

    /**
     * Whether the user the subject was loaded for is past it.
     *
     * @param Model $subject
     *
     * @return bool
     */
    public static function isPast(Model $subject): bool
    {
        return (bool) $subject->getAttribute('is_finished') || (bool) $subject->getAttribute('is_reached');
    }

    /**
     * Returns the recent or matching subjects a user can pick.
     *
     * @param User     $user
     * @param string   $query
     * @param int|null $animeID
     *
     * @return array[]
     */
    public static function suggestions(User $user, string $query, ?int $animeID): array
    {
        $query = trim($query);

        $subjects = match (true) {
            $animeID !== null => static::episodes($animeID, $query),
            $query === '' => static::recentEpisodes($user)->concat(static::recentTitles($user)),
            default => static::search($query),
        };

        return $subjects->map(fn (Model $subject) => static::forClient($subject))
            ->values()
            ->all();
    }

    /**
     * Returns the next or matching episodes and anime a user can watch with others.
     *
     * @param User     $user
     * @param string   $query
     * @param int|null $animeID
     *
     * @return array[]
     */
    public static function watchSuggestions(User $user, string $query, ?int $animeID): array
    {
        $query = trim($query);

        $subjects = match (true) {
            $animeID !== null => static::episodes($animeID, $query),
            $query === '' => $user->up_next_episodes()
                ->with(static::eagerLoads(SpoilerSubjectType::Episode()))
                ->reorder(Episode::TABLE_NAME . '.started_at', 'desc')
                ->limit(self::MAX_NEXT_EPISODES)
                ->get(),
            default => Anime::search($query)
                ->query(fn (Builder $builder) => $builder->with(static::eagerLoads(SpoilerSubjectType::Anime())))
                ->take(self::MAX_NEXT_EPISODES)
                ->get(),
        };

        return $subjects->map(fn (Model $subject) => static::forClient($subject))
            ->values()
            ->all();
    }

    /**
     * Returns the subject with the given type and ID.
     *
     * @param array|null $attributes
     *
     * @return Model|null
     */
    public static function find(?array $attributes): ?Model
    {
        if (empty($attributes['type']) || empty($attributes['id']) || !SpoilerSubjectType::hasValue($attributes['type'])) {
            return null;
        }

        $type = SpoilerSubjectType::fromValue($attributes['type']);
        $id = (string) $attributes['id'];
        $column = ctype_digit($id) ? 'id' : 'public_id';

        if ($column === 'public_id' && $type->isNot(SpoilerSubjectType::Episode)) {
            return null;
        }

        return $type->model()::with(static::eagerLoads($type))->firstWhere($column, '=', $id);
    }

    /**
     * Returns the ID clients use for the subject.
     *
     * @param Model $subject
     *
     * @return string
     */
    public static function clientID(Model $subject): string
    {
        return (string) ($subject instanceof Episode ? $subject->public_id : $subject->getKey());
    }

    /**
     * Returns the name of the subject.
     *
     * @param Model $subject
     *
     * @return string
     */
    public static function label(Model $subject): string
    {
        if (!$subject instanceof Episode) {
            return static::titleOf($subject);
        }

        $number = __('Episode :n', ['n' => $subject->number_total]);
        $anime = $subject->season?->anime;

        return $anime === null ? $number : static::titleOf($anime) . ' · ' . $number;
    }

    /**
     * Returns the name of a title.
     *
     * @param Model $title
     *
     * @return string
     */
    private static function titleOf(Model $title): string
    {
        return $title->title ?? (string) $title->original_title;
    }

    /**
     * Returns what the composer shows of a subject.
     *
     * @param Model $subject
     *
     * @return array
     */
    public static function forClient(Model $subject): array
    {
        $type = SpoilerSubjectType::fromModel($subject);
        $title = $subject instanceof Episode ? $subject->season?->anime : $subject;

        return [
            'type' => $type->value,
            'id' => static::clientID($subject),
            'label' => static::label($subject),
            'title' => $title === null ? static::label($subject) : static::titleOf($title),
            'subtitle' => $subject instanceof Episode ? __('Episode :n', ['n' => $subject->number_total]) : $type->title(),
            'episodeTitle' => $subject instanceof Episode ? $subject->title : null,
            'imageType' => $title === null ? SpoilerSubjectType::Anime : SpoilerSubjectType::fromModel($title)->value,
            'imageURL' => $title?->getFirstMediaFullUrl(MediaCollection::Poster()) ?: asset('images/placeholders/anime_poster.webp'),
        ];
    }

    /**
     * Returns the last episode the user watched of each recent anime.
     *
     * @param User $user
     *
     * @return Collection
     */
    private static function recentEpisodes(User $user): Collection
    {
        $episodeIDs = $user->userWatchedEpisodes()
            ->completed()
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_VIEWINGS)
            ->pluck('episode_id')
            ->unique()
            ->values();
        $positions = $episodeIDs->flip();

        return Episode::with(static::eagerLoads(SpoilerSubjectType::Episode()))
            ->whereKey($episodeIDs)
            ->get()
            ->filter(fn (Episode $episode) => $episode->season?->anime !== null)
            ->sortBy(fn (Episode $episode) => $positions[$episode->id])
            ->unique(fn (Episode $episode) => $episode->season->anime_id)
            ->take(self::MAX_RECENT_EPISODES)
            ->toBase();
    }

    /**
     * Returns the manga, games and live action the user is busy with.
     *
     * @param User $user
     *
     * @return Collection
     */
    private static function recentTitles(User $user): Collection
    {
        return (new Collection([SpoilerSubjectType::Manga(), SpoilerSubjectType::Game(), SpoilerSubjectType::LiveAction()]))
            ->flatMap(function (SpoilerSubjectType $type) use ($user) {
                $titleIDs = $user->library()
                    ->where('trackable_type', '=', $type->model())
                    ->where('status', '=', UserLibraryStatus::InProgress)
                    ->orderByDesc('updated_at')
                    ->limit(self::MAX_RECENT_TITLES)
                    ->pluck('trackable_id');
                $positions = $titleIDs->flip();

                return $type->model()::with(static::eagerLoads($type))
                    ->whereKey($titleIDs)
                    ->get()
                    ->sortBy(fn (Model $title) => $positions[$title->getKey()]);
            });
    }

    /**
     * Returns the titles that match the query.
     *
     * @param string $query
     *
     * @return Collection
     */
    private static function search(string $query): Collection
    {
        $types = [SpoilerSubjectType::Anime(), SpoilerSubjectType::Manga(), SpoilerSubjectType::Game(), SpoilerSubjectType::LiveAction()];
        $results = array_map(fn (SpoilerSubjectType $type) => $type->model()::search($query)
            ->query(fn (Builder $builder) => $builder->with(static::eagerLoads($type)))
            ->take(self::MAX_RESULTS)
            ->get()
            ->values(), $types);

        // Interleaved so no single type crowds out the others.
        return (new Collection(range(0, self::MAX_RESULTS - 1)))
            ->flatMap(fn (int $position) => array_map(fn ($titles) => $titles->get($position), $results))
            ->filter();
    }

    /**
     * Returns the episodes of an anime that match the query by number or title.
     *
     * @param int    $animeID
     * @param string $query
     *
     * @return Collection
     */
    private static function episodes(int $animeID, string $query): Collection
    {
        return Episode::with(static::eagerLoads(SpoilerSubjectType::Episode()))
            ->whereIn('season_id', Season::withoutGlobalScopes()->select('id')->where('anime_id', '=', $animeID))
            ->when(ctype_digit($query), fn (Builder $builder) => $builder->where('number_total', 'like', $query . '%'))
            ->when($query !== '' && !ctype_digit($query), fn (Builder $builder) => $builder->whereTranslationLike('title', '%' . addcslashes($query, '%_\\') . '%'))
            ->orderBy('number_total')
            ->limit(self::MAX_EPISODES)
            ->get()
            ->toBase();
    }

    /**
     * Returns the relations the name and image of a subject need.
     *
     * @param SpoilerSubjectType $type
     *
     * @return string[]
     */
    private static function eagerLoads(SpoilerSubjectType $type): array
    {
        return $type->is(SpoilerSubjectType::Episode)
            ? ['translations', 'season.anime.translations', 'season.anime.media']
            : ['translations', 'media'];
    }

    /**
     * Returns the query that finds an episode the user watched at or after the outer one.
     *
     * @param User $user
     *
     * @return Builder
     */
    private static function reachedEpisodes(User $user): Builder
    {
        $viewings = UserWatchedEpisode::TABLE_NAME;

        return UserWatchedEpisode::query()
            ->selectRaw('1')
            ->join(Episode::TABLE_NAME . ' as watched_episodes', 'watched_episodes.id', '=', $viewings . '.episode_id')
            ->join(Season::TABLE_NAME . ' as watched_seasons', 'watched_seasons.id', '=', 'watched_episodes.season_id')
            ->where($viewings . '.user_id', '=', $user->id)
            ->completed()
            ->where('watched_seasons.anime_id', '=', static::animeOfEpisode())
            ->whereColumn('watched_episodes.number_total', '>=', Episode::TABLE_NAME . '.number_total')
            ->limit(1);
    }

    /**
     * Returns the query that finds a title the user completed before.
     *
     * @param User   $user
     * @param string $modelClass
     *
     * @return Builder
     */
    private static function finishedEntries(User $user, string $modelClass): Builder
    {
        return UserLibrary::query()
            ->selectRaw('1')
            ->where('user_id', '=', $user->id)
            ->where('trackable_type', '=', $modelClass)
            ->where(fn (Builder $query) => $query->where('status', '=', UserLibraryStatus::Completed)
                ->orWhere('is_rewatching', '=', true))
            ->limit(1);
    }

    /**
     * Returns the query that finds the anime of the outer episode.
     *
     * @return Builder
     */
    private static function animeOfEpisode(): Builder
    {
        return Season::withoutGlobalScopes()
            ->from(Season::TABLE_NAME . ' as spoiled_seasons')
            ->select('spoiled_seasons.anime_id')
            ->whereColumn('spoiled_seasons.id', '=', Episode::TABLE_NAME . '.season_id');
    }
}
