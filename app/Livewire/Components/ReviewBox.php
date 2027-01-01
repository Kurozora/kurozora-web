<?php

namespace App\Livewire\Components;

use App\Enums\RatingCategory;
use App\Enums\RatingStyle;
use App\Enums\ReviewRecommendation;
use App\Models\MediaRating;
use App\Models\RatingCategoryScore;
use App\Support\LibraryEdits;
use App\Support\LowEffortReviewDetector;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Isolate;
use Livewire\Component;

#[Isolate]
class ReviewBox extends Component
{
    /**
     * The id of the review box component.
     *
     * @var string $reviewBoxID
     */
    public string $reviewBoxID;

    /**
     * The object containing the model id.
     *
     * @var string $modelID
     */
    public string $modelID;

    /**
     * The object containing the model type.
     *
     * @var string $modelType
     */
    public string $modelType;

    /**
     * The user's current rating of the model.
     *
     * @var null|float $rating
     */
    public ?float $rating = null;

    /**
     * The written review text.
     *
     * @var null|string $reviewText
     */
    public ?string $reviewText = null;

    /**
     * The written note text.
     *
     * @var null|string $noteText
     */
    public ?string $noteText = null;

    /**
     * Whether the written review contains spoiler material.
     *
     * @var bool $isSpoiler
     */
    public bool $isSpoiler = false;

    /**
     * The user's recommendation of the model.
     *
     * @var null|int $recommendation
     */
    public ?int $recommendation = null;

    /**
     * Whether the detailed review form is shown.
     *
     * @var bool $isDetailed
     */
    public bool $isDetailed = false;

    /**
     * The user's per-category scores keyed by rating category id.
     *
     * @var array $scores
     */
    public array $scores = [];

    /**
     * The user's per-category review texts keyed by rating category id.
     *
     * @var array $categoryReviews
     */
    public array $categoryReviews = [];

    /**
     * Whether the removal confirmation is shown.
     *
     * @var bool $confirmingRemoval
     */
    public bool $confirmingRemoval = false;

    /**
     * @var bool $showPopup
     */
    public bool $showPopup = false;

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
     * Whether the form holds the user's saved review.
     *
     * @var bool $hasLoadedReview
     */
    public bool $hasLoadedReview = false;

    /**
     * The component's listeners.
     *
     * @return array
     */
    protected function getListeners(): array
    {
        return [
            'show-review-box' => 'handleShowReviewBox',
            'star-rating-updated-' . $this->modelID . '-' . $this->modelType => 'handleRatingUpdate',
        ];
    }

    /**
     * @param string           $reviewBoxId
     * @param string           $modelId
     * @param string           $modelType
     * @param null|MediaRating $userRating
     * @param null|string      $ratingRestriction
     *
     * @return void
     */
    public function mount(string $reviewBoxId, string $modelId, string $modelType, $userRating, ?string $ratingRestriction = null): void
    {
        $this->reviewBoxID = $reviewBoxId;
        $this->modelID = $modelId;
        $this->modelType = $modelType;
        $this->rating = $userRating?->rating;
        $this->ratingRestriction = $ratingRestriction;

        if (auth()->check()) {
            $this->loadReview($userRating);
        }
    }

    /**
     * Handles showing the review box to the user.
     *
     * @param $id
     *
     * @return void
     */
    public function handleShowReviewBox($id): void
    {
        if ($id == $this->reviewBoxID) {
            $this->showReviewBox();
        }
    }

    /**
     * Shows the review box to the user.
     *
     * @return void
     */
    public function showReviewBox()
    {
        // Require user to authenticate if necessary.
        if (!auth()->check()) {
            $this->redirectRoute('sign-in', navigate: true);
            return;
        }

        $user = auth()->user();
        $user->loadMissing('settings');

        $model = $this->ratedModel();

        // An unrateable model gets the reason instead of the editor.
        if ($model !== null && ($restriction = $model->ratingRestrictionFor($user)) !== null) {
            $this->ratingRestriction = $restriction;
            $this->showingRatingRestriction = true;
            return;
        }

        $mediaRating = $user->mediaRatings()
            ->where([
                ['model_id', '=', $this->modelID],
                ['model_type', '=', $this->modelType],
            ])
            ->with('categoryScores')
            ->first();

        $this->loadReview($mediaRating);

        $this->ratingRestriction = null;
        $this->showingRatingRestriction = false;
        $this->showPopup = true;
    }

    /**
     * Fills the form with the authenticated user's saved review.
     *
     * @param null|MediaRating $mediaRating
     *
     * @return void
     */
    protected function loadReview(?MediaRating $mediaRating): void
    {
        $user = auth()->user();
        $user->loadMissing('settings');

        $this->rating = $mediaRating?->rating;
        $this->reviewText = $mediaRating?->description ?? '';
        $this->noteText = $user->notes()
            ->where('noteable_type', '=', $this->modelType)
            ->where('noteable_id', '=', $this->modelID)
            ->value('body') ?? '';
        $this->isSpoiler = (bool) $mediaRating?->is_spoiler;
        $this->recommendation = $mediaRating?->recommendation?->value;
        $this->isDetailed = ($user->settings?->rating_style ?? RatingStyle::Standard())->is(RatingStyle::Detailed)
            && RatingCategory::forModelType($this->modelType)->isNotEmpty();

        if ($this->isDetailed) {
            $this->loadCategoryScores($mediaRating?->loadMissing('categoryScores'));
        }

        $this->hasLoadedReview = true;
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
        if ($this->getID() == $id || $modelID != $this->modelID || $modelType != $this->modelType) {
            return;
        }

        // Removing the rating also deleted the review.
        if ($rating === null || $rating < MediaRating::MIN_RATING_VALUE) {
            $this->clearReview();
            return;
        }

        $this->rating = $rating;
    }

    /**
     * Loads the user's per-category scores and reviews.
     *
     * @param null|MediaRating $mediaRating
     *
     * @return void
     */
    protected function loadCategoryScores(?MediaRating $mediaRating): void
    {
        $existingScores = $mediaRating?->categoryScores
            ->pluck('score', 'rating_category_id') ?? collect();
        $existingReviews = $mediaRating?->categoryScores
            ->pluck('review', 'rating_category_id') ?? collect();
        $defaultScore = ($mediaRating?->rating ?? 0) > 0
            ? $mediaRating->rating * 2
            : RatingCategoryScore::MAX_SCORE_VALUE / 2;

        foreach ($this->categories as $ratingCategory) {
            $this->scores[(string) $ratingCategory->value] = (float) ($existingScores[$ratingCategory->value] ?? $defaultScore);
            $this->categoryReviews[(string) $ratingCategory->value] = (string) ($existingReviews[$ratingCategory->value] ?? '');
        }
    }

    /**
     * Submits the written review.
     *
     * @return void
     */
    public function submitReview(): void
    {
        $this->validate([
            'recommendation' => ['bail', 'required', 'integer', new EnumValue(ReviewRecommendation::class, false)],
        ]);

        $reviewText = strip_tags($this->reviewText);
        $reviewText = empty($reviewText) ? null : $reviewText;

        $model = $this->ratedModel();

        if ($model !== null) {
            // The note stands on its own, so it is written whether or not a rating is.
            auth()->user()->setNote($model, $this->noteText);

            $restriction = $model->ratingRestrictionFor(auth()->user());

            if ($restriction !== null) {
                $this->ratingRestriction = $restriction;
                $this->showingRatingRestriction = true;
                $this->showPopup = false;
                return;
            }
        }

        if ($this->isDetailed) {
            $this->submitDetailedReview($model);
            return;
        }

        $attributes = [
            'description' => $reviewText,
            'is_spoiler' => $this->isSpoiler,
            'recommendation' => $this->recommendation,
            'is_low_effort' => LowEffortReviewDetector::detect($reviewText),
        ];

        if ($reviewText !== null && $model !== null) {
            $attributes['progress'] = auth()->user()->progressSnapshotFor($model);
        }

        auth()->user()->mediaRatings()->withoutGlobalScopes()
            ->updateOrCreate([
                'model_type' => $this->modelType,
                'model_id' => $this->modelID,
            ], $attributes);

        LibraryEdits::record(auth()->id(), $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->showPopup = false;

        $this->dispatch('review-submitted', type: $this->modelType, id: $this->modelID, hasReview: $reviewText !== null);
        $this->dispatch('present-notice', kind: 'rated');
    }

    /**
     * Returns the model being reviewed.
     *
     * @return null|Model
     */
    protected function ratedModel(): ?Model
    {
        return $this->modelType::withoutGlobalScopes()
            ->whereKey($this->modelID)
            ->first();
    }

    /**
     * Submits the detailed review.
     *
     * @param null|Model $model
     *
     * @return void
     */
    protected function submitDetailedReview(?Model $model): void
    {
        if ($model === null) {
            return;
        }

        $mediaRating = auth()->user()
            ->rateMediaModel($model, [
                'isSpoiler' => $this->isSpoiler,
                'recommendation' => $this->recommendation,
                'categoryScores' => $this->scores,
                'categoryReviews' => $this->categoryReviews,
            ]);

        $this->rating = $mediaRating?->rating;

        $this->showPopup = false;

        $this->dispatch('review-submitted', type: $this->modelType, id: $this->modelID, hasReview: filled($mediaRating?->description));
        $this->dispatch('star-rating-updated-' . $this->modelID . '-' . $this->modelType, id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: $this->rating);

        if ($mediaRating !== null) {
            $this->dispatch('present-notice', kind: 'rated');
        }
    }

    /**
     * Removes the authenticated user's rating of the model.
     *
     * @return void
     */
    public function removeRating(): void
    {
        // Delete through the model so observers fire.
        auth()->user()->mediaRatings()->where([
            ['model_id', '=', $this->modelID],
            ['model_type', '=', $this->modelType],
        ])->first()?->delete();

        $this->clearReview();
        $this->confirmingRemoval = false;

        LibraryEdits::record(auth()->id(), $this->modelType, [$this->modelID], MediaRating::TABLE_NAME);

        $this->showPopup = false;

        $this->dispatch('review-submitted', type: $this->modelType, id: $this->modelID, hasReview: false);
        $this->dispatch('star-rating-updated-' . $this->modelID . '-' . $this->modelType, id: $this->getID(), modelID: $this->modelID, modelType: $this->modelType, rating: null);
    }

    /**
     * Empties the form after the rating and its review were removed.
     *
     * @return void
     */
    protected function clearReview(): void
    {
        // The note outlives the rating.
        $this->rating = null;
        $this->reviewText = '';
        $this->isSpoiler = false;
        $this->recommendation = null;
        $this->scores = [];
        $this->categoryReviews = [];

        if ($this->isDetailed) {
            $this->loadCategoryScores(null);
        }
    }

    /**
     * Get the rating categories of the model type.
     *
     * @return Collection
     */
    public function getCategoriesProperty(): Collection
    {
        if (!$this->isDetailed) {
            return collect();
        }

        return RatingCategory::forModelType($this->modelType);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.review-box');
    }
}
