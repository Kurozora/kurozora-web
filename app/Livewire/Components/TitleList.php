<?php

namespace App\Livewire\Components;

use App\Enums\Language;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Season;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class TitleList extends Component
{
    use WithScrollPagination;

    /**
     * The number of entries loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The title whose list is shown.
     *
     * @var Anime|Manga|Game|LiveAction $title
     */
    #[Locked]
    public Anime|Manga|Game|LiveAction $title;

    /**
     * The list being shown.
     *
     * @var string $list
     */
    #[Locked]
    public string $list;

    /**
     * The ISO 639-1 code of the language the cast is shown in.
     *
     * @var string|null $castLanguage
     */
    #[Locked]
    public ?string $castLanguage = null;

    /**
     * Prepare the component.
     *
     * @param Anime|Manga|Game|LiveAction $title
     * @param string                      $list
     * @param string|null                 $castLanguage
     *
     * @return void
     */
    public function mount(Anime|Manga|Game|LiveAction $title, string $list, ?string $castLanguage = null): void
    {
        $this->title = $title;
        $this->list = $list;
        $this->castLanguage = $castLanguage;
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
                ]),
            'studios' => $this->title->studios()
                ->with('media'),
            'related-anime' => $this->relations($this->title->animeRelations()),
            'related-manga' => $this->relations($this->title->mangaRelations()),
            'related-games' => $this->relations($this->title->gameRelations()),
            'related-live-action' => $this->relations($this->title->liveActionRelations()),
            'seasons' => $this->seasons(),
        };

        $entries = $query->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl())
            ->appends(array_filter(['language' => $this->castLanguage]));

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
                ]);
        }

        return $this->title->castIn(Language::fromCode($this->castLanguage))
            ->with([
                'person' => function ($query) {
                    $query->with(['media']);
                },
                'character' => function ($query) {
                    $query->with(['media', 'translation']);
                },
                'casting',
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
                    ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->with(['library' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }]);
                    });
            },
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
