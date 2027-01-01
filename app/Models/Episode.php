<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\EpisodeFillerKind;
use App\Enums\MediaCollection;
use App\Enums\ShareCardKind;
use App\Enums\TvRating;
use App\Rules\ValidateEpisodeSegment;
use App\Support\BreadcrumbNode;
use App\Support\ContributionField;
use App\Support\FilterOptions;
use App\Support\MediaContributionFields;
use App\Support\OrderOptions;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasComments;
use App\Traits\Model\HasMediaCasts;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStaff;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasSchemaOrg;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasVideos;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\Model\TvRated;
use App\Traits\SearchFilterable;
use Carbon\CarbonInterval;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Builder as ScoutBuilder;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

class Episode extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        HasComments,
        HasFactory,
        HasMediaCasts,
        HasMediaRatings,
        HasMediaStaff,
        HasMediaStat,
        HasPublicID,
        HasSchemaOrg,
        HasTranslations,
        HasVideos,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        Noteable,
        Searchable,
        SearchFilterable,
        SoftDeletes,
        TvRated;

    // Table name
    const string TABLE_NAME = 'episodes';
    protected $table = self::TABLE_NAME;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'title',
        'synopsis',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'filler_kind' => EpisodeFillerKind::class,
            'is_nsfw' => 'bool',
            'is_premiere' => 'bool',
            'is_finale' => 'bool',
            'is_special' => 'bool',
            'is_verified' => 'bool',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Returns the reason the given user may not rate the episode.
     *
     * @param User $user
     *
     * @return null|string
     */
    public function ratingRestrictionFor(User $user): ?string
    {
        return $this->ratingRestriction(hasWatched: $user->hasWatched($this));
    }

    /**
     * Returns the reason the episode may not be rated, given whether the user watched it.
     *
     * @param bool $hasWatched
     *
     * @return null|string
     */
    public function ratingRestriction(bool $hasWatched): ?string
    {
        return $hasWatched
            ? null
            : __('Please watch ":x" first.', ['x' => $this->title]);
    }

    /**
     * Get the started_at attribute with the correct timezone.
     *
     * @return Attribute
     */
    public function startedAt(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value && $value !== 0) {
                    return null;
                }

                $value = $this->asDateTime($value);
                $value->inUserTimezone();
                return $value;
            }
        );
    }

    /**
     * Get the ended_at attribute with the correct timezone.
     *
     * @return Attribute
     */
    public function endedAt(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if (!$value && $value !== 0) {
                    return null;
                }

                $value = $this->asDateTime($value);
                $value->inUserTimezone();
                return $value;
            }
        );
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        $creationCallback = function (Episode $episode) {
            if (!empty($episode->started_at)) {
                if (!empty($episode->duration) && empty($episode->ended_at)) {
                    $episode->ended_at = $episode->started_at->addSeconds($episode->duration);
                } else if (empty($episode->duration) && !empty($episode->ended_at)) {
                    $episode->duration = $episode->started_at->diffInSeconds($episode->ended_at, true);
                }
            }
        };
        static::creating($creationCallback);
        static::saving($creationCallback);

        static::creating(function (Episode $episode) {
            if (!is_null($episode->tv_rating_id) && !is_null($episode->is_nsfw)) {
                return;
            }

            $season = $episode->relationLoaded('season')
                ? $episode->season
                : $episode->season()->first(['tv_rating_id', 'is_nsfw']);

            if (!$season) {
                return;
            }

            $episode->tv_rating_id = $season->tv_rating_id;
            $episode->is_nsfw = $season->is_nsfw;
        });
    }

    /**
     * The column naming the season a new episode belongs to.
     *
     * @return string
     */
    public static function contributionParentKey(): string
    {
        return 'season_id';
    }

    /**
     * The relation to the season a new episode belongs to.
     *
     * @return string
     */
    public static function contributionParentRelation(): string
    {
        return 'season';
    }

    /**
     * The values a new episode of the season starts with.
     *
     * @param Model $season
     *
     * @return array
     */
    public static function contributionCreateDefaults(Model $season): array
    {
        return [
            'duration' => (int) $season->anime()->withoutGlobalScopes()->value('duration'),
            'filler_kind' => EpisodeFillerKind::MangaCanon,
            'is_special' => false,
            'is_premiere' => false,
            'is_finale' => false,
            'is_verified' => false,
            'tv_rating_id' => $season->getAttribute('tv_rating_id'),
            'is_nsfw' => (bool) $season->getAttribute('is_nsfw'),
        ];
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            ContributionField::column('filler_kind', __('Filler'), ContributionRisk::Low)
                ->namesFrom(EpisodeFillerKind::class)
                ->help(__('Filler and mixed episodes can be skipped with little or no loss of story.'))
                ->rules(['required', 'integer', Rule::in(EpisodeFillerKind::getValues())]),
            ContributionField::column('is_premiere', __('Premiere'), ContributionRisk::Low)
                ->help(__('The first episode of the anime or season.'))
                ->rules(['required', 'boolean']),
            ContributionField::column('is_finale', __('Finale'), ContributionRisk::Low)
                ->help(__('The last episode of the anime or season.'))
                ->rules(['required', 'boolean']),
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->help(__('The episode’s real title. When it has none, Episode and its number.'))
                ->rules(['required', 'string', 'max:255']),
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Medium)
                ->help(__('What the episode is about, without spoiling it.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('is_special', __('Special'), ContributionRisk::Medium)
                ->help(__('Usually an episode that runs longer than the others.'))
                ->rules(['required', 'boolean']),
            ContributionField::column('duration', __('Duration'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing(fn (mixed $seconds) => is_numeric($seconds)
                    ? trans_choice(':count second|:count seconds', (int) $seconds)
                    : (string) $seconds)
                ->help(__('The runtime of the episode, in seconds.'))
                ->rules(['required', 'integer', 'min:0', 'max:16777215']),
            self::segmentField('opening', 'start', __('Opening Start'), __('When the opening starts, in seconds from the beginning of the episode.')),
            self::segmentField('opening', 'end', __('Opening End'), __('When the opening ends, in seconds from the beginning of the episode.')),
            self::segmentField('ending', 'start', __('Ending Start'), __('When the ending starts, in seconds from the beginning of the episode.')),
            self::segmentField('ending', 'end', __('Ending End'), __('When the ending ends, in seconds from the beginning of the episode.')),
            self::segmentField('recap', 'start', __('Recap Start'), __('When the recap starts, in seconds from the beginning of the episode.')),
            self::segmentField('recap', 'end', __('Recap End'), __('When the recap ends, in seconds from the beginning of the episode.')),
            ContributionField::column('started_at', __('Aired'), ContributionRisk::Medium)
                ->help(__('When it aired in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d H:i:s']),
            ContributionField::column('ended_at', __('Finished Airing'), ContributionRisk::Medium)
                ->help(__('When it finished airing in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d H:i:s']),
            ...ContributionField::audienceFields(),
            ContributionField::column('number', __('Number'), ContributionRisk::High)
                ->help(__('Its number in the season.'))
                ->rules(fn (Episode $episode) => [
                    'required',
                    'integer',
                    'min:0',
                    'max:4294967295',
                    Rule::unique(self::TABLE_NAME, 'number')->where('season_id', $episode->season_id)->ignore($episode->id),
                ]),
            ContributionField::column('number_total', __('Number Overall'), ContributionRisk::High)
                ->help(__('Its number counting every earlier episode of the anime.'))
                ->rules(['required', 'integer', 'min:0', 'max:4294967295']),
            ContributionField::column('season_id', __('Season'), ContributionRisk::High)
                ->displayUsing(fn (mixed $seasonID) => is_numeric($seasonID)
                    ? (Season::withoutGlobalScopes()->with('translation')->find($seasonID)?->title ?? (string) $seasonID)
                    : (string) $seasonID)
                ->rules([
                    'required',
                    'integer',
                    Rule::exists(Season::TABLE_NAME, 'id')->whereNull('deleted_at'),
                ]),
            ContributionField::column('previous_episode_id', __('Previous Episode'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $episodeID) => self::linkedEpisodeName($episodeID))
                ->help(__('The episode watched before this one, even in another anime.'))
                ->rules(fn (Episode $episode) => self::linkedEpisodeRules($episode)),
            ContributionField::column('next_episode_id', __('Next Episode'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $episodeID) => self::linkedEpisodeName($episodeID))
                ->help(__('The episode watched after this one, even in another anime.'))
                ->rules(fn (Episode $episode) => self::linkedEpisodeRules($episode)),
            ContributionField::column('is_verified', __('Verified'), ContributionRisk::High)
                ->help(__('Its details were checked and are correct.'))
                ->rules(['required', 'boolean']),
            MediaContributionFields::staff(),
            MediaContributionFields::cast(),
            MediaContributionFields::videos(),
            ContributionField::imageList(MediaCollection::Banner, __('Banner'), ContributionRisk::High, true),
        ];
    }

    /**
     * The field of one end of a segment.
     *
     * @param string $segment
     * @param string $edge
     * @param string $name
     * @param string $help
     *
     * @return ContributionField
     */
    private static function segmentField(string $segment, string $edge, string $name, string $help): ContributionField
    {
        return ContributionField::column($segment . '_' . $edge, $name, ContributionRisk::Medium)
            ->displayUsing(fn (mixed $seconds) => is_numeric($seconds)
                ? trans_choice(':count second|:count seconds', (int) $seconds)
                : (string) $seconds)
            ->help($help)
            ->rules(fn (Episode $episode) => [
                'nullable',
                'integer',
                'min:0',
                'max:16777215',
                new ValidateEpisodeSegment($episode, $segment),
            ]);
    }

    /**
     * The name of an episode another one links to.
     *
     * @param mixed $episodeID
     *
     * @return string
     */
    private static function linkedEpisodeName(mixed $episodeID): string
    {
        if (!is_numeric($episodeID)) {
            return (string) $episodeID;
        }

        $episode = self::withoutGlobalScopes()
            ->with([
                'translation',
                'season' => fn ($query) => $query->withoutGlobalScopes(),
                'season.anime' => fn ($query) => $query->withoutGlobalScopes()->with('translation'),
            ])
            ->find($episodeID);

        return $episode === null
            ? (string) $episodeID
            : __(':x · Episode :y', ['x' => $episode->season?->anime?->title, 'y' => $episode->number_total]);
    }

    /**
     * The rules of an episode's link to another episode.
     *
     * @param Episode $episode
     *
     * @return array
     */
    private static function linkedEpisodeRules(Episode $episode): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists(self::TABLE_NAME, 'id')->whereNull('deleted_at'),
            Rule::notIn(array_filter([$episode->id])),
        ];
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Banner)
            ->useFallbackUrl($this->anime?->getFirstMediaFullUrl(MediaCollection::Banner()) ??
                $this->anime?->getFirstMediaFullUrl(MediaCollection::Poster()) ??
                ''
            )
            ->singleFile();
    }

    /**
     * Get the episode's duration as a humanly readable string, empty when unknown.
     *
     * @return string
     * @throws Exception
     */
    public function getDurationStringAttribute(): string
    {
        if (empty($this->duration)) {
            return '';
        }

        return CarbonInterval::seconds($this->duration)->cascade()->forHumans();
    }

    /**
     * Determines whether the episode's title is only its number.
     *
     * @return bool
     */
    public function hasNumberedTitle(): bool
    {
        return preg_match('/^(Episode \d+|第\d+話)$/u', trim((string) $this->title)) === 1;
    }

    /**
     * The configuration of the episode's menu and watch button.
     *
     * @param bool $showsEpisodeRange
     *
     * @return array
     */
    public function menuConfiguration(bool $showsEpisodeRange = false): array
    {
        $user = auth()->user();
        $showsEpisodeRange = $showsEpisodeRange && $this->number > 1;
        $knowsWatchedRange = $showsEpisodeRange && array_key_exists('firstWatchedNumber', $this->getAttributes());

        return [
            'id' => $this->id,
            'count' => (int) ($this->viewingsCount ?? (($this->isWatched ?? false) ? 1 : 0)),
            'number' => (int) $this->number,
            'title' => $this->title,
            'link' => route('episodes.details', $this),
            'shareItem' => ShareCardKind::Episode . '.' . $this->public_id,
            'editUrl' => $user?->can('contribute') ? route('episodes.edit', $this, false) : null,
            'season' => $showsEpisodeRange && $this->relationLoaded('season') && $this->season ? route('seasons.episodes', $this->season, false) : null,
            'knowsWatchedRange' => $knowsWatchedRange,
            'firstWatchedNumber' => $knowsWatchedRange && $this->firstWatchedNumber !== null ? (int) $this->firstWatchedNumber : null,
            'firstUnwatchedNumber' => $knowsWatchedRange && $this->firstUnwatchedNumber !== null ? (int) $this->firstUnwatchedNumber : null,
            'viewingsUrl' => $user === null ? null : route('episodes.section', [$this, 'viewings'], false),
            'countTemplate' => __(':count×'),
            'showsRange' => $showsEpisodeRange,
            'rangeTemplate' => __('Episodes 1 to :number'),
            'authenticated' => $user !== null,
            'signInUrl' => route('sign-in'),
        ];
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
            'title' => [
                'title' => __('Title'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'number' => [
                'title' => __('Number (Season)'),
                'options' => [
                    'Default' => null,
                    '0-9' => 'asc',
                    '9-0' => 'desc',
                ],
                'selected' => null,
            ],
            'number_total' => [
                'title' => __('Number (Series)'),
                'options' => [
                    'Default' => null,
                    '0-9' => 'asc',
                    '9-0' => 'desc',
                ],
                'selected' => null,
            ],
            'started_at' => [
                'title' => __('First Aired'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Last Aired'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'duration' => [
                'title' => __('Duration'),
                'options' => [
                    'Default' => null,
                    'Shortest' => 'asc',
                    'Longest' => 'desc',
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
            'filler_kind' => [
                'title' => __('Fillers'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => EpisodeFillerKind::asSelectArray(),
                'selected' => null,
            ],
            'is_premiere' => [
                'title' => __('Premieres'),
                'type' => 'bool',
                'options' => [
                    __('Shown'),
                    __('Hidden'),
                ],
                'selected' => null,
            ],
            'is_finale' => [
                'title' => __('Finales'),
                'type' => 'bool',
                'options' => [
                    __('Shown'),
                    __('Hidden'),
                ],
                'selected' => null,
            ],
            'is_special' => [
                'title' => __('Specials'),
                'type' => 'bool',
                'options' => [
                    __('Shown'),
                    __('Hidden'),
                ],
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
            'duration' => [
                'title' => __('Duration in Under'),
                'type' => 'duration',
                'options' => FilterOptions::SCREEN_DURATIONS,
                'selected' => null,
            ],
            'started_at' => [
                'title' => __('First Aired'),
                'type' => 'date',
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Last Aired'),
                'type' => 'date',
                'selected' => null,
            ],
            'number' => [
                'title' => __('Number (Season)'),
                'type' => 'range',
                'options' => FilterOptions::EPISODE_COUNTS,
                'selected' => null,
            ],
            'number_total' => [
                'title' => __('Number (Series)'),
                'type' => 'range',
                'options' => FilterOptions::EPISODE_COUNTS,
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
        $episode = $this->toArray();
        unset($episode['media']);
        $episode['letter'] = str_index($this->title);
        $episode['filler_kind'] = $this->filler_kind?->value;
        $episode['media_stat'] = $this->mediaStat?->toSearchableArray();
        $episode['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $episode['started_at'] = $this->started_at?->timestamp;
        $episode['ended_at'] = $this->ended_at?->timestamp;
        $episode['created_at'] = $this->created_at?->timestamp;
        $episode['updated_at'] = $this->updated_at?->timestamp;

        if (empty($episode['rank_total'])) {
            unset($episode['rank_total']);
        }

        return $episode;
    }

    /**
     * The search for other episodes with a similar title.
     *
     * @return ScoutBuilder
     */
    public function searchSimilar(): ScoutBuilder
    {
        $isGuest = auth()->guest();
        $tvRating = request()->tvRating();

        if ($isGuest && ($tvRating <= 0 || $tvRating > TvRating::R15)) {
            $tvRating = TvRating::R15;
        }

        return static::search(trim(mb_substr($this->title, 0, 20)))
            ->whereNotIn('id', array_filter([$this->id, $this->next_episode_id]))
            ->when($tvRating > 0, fn (ScoutBuilder $search) => $search->where('tv_rating_id', ['<=', $tvRating]))
            ->when($isGuest, fn (ScoutBuilder $search) => $search->where('is_nsfw', false))
            ->take(10);
    }

    /**
     * Returns the anime the episode belongs to.
     *
     * @return HasOneThrough
     */
    public function anime(): HasOneThrough
    {
        return $this->hasOneThrough(Anime::class, Season::class, 'id', 'id', 'season_id', 'anime_id')
            ->withoutGlobalScopes();
    }

    /**
     * Get the ISO 639-1 language the episode was originally made in.
     *
     * @return string|null
     */
    public function originLanguage(): ?string
    {
        return $this->anime?->originLanguage();
    }

    /**
     * Returns the season this episode belongs to.
     *
     * @return BelongsTo
     */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class)
            ->withoutGlobalScopes();
    }

    /**
     * Returns the next episode this episode belongs to.
     *
     * @return BelongsTo
     */
    public function nextEpisode(): BelongsTo
    {
        return $this->belongsTo(Episode::class)
            ->withoutGlobalScopes();
    }

    /**
     * Returns the previous episode this episode belongs to
     *
     * @return BelongsTo
     */
    public function previousEpisode(): BelongsTo
    {
        return $this->belongsTo(Episode::class)
            ->withoutGlobalScopes();
    }

    /**
     * Returns the episode's UserWatchedEpisode relations.
     *
     * @return HasMany
     */
    public function userWatchedEpisodes(): HasMany
    {
        return $this->hasMany(UserWatchedEpisode::class);
    }

    /**
     * Get the model's videos.
     *
     * @return MorphMany
     */
    public function videos(): MorphMany
    {
        return $this->morphMany(Video::class, 'videoable')
            ->orderBy('source');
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
        return Url::create(route('episodes.details', $this))
            ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at);
    }

    /**
     * The Schema.org type for this entity.
     *
     * @return string
     */
    public function schemaType(): string
    {
        return 'TVEpisode';
    }

    /**
     * The canonical URL for this entity.
     *
     * @return string
     */
    public function schemaUrl(): string
    {
        return route('episodes.details', $this);
    }

    /**
     * The prefix for the Schema.org keywords field.
     *
     * @return string
     */
    public function schemaKeywordsPrefix(): string
    {
        return 'anime,episode';
    }

    /**
     * The label for this entity in a breadcrumb chain.
     *
     * @return string
     */
    public function schemaBreadcrumbLabel(): string
    {
        return __('Episode :n', ['n' => $this->number_total]);
    }

    /**
     * The parent node in the breadcrumb chain.
     *
     * @return BreadcrumbNode
     */
    public function schemaBreadcrumbParent(): BreadcrumbNode
    {
        $anime = $this->anime;

        return new BreadcrumbNode(
            __('Season :n', ['n' => $this->season->number]),
            route('seasons.episodes', $this->season),
            new BreadcrumbNode(
                __('Seasons'),
                route('anime.seasons', $anime),
                new BreadcrumbNode(
                    $anime->title,
                    route('anime.details', $anime),
                    $anime->schemaBreadcrumbParent(),
                ),
            ),
        );
    }

    /**
     * The model whose attributes feed genre, contentRating, studios, and keywords.
     *
     * @return Model
     */
    protected function schemaSubject(): Model
    {
        return $this->anime;
    }

    /**
     * The hero image URL.
     *
     * @return string
     */
    protected function schemaImage(): string
    {
        return $this->getFirstMediaFullUrl(MediaCollection::Banner())
            ?? $this->season?->getFirstMediaFullUrl(MediaCollection::Poster())
            ?? asset('images/promotional/social_preview_icon_only.webp');
    }

    /**
     * The trailer embed URL.
     *
     * @return ?string
     */
    protected function schemaTrailerUrl(): ?string
    {
        return $this->videos->first()?->getUrl()
            ?? $this->anime?->videos->first()?->getUrl();
    }
}
