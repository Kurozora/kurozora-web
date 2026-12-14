<?php

namespace App\Livewire\Components;

use App\Models\MediaRating;
use App\Scopes\MorphTvRatingScope;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class OwnReview extends Component
{
    /**
     * The model the review is of.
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
     * The review the list already loaded.
     *
     * @var MediaRating|null $loadedReview
     */
    protected ?MediaRating $loadedReview = null;

    /**
     * Whether the list already looked up the review.
     *
     * @var bool $isLoaded
     */
    protected bool $isLoaded = false;

    /**
     * Prepare the component.
     *
     * @param Model            $reviewable
     * @param string           $reviewBoxId
     * @param MediaRating|null $review
     *
     * @return void
     */
    public function mount(Model $reviewable, string $reviewBoxId, ?MediaRating $review = null): void
    {
        $this->reviewable = $reviewable;
        $this->reviewBoxID = $reviewBoxId;
        $this->loadedReview = $review;
        $this->isLoaded = true;
    }

    /**
     * Shows the signed-in user's latest review.
     *
     * @return void
     */
    #[On('review-submitted')]
    public function reload(): void
    {
    }

    /**
     * The signed-in user's written review.
     *
     * @return MediaRating|null
     */
    #[Computed]
    public function review(): ?MediaRating
    {
        if ($this->isLoaded) {
            return $this->loadedReview;
        }

        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        return $this->reviewable->mediaRatings()
            ->withoutGlobalScope(MorphTvRatingScope::class)
            ->with(array_merge(['user.media', 'revisions'], MediaRating::lockupEagerLoads($user)))
            ->withCount('revisions')
            ->whereNotNull('description')
            ->where('user_id', '=', $user->id)
            ->first();
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.own-review');
    }
}
