<?php

namespace App\Models;

use App\Enums\LockScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FieldLock extends KModel
{
    // Table name
    const string TABLE_NAME = 'field_locks';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'blocks' => LockScope::class,
            'upstream_values' => 'array',
            'released_at' => 'datetime',
        ];
    }

    /**
     * The entity the lock is on.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The change by a person that set the lock.
     *
     * @return BelongsTo
     */
    public function contributionChange(): BelongsTo
    {
        return $this->belongsTo(ContributionChange::class);
    }

    /**
     * The staff member who set the lock by hand.
     *
     * @return BelongsTo
     */
    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /**
     * The staff member who released the lock.
     *
     * @return BelongsTo
     */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * Restricts the query to the entity's locks, active ones first.
     *
     * @param Builder $query
     * @param Model   $entity
     *
     * @return Builder
     */
    public function scopeOnEntity(Builder $query, Model $entity): Builder
    {
        return $query->where('model_type', '=', $entity->getMorphClass())
            ->where('model_id', '=', $entity->getKey())
            ->with(['lockedBy', 'releasedBy', 'contributionChange.contribution.user'])
            ->orderByRaw('released_at IS NULL DESC')
            ->orderByDesc('id');
    }
}
