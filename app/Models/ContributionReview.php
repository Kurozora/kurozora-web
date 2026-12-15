<?php

namespace App\Models;

use App\Enums\ReviewVote;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionReview extends KModel
{
    // Table name
    const string TABLE_NAME = 'contribution_reviews';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'vote' => ReviewVote::class,
        ];
    }

    /**
     * The change the review is about.
     *
     * @return BelongsTo
     */
    public function contributionChange(): BelongsTo
    {
        return $this->belongsTo(ContributionChange::class);
    }

    /**
     * The person who reviewed the change.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
