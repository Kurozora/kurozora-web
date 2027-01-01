<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\Status;
use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Media;
use App\Models\MediaRating;
use App\Models\MediaStat;
use App\Models\Studio;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserReminder;
use App\Support\Media\ImageSizeGenerator;
use Carbon\Carbon;
use Collator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\Support\UrlGenerator\UrlGeneratorFactory;

class LibraryCopyService
{
    /**
     * The number of titles sent at once.
     *
     * @var int PART_SIZE
     */
    const int PART_SIZE = 2000;

    /**
     * The statuses of titles with an upcoming release.
     *
     * @var int[] SCHEDULED_STATUSES
     */
    const array SCHEDULED_STATUSES = [
        Status::AnimeNotAiringYet,
        Status::AnimeCurrentlyAiring,
        Status::MangaNotPublishedYet,
        Status::MangaCurrentlyPublishing,
        Status::GameNotPublishedYet,
        Status::GameCurrentlyPublishing,
        Status::LiveActionNotAiringYet,
        Status::LiveActionCurrentlyAiring,
    ];

    /**
     * The owner of the library, or null when a browser keeps it.
     *
     * @var User|null $owner
     */
    protected ?User $owner;

    /**
     * The user looking at the library.
     *
     * @var User|null $viewer
     */
    protected ?User $viewer;

    /**
     * The kind of the library.
     *
     * @var int $kind
     */
    protected int $kind;

    /**
     * The class of the library's titles.
     *
     * @var class-string<Model> $modelClass
     */
    protected string $modelClass;

    /**
     * Creates a copy of a library for the visitor looking at it.
     *
     * @param User|null $owner
     * @param User|null $viewer
     * @param int       $kind
     */
    public function __construct(?User $owner, ?User $viewer, int $kind)
    {
        $this->owner = $owner;
        $this->viewer = $viewer;
        $this->kind = $kind;
        $this->modelClass = UserLibraryKind::modelClass($kind);
    }

    /**
     * The address of the titles in a user's library of a kind.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return string
     */
    public static function titlesURL(User $user, int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime => route('profile.anime.library.titles', $user, false),
            UserLibraryKind::Manga => route('profile.manga.library.titles', $user, false),
            UserLibraryKind::Novel => route('profile.novels.library.titles', $user, false),
            UserLibraryKind::Game => route('profile.games.library.titles', $user, false),
            UserLibraryKind::LiveAction => route('profile.live-action.library.titles', $user, false),
        };
    }

    /**
     * The address of a user's library of a kind, or of the one the browser keeps for guests.
     *
     * @param User|null $user
     * @param int       $kind
     *
     * @return string
     */
    public static function pageURL(?User $user, int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime => $user ? route('profile.anime.library', $user, false) : route('animelist', absolute: false),
            UserLibraryKind::Manga => $user ? route('profile.manga.library', $user, false) : route('mangalist', absolute: false),
            UserLibraryKind::Novel => $user ? route('profile.novels.library', $user, false) : route('novellist', absolute: false),
            UserLibraryKind::Game => $user ? route('profile.games.library', $user, false) : route('gamelist', absolute: false),
            UserLibraryKind::LiveAction => $user ? route('profile.live-action.library', $user, false) : route('liveactionlist', absolute: false),
        };
    }

    /**
     * The number of titles in the library.
     *
     * @return int
     */
    public function total(): int
    {
        return $this->query()->count();
    }

    /**
     * What changed in the library since the given time.
     *
     * @param Carbon $since
     * @param bool   $includesSchedules
     *
     * @return array
     */
    public function changes(Carbon $since, bool $includesSchedules): array
    {
        $removals = UserLibrary::onlyTrashed()
            ->where('user_id', '=', $this->owner->id)
            ->where('trackable_type', '=', $this->modelClass)
            ->where('deleted_at', '>=', $since)
            ->select('trackable_id');

        return $this->part(1, $since, $includesSchedules) + [
            'removed' => $this->modelClass::withoutGlobalScopes()
                ->whereIn('id', $removals)
                ->pluck('slug')
                ->all(),
        ];
    }

    /**
     * A part of the library, or the titles that changed since the given time.
     *
     * @param int         $part
     * @param Carbon|null $since
     * @param bool        $includesSchedules
     *
     * @return array
     */
    public function part(int $part, ?Carbon $since = null, bool $includesSchedules = true): array
    {
        $syncedAt = now()->subSecond()->timestamp;
        $library = UserLibrary::TABLE_NAME;
        $titles = $this->modelClass::TABLE_NAME;
        $total = $this->total();
        $rows = $this->query()
            ->when($since, function (QueryBuilder $query, Carbon $since) use ($library, $titles, $includesSchedules) {
                $query->where(function (QueryBuilder $query) use ($library, $titles, $since, $includesSchedules) {
                    $query->where($library . '.updated_at', '>=', $since)
                        ->when($includesSchedules, function (QueryBuilder $query) use ($titles) {
                            $query->orWhereIn($titles . '.status_id', self::SCHEDULED_STATUSES);
                        });
                });
            })
            ->orderBy($library . '.id')
            ->offset(($part - 1) * self::PART_SIZE)
            ->limit(self::PART_SIZE)
            ->get([
                ...array_map(fn (string $column) => $titles . '.' . $column, $this->titleColumns()),
                $library . '.status as library_status',
                $library . '.is_hidden as library_is_hidden',
                $library . '.created_at as library_created_at',
                $library . '.updated_at as library_updated_at',
            ]);

        $isPartial = $rows->count() === self::PART_SIZE;

        return [
            'total' => $total,
            'parts' => $since === null ? (int) ceil($total / self::PART_SIZE) : ($isPartial ? 2 : 1),
            'syncedAt' => $syncedAt,
            'images' => $this->imageAddresses(),
            'titles' => $this->columns($rows),
        ];
    }

    /**
     * The titles a browser keeps.
     *
     * @param string[] $slugs
     *
     * @return array
     */
    public function titles(array $slugs): array
    {
        $titles = $this->modelClass::TABLE_NAME;
        $rows = $this->modelClass::whereIn($titles . '.slug', $slugs)
            ->orderBy($titles . '.id')
            ->toBase()
            ->get(array_map(fn (string $column) => $titles . '.' . $column, $this->titleColumns()));

        return [
            'syncedAt' => now()->timestamp,
            'images' => $this->imageAddresses(),
            'titles' => $this->columns($rows),
        ];
    }

    /**
     * The slugs of the library's titles by status and key, in the given order.
     *
     * @param string $column
     * @param string $direction
     *
     * @return array
     */
    public function arrange(string $column, string $direction): array
    {
        $library = UserLibrary::TABLE_NAME;
        $titles = $this->modelClass::TABLE_NAME;
        $rows = $this->query()
            ->orderBy($library . '.id')
            ->get([
                $titles . '.id',
                $titles . '.slug',
                $library . '.status as library_status',
                match ($column) {
                    'title', 'rating_average', 'my_rating' => $titles . '.original_title as value',
                    'added_at' => $library . '.created_at as value',
                    'updated_at' => $library . '.updated_at as value',
                    default => $titles . '.' . $column . ' as value',
                },
            ]);
        $values = $this->orderValues($rows, $column);
        $compare = $column === 'title' ? $this->collator()->compare(...) : fn (mixed $value, mixed $otherValue) => $value <=> $otherValue;
        $sign = $direction === 'desc' ? -1 : 1;
        [$known, $missing] = $rows->partition(fn (object $row) => !empty($values[$row->id]));

        return $known
            ->sort(fn (object $row, object $otherRow) => $sign * $compare($values[$row->id], $values[$otherRow->id]))
            ->concat($missing)
            ->groupBy('library_status')
            ->map(fn (Collection $rows) => $rows->pluck('slug', 'id')->all())
            ->all();
    }

    /**
     * The values titles are ordered by, by title.
     *
     * @param Collection $rows
     * @param string     $column
     *
     * @return array
     */
    protected function orderValues(Collection $rows, string $column): array
    {
        $keys = $rows->pluck('id')->all();
        $values = $rows->pluck('value', 'id');

        return match ($column) {
            'title' => array_filter(array_map(fn (object $translation) => $translation->title, $this->translations($keys))) + $values->all(),
            'rating_average' => array_map(fn (mixed $average) => round((float) $average, 4), $this->averages($keys)),
            'my_rating' => array_map(floatval(...), $this->ratings($this->viewer)),
            'started_at', 'ended_at', 'published_at' => $values->map($this->day(...))->all(),
            default => $values->all(),
        };
    }

    /**
     * The collator that orders titles like the browser does.
     *
     * @return Collator
     */
    protected function collator(): Collator
    {
        $collator = new Collator('en');
        $collator->setStrength(Collator::PRIMARY);
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);

        return $collator;
    }

    /**
     * The titles in the library the viewer can see.
     *
     * @return QueryBuilder
     */
    protected function query(): QueryBuilder
    {
        return UserLibraryKind::constrain($this->owner->whereTracked($this->modelClass), $this->kind)
            ->withoutIgnoreList()
            ->when(!$this->isOwner(), function ($query) {
                $query->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false);
            })
            ->toBase();
    }

    /**
     * The columns of the titles the copy needs.
     *
     * @return string[]
     */
    protected function titleColumns(): array
    {
        return [
            'id',
            'slug',
            'original_title',
            'media_type_id',
            'status_id',
            'tv_rating_id',
            'duration',
            'rank_total',
            'view_count',
            ...match ($this->modelClass) {
                Anime::class => ['episode_count', 'started_at', 'ended_at', 'air_time', 'air_day'],
                Manga::class => ['chapter_count', 'volume_count', 'started_at', 'ended_at', 'publication_time', 'publication_day'],
                Game::class => ['edition_count', 'published_at'],
                LiveAction::class => ['episode_count', 'started_at', 'ended_at', 'air_time', 'air_day'],
            },
        ];
    }

    /**
     * The values of each field of the given titles.
     *
     * @param Collection $rows
     *
     * @return array
     */
    protected function columns(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $keys = $rows->pluck('id')->all();
        $translations = $this->translations($keys);
        $genres = $this->genres($keys);
        $studios = $this->studios($keys);
        $posters = $this->images($keys, MediaCollection::Poster);
        $banners = $this->images($keys, MediaCollection::Banner);
        $averages = $this->averages($keys);
        $schedules = $this->schedules($rows);
        $favorites = $this->owner === null ? [] : $this->marks(UserFavorite::query(), 'favorable');
        $reminders = $this->isOwner() ? $this->marks(UserReminder::query(), 'remindable') : [];
        $ratings = $this->ratings($this->owner);
        $fields = [];

        foreach ($rows as $row) {
            $key = $row->id;
            $values = [
                'slug' => $row->slug,
                'title' => $translations[$key]->title ?? $row->original_title,
                'tagline' => $translations[$key]->tagline ?? null,
                'favorite' => (int) isset($favorites[$key]),
                'rating' => (float) ($ratings[$key] ?? 0),
                'type' => $this->typeName((int) $row->media_type_id),
                'airing' => $this->statusName((int) $row->status_id),
                'tvRating' => $this->tvRatingName((int) $row->tv_rating_id),
                'genres' => localized_list($genres[$key] ?? []),
                'studio' => $studios[$key] ?? null,
                'episodes' => $row->episode_count ?? null,
                'chapters' => $row->chapter_count ?? null,
                'volumes' => $row->volume_count ?? null,
                'editions' => $row->edition_count ?? null,
                'duration' => $row->duration,
                'schedule' => $schedules[$key] ?? null,
                'rank' => $row->rank_total,
                'views' => $row->view_count,
                'average' => round((float) ($averages[$key] ?? 0), 4),
                'start' => $this->day($row->started_at ?? $row->published_at ?? null),
                'end' => $this->day($row->ended_at ?? null),
                'poster' => $posters[$key] ?? null,
                'banner' => $banners[$key] ?? null,
            ];

            if ($this->owner !== null) {
                $values['status'] = (int) $row->library_status;
                $values['added'] = $this->timestamp($row->library_created_at);
                $values['updated'] = $this->timestamp($row->library_updated_at);
            }

            if ($this->isOwner()) {
                $values['hidden'] = (int) $row->library_is_hidden;
                $values['reminder'] = (int) isset($reminders[$key]);
            }

            foreach ($values as $field => $value) {
                $fields[$field][] = $value;
            }
        }

        return $this->isOwner() ? $fields : $fields + $this->viewerColumns($keys);
    }

    /**
     * What a visitor keeps about the given titles.
     *
     * @param int[] $keys
     *
     * @return array
     */
    protected function viewerColumns(array $keys): array
    {
        $entries = $this->viewer?->library()
            ->where('trackable_type', '=', $this->modelClass)
            ->toBase()
            ->get(['trackable_id', 'status', 'is_hidden'])
            ->keyBy('trackable_id') ?? collect();
        $ratings = $this->ratings($this->viewer);

        return [
            'viewerStatus' => array_map(fn (int $key) => $entries[$key]->status ?? null, $keys),
            'viewerHidden' => array_map(fn (int $key) => (int) ($entries[$key]->is_hidden ?? 0), $keys),
            'viewerRating' => array_map(fn (int $key) => (float) ($ratings[$key] ?? 0), $keys),
        ];
    }

    /**
     * The translations of titles in the viewer's language by title.
     *
     * @param int[] $keys
     *
     * @return array
     */
    protected function translations(array $keys): array
    {
        $relation = Relation::noConstraints(fn () => (new $this->modelClass)->translation());
        $keyName = $relation->getForeignKeyName();

        return $relation->toBase()
            ->whereIntegerInRaw($keyName, $keys)
            ->get([$keyName, 'title', 'tagline'])
            ->unique($keyName)
            ->keyBy($keyName)
            ->all();
    }

    /**
     * The names of the genres of titles by title.
     *
     * @param int[] $keys
     *
     * @return array
     */
    protected function genres(array $keys): array
    {
        $relation = Relation::noConstraints(fn () => (new $this->modelClass)->genres());
        $rows = $this->related($relation, $keys, [Genre::TABLE_NAME . '.id as genre_id']);
        $names = Genre::withoutGlobalScopes()
            ->whereIn('id', $rows->pluck('genre_id')->unique())
            ->get()
            ->pluck('name', 'id');

        return $rows->groupBy('title_id')
            ->map(fn (Collection $genres) => $genres->map(fn (object $genre) => $names[$genre->genre_id]))
            ->all();
    }

    /**
     * The name of the studio credited for each title.
     *
     * @param int[] $keys
     *
     * @return array
     */
    protected function studios(array $keys): array
    {
        $relation = Relation::noConstraints(fn () => (new $this->modelClass)->studios());
        $role = $this->modelClass === Manga::class ? 'is_serializer' : 'is_studio';

        return $this->related($relation, $keys, [Studio::TABLE_NAME . '.name', $relation->qualifyPivotColumn($role) . ' as has_role'])
            ->groupBy('title_id')
            ->map(fn (Collection $studios) => ($studios->firstWhere('has_role', true) ?? $studios->first())->name)
            ->all();
    }

    /**
     * The columns of what a relation connects to titles.
     *
     * @param MorphToMany $relation
     * @param int[]       $keys
     * @param string[]    $columns
     *
     * @return Collection
     */
    protected function related(MorphToMany $relation, array $keys, array $columns): Collection
    {
        return $relation->toBase()
            ->where($relation->getQualifiedMorphTypeName(), '=', $this->modelClass)
            ->whereIntegerInRaw($relation->getQualifiedForeignPivotKeyName(), $keys)
            ->get([
                $relation->getQualifiedForeignPivotKeyName() . ' as title_id',
                ...$columns,
            ]);
    }

    /**
     * The first image of titles in a collection by title.
     *
     * @param int[]  $keys
     * @param string $collection
     *
     * @return array
     */
    protected function images(array $keys, string $collection): array
    {
        $boxes = ImageSizeGenerator::boxesFor($collection);

        return Media::where('model_type', '=', $this->modelClass)
            ->where('collection_name', '=', $collection)
            ->whereIntegerInRaw('model_id', $keys)
            ->orderBy('order_column')
            ->toBase()
            ->get(['id', 'model_id', 'file_name', 'custom_properties', 'generated_conversions', 'updated_at'])
            ->unique('model_id')
            ->keyBy('model_id')
            ->map(function (object $image) use ($boxes) {
                $properties = json_decode($image->custom_properties, true) ?? [];
                $copies = json_decode($image->generated_conversions, true) ?? [];
                $width = (int) ($properties['width'] ?? 0);
                $height = (int) ($properties['height'] ?? 0);
                $color = $properties['background_color'] ?? null;
                $cssColor = Media::cssColorIn($color, (int) ($properties['color_space'] ?? 0));

                return [
                    $image->id . '/' . $image->file_name,
                    strtotime($image->updated_at),
                    $color,
                    $cssColor === $color ? null : $cssColor,
                    $width,
                    array_map(function (array $box) use ($copies, $width, $height) {
                        $isStored = $copies[ImageSizeGenerator::conversionName($box)] ?? false;

                        return $isStored && $width > 0 && $height > 0
                            ? ImageSizeGenerator::copySize($width, $height, $box)[0]
                            : 0;
                    }, $boxes),
                ];
            })
            ->all();
    }

    /**
     * The addresses the images of each collection follow.
     *
     * @return array
     */
    protected function imageAddresses(): array
    {
        $image = new Media();
        $image->forceFill([
            'id' => 0,
            'model_type' => $this->modelClass,
            'file_name' => '__name__.__extension__',
            'disk' => config('media-library.disk_name'),
            'conversions_disk' => config('media-library.disk_name'),
            'updated_at' => Carbon::createFromTimestamp(0),
        ]);
        $pattern = fn (string $address) => str_replace(['/0/', '?v=0'], ['/__directory__/', '?v=__version__'], $address);
        $addresses = [];

        foreach ([MediaCollection::Poster, MediaCollection::Banner] as $collection) {
            $image->collection_name = $collection;
            $addresses[$collection] = [
                'full' => $pattern($image->getFullUrl()),
                'copies' => array_map(
                    fn (array $box) => $pattern(UrlGeneratorFactory::createForMedia($image)
                        ->setConversion(ImageSizeGenerator::conversion(ImageSizeGenerator::conversionName($box)))
                        ->getUrl()),
                    ImageSizeGenerator::boxesFor($collection),
                ),
            ];
        }

        return $addresses;
    }

    /**
     * The average rating of titles by title.
     *
     * @param int[] $keys
     *
     * @return array
     */
    protected function averages(array $keys): array
    {
        return MediaStat::where('model_type', '=', $this->modelClass)
            ->whereIntegerInRaw('model_id', $keys)
            ->toBase()
            ->pluck('rating_average', 'model_id')
            ->all();
    }

    /**
     * The next release of titles by title.
     *
     * @param Collection $rows
     *
     * @return array
     */
    protected function schedules(Collection $rows): array
    {
        $scheduled = $rows
            ->filter(fn (object $row) => $row->duration !== null && in_array((int) $row->status_id, self::SCHEDULED_STATUSES, true))
            ->values();
        $titles = $this->modelClass::hydrate($scheduled->map(fn (object $row) => (array) $row)->all());

        if ($this->modelClass === Anime::class) {
            $titles->load(['latestAiredEpisode', 'nextEpisode']);
        }

        return $titles->mapWithKeys(fn (Model $title) => [
            $title->id => match ($this->kind) {
                UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::Game => $title->publication_date?->timestamp,
                default => $title->broadcast_date?->timestamp,
            },
        ])->all();
    }

    /**
     * The titles the owner marked by their key.
     *
     * @param Builder $query
     * @param string  $morph
     *
     * @return array
     */
    protected function marks(Builder $query, string $morph): array
    {
        return $query->where('user_id', '=', $this->owner->id)
            ->where($morph . '_type', '=', $this->modelClass)
            ->toBase()
            ->pluck($morph . '_id')
            ->flip()
            ->all();
    }

    /**
     * The ratings a user gave by title.
     *
     * @param User|null $user
     *
     * @return array
     */
    protected function ratings(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return MediaRating::withoutGlobalScopes()
            ->where('user_id', '=', $user->id)
            ->where('model_type', '=', $this->modelClass)
            ->toBase()
            ->pluck('rating', 'model_id')
            ->all();
    }

    /**
     * The name of a title type of the library's kind.
     *
     * @param int $value
     *
     * @return string|null
     */
    protected function typeName(int $value): ?string
    {
        static $names = [];

        return $names[$this->modelClass][$value] ??= (new $this->modelClass)
            ->forceFill(['media_type_id' => $value])
            ->mediaType?->name;
    }

    /**
     * The name of a release status of the library's kind.
     *
     * @param int $value
     *
     * @return string|null
     */
    protected function statusName(int $value): ?string
    {
        static $names = [];

        return $names[$this->modelClass][$value] ??= (new $this->modelClass)
            ->forceFill(['status_id' => $value])
            ->status?->name;
    }

    /**
     * The name of a TV rating.
     *
     * @param int $value
     *
     * @return string|null
     */
    protected function tvRatingName(int $value): ?string
    {
        static $names = [];

        return $names[$this->modelClass][$value] ??= (new $this->modelClass)
            ->forceFill(['tv_rating_id' => $value])
            ->tvRating?->name;
    }

    /**
     * The timestamp of a stored date with its fraction of a second.
     *
     * @param string $date
     *
     * @return float
     */
    protected function timestamp(string $date): float
    {
        return strtotime($date) + (float) ('0' . substr($date, 19));
    }

    /**
     * The day of a stored date.
     *
     * @param string|null $date
     *
     * @return string|null
     */
    protected function day(?string $date): ?string
    {
        return $date === null ? null : substr($date, 0, 10);
    }

    /**
     * Whether the viewer owns the library.
     *
     * @return bool
     */
    protected function isOwner(): bool
    {
        return $this->owner !== null && $this->owner->id === $this->viewer?->id;
    }
}
