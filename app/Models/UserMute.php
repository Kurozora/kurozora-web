<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserMute extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_mutes';
    protected $table = self::TABLE_NAME;

    /**
     * The user the mute belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The muted model.
     *
     * @return MorphTo
     */
    public function muteable(): MorphTo
    {
        return $this->morphTo();
    }
}
