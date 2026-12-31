<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\SidebarPinKind;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Recap;
use App\Models\Song;
use App\Models\Theme;
use App\Models\User;
use App\Models\UserLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SidebarPinService
{
    /**
     * The pinned pages of a user, in their order.
     *
     * @param User $user
     *
     * @return Collection|null
     */
    public function pins(User $user): ?Collection
    {
        $storedPins = $user->settings?->sidebar_pins;

        if ($storedPins === null) {
            return null;
        }

        $storedPins = collect($storedPins);
        $keys = $this->keys($storedPins);
        $libraryEntries = $this->libraryEntries($user, $storedPins);
        $music = $this->music($storedPins);
        $episodeMenus = $this->episodeMenus($user, $storedPins);
        $artwork = $this->artworks($storedPins);

        return $storedPins->map(function (array $pin) use ($user, $keys, $libraryEntries, $music, $episodeMenus, $artwork) {
            $kind = SidebarPinKind::fromValue($pin['kind']);

            if ($kind->is(SidebarPinKind::Library)) {
                return $this->libraryPin($user, $pin['itemID']);
            }

            $key = $this->pageKey($kind, $pin['itemID'], $keys);
            $libraryEntry = $libraryEntries->get($kind->value)?->get($pin['itemID']);

            return $key === null ? null : array_filter([
                'music' => $kind->is(SidebarPinKind::Song) ? $music->get($pin['itemID']) : null,
                'episode' => $kind->is(SidebarPinKind::Episode) ? $episodeMenus->get($pin['itemID']) : null,
                'artwork' => $artwork->get($kind->value)?->get($pin['itemID']),
            ]) + [
                'kind' => $kind->value,
                'key' => $key,
                'title' => $pin['title'],
                'imageURL' => $pin['imageURL'] ?? null,
                'url' => $kind->url($key),
                'status' => $libraryEntry?->status,
                'isHidden' => (bool) $libraryEntry?->is_hidden,
            ];
        })
            ->filter()
            ->values();
    }

    /**
     * Replaces the pinned pages of a user.
     *
     * @param User  $user
     * @param array $requestedPins
     *
     * @return void
     */
    public function replace(User $user, array $requestedPins): void
    {
        $settings = $user->settings()->firstOrCreate();
        $storedPins = collect($settings->sidebar_pins ?? [])
            ->keyBy(fn (array $pin) => $this->identifier($pin));
        $requestedPins = collect($requestedPins);
        $itemIDs = $this->itemIDs($requestedPins);

        $pins = $requestedPins
            ->map(function (array $requestedPin) use ($itemIDs) {
                $kind = SidebarPinKind::fromValue((int) $requestedPin['kind']);
                $itemID = $kind->is(SidebarPinKind::Library)
                    ? $requestedPin['key']
                    : $this->pageKey($kind, $requestedPin['key'], $itemIDs);

                return $itemID === null ? null : [
                    'kind' => $kind->value,
                    'itemID' => (string) $itemID,
                    'imageURL' => $requestedPin['imageURL'] ?? null,
                ];
            })
            ->filter()
            ->keyBy(fn (array $pin) => $this->identifier($pin));
        $newPins = $this->newPins($pins->diffKeys($storedPins));

        $settings->sidebar_pins = $pins
            ->map(fn (array $pin, string $identifier) => $storedPins->get($identifier) ?? $newPins->get($identifier))
            ->filter()
            ->merge($this->unavailablePins($storedPins))
            ->values()
            ->all();
        $settings->save();

        $user->setRelation('settings', $settings);
    }

    /**
     * The number of titles in each library and status of a user.
     *
     * @param User $user
     *
     * @return array
     */
    public function libraryCounts(User $user): array
    {
        $library = UserLibrary::TABLE_NAME;
        $rows = UserLibraryKind::selectKind(
            UserLibrary::where($library . '.user_id', '=', $user->id),
            $library . '.trackable_type',
            $library . '.trackable_id'
        )
            ->selectRaw("$library.trackable_type, $library.status, count(*) as title_count")
            ->groupBy($library . '.trackable_type', 'is_novel', $library . '.status')
            ->toBase()
            ->get();
        $counts = [];

        foreach (UserLibraryKind::getValues() as $kind) {
            $counts[$kind] = 0;

            foreach (UserLibraryStatus::getValues() as $status) {
                $counts[$kind . '.' . $status] = 0;
            }
        }

        foreach ($rows as $row) {
            $kind = UserLibraryKind::fromRow($row, $row->trackable_type);
            $counts[$kind] += (int) $row->title_count;
            $counts[$kind . '.' . $row->status] += (int) $row->title_count;
        }

        return $counts;
    }

    /**
     * The pin of a user's or guest's library filtered to a status.
     *
     * @param User|null $user
     * @param string    $key
     *
     * @return array|null
     */
    public function libraryPin(?User $user, string $key): ?array
    {
        $title = $this->libraryTitle($key);

        if ($title === null) {
            return null;
        }

        [$libraryKind, $status] = $this->libraryFilter($key);
        $parameters = ($user ? ['user' => $user->slug] : []) + ['status' => strtolower($title)];

        return [
            'kind' => SidebarPinKind::Library,
            'key' => $key,
            'title' => __($title),
            'imageURL' => null,
            'url' => match ($libraryKind) {
                UserLibraryKind::Manga => $user
                    ? route('profile.manga.library', $parameters, absolute: false)
                    : route('mangalist', $parameters, absolute: false),
                UserLibraryKind::Novel => $user
                    ? route('profile.novels.library', $parameters, absolute: false)
                    : route('novellist', $parameters, absolute: false),
                UserLibraryKind::Game => $user
                    ? route('profile.games.library', $parameters, absolute: false)
                    : route('gamelist', $parameters, absolute: false),
                UserLibraryKind::LiveAction => $user
                    ? route('profile.live-action.library', $parameters, absolute: false)
                    : route('liveactionlist', $parameters, absolute: false),
                default => $user
                    ? route('profile.anime.library', $parameters, absolute: false)
                    : route('animelist', $parameters, absolute: false),
            },
            'status' => $status,
        ];
    }

    /**
     * The path of a model's page.
     *
     * @param Model $model
     *
     * @return string
     */
    public function url(Model $model): string
    {
        if ($model instanceof LiveAction || $model instanceof Manga) {
            return parse_url($model->schemaUrl(), PHP_URL_PATH);
        }

        $kind = SidebarPinKind::fromModel($model);

        return $kind->url((string) $model->{$kind->keyColumn()});
    }

    /**
     * The attributes that give an element the context menu of a model.
     *
     * @param Model $model
     *
     * @return array
     */
    public function menuAttributes(Model $model): array
    {
        $kind = SidebarPinKind::fromModel($model);
        $artwork = $this->artwork($model);
        $libraryEntry = auth()->check() && $kind->libraryKind() !== null && $model->relationLoaded('library')
            ? $model->library->first()
            : null;

        return array_filter([
            'data-catalog-item' => $kind->value . '.' . $model->{$kind->keyColumn()},
            'data-catalog-title' => $this->title($model),
            'data-catalog-music' => $model instanceof Song
                ? json_encode($this->musicLinks($model), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
                : null,
            'data-catalog-artwork' => $artwork === null ? null : json_encode($artwork, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'data-catalog-library-kind' => $model instanceof Manga ? $model->libraryKind() : null,
            'data-catalog-status' => $libraryEntry?->status,
            'data-catalog-hidden' => $libraryEntry?->is_hidden ? '' : null,
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * The identifier of a stored pin.
     *
     * @param array $pin
     *
     * @return string
     */
    protected function identifier(array $pin): string
    {
        return $pin['kind'] . ':' . $pin['itemID'];
    }

    /**
     * The pins of pages with a model by kind.
     *
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function modelPins(Collection $pins): Collection
    {
        return $pins->groupBy('kind')
            ->filter(fn (Collection $pins, int $kind) => SidebarPinKind::fromValue($kind)->modelClass() !== null);
    }

    /**
     * The keys of the pinned pages by kind and item.
     *
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function keys(Collection $pins): Collection
    {
        return $this->modelPins($pins)
            ->map(function (Collection $pins, int $kind) {
                $pinKind = SidebarPinKind::fromValue($kind);

                return $pinKind->modelClass()::query()
                    ->whereIn('id', $pins->pluck('itemID'))
                    ->toBase()
                    ->pluck($pinKind->keyColumn(), 'id');
            });
    }

    /**
     * The items of the requested pages by kind and key.
     *
     * @param Collection $requestedPins
     *
     * @return Collection
     */
    protected function itemIDs(Collection $requestedPins): Collection
    {
        return $this->modelPins($requestedPins)
            ->map(function (Collection $pins, int $kind) {
                $pinKind = SidebarPinKind::fromValue($kind);

                return $pinKind->modelClass()::query()
                    ->whereIn($pinKind->keyColumn(), $pins->pluck('key'))
                    ->toBase()
                    ->pluck('id', $pinKind->keyColumn());
            });
    }

    /**
     * The key or item of a pinned page found among the loaded pages.
     *
     * @param SidebarPinKind $kind
     * @param string         $identifier
     * @param Collection     $pages
     *
     * @return string|null
     */
    protected function pageKey(SidebarPinKind $kind, string $identifier, Collection $pages): ?string
    {
        if ($kind->is(SidebarPinKind::Recap)) {
            return preg_match('/^\d{4}$/', $identifier) === 1 ? $identifier : null;
        }

        $pageKey = $pages->get($kind->value)?->get($identifier);

        return $pageKey === null ? null : (string) $pageKey;
    }

    /**
     * The Apple Music ID and streaming services of a song.
     *
     * @param Song $song
     *
     * @return array
     */
    protected function musicLinks(Song $song): array
    {
        return [
            'amID' => $song->am_id ? (string) $song->am_id : null,
            'services' => (object) $song->serviceLinks(),
        ];
    }

    /**
     * The music links of the pinned songs by item.
     *
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function music(Collection $pins): Collection
    {
        $songIDs = $pins->where('kind', '=', SidebarPinKind::Song)->pluck('itemID');

        return $songIDs->isEmpty() ? $songIDs : Song::whereIn('id', $songIDs)
            ->get(['id', 'am_id', 'amazon_id', 'deezer_id', 'spotify_id', 'youtube_id'])
            ->toBase()
            ->keyBy('id')
            ->map(fn (Song $song) => $this->musicLinks($song));
    }

    /**
     * The colors and text the artwork of a page is drawn with.
     *
     * @param Model $model
     *
     * @return array|null
     */
    protected function artwork(Model $model): ?array
    {
        return match (true) {
            $model instanceof Genre, $model instanceof Theme => [
                'style' => 'background: linear-gradient(-180deg, ' . $model->background_color_1 . ' 32%, ' . $model->background_color_2 . ' 98%);',
            ],
            $model instanceof Recap => [
                'style' => $model->artworkStyle(),
                'year' => $model->shortYear(),
            ],
            default => null,
        };
    }

    /**
     * The drawn artwork of the pinned pages by kind and item.
     *
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function artworks(Collection $pins): Collection
    {
        return $pins->whereIn('kind', [SidebarPinKind::Genre, SidebarPinKind::Theme, SidebarPinKind::Recap])
            ->groupBy('kind')
            ->map(function (Collection $pins, int $kind) {
                if ($kind === SidebarPinKind::Recap) {
                    return $pins->mapWithKeys(fn (array $pin) => [
                        $pin['itemID'] => $this->artwork(new Recap()->setAttribute('year', $pin['itemID'])),
                    ]);
                }

                return SidebarPinKind::fromValue($kind)->modelClass()::whereIn('id', $pins->pluck('itemID'))
                    ->get(['id', 'background_color_1', 'background_color_2'])
                    ->toBase()
                    ->keyBy('id')
                    ->map(fn (Model $model) => $this->artwork($model));
            });
    }

    /**
     * The menus of the pinned episodes by item.
     *
     * @param User       $user
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function episodeMenus(User $user, Collection $pins): Collection
    {
        $episodeIDs = $pins->where('kind', '=', SidebarPinKind::Episode)->pluck('itemID');

        return $episodeIDs->isEmpty() ? $episodeIDs : Episode::whereIn('id', $episodeIDs)
            ->with(['translation'])
            ->withCount([
                'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->completed();
                },
            ])
            ->get()
            ->toBase()
            ->keyBy('id')
            ->map(fn (Episode $episode) => $episode->menuConfiguration());
    }

    /**
     * The stored pins of pages the user can't open.
     *
     * @param Collection $storedPins
     *
     * @return Collection
     */
    protected function unavailablePins(Collection $storedPins): Collection
    {
        $keys = $this->keys($storedPins);

        return $storedPins->filter(fn (array $pin) => $keys->has($pin['kind']) && !$keys->get($pin['kind'])->has($pin['itemID']));
    }

    /**
     * The library entries of the pinned titles by kind and item.
     *
     * @param User       $user
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function libraryEntries(User $user, Collection $pins): Collection
    {
        return $pins->groupBy('kind')
            ->filter(fn (Collection $pins, int $kind) => SidebarPinKind::fromValue($kind)->libraryKind() !== null)
            ->map(fn (Collection $pins, int $kind) => UserLibrary::where('user_id', '=', $user->id)
                ->where('trackable_type', '=', SidebarPinKind::fromValue($kind)->modelClass())
                ->whereIn('trackable_id', $pins->pluck('itemID'))
                ->toBase()
                ->get(['trackable_id', 'status', 'is_hidden'])
                ->keyBy('trackable_id'));
    }

    /**
     * The stored form of newly pinned pages.
     *
     * @param Collection $pins
     *
     * @return Collection
     */
    protected function newPins(Collection $pins): Collection
    {
        return $pins->groupBy('kind')
            ->flatMap(function (Collection $pins, int $kind) {
                $pinKind = SidebarPinKind::fromValue($kind);

                if ($pinKind->modelClass() === null) {
                    return $pins->map(fn (array $pin) => [
                        'kind' => $kind,
                        'itemID' => $pin['itemID'],
                        'title' => $pinKind->is(SidebarPinKind::Recap) ? 'Re:CAP ' . $pin['itemID'] : $this->libraryTitle($pin['itemID']),
                    ])
                        ->whereNotNull('title');
                }

                $requestedImageURLs = $pinKind->is(SidebarPinKind::Song) ? $pins->pluck('imageURL', 'itemID') : collect();

                return $pinKind->modelClass()::with($pinKind->relations())
                    ->whereIn('id', $pins->pluck('itemID'))
                    ->get()
                    ->toBase()
                    ->map(fn (Model $model) => array_filter([
                        'kind' => $kind,
                        'itemID' => (string) $model->id,
                        'title' => str($this->title($model))->limit(255, '')->value(),
                        'imageURL' => $this->imageURL($model) ?? $requestedImageURLs->get($model->id),
                    ], fn (mixed $value) => $value !== null));
            })
            ->keyBy(fn (array $pin) => $this->identifier($pin));
    }

    /**
     * The library kind and status of a pinned library.
     *
     * @param string $key
     *
     * @return array
     */
    protected function libraryFilter(string $key): array
    {
        return array_map(intval(...), explode('.', $key . '.'));
    }

    /**
     * The title of a library filtered to a status.
     *
     * @param string $key
     *
     * @return string|null
     */
    protected function libraryTitle(string $key): ?string
    {
        [$libraryKind, $status] = $this->libraryFilter($key);

        if ($key !== $libraryKind . '.' . $status || !UserLibraryKind::hasValue($libraryKind) || !UserLibraryStatus::hasValue($status)) {
            return null;
        }

        return match ($libraryKind) {
            UserLibraryKind::Manga, UserLibraryKind::Novel => UserLibraryStatus::getMangaDescription($status),
            UserLibraryKind::Game => UserLibraryStatus::getGameDescription($status),
            default => UserLibraryStatus::getAnimeDescription($status),
        };
    }

    /**
     * The title of a page.
     *
     * @param Model $model
     *
     * @return string
     */
    public function title(Model $model): string
    {
        return match (SidebarPinKind::fromModel($model)->value) {
            SidebarPinKind::Character, SidebarPinKind::Studio, SidebarPinKind::Genre, SidebarPinKind::Theme => $model->name,
            SidebarPinKind::Person => $model->full_name,
            SidebarPinKind::User => $model->username,
            SidebarPinKind::Song => $model->original_title,
            SidebarPinKind::Episode => $model->hasNumberedTitle() && $model->anime ? $model->anime->title . ' · ' . $model->title : (string) $model->title,
            SidebarPinKind::Recap => 'Re:CAP ' . $model->year,
            default => $model->title,
        };
    }

    /**
     * The artwork of a page.
     *
     * @param Model $model
     *
     * @return string|null
     */
    public function imageURL(Model $model): ?string
    {
        return match (SidebarPinKind::fromModel($model)->value) {
            SidebarPinKind::Anime, SidebarPinKind::Manga, SidebarPinKind::Game, SidebarPinKind::LiveAction => $model->getFirstMediaFullUrl(MediaCollection::Poster()),
            SidebarPinKind::Studio => $model->getFirstMediaFullUrl(MediaCollection::Profile()) ?? $model->getFirstMediaFullUrl(MediaCollection::Logo()),
            SidebarPinKind::Song => $model->getFirstMediaFullUrl(MediaCollection::Artwork()),
            SidebarPinKind::Episode => $model->getFirstMediaFullUrl(MediaCollection::Banner()),
            SidebarPinKind::Genre, SidebarPinKind::Theme => $model->getFirstMediaFullUrl(MediaCollection::Symbol()),
            SidebarPinKind::Recap => null,
            default => $model->getFirstMediaFullUrl(MediaCollection::Profile()),
        };
    }
}
