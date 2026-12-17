<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\SlugOptions;

class Player extends KModel implements HasMedia
{
    use Contributable,
        HasFactory,
        HasSlug,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'players';
    protected $table = self::TABLE_NAME;

    /**
     * The fields the owner can edit.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            ContributionField::column('alternative_names', __('Other Names'), ContributionRisk::Low)
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:255']),
            LookupContributionFields::uniqueName(self::TABLE_NAME, true, 'original_name'),
            ContributionField::column('url', __('Website'), ContributionRisk::High)
                ->rules(['nullable', 'url:http,https', 'max:255']),
            LookupContributionFields::slug(self::TABLE_NAME, __('Another player used this slug before.')),
            ContributionField::imageList(MediaCollection::Logo, __('Logo'), ContributionRisk::High, true),
        ];
    }

    /**
     * The gate someone needs to edit players.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return 'manage-providers';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'alternative_names' => AsArrayObject::class,
        ];
    }

    /**
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('original_name')
            ->saveSlugsTo('slug');
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Logo)
            ->singleFile();
    }
}
