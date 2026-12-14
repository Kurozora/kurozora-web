<?php

namespace App\Livewire\Components;

use App\Models\MediaRating;
use App\Scopes\MorphTvRatingScope;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class ReviewList extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The model whose reviews are listed.
     *
     * @var Model $reviewable
     */
    #[Locked]
    public Model $reviewable;

    /**
     * The identifier of the page's review box.
     *
     * @var string $reviewBoxID
     */
    #[Locked]
    public string $reviewBoxID;

    /**
     * The signed-in user's review when the page opened.
     *
     * @var int|null $ownReviewID
     */
    #[Locked]
    public ?int $ownReviewID = null;

    /**
     * Whether any short review exists.
     *
     * @var bool $hasShortReviews
     */
    #[Locked]
    public bool $hasShortReviews = false;

    /**
     * Prepare the component.
     *
     * @param Model  $reviewable
     * @param string $reviewBoxId
     *
     * @return void
     */
    public function mount(Model $reviewable, string $reviewBoxId): void
    {
        $this->reviewable = $reviewable;
        $this->reviewBoxID = $reviewBoxId;

        if ($userID = auth()->id()) {
            $this->ownReviewID = $reviewable->mediaRatings()
                ->withoutGlobalScope(MorphTvRatingScope::class)
                ->whereNotNull('description')
                ->where('user_id', '=', $userID)
                ->value('id');
        }

        $this->hasShortReviews = $this->query(true)->exists();
    }

    /**
     * Loads the next page of reviews.
     *
     * @param string $cursor
     *
     * @return void
     */
    public function loadMore(string $cursor): void
    {
        $this->setPage($cursor, 'rc');
    }

    /**
     * Loads the next page of short reviews.
     *
     * @param string $cursor
     *
     * @return void
     */
    public function loadMoreShort(string $cursor): void
    {
        $this->setPage($cursor, 'src');
    }

    /**
     * The page of reviews loaded last.
     *
     * @return CursorPaginator
     */
    #[Computed]
    public function reviews(): CursorPaginator
    {
        return $this->paginate(false, 'rc');
    }

    /**
     * The page of short reviews loaded last.
     *
     * @return CursorPaginator
     */
    #[Computed]
    public function shortReviews(): CursorPaginator
    {
        return $this->paginate(true, 'src');
    }

    /**
     * Paginates the reviews of one effort level.
     *
     * @param bool   $isLowEffort
     * @param string $cursorName
     *
     * @return CursorPaginator
     */
    protected function paginate(bool $isLowEffort, string $cursorName): CursorPaginator
    {
        return $this->query($isLowEffort)
            ->with(array_merge(['user.media', 'revisions'], MediaRating::lockupEagerLoads(auth()->user())))
            ->forReading()
            ->cursorPaginate(cursorName: $cursorName)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The written reviews of one effort level, without the signed-in user's later ones.
     *
     * @param bool $isLowEffort
     *
     * @return Builder
     */
    protected function query(bool $isLowEffort): Builder
    {
        return $this->reviewable->mediaRatings()
            ->whereNotNull('description')
            ->where('is_low_effort', '=', $isLowEffort)
            ->when(auth()->id(), function (Builder $query, int $userID) {
                $query->where(function (Builder $query) use ($userID) {
                    $query->where('user_id', '!=', $userID)
                        ->when($this->ownReviewID, fn (Builder $query, int $ownReviewID) => $query->orWhereKey($ownReviewID));
                });
            })
            ->getQuery();
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.review-list');
    }
}
