<?php

namespace App\Models;

use App\Enums\ReadState;
use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReadChapter extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_read_chapters';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'state' => ReadState::class,
            'date_precision' => ViewingDatePrecision::class,
            'source' => ViewingSource::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Eloquent builder scope that limits the query to completed reads.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereNotNull($this->qualifyColumn('completed_at'));
    }

    /**
     * Eloquent builder scope that limits the query to unfinished reads.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('completed_at'));
    }

    /**
     * Eloquent builder scope that limits the query to reads with a known date.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeDated(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('date_precision'), '!=', ViewingDatePrecision::Unknown);
    }

    /**
     * The user that the read belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The chapter that was read.
     *
     * @return BelongsTo
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
