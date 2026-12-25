<?php

namespace App\Models;

use App\Enums\StickerPackType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StickerPack extends KModel
{
    use HasFactory;

    // Table name
    const string TABLE_NAME = 'sticker_packs';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'type' => StickerPackType::class,
        ];
    }

    /**
     * The stickers in this pack.
     *
     * @return HasMany
     */
    public function stickers(): HasMany
    {
        return $this->hasMany(Sticker::class)->orderBy('sort_order');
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
        if ($this->type->is(StickerPackType::Free)) {
            return true;
        }

        return $user !== null && $user->stickerPacks()->whereKey($this->id)->exists();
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
