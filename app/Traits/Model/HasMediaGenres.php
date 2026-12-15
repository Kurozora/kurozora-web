<?php

namespace App\Traits\Model;

use App\Models\Genre;
use App\Models\MediaGenre;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMediaGenres
{
    /**
     * Bootstrap the model with Genres.
     *
     * @return void
     */
    public static function bootHasMediaGenres(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaGenres());
    }

    /**
     * Get the model's genres.
     *
     * @return MorphMany
     */
    public function mediaGenres(): MorphMany
    {
        return $this->morphMany(MediaGenre::class, 'model');
    }

    /**
     * Get the model's genres.
     *
     * @return MorphToMany
     */
    public function genres(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphToMany(Genre::class, 'model', MediaGenre::class)
                ->wherePivotNull('deleted_at')
                ->withTimestamps(),
        );
    }

    /**
     * Eloquent builder scope that limits the query to the given genre.
     *
     * @param Builder $query
     * @param string|int|Genre $genre
     * @return Builder
     */
    public function scopeWhereGenre(Builder $query, string|int|Genre $genre): Builder
    {
        if (is_numeric($genre)) {
            $genreID = $genre;
        } else {
            $genreID = $genre->id;
        }

        return $query->leftJoin(MediaGenre::TABLE_NAME, MediaGenre::TABLE_NAME . '.model_id', '=', self::TABLE_NAME . '.' . $this->getKeyName())
            ->where(MediaGenre::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->where(MediaGenre::TABLE_NAME . '.genre_id', '=', $genreID)
            ->select(self::TABLE_NAME . '.*');
    }
}
