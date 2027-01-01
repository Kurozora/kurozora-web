<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscordConnection extends KModel
{
    // Table name
    const string TABLE_NAME = 'discord_connections';
    protected $table = self::TABLE_NAME;

    /**
     * The user this Discord connection belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
