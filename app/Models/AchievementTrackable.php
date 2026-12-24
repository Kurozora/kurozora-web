<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AchievementTrackable extends KModel
{
    // Table name
    const string TABLE_NAME = 'achievement_trackables';
    protected $table = self::TABLE_NAME;

    /**
     * Returns the achievement this trackable belongs to.
     *
     * @return BelongsTo
     */
    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class);
    }

    /**
     * Returns the model being tracked.
     *
     * @return MorphTo
     */
    public function trackable(): MorphTo
    {
        return $this->morphTo();
    }
}
