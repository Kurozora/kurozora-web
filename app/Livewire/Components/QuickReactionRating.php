<?php

namespace App\Livewire\Components;

use App\Enums\EmojiScore;
use App\Models\MediaRating;
use App\Support\LibraryEdits;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Attributes\Isolate;
use Livewire\Component;

#[Isolate]
class QuickReactionRating extends Component
{
    /**
     * The id the model.
     *
     * @var string|null
     */
    public ?string $modelID = null;

    /**
     * The type of the model.
     *
     * @var string|null
     */
    public ?string $modelType = null;

    /**
     * The emoji score value used to fill the reaction.
     *
     * @var int|null $emojiScore
     */
    public ?int $emojiScore = null;

    /**
     * Whether interaction with the rating is disabled.
     *
     * @var bool $disabled
     */
    public bool $disabled = false;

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
     * @param bool        $disabled
     * @param null|string $ratingRestriction
     * @param bool        $hasReview
     *
     * @return void
     */
    public function mount(?string $modelId = null, ?string $modelType = null, ?float $rating = null, bool $disabled = false, ?string $ratingRestriction = null, bool $hasReview = false): void
    {
        $this->modelID = $modelId;
        $this->modelType = $modelType;
        $this->emojiScore = EmojiScore::fromRating($rating)?->value;
        $this->disabled = $disabled;
        $this->ratingRestriction = $ratingRestriction;
        $this->hasReview = $hasReview;
    }

    /**
     * Updates the authenticated user's rating of the model.
     *
     * @param int $value
     *
     * @return void
     */
    public function rate(int $value)
    {
        $user = auth()->user();

        if (empty($user)) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        $emojiScore = EmojiScore::coerce($value);

        if ($emojiScore === null) {
            return;
        }

        // Tapping the selected reaction again removes the rating.
        if ($this->emojiScore === $emojiScore->value) {
            $mediaRating = $user->mediaRatings()->where([
                ['model_id', '=', $this->modelID],
                ['model_type', '=', $this->modelType],
            ])->first();

            // Removing the rating also deletes the review.
            if (filled($mediaRating?->description)) {
                $this->hasReview = true;
                $this->confirmingRemoval = true;
                return;
            }

            // Delete through the model so observers fire.
            $mediaRating?->delete();

            $this->emojiScore = null;
            $this->hasReview = false;
            $this->confirmingRemoval = false;

            LibraryEdits::record($user->id, $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

            $this->dispatch($this->listenerKey(), id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: null);
            return;
        }

        $model = $this->modelType::withoutGlobalScopes()
            ->whereKey($this->modelID)
            ->first();

        if ($model !== null && ($restriction = $model->ratingRestrictionFor($user)) !== null) {
            $this->ratingRestriction = $restriction;
            $this->showingRatingRestriction = true;
            return;
        }

        $rating = $emojiScore->score();

        // Update or create the authenticated user's rating for this model.
        $user->mediaRatings()
            ->updateOrCreate([
                'model_id' => $this->modelID,
                'model_type' => $this->modelType,
            ], [
                'rating' => $rating,
            ]);

        $this->emojiScore = $emojiScore->value;
        $this->ratingRestriction = null;
        $this->showingRatingRestriction = false;

        LibraryEdits::record($user->id, $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->dispatch($this->listenerKey(), id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: $rating);
        $this->dispatch('present-notice', kind: 'rated');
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

        $this->emojiScore = null;
        $this->hasReview = false;
        $this->confirmingRemoval = false;

        LibraryEdits::record($user->id, $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->dispatch($this->listenerKey(), id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: null);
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
            $this->emojiScore = EmojiScore::fromRating($rating)?->value;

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
        return view('livewire.components.quick-reaction-rating');
    }
}
