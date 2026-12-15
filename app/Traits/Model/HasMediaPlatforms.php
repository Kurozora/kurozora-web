<?php

namespace App\Traits\Model;

use App\Models\MediaPlatform;
use App\Models\Platform;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaPlatforms
{
    /**
     * Bootstrap the model with Platforms.
     *
     * @return void
     */
    public static function bootHasMediaPlatforms(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaPlatforms());
    }

    /**
     * Get the model's platform releases.
     *
     * @return MorphMany
     */
    public function mediaPlatforms(): MorphMany
    {
        return $this->morphMany(MediaPlatform::class, 'model');
    }

    /**
     * Get the distinct platforms the model released on.
     *
     * @return MorphToMany
     */
    public function platforms(): MorphToMany
    {
        return $this->morphToMany(Platform::class, 'model', MediaPlatform::class)
            ->withPivot('region', 'release_status', 'released_at')
            ->withTimestamps();
    }
}
