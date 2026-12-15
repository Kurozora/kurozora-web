<?php

namespace App\Traits\Model;

use App\Models\MediaStat;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasMediaStat
{
    /**
     * Minimum ratings required to calculate average
     */
    public const int MINIMUM_RATINGS_REQUIRED = 1;

    /**
     * Minimum ratings required to calculate average
     *
     * @return int
     */
    public static function minimumRatingsRequired(): int
    {
        return static::MINIMUM_RATINGS_REQUIRED;
    }

    /**
     * Bootstrap the model with Stat.
     *
     * @return void
     */
    public static function bootHasMediaStat(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaStat());

        static::created(function (Model $model) {
            $model->mediaStat()->create();
        });
    }

    /**
     * Get the model's stat.
     *
     * @return MorphOne
     */
    public function mediaStat(): MorphOne
    {
        return $this->morphOne(MediaStat::class, 'model');
    }
}
