<?php

namespace App\Livewire\Components;

use App\Models\Anime;
use App\Models\Game;
use App\Models\Language;
use App\Models\Manga;
use App\Models\Season;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class TitleList extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of entries loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The title whose list is shown.
     *
     * @var Anime|Manga|Game $title
     */
    #[Locked]
    public Anime|Manga|Game $title;

    /**
     * The list being shown.
     *
     * @var string $list
     */
    #[Locked]
    public string $list;

    /**
     * The language the cast is shown in.
     *
     * @var Language|null $castLanguage
     */
    #[Locked]
    public ?Language $castLanguage = null;

    /**
     * Prepare the component.
     *
     * @param Anime|Manga|Game $title
     * @param string           $list
     * @param Language|null    $castLanguage
     *
     * @return void
     */
    public function mount(Anime|Manga|Game $title, string $list, ?Language $castLanguage = null): void
    {
        $this->title = $title;
        $this->list = $list;
        $this->castLanguage = $castLanguage;
    }

    /**
     * Loads the next page of entries.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of entries loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function entries(): Paginator
    {
        $query = match ($this->list) {
            'cast' => $this->cast(),
            'staff' => $this->title->mediaStaff()
                ->with([
                    'person' => function ($query) {
                        $query->with(['media']);
                    },
                    'staffRole',
                ]),
            'studios' => $this->title->studios()
                ->with('media'),
            'related-anime' => $this->relations($this->title->animeRelations()),
            'related-manga' => $this->relations($this->title->mangaRelations()),
            'related-games' => $this->relations($this->title->gameRelations()),
            'seasons' => $this->seasons(),
        };

        $entries = $query->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl())
            ->appends(array_filter(['language' => $this->castLanguage?->code]));

        if ($this->list === 'seasons') {
            $entries->each(fn (Season $season) => $season->setRelation('anime', $this->title));
        }

        return $entries;
    }

    /**
     * The seasons of the title with their episode counts and ratings.
     *
     * @return Relation
     */
    protected function seasons(): Relation
    {
        return $this->title->seasons()
            ->withoutGlobalScopes()
            ->with([
                'media',
                'translation',
            ])
            ->withCount([
                'episodes' => function ($query) {
                    $query->withoutGlobalScopes();
                },
            ])
            ->withAvg([
                'episodesMediaStats as rating_average' => function ($query) {
                    $query->withoutGlobalScopes()
                        ->where('rating_average', '!=', 0);
                },
            ], 'rating_average');
    }

    /**
     * The cast of the title with what their lockups need.
     *
     * @return Relation
     */
    protected function cast(): Relation
    {
        if ($this->title instanceof Manga) {
            return $this->title->cast()
                ->with([
                    'character' => function ($query) {
                        $query->with(['media', 'translation']);
                    },
                    'castRole',
                ]);
        }

        return $this->title->castIn($this->castLanguage)
            ->with([
                'person' => function ($query) {
                    $query->with(['media']);
                },
                'character' => function ($query) {
                    $query->with(['media', 'translation']);
                },
                'castRole',
                'language',
            ]);
    }

    /**
     * The given relations of the title with what their lockups need.
     *
     * @param Relation $relations
     *
     * @return Relation
     */
    protected function relations(Relation $relations): Relation
    {
        return $relations->with([
            'related' => function ($query) {
                $this->title->viewableViaParent($query)
                    ->with(['genres', 'media', 'mediaStat', 'themes', 'translation', 'tvRating'])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->with(['library' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }]);
                    });
            },
            'relation',
        ]);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.title-list', [
            'lockup' => match ($this->list) {
                'cast' => $this->title instanceof Manga ? 'person' : 'cast',
                'staff' => 'person',
                'studios' => 'studio',
                'seasons' => 'season',
                default => 'small',
            },
        ]);
    }
}
