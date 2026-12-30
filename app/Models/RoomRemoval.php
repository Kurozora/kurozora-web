<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomRemoval extends KModel
{
    // Table name
    const string TABLE_NAME = 'room_removals';
    protected $table = self::TABLE_NAME;

    /**
     * The room the person was removed from.
     *
     * @return BelongsTo
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The person removed from the room.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
