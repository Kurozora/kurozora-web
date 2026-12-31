<?php

namespace App\Support;

use App\Enums\SpoilerSubjectType;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\PostPoll;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class PollRelease
{
    // Number of releases of each kind that are suggested
    const int MAX_RESULTS = 5;
    const int MAX_SUGGESTIONS = 12;

    /**
     * Returns the eager load of the release that closes a poll.
     *
     * @return Closure
     */
    public static function loader(): Closure
    {
        return fn (MorphTo $morphTo) => $morphTo->morphWith([
            Anime::class => ['translations'],
            Manga::class => ['translations'],
            Game::class => ['translations'],
            LiveAction::class => ['translations'],
            Episode::class => ['season.anime.translations'],
        ]);
    }

    /**
     * Returns the validation rules of the release that closes a poll.
     *
     * @param string $prefix
     *
     * @return array
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}poll.closes_with" => ['bail', 'nullable', 'array'],
            "{$prefix}poll.closes_with.type" => ['bail', "required_with:{$prefix}poll.closes_with", Rule::in(SpoilerSubjectType::getValues())],
            "{$prefix}poll.closes_with.id" => ['bail', "required_with:{$prefix}poll.closes_with"],
        ];
    }

    /**
     * Returns the release with the given type and ID if it's still ahead.
     *
     * @param array|null $attributes
     *
     * @return Model|null
     */
    public static function find(?array $attributes): ?Model
    {
        $release = SpoilerSubjects::find($attributes);

        return $release !== null && static::date($release)?->isFuture() ? $release : null;
    }

    /**
     * Returns the date the release comes out.
     *
     * @param Model $release
     *
     * @return Carbon|null
     */
    public static function date(Model $release): ?Carbon
    {
        if ($release instanceof Episode) {
            return $release->started_at === null ? null : Carbon::parse($release->started_at)->utc();
        }

        $date = $release instanceof Game ? $release->published_at : $release->started_at;
        $time = $release instanceof Anime || $release instanceof LiveAction ? $release->air_time : $release->publication_time;

        return $date === null ? null : Carbon::parse($date->toDateString(), 'Asia/Tokyo')
            ->setTimeFromTimeString($time ?? '09:00')
            ->utc();
    }

    /**
     * Returns the anime, manga or game the release belongs to.
     *
     * @param Model $release
     *
     * @return Model|null
     */
    public static function title(Model $release): ?Model
    {
        return $release instanceof Episode ? $release->season?->anime : $release;
    }

    /**
     * Returns the releases that match the query or that the user waits for.
     *
     * @param User   $user
     * @param string $query
     *
     * @return array[]
     */
    public static function suggestions(User $user, string $query): array
    {
        $query = trim($query);
        $titles = $query === '' ? static::trackedTitles($user) : static::search($query);

        return $titles->map(fn (Model $title) => static::nextRelease($title))
            ->filter()
            ->when($query === '', fn (Collection $releases) => $releases->sortBy(fn (Model $release) => static::date($release)))
            ->take(self::MAX_SUGGESTIONS)
            ->map(fn (Model $release) => static::forClient($release))
            ->values()
            ->all();
    }

    /**
     * Returns what the composer shows of a release.
     *
     * @param Model $release
     *
     * @return array
     */
    public static function forClient(Model $release): array
    {
        $subject = SpoilerSubjects::forClient($release);
        $date = static::date($release)->inUserTimezone()->isoFormat('ll');

        return [
            ...$subject,
            'episodeNumber' => $release instanceof Episode ? $release->number_total : null,
            'subtitle' => $release instanceof Episode ? $subject['subtitle'] . ' · ' . $date : $date,
            'closing' => $release instanceof Episode
                ? __('When Episode :x airs', ['x' => $release->number_total])
                : __('When it comes out'),
        ];
    }

    /**
     * Returns what the API shows of the release that closes a poll.
     *
     * @param Model $release
     *
     * @return array
     */
    public static function forResource(Model $release): array
    {
        return [
            'type' => SpoilerSubjectType::fromModel($release)->value,
            'id' => SpoilerSubjects::clientID($release),
            'title' => static::title($release)?->title ?? SpoilerSubjects::label($release),
            'episodeNumber' => $release instanceof Episode ? $release->number_total : null,
        ];
    }

    /**
     * Returns the sentence that says what closes the poll.
     *
     * @param PostPoll $poll
     *
     * @return string
     */
    public static function closingLine(PostPoll $poll): string
    {
        $release = $poll->closesWith;
        $title = static::title($release)?->title;

        if ($release instanceof Episode) {
            $replacements = ['x' => $title, 'y' => $release->number_total];

            return $poll->hasEnded()
                ? __('Closed when :x Episode :y aired', $replacements)
                : __('Closes when :x Episode :y airs', $replacements);
        }

        return $poll->hasEnded()
            ? __('Closed when :x came out', ['x' => $title])
            : __('Closes when :x comes out', ['x' => $title]);
    }

    /**
     * Returns what comes out next of an anime, manga or game.
     *
     * @param Model $title
     *
     * @return Model|null
     */
    private static function nextRelease(Model $title): ?Model
    {
        if ($title instanceof Anime && $title->nextEpisode !== null) {
            $title->nextEpisode->season?->setRelation('anime', $title);

            return $title->nextEpisode;
        }

        return static::date($title)?->isFuture() ? $title : null;
    }

    /**
     * Returns the titles in the user's library that have something coming out.
     *
     * @param User $user
     *
     * @return Collection
     */
    private static function trackedTitles(User $user): Collection
    {
        return (new Collection([Anime::class, Manga::class, Game::class, LiveAction::class]))
            ->flatMap(function (string $modelClass) use ($user) {
                $titleIDs = $user->library()
                    ->where('trackable_type', '=', $modelClass)
                    ->whereIn('status', [UserLibraryStatus::InProgress, UserLibraryStatus::Planning])
                    ->select('trackable_id');

                return $modelClass::with(static::eagerLoads($modelClass))
                    ->whereIn('id', $titleIDs)
                    ->where(fn (Builder $query) => $query->where($modelClass === Game::class ? 'published_at' : 'started_at', '>=', today())
                        ->when($modelClass === Anime::class, fn (Builder $query) => $query->orWhereHas('nextEpisode')))
                    ->limit(self::MAX_SUGGESTIONS)
                    ->get()
                    ->toBase();
            });
    }

    /**
     * Returns the anime, manga and games that match the query.
     *
     * @param string $query
     *
     * @return Collection
     */
    private static function search(string $query): Collection
    {
        return (new Collection([Anime::class, Manga::class, Game::class, LiveAction::class]))
            ->flatMap(fn (string $modelClass) => $modelClass::search($query)
                ->query(fn (Builder $builder) => $builder->with(static::eagerLoads($modelClass)))
                ->take(self::MAX_RESULTS * 2)
                ->get()
                ->toBase());
    }

    /**
     * Returns the relations a release of the title needs.
     *
     * @param string $modelClass
     *
     * @return string[]
     */
    private static function eagerLoads(string $modelClass): array
    {
        return $modelClass === Anime::class
            ? ['translations', 'media', 'nextEpisode.translations', 'nextEpisode.season']
            : ['translations', 'media'];
    }
}