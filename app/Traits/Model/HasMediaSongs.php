<?php

namespace App\Traits\Model;

use App\Models\MediaSong;
use App\Models\Song;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaSongs
{
    /**
     * Bootstrap the model with Songs.
     *
     * @return void
     */
    public static function bootHasMediaSongs(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaSongs());
    }

    /**
     * Get the model's songs.
     *
     * @return MorphMany
     */
    public function mediaSongs(): MorphMany
    {
        return $this->morphMany(MediaSong::class, 'model');
    }

    /**
     * Get the model's songs.
     *
     * @return MorphToMany
     */
    public function songs(): MorphToMany
    {
        return $this->morphToMany(Song::class, 'model', MediaSong::class)
            ->withTimestamps();
    }
}
