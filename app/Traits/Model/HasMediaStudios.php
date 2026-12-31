<?php

namespace App\Traits\Model;

use App\Models\MediaStudio;
use App\Models\Studio;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaStudios
{
    /**
     * Bootstrap the model with Studios.
     *
     * @return void
     */
    public static function bootHasMediaStudios(): void
    {
        static::updated(function (Model $model) {
            if ($model->wasChanged(['tv_rating_id', 'is_nsfw'])) {
                Studio::refreshTVRatings($model->mediaStudios()->pluck('studio_id'), $model->getConnectionName());
            }
        });

        static::deleting(function (Model $model) {
            self::$studioIDsBeingDeleted[spl_object_id($model)] = $model->mediaStudios()->pluck('studio_id');
        });

        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaStudios());

        static::deleted(function (Model $model) {
            Studio::refreshTVRatings(self::$studioIDsBeingDeleted[spl_object_id($model)] ?? collect(), $model->getConnectionName());
            unset(self::$studioIDsBeingDeleted[spl_object_id($model)]);
        });

        static::restored(function (Model $model) {
            Studio::refreshTVRatings($model->mediaStudios()->pluck('studio_id'), $model->getConnectionName());
        });
    }

    /**
     * The studios linked to each model being deleted.
     *
     * @var array
     */
    private static array $studioIDsBeingDeleted = [];

    /**
     * Get the model's studios.
     *
     * @return MorphMany
     */
    public function mediaStudios(): MorphMany
    {
        return $this->morphMany(MediaStudio::class, 'model');
    }

    /**
     * Get the model's studios.
     *
     * @return MorphToMany
     */
    public function studios(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphToMany(Studio::class, 'model', MediaStudio::class)
                ->wherePivotNull('deleted_at')
                ->withPivot('is_licensor', 'is_producer', 'is_studio', 'is_publisher', 'is_serializer')
                ->withTimestamps(),
        );
    }
}
