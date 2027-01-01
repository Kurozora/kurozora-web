<?php

namespace App\Models;

use App\Enums\StickerEffect;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGlyph extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_glyphs';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'effect' => StickerEffect::class,
            'favorited_at' => 'datetime',
        ];
    }

    /**
     * The user who keeps the sticker or emoji.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
