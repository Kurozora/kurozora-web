<?php

namespace App\Livewire\Components;

use App\Enums\LibraryColumn;
use App\Enums\LibraryLayout;
use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Http\Requests\MergeLocalLibraryRequest;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\User;
use App\Models\UserLibrary;
use App\Services\LibraryCopyService;
use App\Support\LibraryDisplay;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;

class LibraryResults extends IndexResults
{
    /**
     * The status, display and order of each page.
     *
     * @var array[] $pages
     */
    #[Locked]
    public array $pages = [];

    /**
     * The part of the open page that is asked for.
     *
     * @var int $drawnPart
     */
    protected int $drawnPart = 1;

    /**
     * Prepare the component.
     *
     * @param string    $model
     * @param array     $query
     * @param array     $emptyState
     * @param string    $listing
     * @param array     $parameters
     * @param User|null $owner
     * @param array[]   $pages
     * @param int       $drawnPart
     *
     * @return void
     */
    public function mount(string $model, array $query, array $emptyState, string $listing = 'all', array $parameters = [], ?User $owner = null, array $pages = [], int $drawnPart = 1): void
    {
        parent::mount($model, $query, $emptyState, $listing, $parameters, $owner);

        $this->pages = $pages;
        $this->drawnPart = $drawnPart;
    }

    /**
     * The page that is open.
     *
     * @return array
     */
    #[Computed]
    public function openPage(): array
    {
        return array_find($this->pages, fn (array $page) => $page['status'] === $this->parameters['status']);
    }

    /**
     * How the open page is laid out.
     *
     * @return LibraryDisplay
     */
    #[Computed]
    public function display(): LibraryDisplay
    {
        return LibraryDisplay::fromValue($this->openPage['display'], $this->kind(), $this->isOwner());
    }

    /**
     * The slugs of the library's titles by status and key.
     *
     * @return array
     */
    #[Computed]
    public function listedTitles(): array
    {
        if ($this->owner === null) {
            return [];
        }

        $library = new LibraryCopyService($this->owner, auth()->user(), $this->kind());
        $listedTitles = $library->arrange(...explode(':', $this->openPage['order']));

        if (!$this->isNarrowing) {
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
        return $this->owner !== null && $this->isNarrowing
            ? array_merge(...array_map(array_values(...), array_values($this->listedTitles)))
            : null;
    }

    /**
     * Whether a search or filter leaves titles out.
     *
     * @return bool
     */
    #[Computed]
    public function isNarrowing(): bool
    {
        return $this->criteria()->isNarrowing();
    }

    /**
     * The number of titles in each status.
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
     * The titles on the first screen of the open page by status.
     *
     * @return array
     */
    #[Computed]
    public function firstTitles(): array
    {
        if ($this->listedTitles === [] || request()->hasHeader('X-Library-Offline')) {
            return [];
        }

        $statuses = $this->isSingleList()
            ? array_keys(array_filter($this->statusCounts))
            : [$this->parameters['status']];
        $opened = array_search($this->parameters['openedStatus'] ?? null, $statuses, true);
        $remaining = $this->criteria()->perPage;
        $start = ($this->shownPart - 1) * $remaining;
        $keys = [];

        foreach (array_slice($statuses, (int) $opened) as $status) {
            $keys[$status] = array_slice(array_keys($this->listedTitles[$status] ?? []), $start, $remaining);
            $remaining -= count($keys[$status]);
        }

        $titles = $this->hydrateTitles($this->model::withoutIgnoreList()->whereKey(array_merge(...$keys)))
            ->get()
            ->keyBy('id');

        return array_map(fn (array $keys) => array_filter(array_map(fn (int $key) => $titles->get($key), $keys)), $keys);
    }

    /**
     * The number of parts the open page is divided in.
     *
     * @return int
     */
    #[Computed]
    public function partCount(): int
    {
        return $this->isSingleList()
            ? 1
            : max(1, (int) ceil($this->statusCounts[$this->parameters['status']] / $this->criteria()->perPage));
    }

    /**
     * The part of the open page that is drawn.
     *
     * @return int
     */
    #[Computed]
    public function shownPart(): int
    {
        return min(max(1, $this->drawnPart), $this->partCount);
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
     * The number of titles of each type in the open page.
     *
     * @return string
     */
    #[Computed]
    public function typeSummary(): string
    {
        if (!$this->isOwner()) {
            return '';
        }

        $typeColumn = $this->model::TABLE_NAME . '.media_type_id';
        $counts = UserLibraryKind::constrain($this->owner->whereTracked($this->model), $this->kind())
            ->withoutIgnoreList()
            ->when(!$this->isSingleList(), function ($query) {
                $query->where(UserLibrary::TABLE_NAME . '.status', '=', $this->parameters['status']);
            })
            ->toBase()
            ->selectRaw($typeColumn . ', COUNT(*) as title_count')
            ->groupBy($typeColumn)
            ->pluck('title_count', 'media_type_id');

        return collect(TitleType::libraryOrder())
            ->filter(fn (int $type) => $counts->has($type))
            ->map(fn (int $type) => $counts->get($type) . ' ' . __(TitleType::getName($type)))
            ->implode(', ');
    }

    /**
     * The ordered names of the title types the browser counts.
     *
     * @return string[]
     */
    #[Computed]
    public function typeNames(): array
    {
        $names = array_unique(array_map(fn (int $type) => TitleType::getName($type), TitleType::libraryOrder()));

        return $this->owner === null || $this->isOwner()
            ? array_map(fn (string $name) => __($name), array_combine($names, $names))
            : [];
    }

    /**
     * The titles that a guest's browser keeps.
     *
     * @param array $slugs
     *
     * @return array
     */
    #[Renderless]
    public function guestTitles(array $slugs): array
    {
        abort_unless($this->owner === null, 403);

        return (new LibraryCopyService(null, null, $this->kind()))
            ->titles(array_slice($this->texts($slugs), 0, LibraryCopyService::PART_SIZE));
    }

    /**
     * The slugs of a guest's titles that match the search.
     *
     * @param array $slugs
     *
     * @return string[]
     */
    #[Renderless]
    public function guestMatches(array $slugs): array
    {
        abort_unless($this->owner === null, 403);

        $this->parameters['slugs'] = array_slice($this->texts($slugs), 0, MergeLocalLibraryRequest::MAX_ENTRIES);
        $keys = $this->searchIndex()->keys();
        unset($this->parameters['slugs']);

        return $this->model::whereKey($keys)
            ->pluck('slug')
            ->all();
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
        return view('livewire.components.library-results', [
            'kind' => $this->kind(),
            'isSingleList' => $this->isSingleList(),
            'statuses' => UserLibraryStatus::titles($this->kind()),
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
     * The distinct texts among values the browser sent.
     *
     * @param array $values
     *
     * @return string[]
     */
    protected function texts(array $values): array
    {
        return array_values(array_unique(array_filter($values, is_string(...))));
    }

    /**
     * The library statuses the results are limited to.
     *
     * @return array
     */
    protected function listedStatuses(): array
    {
        return UserLibraryStatus::getValues();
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
}
