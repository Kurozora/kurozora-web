<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\AstrologicalSign;
use App\Enums\CharacterStatus;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Scopes\BornTodayScope;
use App\Support\ContributionField;
use App\Support\FilterOptions;
use App\Support\OrderOptions;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasExploreCategoryItems;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasTranslatableSlug;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\Model\RedirectsPreviousSlugs;
use App\Traits\SearchFilterable;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Character extends KModel implements HasMedia, Sitemapable
{
    use Contributable,
        HasExploreCategoryItems,
        HasFactory,
        HasMediaStat,
        HasTranslatableSlug,
        HasTranslations,
        HasTvRatedRelations,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Noteable,
        RedirectsPreviousSlugs,
        Searchable,
        SearchFilterable,
        SoftDeletes {
            HasTranslatableSlug::otherRecordExistsWithSlug as currentRecordExistsWithSlug;
        }
    use HasMediaRatings {
        mediaRatings as protected parentMediaRatings;
    }

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // Table name
    const string TABLE_NAME = 'characters';
    protected $table = self::TABLE_NAME;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'name',
        'about',
        'short_description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'nicknames' => AsArrayObject::class,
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
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Whether another character uses the slug now or used it before.
     *
     * @param string $slug
     *
     * @return bool
     */
    protected function otherRecordExistsWithSlug(string $slug): bool
    {
        return $this->currentRecordExistsWithSlug($slug) || PreviousSlug::isTakenByAnother($this, $slug);
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $measurement = ['nullable', 'numeric', 'min:0', 'max:99999'];

        return [
            ContributionField::translation('short_description', __('Short Description'), ContributionRisk::Low)
                ->help(__('One line about who they are.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('nicknames', __('Nicknames'), ContributionRisk::Low)
                ->help(__('Other names the character is known by. For example, Pirate King or Straw Hat.'))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:255']),
            ContributionField::column('debut', __('Debut'), ContributionRisk::Low)
                ->help(__('Where they first appear. For example, Episode 1.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('blood_type', __('Blood Type'), ContributionRisk::Low)
                ->help(__('The official blood type. For example, O, AB, or a fictional one like F.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('favorite_food', __('Favorite Food'), ContributionRisk::Low)
                ->help(__('The official favorite food. For example, Almond Jelly.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('height', __('Height'), ContributionRisk::Low)
                ->help(__('In centimeters. For example, 10.25 or 277.'))
                ->rules($measurement),
            ContributionField::column('weight', __('Weight'), ContributionRisk::Low)
                ->help(__('In kilograms.'))
                ->rules($measurement),
            ContributionField::column('bust', __('Bust'), ContributionRisk::Low)
                ->help(__('In centimeters, when it applies. For example, 50 or 60.4.'))
                ->rules($measurement),
            ContributionField::column('waist', __('Waist'), ContributionRisk::Low)
                ->help(__('In centimeters, when it applies. For example, 50 or 60.4.'))
                ->rules($measurement),
            ContributionField::column('hip', __('Hip'), ContributionRisk::Low)
                ->help(__('In centimeters, when it applies. For example, 50 or 60.4.'))
                ->rules($measurement),
            ContributionField::column('age', __('Age'), ContributionRisk::Low)
                ->help(implode("\n", [
                    __('In years. For example, 17.5 or 25.'),
                    __('Write very large ages out in full, like 3500000000000 for three and a half trillion.'),
                ]))
                ->rules(['nullable', 'numeric', 'min:0', 'max:1000000000000000000000000000']),
            ContributionField::column('birth_month', __('Birth Month'), ContributionRisk::Low)
                ->displayUsing(fn (mixed $month) => is_numeric($month) && $month >= 1 && $month <= 12 ? Carbon::create(2000, (int) $month)->translatedFormat('F') : (string) $month)
                ->rules(['nullable', 'integer', 'min:1', 'max:12']),
            ContributionField::column('birth_day', __('Birth Day'), ContributionRisk::Low)
                ->rules(['nullable', 'integer', 'min:1', 'max:31']),
            // The story's spoilers often live in the name, biography and status.
            ContributionField::translation('name', __('Name'), ContributionRisk::Medium)
                ->rules(['required', 'string', 'max:255']),
            ContributionField::translation('about', __('Biography'), ContributionRisk::Medium)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('status', __('Status'), ContributionRisk::Medium)
                ->namesFrom(CharacterStatus::class)
                ->placeholders([CharacterStatus::Unknown])
                ->rules(['required', 'integer', Rule::in(CharacterStatus::getValues())]),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Character $character) => [
                    'required',
                    'string',
                    'max:255',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($character->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($character) {
                        if (PreviousSlug::isTakenByAnother($character, (string) $value)) {
                            $fail(__('Another character used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('mal_id', __(':x ID', ['x' => 'MyAnimeList']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->rules(fn (Character $character) => ['nullable', 'integer', 'min:1', 'max:2147483647', Rule::unique(self::TABLE_NAME, 'mal_id')->ignore($character->id)]),
            ContributionField::column('vndb_id', __(':x ID', ['x' => 'VNDB']), ContributionRisk::High)
                ->help(__('The letter c followed by numbers.'))
                ->rules(fn (Character $character) => ['nullable', 'string', 'max:255', 'regex:/^c\d+$/', Rule::unique(self::TABLE_NAME, 'vndb_id')->ignore($character->id)]),
            ContributionField::imageList(MediaCollection::Profile, __('Profile Pictures'), ContributionRisk::High),
            ContributionField::imageOrder(MediaCollection::Profile, __('Profile Picture Order'), ContributionRisk::High)
                ->rules(['nullable', 'array', 'max:50'], ['string', 'uuid']),
        ];
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Character $character) {
            if ($character->isDirty(['birth_day', 'birth_month'])) {
                $character->astrological_sign = $character->birth_day === null || $character->birth_month === null
                    ? null
                    : AstrologicalSign::getFromDate(Carbon::create(2000, (int) $character->birth_month, (int) $character->birth_day))?->value;
            }
        });

        static::updated(function (Character $character) {
            if ($character->wasChanged('slug') && $character->getOriginal('slug') !== null) {
                PreviousSlug::recordChange($character, $character->getOriginal('slug'), $character->slug);
            }
        });
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Profile);
    }

    /**
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        $order = [
            'name' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'age' => [
                'title' => __('Age'),
                'options' => [
                    'Default' => null,
                    'Youngest' => 'asc',
                    'Oldest' => 'desc',
                ],
                'selected' => null,
            ],
            'height' => [
                'title' => __('Height'),
                'options' => [
                    'Default' => null,
                    'Shortest' => 'asc',
                    'Tallest' => 'desc',
                ],
                'selected' => null,
            ],
            'weight' => [
                'title' => __('Weight'),
                'options' => [
                    'Default' => null,
                    'Lightest' => 'asc',
                    'Heaviest' => 'desc',
                ],
                'selected' => null,
            ],
            'astrological_sign' => [
                'title' => __('Astrological Sign'),
                'options' => [
                    'Default' => null,
                    'Aries-Pisces' => 'asc',
                    'Pisces-Aries' => 'desc',
                ],
                'selected' => null,
            ],
            ...OrderOptions::dates(),
        ];

        return $order;
    }

    /**
     * The filterable properties.
     *
     * @return array[]
     */
    public static function webSearchFilters(): array
    {
        $filter = [
            'status' => [
                'title' => __('Status'),
                'type' => 'multiselect',
                'options' => CharacterStatus::asSelectArray(),
                'selected' => null,
            ],
            'birth_month' => [
                'title' => __('Birth Month'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => FilterOptions::months(),
                'selected' => null,
            ],
            'astrological_sign' => [
                'title' => __('Astrological Sign'),
                'type' => 'multiselect',
                'options' => AstrologicalSign::asSelectArray(),
                'selected' => null,
            ],
            'birth_day' => [
                'title' => __('Birth Day'),
                'type' => 'day',
                'selected' => null,
            ],
            'age' => [
                'title' => __('Age (years)'),
                'type' => 'range',
                'options' => FilterOptions::AGES,
                'selected' => null,
            ],
            'height' => [
                'title' => __('Height (cm)'),
                'type' => 'double',
                'selected' => null,
            ],
            'weight' => [
                'title' => __('Weight (grams)'),
                'type' => 'double',
                'selected' => null,
            ],
            'bust' => [
                'title' => __('Bust'),
                'type' => 'double',
                'selected' => null,
            ],
            'waist' => [
                'title' => __('Waist'),
                'type' => 'double',
                'selected' => null,
            ],
            'hip' => [
                'title' => __('Hip'),
                'type' => 'double',
                'selected' => null,
            ],
        ];

        return $filter;
    }

    /**
     * Modify the query used to retrieve models when making all of the models searchable.
     *
     * @param Builder $query
     * @return Builder
     */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->withoutGlobalScopes()
            ->withoutTrashed()
            ->with(['mediaStat', 'translations']);
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return EloquentCollection::make($models)->loadMissing(['mediaStat', 'translations']);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $character = $this->toArray();
        unset($character['media']);
        $character['letter'] = str_index($this->name);
        $character['media_stat'] = $this->mediaStat?->toSearchableArray();
        $character['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $character['created_at'] = $this->created_at?->timestamp;
        $character['updated_at'] = $this->updated_at?->timestamp;
        return $character;
    }

    /**
     * The status of the character.
     *
     * @param int|null $value
     * @return CharacterStatus|null
     */
    public function getStatusAttribute(?int $value): ?CharacterStatus
    {
        return isset($value) ? CharacterStatus::fromValue($value) : null;
    }

    /**
     * The astrological sign of the character.
     *
     * @param int|null $value
     * @return AstrologicalSign|null
     */
    public function getAstrologicalSignAttribute(?int $value): ?AstrologicalSign
    {
        return isset($value) ? AstrologicalSign::fromValue($value) : null;
    }

    /**
     * The age string of the character.
     *
     * @return string|null
     */
    public function getAgeStringAttribute(): ?string
    {
        $age = $this->age;

        if (empty($age)) {
            return null;
        }

        $shortNumber = number_shorten($age, 0);
        return trans_choice('{1} :x year old|[2,*] :x years old', $age, ['x' => $shortNumber]);
    }

    /**
     * The height string of the character.
     *
     * @return string|null
     */
    public function getHeightStringAttribute(): ?string
    {
        $height = $this->height;

        if (empty($height)) {
            return null;
        }

        // Remove decimals if unnecessary.
        $height += 0;

        // Use cm if shorter than a kilometer.
        if ($height < 1000) {
            return __(':x cm', ['x' => $height]);
        }

        // Otherwise, convert to km for clarity.
        $shortNumber = number_shorten($height / 1000, 2);
        return __(':x km', ['x' => $shortNumber]);
    }

    /**
     * The weight string of the character.
     *
     * @return string|null
     */
    public function getWeightStringAttribute(): ?string
    {
        $weight = $this->weight;

        if (empty($weight)) {
            return null;
        }

        // Remove decimals if unnecessary.
        $weight += 0;

        // Use grams if less than a kilogram.
        if ($weight < 1000) {
            return trans_choice('{1} :x gram|[2,*] :x grams', $weight, ['x' => $weight]);
        }

        // Otherwise, use kg for clarity.
        $shortNumber = number_shorten($weight / 1000, 2);
        return __(':x kg', ['x' => $shortNumber]);
    }

    /**
     * The birthdate of the character.
     *
     * @return string|null
     */
    public function getBirthdateAttribute(): ?string
    {
        $birthdate = now();
        $format = '';

        if (!empty($this->birth_month)) {
            $birthdate->month($this->birth_month);
            $format .= 'F ';
        }
        if (!empty($this->birth_day)) {
            $birthdate->day($this->birth_day);
            $format .= 'jS';
        }

        return $format ? $birthdate->format($format) : null;
    }

    /**
     * Get the model's ratings.
     *
     * @return MorphMany
     */
    public function mediaRatings(): MorphMany
    {
        return $this->parentMediaRatings()
            ->withoutGlobalScopes();
    }

    /**
     * Returns the people the character belongs to.
     *
     * @return BelongsToMany
     */
    function people(): BelongsToMany
    {
        // Pagination doesn't take distinct into account if we don't specify
        // a column explicitly. Noice.
        return $this->belongsToMany(Person::class, Casting::TABLE_NAME)
            ->whereExists(function ($query) {
                $query->selectRaw(1)
                    ->from(MediaCast::TABLE_NAME)
                    ->whereColumn(MediaCast::TABLE_NAME . '.casting_id', Casting::TABLE_NAME . '.id')
                    ->whereNull(MediaCast::TABLE_NAME . '.deleted_at');
            })
            ->distinct([Person::TABLE_NAME . '.id']);
    }

    /**
     * Returns the anime the character belongs to.
     *
     * @return HasManyThrough
     */
    function anime(): HasManyThrough
    {
        // Pagination doesn't take distinct into account if we don't specify
        // a column explicitly. Noice.
        return $this->viewableViaParent($this->titlesCastIn(Anime::class));
    }

    /**
     * Returns the episodes the character appears in.
     *
     * @return HasManyThrough
     */
    public function episodes(): HasManyThrough
    {
        return $this->viewableViaParent($this->titlesCastIn(Episode::class));
    }

    /**
     * Returns the manga the character belongs to.
     *
     * @return HasManyThrough
     */
    function manga(): HasManyThrough
    {
        // Pagination doesn't take distinct into account if we don't specify
        // a column explicitly. Noice.
        return $this->viewableViaParent($this->titlesCastIn(Manga::class));
    }

    /**
     * Returns the games the character belongs to.
     *
     * @return HasManyThrough
     */
    function games(): HasManyThrough
    {
        // Pagination doesn't take distinct into account if we don't specify
        // a column explicitly. Noice.
        return $this->viewableViaParent($this->titlesCastIn(Game::class));
    }

    /**
     * Returns the live action titles the character belongs to.
     *
     * @return HasManyThrough
     */
    public function liveActions(): HasManyThrough
    {
        return $this->viewableViaParent($this->titlesCastIn(LiveAction::class));
    }

    /**
     * Returns the titles of the given kind the character is cast in.
     *
     * @param class-string<Anime|Manga|Game> $modelClass
     *
     * @return HasManyThrough
     */
    protected function titlesCastIn(string $modelClass): HasManyThrough
    {
        $model = new $modelClass;

        return $this->hasManyThrough($modelClass, MediaCast::class, Casting::TABLE_NAME . '.character_id', 'id', 'id', 'model_id')
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $model->getMorphClass())
            ->distinct([$model->getQualifiedKeyName()]);
    }

    /**
     * Returns the songs the character sings.
     *
     * @return HasManyThrough
     */
    public function songs(): HasManyThrough
    {
        return $this->hasManyThrough(Song::class, MediaArtist::class, Casting::TABLE_NAME . '.character_id', 'id', 'id', 'model_id')
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaArtist::TABLE_NAME . '.casting_id')
            ->where(MediaArtist::TABLE_NAME . '.model_type', '=', (new Song)->getMorphClass())
            ->distinct([Song::TABLE_NAME . '.id']);
    }

    /**
     * Returns the most viewed title the character appears in.
     *
     * @return Anime|Manga|Game|LiveAction|null
     */
    public function mostViewedSeries(): Anime|Manga|Game|LiveAction|null
    {
        return $this->anime()->with(['translation'])->orderByDesc(Anime::TABLE_NAME . '.view_count')->first()
            ?? $this->manga()->with(['translation'])->orderByDesc(Manga::TABLE_NAME . '.view_count')->first()
            ?? $this->games()->with(['translation'])->orderByDesc(Game::TABLE_NAME . '.view_count')->first()
            ?? $this->liveActions()->with(['translation'])->orderByDesc(LiveAction::TABLE_NAME . '.view_count')->first();
    }

    /**
     * Returns the cast relationship the character has.
     *
     * @return HasManyThrough
     */
    public function cast(): HasManyThrough
    {
        return $this->hasManyThrough(MediaCast::class, Casting::class, 'character_id', 'casting_id');
    }

    /**
     * Returns the castings of the character.
     *
     * @return HasMany
     */
    public function castings(): HasMany
    {
        return $this->hasMany(Casting::class);
    }

    /**
     * Eloquent builder scope that limits the query to the characters born today.
     *
     * @param Builder $query
     * @param int $limit
     */
    public function scopeBornToday(Builder $query, int $limit = 10): void
    {
        $bornToday = new BornTodayScope();
        $bornToday->apply($query->limit($limit), $this);
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('characters.details', $this))
            ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at);
    }
}
