<?php

namespace App\Traits\Model;

use App\Enums\ParentalGuideReaction;
use App\Enums\RatingCategory;
use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\RatingCategoryScore;
use App\Models\UserLibrary;
use App\Scopes\MorphTvRatingScope;
use App\Services\AchievementService;
use App\Support\LibraryEdits;
use App\Support\LowEffortReviewDetector;
use DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

trait MediaRater
{
    /**
     * Returns the user's media ratings.
     *
     * @return HasMany
     */
    public function mediaRatings(): HasMany
    {
        return $this->hasMany(MediaRating::class);
    }

    /**
     * Returns the user's media ratings for the given morph type.
     *
     * @param string $modelType
     *
     * @return HasMany
     */
    public function ratingsFor(string $modelType): HasMany
    {
        return $this->mediaRatings()
            ->where('model_type', '=', $modelType);
    }

    /**
     * Returns the user's media ratings that have no description.
     *
     * @return HasMany
     */
    public function mediaRatingsWithoutDescription(): HasMany
    {
        return $this->mediaRatings()
            ->whereNull('description');
    }

    /**
     * Returns the user's media ratings that have a description.
     *
     * @return HasMany
     */
    public function mediaRatingsWithDescription(): HasMany
    {
        return $this->mediaRatings()
            ->whereNotNull('description');
    }

    /**
     * Returns the user's reviews that at least one reader found helpful.
     *
     * @return HasMany
     */
    public function reviewsFoundHelpful(): HasMany
    {
        return $this->reviewsFound(ParentalGuideReaction::Helpful());
    }

    /**
     * Returns the user's reviews that at least one reader found unhelpful.
     *
     * @return HasMany
     */
    public function reviewsFoundUnhelpful(): HasMany
    {
        return $this->reviewsFound(ParentalGuideReaction::Unhelpful());
    }

    /**
     * Returns the user's reviews that hold an item's Editor's Choice slot.
     *
     * @return HasMany
     */
    public function reviewsElevated(): HasMany
    {
        return $this->mediaRatingsWithDescription()
            ->where('is_elevated', '=', true);
    }

    /**
     * Returns the user's reviews carrying the given reaction.
     *
     * @param ParentalGuideReaction $reaction
     *
     * @return HasMany
     */
    private function reviewsFound(ParentalGuideReaction $reaction): HasMany
    {
        $column = $reaction->is(ParentalGuideReaction::Helpful) ? 'helpful_count' : 'unhelpful_count';

        return $this->mediaRatingsWithDescription()
            ->where($column, '>', 0);
    }

    /**
     * Removes the user's ratings of the given library kind.
     *
     * @param int|null $kind
     *
     * @return bool
     * @throws ConnectionException
     */
    public function clearRatings(?int $kind = null): bool
    {
        $affected = (bool) $this->mediaRatings()
            ->withoutGlobalScope(MorphTvRatingScope::class)
            ->when($kind !== null, function ($query) use ($kind) {
                UserLibraryKind::constrainMorph($query, $kind, 'model_type', 'model_id');
            })
            ->delete();

        LibraryEdits::recordAll($this->id, $kind, MediaRating::TABLE_NAME);

        return $affected;
    }

    /**
     * Records the user's rating for a media model.
     *
     * @param Model       $model
     * @param array       $attributes
     * @param Carbon|null $editedAt
     *
     * @return null|MediaRating
     */
    public function rateMediaModel(Model $model, array $attributes, ?Carbon $editedAt = null): ?MediaRating
    {
        $morphClass = $model->getMorphClass();
        $modelKey = $model->getKey();
        $categoryScores = $attributes['categoryScores'] ?? [];
        $categoryReviews = $attributes['categoryReviews'] ?? [];
        $ratingCategories = $this->scoredCategoriesFor($morphClass, $categoryScores);
        $isDetailed = $ratingCategories->isNotEmpty();

        $rating = $attributes['rating'] ?? null;
        $description = $attributes['description'] ?? null;

        if ($isDetailed) {
            $rating = $this->weightedRatingFor($ratingCategories, $categoryScores);
            $description = $description ?? $this->composedDescriptionFor($ratingCategories, $categoryReviews);
        }

        $rating = (float) $rating;

        $existing = $this->mediaRatingOf($model);

        if ($existing !== null) {
            if ($rating <= 0 && !$isDetailed) {
                $existing->delete();
                LibraryEdits::record($this->id, $morphClass, [$modelKey], MediaRating::TABLE_NAME, $editedAt);
                return null;
            }

            $existing->update(array_merge([
                'rating' => $rating,
                'description' => $description ?? $existing->description,
            ], $this->spoilerAttributeFrom($attributes), $this->recommendationAttributeFrom($attributes), $this->progressAttributeFrom($model, $description), $this->lowEffortAttributeFrom($description)));
            $this->storeCategoryScores($existing, $ratingCategories, $categoryScores, $categoryReviews);
            LibraryEdits::record($this->id, $morphClass, [$modelKey], MediaRating::TABLE_NAME, $editedAt);

            if (!empty($existing->description)) {
                DB::afterCommit(fn () => app(AchievementService::class)->evaluate($this));
            }

            return $existing;
        }

        if ($rating > 0 || $isDetailed) {
            /** @var MediaRating $mediaRating */
            $mediaRating = $this->mediaRatings()->create(array_merge([
                'model_type' => $morphClass,
                'model_id' => $modelKey,
                'rating' => $rating,
                'description' => $description,
            ], $this->spoilerAttributeFrom($attributes), $this->recommendationAttributeFrom($attributes), $this->progressAttributeFrom($model, $description), $this->lowEffortAttributeFrom($description)));
            $this->storeCategoryScores($mediaRating, $ratingCategories, $categoryScores, $categoryReviews);
            LibraryEdits::record($this->id, $morphClass, [$modelKey], MediaRating::TABLE_NAME, $editedAt);

            if (!empty($description)) {
                DB::afterCommit(fn () => app(AchievementService::class)->evaluate($this));
            }

            return $mediaRating;
        }

        return null;
    }

    /**
     * Removes the user's rating of a media model.
     *
     * @param Model       $model
     * @param Carbon|null $editedAt
     *
     * @return null|MediaRating
     */
    public function removeMediaRating(Model $model, ?Carbon $editedAt = null): ?MediaRating
    {
        $mediaRating = $this->mediaRatingOf($model);

        $mediaRating?->delete();
        LibraryEdits::record($this->id, $model->getMorphClass(), [$model->getKey()], MediaRating::TABLE_NAME, $editedAt);

        return $mediaRating;
    }

    /**
     * Returns the user's rating of a media model.
     *
     * @param Model $model
     *
     * @return null|MediaRating
     */
    public function mediaRatingOf(Model $model): ?MediaRating
    {
        return $this->mediaRatings()
            ->withoutGlobalScope(MorphTvRatingScope::class)
            ->where('model_type', '=', $model->getMorphClass())
            ->where('model_id', '=', $model->getKey())
            ->first();
    }

    /**
     * Returns the spoiler flag to write.
     *
     * @param array $attributes
     *
     * @return array
     */
    protected function spoilerAttributeFrom(array $attributes): array
    {
        if (!array_key_exists('isSpoiler', $attributes)) {
            return [];
        }

        return ['is_spoiler' => (bool) $attributes['isSpoiler']];
    }

    /**
     * Returns the recommendation to write.
     *
     * @param array $attributes
     *
     * @return array
     */
    protected function recommendationAttributeFrom(array $attributes): array
    {
        if (!array_key_exists('recommendation', $attributes)) {
            return [];
        }

        return ['recommendation' => (int) $attributes['recommendation']];
    }

    /**
     * Returns the progress snapshot to write alongside a written review.
     *
     * @param Model       $model
     * @param null|string $description
     *
     * @return array
     */
    protected function progressAttributeFrom(Model $model, ?string $description): array
    {
        if (trim((string) $description) === '') {
            return [];
        }

        return ['progress' => $this->progressSnapshotFor($model)];
    }

    /**
     * Returns the low-effort verdict to write alongside a written review.
     *
     * @param null|string $description
     *
     * @return array
     */
    protected function lowEffortAttributeFrom(?string $description): array
    {
        if ($description === null) {
            return [];
        }

        return ['is_low_effort' => LowEffortReviewDetector::detect($description)];
    }

    /**
     * Returns the user's progress through the model: episodes watched, or chapters read.
     *
     * @param Model $model
     *
     * @return null|int
     */
    public function progressSnapshotFor(Model $model): ?int
    {
        if ($model instanceof Manga) {
            $chapters = UserLibrary::where('user_id', '=', $this->getKey())
                ->where('trackable_type', '=', $model->getMorphClass())
                ->where('trackable_id', '=', $model->getKey())
                ->value('chapters_read');

            return $chapters === null ? null : (int) $chapters;
        }

        if (!$model instanceof Anime) {
            return null;
        }

        return $this->userWatchedEpisodes()
            ->completed()
            ->whereIn('episode_id', $model->episodes()->select('episodes.id'))
            ->distinct()
            ->count('episode_id');
    }

    /**
     * Returns the morph type's rating categories that carry a submitted score, in display order.
     *
     * @param string $morphClass
     * @param array  $categoryScores
     *
     * @return Collection
     */
    protected function scoredCategoriesFor(string $morphClass, array $categoryScores): Collection
    {
        return RatingCategory::forModelType($morphClass)
            ->filter(fn (RatingCategory $ratingCategory) => array_key_exists($ratingCategory->value, $categoryScores))
            ->values();
    }

    /**
     * Returns the weighted average of the submitted category scores, on the media rating scale.
     *
     * @param Collection $ratingCategories
     * @param array      $categoryScores
     *
     * @return float
     */
    protected function weightedRatingFor(Collection $ratingCategories, array $categoryScores): float
    {
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($ratingCategories as $ratingCategory) {
            $score = (float) $categoryScores[$ratingCategory->value];
            $score = max(RatingCategoryScore::MIN_SCORE_VALUE, min(RatingCategoryScore::MAX_SCORE_VALUE, $score));

            $weightedSum += $score * $ratingCategory->weight;
            $totalWeight += $ratingCategory->weight;
        }

        if ($totalWeight <= 0) {
            return MediaRating::MIN_RATING_VALUE;
        }

        $scale = RatingCategoryScore::MAX_SCORE_VALUE / MediaRating::MAX_RATING_VALUE;

        return round($weightedSum / $totalWeight / $scale, 2);
    }

    /**
     * Returns the review composed from the submitted per-category reviews.
     *
     * @param Collection $ratingCategories
     * @param array      $categoryReviews
     *
     * @return null|string
     */
    protected function composedDescriptionFor(Collection $ratingCategories, array $categoryReviews): ?string
    {
        $parts = [];

        foreach ($ratingCategories as $ratingCategory) {
            $review = strip_tags(trim((string) ($categoryReviews[$ratingCategory->value] ?? '')));

            if ($review !== '') {
                $parts[] = $ratingCategory->name . ': ' . $review;
            }
        }

        return empty($parts) ? null : implode("\n\n", $parts);
    }

    /**
     * Stores the submitted per-category scores and reviews of the media rating.
     *
     * @param MediaRating $mediaRating
     * @param Collection  $ratingCategories
     * @param array       $categoryScores
     * @param array       $categoryReviews
     *
     * @return void
     */
    protected function storeCategoryScores(MediaRating $mediaRating, Collection $ratingCategories, array $categoryScores, array $categoryReviews): void
    {
        foreach ($ratingCategories as $ratingCategory) {
            $score = (float) $categoryScores[$ratingCategory->value];
            $score = max(RatingCategoryScore::MIN_SCORE_VALUE, min(RatingCategoryScore::MAX_SCORE_VALUE, $score));
            $review = strip_tags(trim((string) ($categoryReviews[$ratingCategory->value] ?? '')));

            RatingCategoryScore::updateOrCreate([
                'rating_id' => $mediaRating->id,
                'rating_category_id' => $ratingCategory->value,
            ], [
                'score' => $score,
                'review' => $review === '' ? null : $review,
            ]);
        }
    }
}
