<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sticker extends KModel
{
    use HasFactory;

    // Table name
    const string TABLE_NAME = 'stickers';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'emoji_tags' => 'array',
        ];
    }

    /**
     * The pack this sticker belongs to.
     *
     * @return BelongsTo
     */
    public function stickerPack(): BelongsTo
    {
        return $this->belongsTo(StickerPack::class);
    }

    /**
     * The sticker image URL.
     *
     * @return string
     */
    public function imageUrl(): string
    {
        return asset($this->image);
    }

    /**
     * The sticker's non-animated fallback image URL, for reduced motion.
     *
     * @return string|null
     */
    public function staticImageUrl(): ?string
    {
        return $this->static_image ? asset($this->static_image) : null;
    }
}
