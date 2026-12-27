<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostPollVote extends KModel
{
    // Table name
    const string TABLE_NAME = 'post_poll_votes';
    protected $table = self::TABLE_NAME;

    /**
     * The option that was voted for.
     *
     * @return BelongsTo
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(PostPollOption::class, 'post_poll_option_id');
    }

    /**
     * The user who voted.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
