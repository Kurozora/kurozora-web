<?php

namespace App\Livewire\Components;

use App\Enums\ReviewKind;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\MediaSong;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Support\SearchCriteria;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class RatingList extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The user whose ratings are listed.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * The page's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * The kinds the type filter offers.
     *
     * @var array $searchTypes
     */
    #[Locked]
    public array $searchTypes;

    /**
     * Prepare the component.
     *
     * @param User  $user
     * @param array $query
     * @param array $searchTypes
     *
     * @return void
     */
    public function mount(User $user, array $query, array $searchTypes): void
    {
        $this->user = $user;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
    }

    /**
     * Loads the next page of ratings.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The criteria the ratings are filtered and ordered by.
     *
     * @return SearchCriteria
     */
    #[Computed]
    public function criteria(): SearchCriteria
    {
        return SearchCriteria::fromRequest(
            new Request($this->query),
            filters: MediaRating::webSearchFilters(),
            orders: MediaRating::webSearchOrders(),
            searchTypes: $this->searchTypes,
        );
    }

    /**
     * The page of ratings loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function mediaRatings(): Paginator
    {
        $criteria = $this->criteria;
        $hasReview = $criteria->filter['has_review']['selected'];
        $rating = $criteria->filter['rating']['selected'];

        $mediaRatings = $this->user->mediaRatings()
            ->with([
                'model' => function (MorphTo $morphTo) {
                    $morphTo->constrain([
                        Anime::class => function (Builder $query) {
                            $query->with(['media', 'translation']);
                        },
                        Character::class => function (Builder $query) {
                            $query->with(['media', 'translation']);
                        },
                        Episode::class => function (Builder $query) {
                            $query->with([
                                'anime' => function ($query) {
                                    $query->with(['media']);
                                },
                                'media',
                                'translation',
                            ]);
                        },
                        Game::class => function (Builder $query) {
                            $query->with(['media', 'translation']);
                        },
                        Manga::class => function (Builder $query) {
                            $query->with(['media', 'translation']);
                        },
                        Person::class => function (Builder $query) {
                            $query->with(['media']);
                        },
                        Song::class => function (Builder $query) {
                            $query->with(['media', 'translation']);
                        },
                        Studio::class => function (Builder $query) {
                            $query->with(['media']);
                        },
                        MediaSong::class => function (Builder $query) {
                            $query->with([
                                'song' => function ($query) {
                                    $query->with(['media']);
                                },
                            ]);
                        },
                    ]);
                },
            ])
            ->when($criteria->typeValue !== null, function ($query) use ($criteria) {
                $query->where('model_type', '=', ReviewKind::fromValue($criteria->typeValue)->getMorphClass());
            })
            ->when($hasReview === '1', fn ($query) => $query->whereNotNull('description'))
            ->when($hasReview === '0', fn ($query) => $query->whereNull('description'))
            ->when($rating !== null, function ($query) use ($rating) {
                $query->where('rating', '>=', (float) $rating)
                    ->where('rating', '<', $rating + 0.5);
            });

        foreach ($criteria->orders() as $order) {
            match ($order['column']) {
                'title' => $mediaRatings->orderByModelTitle($order['direction']),
                default => $mediaRatings->orderBy($order['column'], $order['direction']),
            };
        }

        return $mediaRatings->orderBy('created_at', 'desc')
            ->simplePaginate($criteria->perPage)
            ->withPath(Livewire::originalUrl())
            ->appends($this->query);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.rating-list');
    }
}
