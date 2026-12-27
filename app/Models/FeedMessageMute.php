<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedMessageMute extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_message_mutes';
    protected $table = self::TABLE_NAME;

    /**
     * The user who muted the conversation.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The message that started the conversation.
     *
     * @return BelongsTo
     */
    public function feedMessage(): BelongsTo
    {
        return $this->belongsTo(FeedMessage::class);
    }
}
