<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\AstrologicalSign;
use App\Enums\MediaCollection;
use App\Scopes\BornTodayScope;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\SearchFilterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Person extends KModel implements HasMedia, Sitemapable
{
    use HasFactory,
        HasMediaStat,
        HasSlug,
        HasTvRatedRelations,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Noteable,
        Searchable,
        SearchFilterable,
        SoftDeletes;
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
            'birthdate'         => 'date',
            'deceased_date'     => 'date',
            'external_urls'     => AsArrayObject::class,
            'social_urls'       => AsArrayObject::class,
            'website_urls'      => AsArrayObject::class,
        ];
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
            ->saveSlugsTo('slug');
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
            'astrological_sign' => [
                'title' => __('Astrological Sign'),
                'type' => 'select',
                'options' => AstrologicalSign::asSelectArray(),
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
        return $query->withoutGlobalScopes();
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
        $person['birth_month'] = $this->birthdate?->month;
        $person['birthdate'] = $this->birthdate?->timestamp;
        $person['deceased_date'] = $this->deceased_date?->timestamp;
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
        $birthdate = $this->birthdate;

        if (empty($birthdate)) {
            return null;
        }

        if (empty($this->deceased_date)) {
            $age = $birthdate->age;
        } else {
            $age = (int) $birthdate->diffInYears($this->deceased_date);
        }

        return trans_choice('{1} :x year old|[2,*] :x years old', $age, ['x' => $age]);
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
