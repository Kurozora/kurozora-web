<?php

namespace App\Traits\Model;

use App\Models\Video;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasVideos
{
    /**
     * Bootstrap the model with Videos.
     *
     * @return void
     */
    public static function bootHasVideos(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->videos());
    }

    /**
     * Get the model's videos.
     *
     * @return MorphMany
     */
    public function videos(): MorphMany
    {
        return $this->morphMany(Video::class, 'videoable');
    }
}
