<?php

namespace App\Livewire\Components;

use App\Models\Character;
use App\Models\Episode;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Traits\Controller\PaginatesTitles;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class RelatedList extends Component
{
    use PaginatesTitles;
    use WithScrollPagination;

    /**
     * The number of entries loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The character, person or studio whose list is shown.
     *
     * @var Character|Person|Studio $parent
     */
    #[Locked]
    public Character|Person|Studio $parent;

    /**
     * The relation that lists the entries.
     *
     * @var string $relation
     */
    #[Locked]
    public string $relation;

    /**
     * Prepare the component.
     *
     * @param Character|Person|Studio $parent
     * @param string                  $relation
     *
     * @return void
     */
    public function mount(Character|Person|Studio $parent, string $relation): void
    {
        $this->parent = $parent;
        $this->relation = $relation;
    }

    /**
     * The page of entries loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function entries(): Paginator
    {
        $query = match ($this->relation) {
            'anime' => $this->hydrateTitles($this->parent->anime()),
            'manga' => $this->hydrateTitles($this->parent->manga()),
            'games' => $this->hydrateTitles($this->parent->games()),
            'live-action' => $this->hydrateTitles($this->parent->liveActions()),
            'episodes' => $this->episodes(),
            'people' => $this->parent->people()
                ->with(['media']),
            'characters' => $this->parent->characters()
                ->with(['media', 'translation']),
            'songs' => $this->parent->songs()
                ->with(['media', 'translation'])
                ->orderBy(Song::TABLE_NAME . '.original_title'),
        };

        return $query->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The episodes of the parent with what their lockups need.
     *
     * @return Builder|Relation
     */
    protected function episodes(): Builder|Relation
    {
        return $this->parent->episodes()
            ->with([
                'anime' => function ($query) {
                    $query->with(['media', 'translation']);
                },
                'media',
                'season' => function ($query) {
                    $query->with(['translation']);
                },
                'translation',
            ])
            ->when(auth()->user(), function ($query, $user) {
                $query->withCount([
                    'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->completed();
                    },
                ]);
            })
            ->orderBy(Episode::TABLE_NAME . '.started_at');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.related-list', [
            'lockup' => match ($this->relation) {
                'episodes' => 'episode',
                'people', 'characters' => 'person',
                'songs' => 'music',
                default => 'small',
            },
        ]);
    }
}
