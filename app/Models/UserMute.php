<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMute extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_mutes';
    protected $table = self::TABLE_NAME;

    /**
     * The user who muted someone.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user who is muted.
     *
     * @return BelongsTo
     */
    public function mutedUser(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
