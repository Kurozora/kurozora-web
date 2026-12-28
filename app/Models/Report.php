<?php

namespace App\Models;

use App\Enums\ReportReason;
use App\Enums\ReportResolution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
     * Files the only report a user can have on something.
     *
     * @param User        $user
     * @param Model       $reportable
     * @param string      $reason
     * @param string|null $details
     *
     * @return void
     */
    public static function file(User $user, Model $reportable, string $reason, ?string $details = null): void
    {
        $report = static::where('reportable_type', '=', $reportable->getMorphClass())
            ->where('reportable_id', '=', $reportable->getKey())
            ->where('user_id', '=', $user->id)
            ->first();

        if ($report !== null) {
            // Posts are hidden from the people who marked them as spam.
            if ($reason === ReportReason::Spam) {
                $report->update(['reason_key' => $reason]);
            }

            return;
        }

        static::create([
            'reportable_type' => $reportable->getMorphClass(),
            'reportable_id' => $reportable->getKey(),
            'user_id' => $user->id,
            'reason_key' => $reason,
            'details' => $details ?: null,
        ]);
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
