<?php

namespace App\Livewire\Components;

use App\Models\MediaRating;
use App\Support\LibraryEdits;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Attributes\Isolate;
use Livewire\Component;

#[Isolate]
class StarRating extends Component
{
    /**
     * The id the model.
     *
     * @var string|null
     */
    public ?string $modelID;

    /**
     * The type of the model.
     *
     * @var string|null
     */
    public ?string $modelType;

    /**
     * The rating used to fill the stars.
     *
     * @var float|null $rating
     */
    public ?float $rating;

    /**
     * The size of the stars.
     *
     * @var string $starSize
     */
    public string $starSize;

    /**
     * Whether interaction with the rating is disabled.
     *
     * @var bool $disabled
     */
    public bool $disabled;

    /**
     * Whether removing rating is allowed.
     *
     * @var bool $allowsRemove
     */
    public bool $allowsRemove;

    /**
     * Whether the removal confirmation is shown.
     *
     * @var bool $confirmingRemoval
     */
    public bool $confirmingRemoval = false;

    /**
     * The reason the model may not be rated.
     *
     * @var string|null $ratingRestriction
     */
    public ?string $ratingRestriction = null;

    /**
     * Whether the rating restriction is shown.
     *
     * @var bool $showingRatingRestriction
     */
    public bool $showingRatingRestriction = false;

    /**
     * Whether the user's rating has a written review.
     *
     * @var bool $hasReview
     */
    public bool $hasReview = false;

    /**
     * The component's listeners.
     *
     * @return array
     */
    protected function getListeners(): array
    {
        return $this->disabled ? [] : [
            $this->listenerKey() => 'handleRatingUpdate',
        ];
    }

    /**
     * The listener key of the component.
     *
     * @return string
     */
    protected function listenerKey(): string
    {
        return 'star-rating-updated-' . $this->modelID . '-' . $this->modelType;
    }

    /**
     * Prepare the component.
     *
     * @param null|string $modelId
     * @param null|string $modelType
     * @param null|float  $rating
     * @param string      $starSize
     * @param bool        $disabled
     * @param bool        $allowsRemove
     * @param null|string $ratingRestriction
     * @param bool        $hasReview
     *
     * @return void
     */
    function mount(?string $modelId = null, ?string $modelType = null, ?float $rating = null, string $starSize = 'md', bool $disabled = false, bool $allowsRemove = false, ?string $ratingRestriction = null, bool $hasReview = false): void
    {
        $this->modelID = $modelId;
        $this->modelType = $modelType;
        $this->rating = $rating ?? MediaRating::MIN_RATING_VALUE;
        $this->starSize = match ($starSize) {
            'sm' => 'h-4',
            'md' => 'h-6',
            default => 'h-8'
        };
        $this->disabled = $disabled;
        $this->allowsRemove = $allowsRemove;
        $this->ratingRestriction = $ratingRestriction;
        $this->hasReview = $hasReview;
    }

    /**
     * Updates the authenticated user's rating of the model.
     *
     * @return void
     */
    public function rate()
    {
        $user = auth()->user();

        if (empty($user)) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        if ($this->rating == -1) {
            $mediaRating = $user->mediaRatings()->where([
                ['model_id', '=', $this->modelID],
                ['model_type', '=', $this->modelType],
            ])->first();

            // Removing the rating also deletes the review.
            if (filled($mediaRating?->description)) {
                $this->rating = $mediaRating->rating;
                $this->hasReview = true;
                $this->confirmingRemoval = true;
                return;
            }

            // Delete through the model so observers fire.
            $mediaRating?->delete();

            $this->hasReview = false;
            $this->confirmingRemoval = false;
        } else {
            if ($this->rating < MediaRating::MIN_RATING_VALUE || $this->rating > MediaRating::MAX_RATING_VALUE) {
                return;
            }

            $model = $this->modelType::withoutGlobalScopes()
                ->whereKey($this->modelID)
                ->first();

            if ($model !== null && ($restriction = $model->ratingRestrictionFor($user)) !== null) {
                $this->rating = $user->mediaRatings()
                    ->where([
                        ['model_id', '=', $this->modelID],
                        ['model_type', '=', $this->modelType],
                    ])
                    ->value('rating') ?? MediaRating::MIN_RATING_VALUE;

                $this->ratingRestriction = $restriction;
                $this->showingRatingRestriction = true;
                return;
            }

            // Update or create the authenticated user's rating for this model.
            $user->mediaRatings()
                ->updateOrCreate([
                    'model_id' => $this->modelID,
                    'model_type' => $this->modelType,
                ], [
                    'rating' => $this->rating,
                ]);

            $this->ratingRestriction = null;
            $this->showingRatingRestriction = false;

            $this->dispatch('present-notice', kind: 'rated');
        }

        LibraryEdits::record($user->id, $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->dispatch($this->listenerKey(), id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: $this->rating);
    }

    /**
     * Removes the authenticated user's rating of the model.
     *
     * @return void
     */
    public function removeRating()
    {
        $user = auth()->user();

        if (empty($user)) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        // Delete through the model so observers fire.
        $user->mediaRatings()->where([
            ['model_id', '=', $this->modelID],
            ['model_type', '=', $this->modelType],
        ])->first()?->delete();

        $this->rating = -1;
        $this->hasReview = false;
        $this->confirmingRemoval = false;

        LibraryEdits::record($user->id, $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->dispatch($this->listenerKey(), id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: $this->rating);
    }

    /**
     * Handles the event emitted when updating the rating.
     *
     * @param $id
     * @param $modelID
     * @param $modelType
     * @param $rating
     *
     * @return void
     */
    public function handleRatingUpdate($id, $modelID, $modelType, $rating): void
    {
        if (
            $this->getID() != $id &&
            $modelID == $this->modelID &&
            $modelType == $this->modelType
        ) {
            $this->rating = $rating;

            // Removing the rating also deleted the review.
            if ($rating === null || $rating < MediaRating::MIN_RATING_VALUE) {
                $this->hasReview = false;
            }
        }
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.star-rating');
    }
}
