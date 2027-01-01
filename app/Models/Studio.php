<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Enums\StudioType;
use App\Enums\TvRating;
use App\Scopes\IgnoreListScope;
use App\Scopes\TvRatingScope;
use App\Support\ContributionField;
use App\Support\OrderOptions;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\Model\RedirectsPreviousSlugs;
use App\Traits\Model\TvRated;
use App\Traits\SearchFilterable;
use Closure;
use DB;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Studio extends KModel implements HasMedia, Sitemapable
{
    use Contributable,
        HasFactory,
        HasMediaRatings,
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
        SoftDeletes,
        TvRated;

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // Table name
    const string TABLE_NAME = 'studios';
    protected $table = self::TABLE_NAME;

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $date = ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'];

        return [
            ContributionField::column('japanese_name', __('Japanese Name'), ContributionRisk::Low)
                ->help(__('The name in Japanese, when it has one.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('alternative_names', __('Other Names'), ContributionRisk::Low)
                ->help(__('Other names it’s known by, like former or short names.'))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:255']),
            ContributionField::column('about', __('About'), ContributionRisk::Low)
                ->help(__('A long description of the studio.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('address', __('Address'), ContributionRisk::Low)
                ->help(__('Where its office is.'))
                ->rules(['nullable', 'string', 'max:1000']),
            ContributionField::column('name', __('Name'), ContributionRisk::Medium)
                ->help(__('Romanized, like the name in credits.'))
                ->rules(['required', 'string', 'max:255']),
            ContributionField::column('type', __('Type'), ContributionRisk::Medium)
                ->namesFrom(StudioType::class)
                ->help(__('What it mostly works on.'))
                ->rules(['required', 'integer', Rule::in(StudioType::getValues())]),
            ContributionField::column('founded_at', __('Founded'), ContributionRisk::Medium)
                ->rules($date),
            ContributionField::column('defunct_at', __('Closed'), ContributionRisk::High)
                ->help(__('When it closed, if it did.'))
                ->rules([...$date, 'after_or_equal:founded_at']),
            ContributionField::column('successor_id', __('Successor'), ContributionRisk::High)
                ->displayUsing(fn (mixed $studioID) => $studioID === null ? null : Studio::withoutGlobalScopes()->whereKey($studioID)->value('name'))
                ->help(__('The studio that carried on its work after it closed or merged.'))
                ->rules(fn (Studio $studio) => [
                    'nullable',
                    'integer',
                    Rule::exists(self::TABLE_NAME, 'id')->whereNull('deleted_at'),
                    Rule::notIn(array_filter([$studio->id])),
                ]),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Studio $studio) => [
                    'required',
                    'string',
                    'max:255',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($studio->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($studio) {
                        if (PreviousSlug::isTakenByAnother($studio, (string) $value)) {
                            $fail(__('Another studio used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('website_urls', __('Websites'), ContributionRisk::High)
                ->help(__('Its own websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('social_urls', __('Social Accounts'), ContributionRisk::High)
                ->help(__('Its accounts on X, Instagram and other social networks.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('mal_id', __(':x ID', ['x' => 'MyAnimeList']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->rules(fn (Studio $studio) => ['nullable', 'integer', 'min:1', 'max:2147483647', Rule::unique(self::TABLE_NAME, 'mal_id')->where('type', (int) ($studio->getAttributes()['type'] ?? StudioType::Anime))->whereNull('deleted_at')->ignore($studio->id)]),
            ContributionField::imageList(MediaCollection::Profile, __('Profile Picture'), ContributionRisk::High, true),
            ContributionField::imageList(MediaCollection::Banner, __('Banner'), ContributionRisk::High, true),
            ContributionField::imageList(MediaCollection::Logo, __('Logo'), ContributionRisk::High, true),
        ];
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
            'social_urls' => AsArrayObject::class,
            'website_urls' => AsArrayObject::class,
            'is_nsfw' => 'bool',
            'founded_at' => 'date',
            'defunct_at' => 'date',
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

        static::saving(function (Studio $studio) {
            if ($studio->exists && !array_key_exists('tv_rating_id', $studio->getAttributes())) {
                return;
            }

            $studio->tv_rating_id ??= $studio->getOriginal('tv_rating_id') ?? 1;
        });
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
            ->saveSlugsTo('slug');
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Profile)
            ->singleFile();
        $this->addMediaCollection(MediaCollection::Banner)
            ->singleFile();
        $this->addMediaCollection(MediaCollection::Logo)
            ->singleFile();
    }

    /**
     * The studio's predecessors.
     *
     * @return HasMany
     */
    public function predecessors(): HasMany
    {
        return $this->hasMany(Studio::class, 'successor_id')
            ->withoutGlobalScopes();
    }

    /**
     * The studio's successor.
     *
     * @return BelongsTo
     */
    public function successor(): BelongsTo
    {
        return $this->belongsTo(Studio::class)
            ->withoutGlobalScopes();
    }

    /**
     * Make all instances of the model searchable.
     *
     * @param  int  $chunk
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
     * The orderable properties.
     *
     * @return array[]
     */
    public static function webSearchOrders(): array
    {
        $order = [
            'rank_total' => [
                'title' => __('Ranking'),
                'options' => [
                    'Default' => null,
                    'Highest' => 'asc',
                    'Lowest' => 'desc',
                ],
                'selected' => null,
            ],
            'name' => [
                'title' => __('Name'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'address' => [
                'title' => __('Address'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'founded_at' => [
                'title' => __('Founded'),
                'options' => [
                    'Default' => null,
                    'Recent' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'defunct_at' => [
                'title' => __('Defunct'),
                'options' => [
                    'Default' => null,
                    'Recent' => 'desc',
                    'Oldest' => 'asc',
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
        $preferredTvRating = request()->tvRating();
        if ($preferredTvRating <= 0) {
            $preferredTvRating = 4;
        }

        $filter = [
            'type' => [
                'title' => __('Type'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => StudioType::asSelectArray(),
                'selected' => null,
            ],
            'tv_rating_id' => [
                'title' => __('TV Rating'),
                'type' => 'multiselect',
                'options' => TvRating::names($preferredTvRating),
                'selected' => null,
            ],
        ];

        if (request()->tvRating() >= 4) {
            $filter['is_nsfw'] = [
                'title' => __('NSFW'),
                'type' => 'bool',
                'options' => [
                    __('Shown'),
                    __('Hidden'),
                ],
                'selected' => null,
            ];
        }

        $filter += [
            'founded_at' => [
                'title' => __('Founded'),
                'type' => 'date',
                'selected' => null,
            ],
            'defunct_at' => [
                'title' => __('Defunct'),
                'type' => 'date',
                'selected' => null,
            ],
            'address' => [
                'title' => __('Address'),
                'type' => 'string',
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
            ->with(['mediaStat']);
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return Collection::make($models)->loadMissing(['mediaStat']);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return $this->withoutRecursion(
            function () {
                $studio = $this->toArray();
                unset($studio['media'], $studio['predecessors'], $studio['successor']);
                $studio['letter'] = str_index($this->name);
                $studio['media_stat'] = $this->mediaStat?->toSearchableArray();
                $studio['tv_rating'] = $this->tvRating?->toSearchableArray();
                $studio['founded_at'] = $this->founded_at?->timestamp;
                $studio['defunct_at'] = $this->defunct_at?->timestamp;
                $studio['created_at'] = $this->created_at?->timestamp;
                $studio['updated_at'] = $this->updated_at?->timestamp;

                if (empty($studio['rank_total'])) {
                    unset($studio['rank_total']);
                }

                return $studio;
            }
        );
    }

    /**
     * The type of the studio.
     *
     * @param int|null $value
     * @return StudioType|null
     */
    public function getTypeAttribute(?int $value): ?StudioType
    {
        return isset($value) ? StudioType::fromValue($value) : null;
    }

    /**
     * Returns the media studios that belongs to the studio
     *
     * @return HasMany
     */
    public function mediaStudios(): HasMany
    {
        return $this->hasMany(MediaStudio::class);
    }

    /**
     * Returns the anime that belongs to the studio
     *
     * @return MorphToMany
     */
    public function anime(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(Anime::class, 'model', MediaStudio::class),
        )->withTimestamps();
    }

    /**
     * Returns the manga that belong to the studio
     *
     * @return MorphToMany
     */
    public function manga(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(Manga::class, 'model', MediaStudio::class),
        )->withTimestamps();
    }

    /**
     * Returns the games that belong to the studio
     *
     * @return MorphToMany
     */
    public function games(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(Game::class, 'model', MediaStudio::class),
        )->withTimestamps();
    }

    /**
     * Returns the live action titles that belong to the studio
     *
     * @return MorphToMany
     */
    public function liveActions(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(LiveAction::class, 'model', MediaStudio::class),
        )->withTimestamps();
    }

    /**
     * Rates the given studios from their anime, manga, and games.
     *
     * @param Arrayable|array $studioIDs
     * @param string|null $connection
     *
     * @return int
     */
    public static function refreshTVRatings(Arrayable|array $studioIDs, ?string $connection = null): int
    {
        $studioIDs = collect($studioIDs)
            ->filter()
            ->unique()
            ->values();
        $changedCount = 0;

        if ($studioIDs->isEmpty()) {
            return $changedCount;
        }

        $linkedMedia = function (Builder $query) {
            $query->withoutGlobalScopes([TvRatingScope::class, IgnoreListScope::class])
                ->whereNull(MediaStudio::TABLE_NAME . '.deleted_at');
        };
        $ratedMedia = function (Builder $query) use ($linkedMedia) {
            $linkedMedia($query);
            $query->where($query->qualifyColumn('tv_rating_id'), '!=', 1);
        };
        $nsfwMedia = function (Builder $query) use ($linkedMedia) {
            $linkedMedia($query);
            $query->where($query->qualifyColumn('is_nsfw'), '=', true);
        };

        static::on($connection)
            ->withoutGlobalScopes()
            ->whereKey($studioIDs)
            ->withMin(['anime as min_anime_tv_rating_id' => $ratedMedia], 'tv_rating_id')
            ->withMin(['manga as min_manga_tv_rating_id' => $ratedMedia], 'tv_rating_id')
            ->withMin(['games as min_game_tv_rating_id' => $ratedMedia], 'tv_rating_id')
            ->withExists([
                'anime as anime_has_nsfw' => $nsfwMedia,
                'manga as manga_has_nsfw' => $nsfwMedia,
                'games as game_has_nsfw' => $nsfwMedia,
            ])
            ->chunkById(2000, function (Collection $studios) use ($connection, &$changedCount) {
                $changedStudios = $studios->filter(function (Studio $studio) {
                    $tvRatingIDs = array_filter([
                        $studio->min_anime_tv_rating_id,
                        $studio->min_manga_tv_rating_id,
                        $studio->min_game_tv_rating_id,
                    ], function ($tvRatingID) {
                        return $tvRatingID !== null;
                    });

                    $studio->fill([
                        'tv_rating_id' => empty($tvRatingIDs) ? 1 : (int) min($tvRatingIDs),
                        'is_nsfw' => $studio->anime_has_nsfw || $studio->manga_has_nsfw || $studio->game_has_nsfw,
                    ]);

                    return $studio->isDirty();
                });

                if ($changedStudios->isEmpty()) {
                    return;
                }

                $tvRatingCases = '';
                $nsfwCases = '';

                foreach ($changedStudios as $studio) {
                    $tvRatingCases .= ' WHEN ' . (int) $studio->id . ' THEN ' . (int) $studio->tv_rating_id;
                    $nsfwCases .= ' WHEN ' . (int) $studio->id . ' THEN ' . ($studio->is_nsfw ? 1 : 0);
                }

                static::on($connection)
                    ->withoutGlobalScopes()
                    ->whereKey($changedStudios->modelKeys())
                    ->update([
                        'tv_rating_id' => DB::raw('CASE id' . $tvRatingCases . ' END'),
                        'is_nsfw' => DB::raw('CASE id' . $nsfwCases . ' END'),
                    ]);

                $searchableStudios = $changedStudios->reject(function (Studio $studio) {
                    return $studio->trashed();
                });

                if ($searchableStudios->isNotEmpty()) {
                    $searchableStudios->load(['mediaStat'])
                        ->searchable();
                }

                $changedCount += $changedStudios->count();
            });

        return $changedCount;
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param  Model|\Illuminate\Database\Eloquent\Relations\Relation  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return \Illuminate\Contracts\Database\Eloquent\Builder
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): \Illuminate\Contracts\Database\Eloquent\Builder
    {
        return $this->withoutGlobalScopesExceptSoftDeletes(parent::resolveRouteBindingQuery($query, $value, $field));
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('studios.details', $this))
            ->setChangeFrequency('daily')
            ->setLastModificationDate($this->updated_at);
    }
}
