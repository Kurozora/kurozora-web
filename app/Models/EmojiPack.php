<?php

namespace App\Models;

use App\Enums\EmojiPackType;
use App\Enums\MediaCollection;
use App\Traits\InteractsWithMediaExtension;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class EmojiPack extends KModel implements HasMedia
{
    use HasFactory,
        InteractsWithMedia,
        InteractsWithMediaExtension;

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
     * Register the media collections for the emoji pack.
     *
     * @return void
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Symbol)
            ->singleFile();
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
     * @return string|null
     */
    public function trayImageUrl(): ?string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Symbol());
    }
}
