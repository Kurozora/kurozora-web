<?php

namespace App\Livewire\Components;

use App\Enums\LibraryColumn;
use App\Enums\LibraryLayout;
use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\User;
use App\Models\UserLibrary;
use App\Services\LibraryBatchService;
use App\Services\LibraryCopyService;
use App\Support\LibraryDisplay;
use App\Support\SearchCriteria;
use App\Support\UserLibraryTouch;
use App\Traits\Livewire\PresentsAlert;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;

class LibraryResults extends IndexResults
{
    use PresentsAlert;

    /**
     * The most titles drawn at once.
     *
     * @var int MAXIMUM_DRAWN_TITLES
     */
    const int MAXIMUM_DRAWN_TITLES = 500;

    /**
     * The stored value of the list's display.
     *
     * @var string $displayValue
     */
    #[Locked]
    public string $displayValue = '';

    /**
     * The number of pages being drawn at once.
     *
     * @var int $drawnPages
     */
    protected int $drawnPages = 1;

    /**
     * Prepare the component.
     *
     * @param string    $model
     * @param array     $query
     * @param array     $emptyState
     * @param array     $searchTypes
     * @param string    $listing
     * @param array     $parameters
     * @param User|null $owner
     * @param string    $displayValue
     * @param int       $openedPage
     *
     * @return void
     */
    public function mount(string $model, array $query, array $emptyState, array $searchTypes = [], string $listing = 'all', array $parameters = [], ?User $owner = null, string $displayValue = '', int $openedPage = 1): void
    {
        parent::mount($model, $query, $emptyState, $searchTypes, $listing, $parameters, $owner);

        $this->displayValue = $displayValue;

        if ($this->isSingleList()) {
            $this->setPage(1);
        } else if ($openedPage > 1) {
            $this->open($openedPage);
        }
    }

    /**
     * Starts the list at the pages it opens with.
     *
     * @return void
     */
    public function mountWithScrollPagination(): void
    {
        parent::mountWithScrollPagination();

        if ($this->drawnPages > 1) {
            $this->lastPage = $this->results->currentPage();
        }
    }

    /**
     * The page of results loaded last, or every page the list opens with.
     *
     * @return Paginator
     */
    #[Computed]
    public function results(): Paginator
    {
        $results = parent::results();

        if ($this->drawnPages === 1) {
            return $results;
        }

        $perPage = intdiv($results->perPage(), $this->drawnPages);
        $count = count($results->items());

        return (new LengthAwarePaginator($results->items(), $count + (int) $results->hasMorePages(), $perPage, max(1, (int) ceil($count / $perPage))))
            ->withPath($results->path())
            ->appends($this->query);
    }

    /**
     * Opens the list with every page up to the given one, or with only that page when it is too far down.
     *
     * @param int $page
     *
     * @return void
     */
    protected function open(int $page): void
    {
        $perPage = $this->criteria()->perPage;

        if ($this->listing === 'guest-library') {
            $page = min($page, max(1, (int) ceil(count($this->parameters['slugs']) / $perPage)));
        }

        if ($page * $perPage > self::MAXIMUM_DRAWN_TITLES) {
            $this->setPage($page);
        } else {
            $this->drawnPages = $page;
        }
    }

    /**
     * The criteria the results match.
     *
     * @return SearchCriteria
     */
    protected function criteria(): SearchCriteria
    {
        $criteria = parent::criteria();
        $criteria->perPage *= $this->drawnPages;

        return $criteria;
    }

    /**
     * How the list is laid out.
     *
     * @return LibraryDisplay
     */
    #[Computed]
    public function display(): LibraryDisplay
    {
        return LibraryDisplay::fromValue($this->displayValue, $this->kind(), $this->isOwner());
    }

    /**
     * The slugs of the single list's titles by status and key.
     *
     * @return array
     */
    #[Computed]
    public function listedTitles(): array
    {
        $library = new LibraryCopyService($this->owner, auth()->user(), $this->kind());
        $listedTitles = $library->arrange(...explode(':', $this->order));

        if (!$this->criteria()->isNarrowing()) {
            return $listedTitles;
        }

        $matches = array_flip($this->searchIndex()->keys());

        return array_map(fn (array $slugs) => array_intersect_key($slugs, $matches), $listedTitles);
    }

    /**
     * The slugs of the titles that match the search.
     *
     * @return array|null
     */
    #[Computed]
    public function matches(): ?array
    {
        return $this->criteria()->isNarrowing()
            ? array_merge(...array_map(array_values(...), array_values($this->listedTitles)))
            : null;
    }

    /**
     * The number of titles in each status of the single list.
     *
     * @return array
     */
    #[Computed]
    public function statusCounts(): array
    {
        $statuses = UserLibraryStatus::getValues();

        return array_combine($statuses, array_map(fn (int $status) => count($this->listedTitles[$status] ?? []), $statuses));
    }

    /**
     * The titles on the first screen of the single list by status.
     *
     * @return array
     */
    #[Computed]
    public function firstTitles(): array
    {
        $statuses = array_keys(array_filter($this->statusCounts));
        $opened = array_search($this->parameters['openedStatus'] ?? null, $statuses, true);
        $remaining = $this->criteria()->perPage;
        $keys = [];

        foreach (array_slice($statuses, (int) $opened) as $status) {
            $keys[$status] = array_slice(array_keys($this->listedTitles[$status]), 0, $remaining);
            $remaining -= count($keys[$status]);
        }

        $titles = $this->hydrateTitles($this->model::withoutIgnoreList()->whereKey(array_merge(...$keys)))
            ->get()
            ->keyBy('id');

        return array_map(fn (array $keys) => array_filter(array_map(fn (int $key) => $titles->get($key), $keys)), $keys);
    }

    /**
     * The order of the titles in each status.
     *
     * @return string
     */
    #[Computed]
    public function order(): string
    {
        $order = $this->criteria()->orders()[0];

        return $order['column'] . ':' . $order['direction'];
    }

    /**
     * A title whose values the browser replaces.
     *
     * @return Anime|Manga|Game|LiveAction
     */
    #[Computed]
    public function placeholder(): Anime|Manga|Game|LiveAction
    {
        $title = new $this->model;
        $title->forceFill([
            'slug' => '__slug__',
            'media_type_id' => $this->kind() === UserLibraryKind::Novel ? TitleType::MangaLightNovel : null,
        ]);
        $translation = new ($title->getTranslationModelName());
        $translation->forceFill([
            $title->getLocaleKey() => app()->getLocale(),
            'title' => '__title__',
        ]);

        return $title->setRelations([
            'translation' => $translation,
            'media' => new Collection(),
            'library' => new Collection(),
            'mediaRatings' => new Collection(),
            'genres' => new Collection(),
            'studios' => new Collection(),
        ]);
    }

    /**
     * The number of titles of each type in the status.
     *
     * @return string
     */
    #[Computed]
    public function typeSummary(): string
    {
        if ($this->owner !== null && !$this->isOwner()) {
            return '';
        }

        $typeColumn = $this->model::TABLE_NAME . '.media_type_id';
        $titles = $this->owner !== null
            ? UserLibraryKind::constrain($this->owner->whereTracked($this->model), $this->kind())
                ->withoutIgnoreList()
                ->when(!$this->isSingleList(), function ($query) {
                    $query->where(UserLibrary::TABLE_NAME . '.status', '=', $this->parameters['status']);
                })
            : $this->model::whereIn($this->model::TABLE_NAME . '.slug', $this->parameters['slugs']);
        $counts = $titles->toBase()
            ->selectRaw($typeColumn . ', COUNT(*) as title_count')
            ->groupBy($typeColumn)
            ->pluck('title_count', 'media_type_id');

        return collect(TitleType::libraryOrder())
            ->filter(fn (int $type) => $counts->has($type))
            ->map(fn (int $type) => $counts->get($type) . ' ' . __(TitleType::getName($type)))
            ->implode(', ');
    }

    /**
     * The slug and states of every title in the list.
     *
     * @return array
     */
    #[Renderless]
    public function entries(): array
    {
        $this->authorizeOwner();

        $keys = $this->searchIndex()->keys();
        $slugs = $this->model::withoutGlobalScopes()
            ->whereIn('id', $keys)
            ->pluck('slug', 'id');
        $favorites = $this->owner->whereFavorited($this->model)
            ->withoutGlobalScopes()
            ->pluck($this->model::TABLE_NAME . '.id')
            ->flip();
        $reminders = $this->owner->whereReminded($this->model)
            ->withoutGlobalScopes()
            ->pluck($this->model::TABLE_NAME . '.id')
            ->flip();
        $hidden = $this->owner->library()
            ->where('trackable_type', '=', $this->model)
            ->where('is_hidden', '=', true)
            ->pluck('trackable_id')
            ->flip();

        return $slugs->map(fn (string $slug, int $key) => [
            $slug,
            (int) $favorites->has($key),
            (int) $reminders->has($key),
            (int) $hidden->has($key),
        ])
            ->values()
            ->all();
    }

    /**
     * The distinct texts of every title in the list for a column.
     *
     * @param int $column
     *
     * @return array
     */
    #[Renderless]
    public function columnTexts(int $column): array
    {
        abort_unless(LibraryColumn::hasValue($column), 422);

        $column = LibraryColumn::fromValue($column);
        $relations = match ($column->value) {
            LibraryColumn::Title => ['translation'],
            LibraryColumn::Genres => ['genres'],
            LibraryColumn::Studio => ['studios'],
            default => [],
        };
        $texts = [];

        foreach (array_chunk($this->searchIndex()->keys(), 1000) as $keys) {
            $this->model::withoutGlobalScopes()
                ->with($relations)
                ->whereIn('id', $keys)
                ->get()
                ->each(function (Anime|Manga|Game|LiveAction $title) use ($column, &$texts) {
                    $texts[$this->columnText($title, $column)] = true;
                });
        }

        return array_map(strval(...), array_keys($texts));
    }

    /**
     * Moves titles to a library status.
     *
     * @param array $slugs
     * @param int   $status
     *
     * @return string
     */
    #[Renderless]
    public function moveTitles(array $slugs, int $status): string
    {
        $this->authorizeOwner();
        abort_unless(UserLibraryStatus::hasValue($status), 422);

        app(LibraryBatchService::class)->move($this->owner, $this->titles($slugs), UserLibraryStatus::fromValue($status));

        if ($status !== $this->parameters['status']) {
            $this->rewind(count($slugs));
        }

        $this->dispatch('library-batch-updated');

        return $this->typeSummary;
    }

    /**
     * Removes titles from the library.
     *
     * @param array $slugs
     *
     * @return string
     */
    #[Renderless]
    public function removeTitles(array $slugs): string
    {
        $this->authorizeOwner();

        app(LibraryBatchService::class)->remove($this->owner, $this->titles($slugs));

        $this->rewind(count($slugs));
        $this->dispatch('library-batch-updated');

        return $this->typeSummary;
    }

    /**
     * Favorites or unfavorites titles.
     *
     * @param array $slugs
     * @param bool  $isFavorited
     *
     * @return void
     */
    #[Renderless]
    public function setFavorited(array $slugs, bool $isFavorited): void
    {
        $this->authorizeOwner();

        app(LibraryBatchService::class)->setFavorited($this->owner, $this->titles($slugs), $isFavorited);
    }

    /**
     * Turns the reminders of titles on or off.
     *
     * @param array $slugs
     * @param bool  $isReminded
     *
     * @return void
     */
    #[Renderless]
    public function setReminded(array $slugs, bool $isReminded): void
    {
        $this->authorizeOwner();
        abort_unless(LibraryColumn::Reminder()->isApplicable($this->kind()), 422);

        app(LibraryBatchService::class)->setReminded($this->owner, $this->titles($slugs), $isReminded);
    }

    /**
     * Hides titles from the public or shows them again.
     *
     * @param array $slugs
     * @param bool  $isHidden
     *
     * @return void
     */
    #[Renderless]
    public function setHidden(array $slugs, bool $isHidden): void
    {
        $this->authorizeOwner();

        app(LibraryBatchService::class)->setHidden($this->owner, $this->titles($slugs), $isHidden);
    }

    /**
     * Makes room for titles that left the list.
     *
     * @param int $count
     *
     * @return string
     */
    #[Renderless]
    public function forgetTitles(int $count): string
    {
        $this->authorizeOwner();
        $this->rewind(max(0, $count));

        return $this->typeSummary;
    }

    /**
     * Rates a title.
     *
     * @param string $slug
     * @param float  $rating
     *
     * @return bool
     */
    #[Renderless]
    public function rateTitle(string $slug, float $rating): bool
    {
        $this->authorizeOwner();
        abort_unless($rating > MediaRating::MIN_RATING_VALUE && $rating <= MediaRating::MAX_RATING_VALUE, 422);

        $title = $this->titles([$slug])->firstOrFail();
        $restriction = $title->ratingRestrictionFor($this->owner);

        if ($restriction !== null) {
            $this->presentAlert(title: __('Rating Failed'), message: $restriction);

            return false;
        }

        $this->owner->mediaRatings()->updateOrCreate([
            'model_id' => $title->id,
            'model_type' => $title->getMorphClass(),
        ], [
            'rating' => $rating,
        ]);

        UserLibraryTouch::touch($this->owner->id, $title->getMorphClass(), $title->id);
        $this->dispatch('present-notice', kind: 'rated');

        return true;
    }

    /**
     * The text of a title in a column.
     *
     * @param Anime|Manga|Game|LiveAction $title
     * @param LibraryColumn               $column
     *
     * @return string
     */
    public function columnText(Anime|Manga|Game|LiveAction $title, LibraryColumn $column): string
    {
        return (string) match ($column->value) {
            LibraryColumn::Title => $title->title,
            LibraryColumn::Type => $title->mediaType?->name,
            LibraryColumn::Status => $title->status?->name,
            LibraryColumn::Genres => localized_list($title->genres->pluck('name')),
            LibraryColumn::Year => ($title->started_at ?? $title->published_at)?->format('Y'),
            LibraryColumn::Studio => $this->studioName($title),
            LibraryColumn::TvRating => $title->tvRating?->name,
            LibraryColumn::Episodes => $title->episode_count,
            LibraryColumn::Chapters => $title->chapter_count,
            LibraryColumn::Volumes => $title->volume_count,
            LibraryColumn::Editions => $title->edition_count,
            default => '',
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        if ($this->isSingleList()) {
            return view('livewire.components.library-single-list', [
                'kind' => $this->kind(),
                'statuses' => UserLibraryStatus::titles($this->kind()),
            ]);
        }

        return view('livewire.components.library-results', [
            'kind' => $this->kind(),
            'isOwner' => $this->isOwner(),
        ]);
    }

    /**
     * Eager loads what the chosen layout shows.
     *
     * @param Builder|Relation $query
     *
     * @return Builder|Relation
     */
    protected function hydrateTitles(Builder|Relation $query): Builder|Relation
    {
        $layout = $this->display->shownLayout()->value;

        return $query
            ->with(['media', 'translation'])
            ->with(match ($layout) {
                LibraryLayout::List => $this->model === Anime::class ? ['genres', 'latestAiredEpisode', 'nextEpisode'] : ['genres'],
                LibraryLayout::Table => ['genres', 'studios'],
                default => [],
            })
            ->when(auth()->user(), function ($query, User $user) {
                $query->with(['library' => fn ($query) => $query->where('user_id', '=', $user->id)]);
            })
            ->when($this->owner, function ($query, User $owner) use ($layout) {
                $query->with(['mediaRatings' => fn ($query) => $query->where('user_id', '=', $owner->id)]);

                if ($layout === LibraryLayout::Table) {
                    $query->withExists(['favoriters as is_favorited' => fn ($query) => $query->where('user_id', '=', $owner->id)])
                        ->when(LibraryColumn::Reminder()->isApplicable($this->kind()), function ($query) use ($owner) {
                            $query->withExists(['reminderers as is_reminded' => fn ($query) => $query->where('user_id', '=', $owner->id)]);
                        });
                }
            });
    }

    /**
     * The studio credited for a title.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return string|null
     */
    protected function studioName(Anime|Manga|Game|LiveAction $title): ?string
    {
        $role = $title instanceof Manga ? 'is_serializer' : 'is_studio';
        $studio = $title->studios->first(fn ($studio) => (bool) $studio->pivot->{$role}) ?? $title->studios->first();

        return $studio?->name;
    }

    /**
     * The titles with the given slugs that are in the owner's library.
     *
     * @param array $slugs
     *
     * @return Collection
     */
    protected function titles(array $slugs): Collection
    {
        $slugs = array_values(array_unique(array_filter($slugs, is_string(...))));

        return $this->model::withoutGlobalScopes()
            ->with(['genres', 'media', 'mediaStat', 'translation'])
            ->whereIn('slug', $slugs)
            ->whereIn('id', UserLibrary::where('user_id', '=', $this->owner->id)
                ->where('trackable_type', '=', $this->model)
                ->select('trackable_id'))
            ->get();
    }

    /**
     * The library statuses the results are limited to.
     *
     * @return array
     */
    protected function listedStatuses(): array
    {
        return $this->isSingleList() ? UserLibraryStatus::getValues() : parent::listedStatuses();
    }

    /**
     * Moves the last loaded page back over titles that left the list.
     *
     * @param int $count
     *
     * @return void
     */
    protected function rewind(int $count): void
    {
        if ($this->isSingleList()) {
            return;
        }

        $perPage = $this->results->perPage();

        $this->lastPage = max($this->firstPage - 1, $this->lastPage - (int) ceil($count / $perPage));
    }

    /**
     * The library kind of the listed titles.
     *
     * @return int
     */
    protected function kind(): int
    {
        return (int) ($this->parameters['kind'] ?? UserLibraryKind::fromMorphClass($this->model));
    }

    /**
     * Whether the list shows every status.
     *
     * @return bool
     */
    protected function isSingleList(): bool
    {
        return $this->listing === 'library' && $this->parameters['status'] === null;
    }

    /**
     * Whether the signed-in user owns the library.
     *
     * @return bool
     */
    protected function isOwner(): bool
    {
        return $this->owner !== null && auth()->id() === $this->owner->id;
    }

    /**
     * Stops anyone but the owner of the library.
     *
     * @return void
     */
    protected function authorizeOwner(): void
    {
        abort_unless($this->isOwner(), 403);
    }
}
