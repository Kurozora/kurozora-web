<?php

namespace App\Traits\Model;

use App\Enums\TvRating;
use App\Scopes\TvRatingScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Query\Builder;

/**
 * @method static \Illuminate\Database\Eloquent\Builder|Builder withTvRatings(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder|Builder withoutTvRatings()
 */
trait TvRated
{
    /**
     * Boot the soft deleting trait for a model.
     *
     * @return void
     */
    public static function bootTvRated(): void
    {
        static::addGlobalScope(new TvRatingScope);
    }

    /**
     * Get the name of the "tv rating" column.
     *
     * @return string
     */
    public function getTvRatingColumn(): string
    {
        return defined(static::class . '::TV_RATING_ID') ? static::TV_RATING_ID : 'tv_rating_id';
    }

    /**
     * Get the fully qualified "tv rating" column.
     *
     * @return string
     */
    public function getQualifiedTvRatingColumn(): string
    {
        return $this->qualifyColumn($this->getTvRatingColumn());
    }

    /**
     * The model's TV rating.
     *
     * @return Attribute
     */
    protected function tvRating(): Attribute
    {
        return Attribute::get(fn () => $this->tv_rating_id === null ? null : TvRating::coerce((int) $this->tv_rating_id));
    }
}
