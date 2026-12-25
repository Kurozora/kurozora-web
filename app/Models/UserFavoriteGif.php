<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFavoriteGif extends KModel
{
    use HasFactory;

    // Table name
    const string TABLE_NAME = 'user_favorite_gifs';
    protected $table = self::TABLE_NAME;

    /**
     * The user who favorited the GIF.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
