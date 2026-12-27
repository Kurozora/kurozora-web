<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedMessageBookmark extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_message_bookmarks';
    protected $table = self::TABLE_NAME;

    /**
     * The user who bookmarked the message.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The bookmarked message.
     *
     * @return BelongsTo
     */
    public function feedMessage(): BelongsTo
    {
        return $this->belongsTo(FeedMessage::class);
    }
}
