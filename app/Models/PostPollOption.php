<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostPollOption extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_poll_options';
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
        return $this->belongsTo(PostPoll::class, 'post_poll_id');
    }

    /**
     * The votes for the option.
     *
     * @return HasMany
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PostPollVote::class);
    }
}
