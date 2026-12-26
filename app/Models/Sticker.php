<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Traits\InteractsWithMediaExtension;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Sticker extends KModel implements HasMedia
{
    use HasFactory,
        InteractsWithMedia,
        InteractsWithMediaExtension;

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
     * Register the media collections for the sticker.
     *
     * @return void
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Symbol)
            ->singleFile();

        $this->addMediaCollection(MediaCollection::Static)
            ->singleFile();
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
     * @return string|null
     */
    public function imageUrl(): ?string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Symbol());
    }

    /**
     * The sticker's non-animated fallback image URL, for reduced motion.
     *
     * @return string|null
     */
    public function staticImageUrl(): ?string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Static());
    }
}
