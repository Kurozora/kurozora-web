<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Enums\PlatformType;
use App\Support\ContributionField;
use App\Support\IndexedValues;
use App\Support\LookupContributionFields;
use App\Support\OrderOptions;
use App\Support\TranslatableBuilder;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasViews;
use App\Traits\SearchFilterable;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Platform extends KModel implements HasMedia, Sitemapable
{
    use Contributable,
        HasFactory,
        HasSlug,
        HasTranslations,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Searchable,
        SearchFilterable,
        SoftDeletes;

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // Table name
    const string TABLE_NAME = 'platforms';
    protected $table = self::TABLE_NAME;

    /**
     * The Eloquent query builder class to use for the model.
     *
     * @var class-string<Builder>
     */
    protected static string $builder = TranslatableBuilder::class;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'name',
        'about',
        'tagline'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'alternative_names' => AsArrayObject::class,
            'started_at' => 'date',
            'ended_at' => 'date',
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
     * The fields staff can edit.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $date = ['nullable', 'date_format:Y-m-d'];

        return [
            ContributionField::translation('about', __('About'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('alternative_names', __('Other Names'), ContributionRisk::Low)
                ->help(__('Other names it’s known by, like regional names.'))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:255']),
            ContributionField::translation('name', __('Name'), ContributionRisk::Medium)
                ->rules(['required', 'string', 'max:255']),
            LookupContributionFields::uniqueName(self::TABLE_NAME, true, 'original_name')
                ->help(__('The name its maker gave it.')),
            ContributionField::column('type', __('Type'), ContributionRisk::Medium)
                ->namesFrom(PlatformType::class)
                ->rules(['required', 'integer', Rule::in(PlatformType::getValues())]),
            ContributionField::column('generation', __('Generation'), ContributionRisk::Medium)
                ->help(__('The console generation it belongs to, or 0.'))
                ->rules(['required', 'integer', 'min:0', 'max:255']),
            ContributionField::column('started_at', __('Released'), ContributionRisk::Medium)
                ->rules($date),
            ContributionField::column('ended_at', __('Discontinued'), ContributionRisk::Medium)
                ->rules([...$date, 'after_or_equal:started_at']),
            LookupContributionFields::slug(self::TABLE_NAME, __('Another platform used this slug before.')),
            ContributionField::imageList(MediaCollection::Poster, __('Poster'), ContributionRisk::High, true),
            ContributionField::imageList(MediaCollection::Banner, __('Banner'), ContributionRisk::High, true),
            ContributionField::imageList(MediaCollection::Logo, __('Logo'), ContributionRisk::High, true),
        ];
    }

    /**
     * The gate someone needs to edit platforms.
     *
     * @return string|null
     */
    public static function contributionEditGate(): ?string
    {
        return 'edit-catalog';
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Poster)
            ->singleFile();
        $this->addMediaCollection(MediaCollection::Banner)
            ->singleFile();
        $this->addMediaCollection(MediaCollection::Logo)
            ->singleFile();
    }

    /**
     * Make all instances of the model searchable.
     *
     * @param int $chunk
     *
     * @return void
     */
    public static function makeAllSearchable($chunk = null): void
    {
        $self = new static;

        $softDelete = static::usesSoftDelete() && config('scout.soft_delete', false);

        $self->newQuery()
            ->withoutGlobalScopes()
            ->when(true, function ($query) use ($self) {
                $self->makeAllSearchableUsing($query);
            })
            ->when($softDelete, function ($query) {
                $query->withTrashed();
            })
            ->orderBy($self->getKeyName())
            ->searchable($chunk);
    }

    /**
     * Modify the query used to retrieve models when making all of the models searchable.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->withoutGlobalScopes()
            ->withoutTrashed()
            ->with(['translations']);
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     *
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return EloquentCollection::make($models)->loadMissing(['translations']);
    }

    /**
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        return [
            'name' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'type' => [
                'title' => __('Type'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'generation' => [
                'title' => __('Generation'),
                'options' => [
                    'Default' => null,
                    '1-9' => 'asc',
                    '9-1' => 'desc',
                ],
                'selected' => null,
            ],
            'started_at' => [
                'title' => __('Released On'),
                'options' => [
                    'Default' => null,
                    'Recent' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Discontinued On'),
                'options' => [
                    'Default' => null,
                    'Recent' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            ...OrderOptions::dates(),
        ];
    }

    /**
     * The filterable properties.
     *
     * @return array[]
     */
    public static function webSearchFilters(): array
    {
        $generations = IndexedValues::offeredBy(self::class)['generation'];

        $filter = [
            'type' => [
                'title' => __('Type'),
                'type' => 'multiselect',
                'options' => PlatformType::asSelectArray(),
                'selected' => null,
            ],
            'generation' => [
                'title' => __('Generation'),
                'type' => 'multiselect',
                'options' => array_combine($generations, $generations),
                'selected' => null,
            ],
            'started_at' => [
                'title' => __('Released On'),
                'type' => 'date',
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Discontinued On'),
                'type' => 'date',
                'selected' => null,
            ],
        ];

        return $filter;
    }

    /**
     * The type of the platform.
     *
     * @param int|null $value
     *
     * @return PlatformType|null
     */
    public function getTypeAttribute(?int $value): ?PlatformType
    {
        return isset($value) ? PlatformType::fromValue($value) : null;
    }

    /**
     * The games released on the platform.
     *
     * @return MorphToMany
     */
    public function games(): MorphToMany
    {
        return $this->morphedByMany(Game::class, 'model', MediaPlatform::class)
            ->withPivot('region', 'release_status', 'released_at')
            ->withTimestamps();
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $platform = $this->toArray();
        $platform['letter'] = str_index($this->original_name);
        $platform['translations'] = $this->translations
            ->select(['locale', 'name', 'about', 'tagline']);
        $platform['started_at'] = $this->started_at?->timestamp;
        $platform['ended_at'] = $this->ended_at?->timestamp;
        $platform['created_at'] = $this->created_at?->timestamp;
        $platform['updated_at'] = $this->updated_at?->timestamp;
        return $platform;
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param Model|Relation $query
     * @param mixed          $value
     * @param string|null    $field
     *
     * @return BuilderContract
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): BuilderContract
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->with(['translation']);
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('platforms.details', $this))
            ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at);
    }
}
