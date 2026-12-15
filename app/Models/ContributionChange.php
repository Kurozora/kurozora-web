<?php

namespace App\Models;

use App\Enums\ChangeOperation;
use App\Enums\ChangeStatus;
use App\Enums\ContributionRisk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionChange extends KModel
{
    // Table name
    const string TABLE_NAME = 'contribution_changes';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'operation' => ChangeOperation::class,
            'old_value' => 'json',
            'new_value' => 'json',
            'risk' => ContributionRisk::class,
            'status' => ChangeStatus::class,
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    /**
     * The contribution the change belongs to.
     *
     * @return BelongsTo
     */
    public function contribution(): BelongsTo
    {
        return $this->belongsTo(Contribution::class);
    }

    /**
     * The staff member who reviewed the change.
     *
     * @return BelongsTo
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Whether the change removes an entry from a list.
     *
     * @return bool
     */
    public function isRemoval(): bool
    {
        return $this->operation?->is(ChangeOperation::Remove) ?? false;
    }

    /**
     * Restricts the query to importer suggestions waiting for review.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeOpenSuggestions(Builder $query): Builder
    {
        return $query->where('status', '=', ChangeStatus::Pending)
            ->whereHas('contribution', function (Builder $query) {
                $query->whereNotNull('import_run_id');
            });
    }

    /**
     * Restricts the query to people's changes waiting for review.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', '=', ChangeStatus::Pending)
            ->whereHas('contribution', function (Builder $query) {
                $query->whereNotNull('user_id')
                    ->whereNull('import_run_id');
            });
    }
}
