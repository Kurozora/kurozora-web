<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedPollOption extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_poll_options';
    protected $table = self::TABLE_NAME;

    /**
     * The most characters an option has.
     */
    const int MAX_LENGTH = 25;

    /**
     * The poll the option belongs to.
     *
     * @return BelongsTo
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(FeedPoll::class, 'feed_poll_id');
    }

    /**
     * The votes for the option.
     *
     * @return HasMany
     */
    public function votes(): HasMany
    {
        return $this->hasMany(FeedPollVote::class);
    }
}
