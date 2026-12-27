<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserBookmark extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_bookmarks';
    protected $table = self::TABLE_NAME;

    /**
     * The user the bookmark belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The bookmarked model.
     *
     * @return MorphTo
     */
    public function bookmarkable(): MorphTo
    {
        return $this->morphTo();
    }
}
