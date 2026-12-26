<?php

namespace App\Models;

use App\Enums\EmojiPackType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmojiPack extends KModel
{
    use HasFactory;

    // Table name
    const string TABLE_NAME = 'emoji_packs';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'type' => EmojiPackType::class,
        ];
    }

    /**
     * The emoji in this pack.
     *
     * @return HasMany
     */
    public function emoji(): HasMany
    {
        return $this->hasMany(Emoji::class)->orderBy('sort_order');
    }

    /**
     * Whether the given user has access to this pack.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function isAvailableFor(?User $user): bool
    {
        if ($this->type->is(EmojiPackType::Free)) {
            return true;
        }

        return $user !== null && $user->emojiPacks()->whereKey($this->id)->exists();
    }

    /**
     * The tray image URL.
     *
     * @return string
     */
    public function trayImageUrl(): string
    {
        return asset($this->tray_image);
    }
}
