<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class UserEmojiPack extends Pivot
{
    // Table name
    const string TABLE_NAME = 'user_emoji_packs';
    protected $table = self::TABLE_NAME;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Relation to User model
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation to EmojiPack model
     *
     * @return BelongsTo
     */
    public function emojiPack(): BelongsTo
    {
        return $this->belongsTo(EmojiPack::class);
    }
}
