<?php

namespace App\Traits\Model;

use App\Models\MediaPlayerPerspective;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasMediaPlayerPerspectives
{
    /**
     * Bootstrap the model with Player Perspectives.
     *
     * @return void
     */
    public static function bootHasMediaPlayerPerspectives(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaPlayerPerspectives());
    }

    /**
     * Get the model's player perspectives.
     *
     * @return MorphMany
     */
    public function mediaPlayerPerspectives(): MorphMany
    {
        return $this->morphMany(MediaPlayerPerspective::class, 'model');
    }
}
