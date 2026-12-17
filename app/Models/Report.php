<?php

namespace App\Models;

use App\Enums\ReportResolution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends KModel
{
    // Table name
    const string TABLE_NAME = 'reports';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'resolution' => ReportResolution::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Returns the model that was reported.
     *
     * @return MorphTo
     */
    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the user that filed this report.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Returns the staff member who resolved the report.
     *
     * @return BelongsTo
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    /**
     * Narrow the query to the reports nobody resolved yet.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
