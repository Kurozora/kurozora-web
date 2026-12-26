<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedMessageHashtag extends KModel
{
    // Table name
    const string TABLE_NAME = 'feed_message_hashtags';
    protected $table = self::TABLE_NAME;

    /**
     * Get the feed messages associated with the feed message hashtag.
     *
     * @return BelongsTo
     */
    public function feedMessage(): BelongsTo
    {
        return $this->belongsTo(FeedMessage::class, 'feed_message_id');
    }

    /**
     * Get the hashtags associated with the feed message hashtag.
     *
     * @return BelongsTo
     */
    public function hashtag(): BelongsTo
    {
        return $this->belongsTo(Hashtag::class, 'hashtag_id');
    }
}
