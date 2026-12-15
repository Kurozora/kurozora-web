<?php

namespace App\Traits\Model;

use App\Models\MediaGameMode;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasMediaGameModes
{
    /**
     * Bootstrap the model with Game Modes.
     *
     * @return void
     */
    public static function bootHasMediaGameModes(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaGameModes());
    }

    /**
     * Get the model's game modes.
     *
     * @return MorphMany
     */
    public function mediaGameModes(): MorphMany
    {
        return $this->morphMany(MediaGameMode::class, 'model');
    }
}
