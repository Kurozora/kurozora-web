<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Enums\ProfileDecorationKind;
use App\Traits\InteractsWithMediaExtension;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ProfileDecoration extends KModel implements HasMedia
{
    use InteractsWithMedia,
        InteractsWithMediaExtension;

    // Table name
    const string TABLE_NAME = 'profile_decorations';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'kind' => ProfileDecorationKind::class,
        ];
    }

    /**
     * Register the media collections for the decoration.
     *
     * @return void
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Artwork)
            ->singleFile();

        $this->addMediaCollection(MediaCollection::Static)
            ->singleFile();
    }

    /**
     * The URL of the decoration's artwork.
     *
     * @return string|null
     */
    public function imageUrl(): ?string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Artwork());
    }

    /**
     * The URL of the decoration's still artwork.
     *
     * @return string|null
     */
    public function staticImageUrl(): ?string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Static()) ?? $this->imageUrl();
    }
}
