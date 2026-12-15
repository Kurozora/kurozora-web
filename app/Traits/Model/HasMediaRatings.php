<?php

namespace App\Traits\Model;

use App\Models\Editorial;
use App\Models\MediaRating;
use App\Models\User;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasMediaRatings
{
    /**
     * Returns the reason the given user may not rate the model.
     *
     * @param User $user
     *
     * @return null|string
     */
    public function ratingRestrictionFor(User $user): ?string
    {
        return null;
    }

    /**
     * Bootstrap the model with Rating.
     *
     * @return void
     */
    public static function bootHasMediaRatings(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaRatings());
    }

    /**
     * Get the model's ratings.
     *
     * @return MorphMany
     */
    public function mediaRatings(): MorphMany
    {
        return $this->morphMany(MediaRating::class, 'model');
    }

    /**
     * Get the model's ratings that include a written review.
     *
     * @return MorphMany
     */
    public function reviews(): MorphMany
    {
        return $this->mediaRatings()
            ->whereNotNull('description');
    }

    /**
     * Get the model's editorial endorsement.
     *
     * @return MorphOne
     */
    public function editorial(): MorphOne
    {
        return $this->morphOne(Editorial::class, 'model');
    }


    /**
     * Get the model's detailed ratings.
     *
     * @return MorphMany
     */
    public function detailedRatings(): MorphMany
    {
        return $this->mediaRatings()
            ->whereHas('categoryScores');
    }

    /**
     * Get the given user's rating of the model.
     *
     * @param int $userID
     *
     * @return MediaRating|null
     */
    public function userRating(int $userID): ?MediaRating
    {
        return $this->mediaRatings()
            ->firstWhere('user_id', '=', $userID);
    }
}
