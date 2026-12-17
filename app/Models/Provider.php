<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Scopes\PublicScope;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\SlugOptions;

class Provider extends KModel implements HasMedia
{
    use Contributable,
        HasFactory,
        HasSlug,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Searchable,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'providers';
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
            ContributionField::column('is_public', __('Public'), ContributionRisk::High)
                ->help(__('Whether people can see and pick it.'))
                ->rules(['required', 'boolean']),
            LookupContributionFields::slug(self::TABLE_NAME, __('Another provider used this slug before.')),
            ContributionField::imageList(MediaCollection::Logo, __('Logo'), ContributionRisk::High, true),
        ];
    }

    /**
     * The gate someone needs to edit providers.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return 'manage-providers';
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::addGlobalScope(new PublicScope);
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
            'is_public' => 'boolean',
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

    /**
     * Determine if the model should be searchable.
     *
     * @return bool
     */
    public function shouldBeSearchable(): bool
    {
        return $this->is_public;
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $provider = $this->toArray();
        $provider['letter'] = str_index($this->original_name);
        $provider['created_at'] = $this->created_at?->timestamp;
        $provider['updated_at'] = $this->updated_at?->timestamp;
        return $provider;
    }
}
