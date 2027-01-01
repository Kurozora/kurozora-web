<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Casts\AsPartialDate;
use App\Enums\AstrologicalSign;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Rules\ValidatePartialDate;
use App\Scopes\BornTodayScope;
use App\Support\ContributionField;
use App\Support\FilterOptions;
use App\Support\OrderOptions;
use App\Support\PartialDate;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasExploreCategoryItems;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\Model\RedirectsPreviousSlugs;
use App\Traits\SearchFilterable;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Person extends KModel implements HasMedia, Sitemapable
{
    use Contributable,
        HasExploreCategoryItems,
        HasFactory,
        HasMediaStat,
        HasSlug,
        HasTvRatedRelations,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Noteable,
        RedirectsPreviousSlugs,
        Searchable,
        SearchFilterable,
        SoftDeletes {
            HasSlug::otherRecordExistsWithSlug as currentRecordExistsWithSlug;
        }
    use HasMediaRatings {
        mediaRatings as protected parentMediaRatings;
    }

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // Table name
    const string TABLE_NAME = 'people';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'alternative_names' => AsArrayObject::class,
            'birthdate'         => AsPartialDate::class . ':birth',
            'deceased_date'     => AsPartialDate::class . ':deceased',
            'external_urls'     => AsArrayObject::class,
            'social_urls'       => AsArrayObject::class,
            'website_urls'      => AsArrayObject::class,
        ];
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $integerID = ['nullable', 'integer', 'min:1', 'max:2147483647'];
        $integerIDHelp = __('Numbers only.');
        $textID = ['nullable', 'string', 'max:255'];

        return [
            ContributionField::column('about', __('Biography'), ContributionRisk::Low)
                ->help(__('A long description of the person.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('short_description', __('Short Description'), ContributionRisk::Low)
                ->help(__('One line about who they are.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('alternative_names', __('Other Names'), ContributionRisk::Low)
                ->help(implode("\n", [
                    __('Other names they’re known by, like stage names.'),
                    __('For example, Nakamura Hiroaki or 中村 博昭.'),
                ]))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:255']),
            ContributionField::column('birth_place', __('Birthplace'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('first_name', __('First Name'), ContributionRisk::Medium)
                ->help(__('Romanized, like the name on their credits.'))
                ->rules(['required', 'string', 'max:255']),
            ContributionField::column('last_name', __('Last Name'), ContributionRisk::Medium)
                ->help(__('Romanized, like the name on their credits.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('family_name', __('Family Name'), ContributionRisk::Medium)
                ->help(__('In their own language, like 青山.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('given_name', __('Given Name'), ContributionRisk::Medium)
                ->help(__('In their own language, like 剛昌.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('birth_year', __('Birth Year'), ContributionRisk::Medium)
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:' . now()->year, new ValidatePartialDate($person, 'birth')]),
            ContributionField::column('birth_month', __('Birth Month'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $month) => self::monthName($month))
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:12', new ValidatePartialDate($person, 'birth')]),
            ContributionField::column('birth_day', __('Birth Day'), ContributionRisk::Medium)
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:31', new ValidatePartialDate($person, 'birth')]),
            ContributionField::column('deceased_year', __('Death Year'), ContributionRisk::High)
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:' . now()->year, new ValidatePartialDate($person, 'deceased')]),
            ContributionField::column('deceased_month', __('Death Month'), ContributionRisk::High)
                ->displayUsing(fn (mixed $month) => self::monthName($month))
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:12', new ValidatePartialDate($person, 'deceased')]),
            ContributionField::column('deceased_day', __('Death Day'), ContributionRisk::High)
                ->rules(fn (Person $person) => ['nullable', 'integer', 'min:1', 'max:31', new ValidatePartialDate($person, 'deceased')]),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Person $person) => [
                    'required',
                    'string',
                    'max:255',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($person->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($person) {
                        if (PreviousSlug::isTakenByAnother($person, (string) $value)) {
                            $fail(__('Another person used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('website_urls', __('Websites'), ContributionRisk::High)
                ->help(__('Their own websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('social_urls', __('Social Accounts'), ContributionRisk::High)
                ->help(__('Their accounts on X, Instagram and other social networks.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('external_urls', __('External Links'), ContributionRisk::High)
                ->help(__('Pages about them on other websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('mal_id', __(':x ID', ['x' => 'MyAnimeList']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules(fn (Person $person) => [...$integerID, Rule::unique(self::TABLE_NAME, 'mal_id')->ignore($person->id)]),
            ContributionField::column('anidb_id', __(':x ID', ['x' => 'AniDB']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('anison_id', __(':x ID', ['x' => 'Anison']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('bgmtv_id', __(':x ID', ['x' => 'Bangumi']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('discogs_id', __(':x ID', ['x' => 'Discogs']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('egs_id', __(':x ID', ['x' => 'ErogameScape']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('imdb_id', __(':x ID', ['x' => 'IMDb']), ContributionRisk::High)
                ->help(__('The letters nm followed by numbers.'))
                ->rules([...$textID, 'regex:/^nm\d+$/']),
            ContributionField::column('mbrainz_id', __(':x ID', ['x' => 'MusicBrainz']), ContributionRisk::High)
                ->rules([...$textID, 'uuid']),
            ContributionField::column('mobygames_id', __(':x ID', ['x' => 'MobyGames']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('vgmdb_id', __(':x ID', ['x' => 'VGMdb']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('vndb_id', __(':x ID', ['x' => 'VNDB']), ContributionRisk::High)
                ->help(__('The letter s followed by numbers.'))
                ->rules(fn (Person $person) => [...$textID, 'regex:/^s\d+$/', Rule::unique(self::TABLE_NAME, 'vndb_id')->ignore($person->id)]),
            ContributionField::column('wikidata_id', __(':x ID', ['x' => 'Wikidata']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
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

        static::saving(function (Person $person) {
            if ($person->isDirty(['birth_month', 'birth_day'])) {
                $person->astrological_sign = self::astrologicalSignOf($person->birth_month, $person->birth_day)?->value;
            }
        });

        static::updated(function (Person $person) {
            if ($person->wasChanged('slug') && $person->getOriginal('slug') !== null) {
                PreviousSlug::recordChange($person, $person->getOriginal('slug'), $person->slug);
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
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('slug_name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Whether another person uses the slug now or used it before.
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
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        $order = [
            'full_name' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'birthdate' => [
                'title' => __('Birthday'),
                'options' => [
                    'Default' => null,
                    'Youngest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'deceased_date' => [
                'title' => __('Deceased Date'),
                'options' => [
                    'Default' => null,
                    'Recent' => 'desc',
                    'Oldest' => 'asc',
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
            'birthdate' => [
                'title' => __('Birthday'),
                'type' => 'date',
                'selected' => null,
            ],
            'deceased_date' => [
                'title' => __('Deceased Date'),
                'type' => 'date',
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
            ->withoutTrashed();
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $person = $this->toArray();
        unset($person['external_urls']);
        $person['letter'] = str_index($this->full_name);
        $person['full_name'] = $this->full_name;
        $person['full_given_name'] = $this->full_given_name;
        $person['birth_month'] = $this->birth_month;
        $person['birthdate'] = $this->birthdate?->toDate()?->timestamp;
        $person['deceased_date'] = $this->deceased_date?->toDate()?->timestamp;
        $person['created_at'] = $this->created_at?->timestamp;
        $person['updated_at'] = $this->updated_at?->timestamp;
        return $person;
    }

    /**
     * Returns the slug name of the person.
     *
     * @return string
     */
    public function getSlugNameAttribute(): string
    {
        $fullName = array_filter([
            $this->first_name,
            $this->last_name
        ]);

        return implode(', ', $fullName);
    }

    /**
     * Returns the full name of the person.
     *
     * @return string
     */
    public function getFullNameAttribute(): string
    {
        $fullName = array_filter([
            $this->last_name,
            $this->first_name
        ]);

        return implode(', ', $fullName);
    }

    /**
     * Returns the name of the person with the given name first.
     *
     * @return string
     */
    public function getNaturalNameAttribute(): string
    {
        $naturalName = array_filter([
            $this->first_name,
            $this->last_name
        ]);

        return implode(' ', $naturalName);
    }

    /**
     * Returns the full given name of the person.
     *
     * @return string
     */
    public function getFullGivenNameAttribute(): string
    {
        $fullGivenName = array_filter([
            $this->family_name,
            $this->given_name
        ]);

        return implode(', ', $fullGivenName);
    }

    /**
     * The age string of the person.
     *
     * @return string|null
     */
    public function getAgeStringAttribute(): ?string
    {
        $age = $this->birthdate?->age($this->deceased_date);

        if ($age === null) {
            return null;
        }

        return trans_choice('{1} :x year old|[2,*] :x years old', $age, ['x' => $age]);
    }

    /**
     * The astrological sign of a birthday.
     *
     * @param int|string|null $month
     * @param int|string|null $day
     *
     * @return AstrologicalSign|null
     */
    public static function astrologicalSignOf(int|string|null $month, int|string|null $day): ?AstrologicalSign
    {
        if ($month === null || $month === '' || $day === null || $day === '') {
            return null;
        }

        return AstrologicalSign::getFromDate(Carbon::create(PartialDate::LEAP_YEAR, (int) $month, (int) $day));
    }

    /**
     * The name of the given month in the current language.
     *
     * @param mixed $month
     *
     * @return string
     */
    protected static function monthName(mixed $month): string
    {
        return is_numeric($month) && $month >= 1 && $month <= 12
            ? Carbon::create(PartialDate::LEAP_YEAR, (int) $month)->translatedFormat('F')
            : (string) $month;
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
     * Returns the anime the person belongs to.
     *
     * @return Builder
     */
    public function anime(): Builder
    {
        $personKey = $this->getKey();

        return $this->viewableViaParent(
            Anime::where(function (Builder $query) use ($personKey) {
                $query->whereIn('id', $this->castModelIDs(Anime::class))
                    ->orWhereIn(
                        'id',
                        MediaStaff::query()
                            ->withoutGlobalScopes()
                            ->select('model_id')
                            ->where('person_id', $personKey)
                            ->where('model_type', Anime::class)
                    );
            })
        );
    }

    /**
     * Returns the episodes the person worked on.
     *
     * @return Builder
     */
    public function episodes(): Builder
    {
        $episodeIDs = $this->castModelIDs(Episode::class)
            ->pluck(MediaCast::TABLE_NAME . '.model_id')
            ->merge(
                MediaStaff::query()
                    ->withoutGlobalScopes()
                    ->where('person_id', '=', $this->getKey())
                    ->where('model_type', '=', Episode::class)
                    ->pluck('model_id')
            )
            ->unique()
            ->values()
            ->all();

        return $this->viewableViaParent(Episode::whereKey($episodeIDs));
    }

    /**
     * Returns the manga the person belongs to.
     *
     * @return HasManyThrough
     */
    public function manga(): HasManyThrough
    {
        return $this->viewableViaParent(
            $this->hasManyThrough(Manga::class, MediaStaff::class, 'person_id', 'id', 'id', 'model_id')
                ->where('model_type', '=', Manga::class)
        );
    }

    /**
     * Returns the live action titles the person belongs to.
     *
     * @return Builder
     */
    public function liveActions(): Builder
    {
        $personKey = $this->getKey();

        return $this->viewableViaParent(
            LiveAction::where(function (Builder $query) use ($personKey) {
                $query->whereIn('id', $this->castModelIDs(LiveAction::class))
                    ->orWhereIn(
                        'id',
                        MediaStaff::query()
                            ->withoutGlobalScopes()
                            ->select('model_id')
                            ->where('person_id', $personKey)
                            ->where('model_type', LiveAction::class)
                    );
            })
        );
    }

    /**
     * Returns the game the person belongs to.
     *
     * @return Builder
     */
    public function games(): Builder
    {
        $personKey = $this->getKey();

        return $this->viewableViaParent(
            Game::where(function (Builder $query) use ($personKey) {
                $query->whereIn('id', $this->castModelIDs(Game::class))
                    ->orWhereIn(
                        'id',
                        MediaStaff::query()
                            ->withoutGlobalScopes()
                            ->select('model_id')
                            ->where('person_id', $personKey)
                            ->where('model_type', Game::class)
                    );
            })
        );
    }

    /**
     * Returns the characters the person belongs to.
     *
     * @return BelongsToMany
     */
    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, Casting::TABLE_NAME)
            ->whereExists(function ($query) {
                $query->selectRaw(1)
                    ->from(MediaCast::TABLE_NAME)
                    ->whereColumn(MediaCast::TABLE_NAME . '.casting_id', Casting::TABLE_NAME . '.id')
                    ->whereNull(MediaCast::TABLE_NAME . '.deleted_at');
            })
            ->distinct([Character::TABLE_NAME . '.id']);
    }

    /**
     * Returns the castings of the person.
     *
     * @return HasMany
     */
    public function castings(): HasMany
    {
        return $this->hasMany(Casting::class);
    }

    /**
     * Returns the songs the person sings, as themselves or as a character.
     *
     * @return HasManyThrough
     */
    public function songs(): HasManyThrough
    {
        return $this->hasManyThrough(Song::class, MediaArtist::class, Casting::TABLE_NAME . '.person_id', 'id', 'id', 'model_id')
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaArtist::TABLE_NAME . '.casting_id')
            ->where(MediaArtist::TABLE_NAME . '.model_type', '=', (new Song)->getMorphClass())
            ->distinct([Song::TABLE_NAME . '.id']);
    }

    /**
     * Returns the cast relationship the person has.
     *
     * @return HasManyThrough
     */
    public function mediaCasts(): HasManyThrough
    {
        return $this->hasManyThrough(MediaCast::class, Casting::class, 'person_id', 'casting_id');
    }

    /**
     * Returns a query for the IDs of the titles of the given kind the person is cast in.
     *
     * @param class-string<Anime|Episode|Game> $modelClass
     *
     * @return Builder
     */
    protected function castModelIDs(string $modelClass): Builder
    {
        return MediaCast::query()
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->select(MediaCast::TABLE_NAME . '.model_id')
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $modelClass)
            ->where(Casting::TABLE_NAME . '.person_id', '=', $this->getKey());
    }

    /**
     * Returns the cast relationship the character has.
     *
     * @return HasMany
     */
    public function mediaStaff(): HasMany
    {
        return $this->hasMany(MediaStaff::class, 'person_id');
    }

    /**
     * Returns the person's relationships to other people.
     *
     * @return HasMany
     */
    public function relationships(): HasMany
    {
        return $this->hasMany(PersonRelationship::class);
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
        return Url::create(route('people.details', $this))
            ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at);
    }
}
