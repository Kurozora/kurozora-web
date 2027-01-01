<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\Language;
use App\Enums\LanguageSupportType;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Enums\UserLibraryStatus;
use App\Scopes\TvRatingScope;
use App\Support\FilterOptions;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\Favorable;
use App\Traits\Model\HasExploreCategoryItems;
use App\Traits\Model\HasMediaCasts;
use App\Traits\Model\HasMediaFranchises;
use App\Traits\Model\HasMediaGenres;
use App\Traits\Model\HasMediaLanguages;
use App\Traits\Model\HasMediaProviders;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaRelations;
use App\Traits\Model\HasMediaSongs;
use App\Traits\Model\HasMediaStaff;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasMediaStudios;
use App\Traits\Model\HasMediaTags;
use App\Traits\Model\HasMediaThemes;
use App\Traits\Model\HasParentalGuideStat;
use App\Traits\Model\HasSchemaOrg;
use App\Traits\Model\HasSlug;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasVideos;
use App\Traits\Model\HasTranslations;
use App\Support\BreadcrumbNode;
use App\Support\ContributionField;
use App\Support\IndexedValues;
use App\Support\MediaContributionFields;
use App\Support\OrderOptions;
use App\Support\SoftDeleteCascade;
use App\Traits\Model\HasViews;
use App\Traits\Model\Ignored;
use App\Traits\Model\MediaRelated;
use App\Traits\Model\Noteable;
use App\Traits\Model\RedirectsPreviousSlugs;
use App\Traits\Model\Remindable;
use App\Traits\Model\Trackable;
use App\Traits\Model\TvRated;
use App\Traits\SearchFilterable;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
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

class Anime extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        Favorable,
        Remindable,
        HasExploreCategoryItems,
        HasFactory,
        HasMediaCasts,
        HasMediaFranchises,
        HasMediaGenres,
        HasMediaLanguages,
        HasMediaProviders,
        HasMediaRatings,
        HasMediaRelations,
        HasMediaSongs,
        HasMediaStaff,
        HasMediaStat,
        HasMediaStudios,
        HasMediaTags,
        HasMediaThemes,
        HasParentalGuideStat,
        HasSchemaOrg,
        HasSlug,
        HasTranslations,
        HasTvRatedRelations,
        HasVideos,
        HasViews,
        Ignored,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        MediaRelated,
        Noteable,
        RedirectsPreviousSlugs,
        Searchable,
        SearchFilterable,
        SoftDeletes,
        Trackable,
        TvRated {
            HasSlug::otherRecordExistsWithSlug as currentRecordExistsWithSlug;
        }

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    /**
     * The kinds of titles an anime can be related to.
     *
     * @var string[]
     */
    const array RELATED_TYPES = [Anime::class, Manga::class, Game::class, LiveAction::class];

    // Table name
    const string TABLE_NAME = 'animes';
    protected $table = self::TABLE_NAME;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'title',
        'synopsis',
        'tagline',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'synonym_titles' => AsArrayObject::class,
            'external_urls' => AsArrayObject::class,
            'is_nsfw' => 'bool',
            'started_at' => 'date',
            'ended_at' => 'date',
        ];
    }

    /**
     * The lookup ids a bare bones entry falls back to.
     *
     * @return int[]
     */
    public static function defaultLookups(): array
    {
        return [
            'media_type_id' => 1,
            'source_id' => 1,
            'status_id' => 1,
            'tv_rating_id' => 1,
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

        static::creating(function (Anime $anime) {
            if (!isset($anime->getAttributes()['air_season'])) {
                $anime->air_season = $anime->generateAiringSeason();
            }

            foreach (static::defaultLookups() as $column => $id) {
                $anime->{$column} ??= $id;
            }
        });

        static::saving(function (Anime $anime) {
            if ($anime->exists && !array_key_exists('tv_rating_id', $anime->getAttributes())) {
                return;
            }

            $anime->tv_rating_id ??= $anime->getOriginal('tv_rating_id') ?? 1;
        });

        SoftDeleteCascade::register(static::class, fn (Anime $anime) => Season::withoutGlobalScopes()
            ->where('anime_id', '=', $anime->id));
        SoftDeleteCascade::register(static::class, fn (Anime $anime) => Episode::withoutGlobalScopes()
            ->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $anime->id)->select('id')));
    }

    /**
     * Minimum ratings required to calculate average
     *
     * @return int
     */
    public static function minimumRatingsRequired(): int
    {
        return 999999999;
    }

    /**
     * Returns the reason the given user may not rate the anime.
     *
     * @param User $user
     *
     * @return null|string
     */
    public function ratingRestrictionFor(User $user): ?string
    {
        return $this->ratingRestriction(isTracking: $user->hasTracked($this));
    }

    /**
     * Returns the reason the anime may not be rated, given whether the user tracks it.
     *
     * @param bool $isTracking
     *
     * @return null|string
     */
    public function ratingRestriction(bool $isTracking): ?string
    {
        return $isTracking
            ? null
            : __('Please add ":x" to your library first.', ['x' => $this->title]);
    }

    /**
     * The Schema.org type for this entity.
     *
     * @return string
     */
    public function schemaType(): string
    {
        return 'TVSeries';
    }

    /**
     * The canonical URL for this entity.
     *
     * @return string
     */
    public function schemaUrl(): string
    {
        return route('anime.details', $this);
    }

    /**
     * The prefix for the Schema.org keywords field.
     *
     * @return string
     */
    public function schemaKeywordsPrefix(): string
    {
        return 'anime';
    }

    /**
     * The label for this entity in a breadcrumb chain.
     *
     * @return string
     */
    public function schemaBreadcrumbLabel(): string
    {
        return $this->title;
    }

    /**
     * The parent node in the breadcrumb chain.
     *
     * @return BreadcrumbNode
     */
    public function schemaBreadcrumbParent(): BreadcrumbNode
    {
        return new BreadcrumbNode(
            __('Anime'),
            route('anime.index'),
            BreadcrumbNode::home(),
        );
    }

    /**
     * The next episode to air.
     *
     * @return ?array
     */
    protected function schemaEpisode(): ?array
    {
        if ($nextEpisode = $this->nextEpisode) {
            return [
                '@type' => 'TVEpisode',
                'url' => route('episodes.details', $nextEpisode),
                'name' => $nextEpisode->title,
                'episodeNumber' => $nextEpisode->number_total,
                'releasedEvent' => [
                    '@type' => 'BroadcastEvent',
                    'startDate' => $nextEpisode->started_at->toIso8601String(),
                ],
            ];
        }

        if (empty($this->latestAiredEpisode) && ($premiereDate = $this->broadcast_date)) {
            return [
                '@type' => 'TVEpisode',
                'episodeNumber' => 1,
                'releasedEvent' => [
                    '@type' => 'BroadcastEvent',
                    'startDate' => $premiereDate->toIso8601String(),
                ],
            ];
        }

        return null;
    }

    /**
     * The season in which the anime aired.
     *
     * @return ?int
     */
    public function generateAiringSeason(): ?int
    {
        $startedAt = $this->started_at;

        if (empty($startedAt)) {
            return null;
        }

        return season_of_year($startedAt)->value;
    }

    /**
     * The day on which the anime airs in Japan.
     *
     * @return ?int
     */
    public function generateAirDay(): ?int
    {
        $episode = $this->nextEpisode ?? $this->recentlyAiredEpisode();

        return $episode?->started_at->copy()->setTimezone('Asia/Tokyo')->dayOfWeek;
    }

    /**
     * The anime's latest aired episode when it aired within the last four weeks.
     *
     * @return ?Episode
     */
    private function recentlyAiredEpisode(): ?Episode
    {
        $latestAiredEpisode = $this->latestAiredEpisode;

        return $latestAiredEpisode?->started_at->gte(now()->subWeeks(4)) ? $latestAiredEpisode : null;
    }

    /**
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('original_title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Whether another anime uses the slug now or used it before.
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
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Poster);
        $this->addMediaCollection(MediaCollection::Banner);
        $this->addMediaCollection(MediaCollection::Logo);
    }

    /**
     * Get the season in which the anime aired.
     *
     * @param int|null $value
     * @return SeasonOfYear|null
     */
    public function getAirSeasonAttribute(?int $value): ?SeasonOfYear
    {
        if (is_null($value)) {
            return null;
        }

        // Air season is sometimes seen as a string.
        return SeasonOfYear::fromValue((int) $value);
    }

    /**
     * Set the season in which the anime airs.
     *
     * @param int|null $value
     * @return void
     */
    public function setAirSeasonAttribute(?int $value): void
    {
        $this->attributes['air_season'] = $value;
    }

    /**
     * The air day of the show.
     *
     * @param int|null $value
     * @return DayOfWeek|null
     */
    public function getAirDayAttribute(?int $value): ?DayOfWeek
    {
        return isset($value) ? DayOfWeek::fromValue($value) : null;
    }

    /**
     * The air day of the anime in the user's timezone.
     *
     * @return DayOfWeek|null
     */
    public function getLocalAirDayAttribute(): ?DayOfWeek
    {
        $airDay = $this->air_day?->value;

        if (is_null($airDay)) {
            return null;
        }

        $airDate = now('Asia/Tokyo')
            ->startOfWeek(CarbonInterface::SUNDAY)
            ->addDays($airDay)
            ->setTimeFromTimeString($this->air_time ?? '09:00');

        return DayOfWeek::fromValue($airDate->inUserTimezone()->dayOfWeek);
    }

    /**
     * The broadcast date object of the anime.
     *
     * @return null|Carbon
     */
    public function getBroadcastDateAttribute(): ?Carbon
    {
        if ($nextEpisode = $this->nextEpisode) {
            return $nextEpisode->started_at->copy()->inUserTimezone();
        }

        if ($this->started_at) {
            $premiereDate = Carbon::parse($this->started_at->toDateString(), 'Asia/Tokyo')
                ->setTimeFromTimeString($this->air_time ?? '09:00');

            if ($premiereDate->isFuture()) {
                return $premiereDate->inUserTimezone();
            }
        }

        if ($this->status_id !== 3) {
            return null;
        }

        if ($recentlyAiredEpisode = $this->recentlyAiredEpisode()) {
            $latestAiredAt = $recentlyAiredEpisode->started_at->copy();

            return $latestAiredAt->addWeeks((int) floor($latestAiredAt->diffInWeeks()) + 1)
                ->inUserTimezone();
        }

        $airDay = $this->air_day?->value;

        if (is_null($airDay)) {
            return null;
        }

        $broadcastDate = now('Asia/Tokyo')
            ->setTimeFromTimeString($this->air_time ?? '09:00');

        if ($broadcastDate->dayOfWeek !== $airDay || $broadcastDate->isPast()) {
            $broadcastDate = now('Asia/Tokyo')
                ->next($airDay)
                ->setTimeFromTimeString($this->air_time ?? '09:00');
        }

        return $broadcastDate->inUserTimezone();
    }

    /**
     * The broadcast date and time of the anime as a string.
     *
     * @return null|string
     */
    public function getBroadcastStringAttribute(): ?string
    {
        if ($broadcastDate = $this->broadcast_date) {
            return __(':day at :time', ['day' => $broadcastDate->translatedFormat('l'), 'time' => $broadcastDate->format('H:i T')]);
        }

        return null;
    }

    /**
     * The time from now until the broadcast.
     *
     * @return string
     */
    public function getTimeUntilBroadcastAttribute(): string
    {
        if ($broadcastDate = $this->broadcast_date) {
            return Carbon::now()->inUserTimezone()
                ->until($broadcastDate, CarbonInterface::DIFF_RELATIVE_TO_NOW, true, 3);
        }

        return '';
    }

    /**
     * A summary of the anime's information.
     *
     * Example: 'TV · TV-MA · 25eps · 25min · 2016'
     *
     * @return string
     */
    public function getInformationSummaryAttribute(): string
    {
        $informationSummary = $this->mediaType->name . ' · ' . $this->tvRating->name;
        $episodesCount = $this->episode_count ?? null;
        $duration = $this->duration_string;
        $startedAtYear = $this->started_at;
        $airSeason = $this->air_season?->description;

        if (!empty($episodesCount)) {
            $informationSummary .= ' · ' . $episodesCount . ' ' . trans_choice('{1} episode|episodes', $episodesCount);
        }
        if (!empty($duration)) {
            $informationSummary .= ' · ' . $duration;
        }
        if (!empty($startedAtYear)) {
            $informationSummary .= ' · ' . trim($airSeason . ' ' . $startedAtYear->format('Y'));
        }

        return $informationSummary;
    }

    /**
     * Get the anime's duration as a humanly readable string, empty when unknown.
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
     * Get the anime's total runtime as a humanly readable string. (duration * episodes)
     *
     * @return string
     * @throws Exception
     */
    public function getDurationTotalStringAttribute(): string
    {
        if (empty($this->duration) || empty($this->episode_count)) {
            return $this->duration_string;
        }

        return CarbonInterval::seconds($this->duration * $this->episode_count)->cascade()->forHumans();
    }

    /**
     * Get the anime's total runtime. (duration * episodes)
     *
     * @return int
     */
    public function getDurationTotalAttribute(): int
    {
        if (empty($this->episode_count)) {
            return $this->duration;
        }

        return $this->duration * $this->episode_count;
    }

    /**
     * Returns all episodes across all seasons in a flat list.
     *
     * @return HasManyThrough
     */
    public function episodes(): HasManyThrough
    {
        return $this->hasManyThrough(Episode::class, Season::class, 'anime_id', 'season_id')
            ->withoutGlobalScopes();
    }

    /**
     * The anime's next episode to air.
     *
     * @return HasOneThrough
     */
    public function nextEpisode(): HasOneThrough
    {
        return $this->hasOneThrough(Episode::class, Season::class, 'anime_id', 'season_id')
            ->withoutGlobalScope(TvRatingScope::class)
            ->ofMany(['started_at' => 'min', 'id' => 'min'], function (Builder $query) {
                $query->where(Episode::TABLE_NAME . '.started_at', '>', now());
            });
    }

    /**
     * The anime's most recently aired episode.
     *
     * @return HasOneThrough
     */
    public function latestAiredEpisode(): HasOneThrough
    {
        return $this->hasOneThrough(Episode::class, Season::class, 'anime_id', 'season_id')
            ->withoutGlobalScope(TvRatingScope::class)
            ->ofMany(['started_at' => 'max', 'id' => 'max'], function (Builder $query) {
                $query->where(Episode::TABLE_NAME . '.started_at', '<=', now());
            });
    }

    /**
     * Get the Anime's seasons
     *
     * @return HasMany
     */
    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class, 'anime_id')
            ->withoutGlobalScopes();
    }

    /**
     * The languages the anime is translated into.
     *
     * @return Attribute
     */
    protected function translationLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->translations
            ->map(fn (AnimeTranslation $translation) => $translation->language)
            ->filter()
            ->unique(fn (Language $language) => $language->value)
            ->values());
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
     * Eloquent builder scope that limits the query to shows with a trailer.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeWithTrailer(Builder $query): Builder
    {
        return $query->whereNotNull(self::TABLE_NAME . '.video_url')
            ->where(self::TABLE_NAME . '.video_url', '!=', '');
    }

    /**
     * Eloquent builder scope that limits the query to the most popular shows.
     *
     * @param Builder $query
     * @param int $limit
     * @param int|null $status
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeMostPopular(Builder $query, int $limit = 10, ?int $status = 3, bool $nsfwAllowed = false): Builder
    {
        // Get anime with certain airing status.
        if (!empty($status)) {
            $query->where(self::TABLE_NAME . '.status_id', $status);
        }

        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->where(self::TABLE_NAME . '.rank_total', '!=', 0)
            ->orderBy(self::TABLE_NAME . '.rank_total')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to upcoming shows.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeUpcoming(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->where(self::TABLE_NAME . '.started_at', '>=', yesterday())
            ->orderBy(self::TABLE_NAME . '.started_at')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to newly added shows.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyAdded(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->orderBy(self::TABLE_NAME . '.created_at', 'desc')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to recently updated shows.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyUpdated(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->orderBy(self::TABLE_NAME . '.updated_at', 'desc')
            ->where(self::TABLE_NAME . '.created_at', '<', today())
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to recently finished shows.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyFinished(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->orderBy(self::TABLE_NAME . '.ended_at', 'desc')
            ->where(self::TABLE_NAME . '.ended_at', '<=', today()->subDay())
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to shows continuing since past season(s).
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeOngoing(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->where(self::TABLE_NAME . '.air_season', '!=', season_of_year()->value)
            ->whereYear(self::TABLE_NAME . '.started_at', '!=', now()->year)
            ->where(self::TABLE_NAME . '.started_at', '<=', now())
            ->where(self::TABLE_NAME . '.status_id', '=', 3)
            ->orderBy(self::TABLE_NAME . '.started_at', 'desc')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to the current season.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeCurrentSeason(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        // If NSFW is not allowed then filter it out.
        if (!$nsfwAllowed) {
            $query->where(self::TABLE_NAME . '.is_nsfw', false);
        }

        return $query->where(self::TABLE_NAME . '.air_season', '=', season_of_year(today()->addDays(3))->value)
            ->whereYear(self::TABLE_NAME . '.started_at', '=', today()->addDays(3)->year)
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to anime airing on the user's current weekday.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeAiringOnCurrentWeekday(Builder $query): Builder
    {
        $startOfDay = now()->inUserTimezone()->startOfDay()->setTimezone('Asia/Tokyo');
        $endOfDay = $startOfDay->copy()->addDay();

        return $query->where(function (Builder $query) use ($startOfDay, $endOfDay) {
            $query->where(function (Builder $query) use ($startOfDay) {
                $query->where(self::TABLE_NAME . '.air_day', '=', $startOfDay->dayOfWeek)
                    ->whereRaw('COALESCE(' . self::TABLE_NAME . '.air_time, ?) >= ?', ['09:00:00', $startOfDay->format('H:i:s')]);
            })
                ->orWhere(function (Builder $query) use ($endOfDay) {
                    $query->where(self::TABLE_NAME . '.air_day', '=', $endOfDay->dayOfWeek)
                        ->whereRaw('COALESCE(' . self::TABLE_NAME . '.air_time, ?) < ?', ['09:00:00', $endOfDay->format('H:i:s')]);
                });
        });
    }

    /**
     * Eloquent builder scope that limits the query to anime with scheduled episodes.
     *
     * @param Builder $query
     * @param array   $dateRanges
     *
     * @return Builder
     */
    public static function scopeWithSchedule(Builder $query, array $dateRanges)
    {
        return $query->select(self::TABLE_NAME . '.*')
            ->join(Season::TABLE_NAME, 'animes.id', '=', Season::TABLE_NAME . '.anime_id')
            ->join(Episode::TABLE_NAME, 'seasons.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(function ($query) use ($dateRanges) {
                foreach ($dateRanges as $range) {
                    $query->orWhereBetween(Episode::TABLE_NAME . '.started_at', [$range['start'], $range['end']]);
                }
            })
            ->groupBy(self::TABLE_NAME . '.id') // standard grouping to remove duplicates
            ->orderBy(self::TABLE_NAME . '.air_time');
    }

    /**
     * The anime's airing status.
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn () => ($status = Status::coerce((int) $this->status_id))?->type === 'anime' ? $status : null);
    }

    /**
     * The anime's country of origin.
     *
     * @return Attribute
     */
    protected function countryOfOrigin(): Attribute
    {
        return Attribute::get(fn () => Country::coerce($this->country_id));
    }

    /**
     * The anime's media type.
     *
     * @return Attribute
     */
    protected function mediaType(): Attribute
    {
        return Attribute::get(fn () => TitleType::coerce((int) $this->media_type_id));
    }

    /**
     * The anime's adaptation source.
     *
     * @return Attribute
     */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => Source::coerce((int) $this->source_id));
    }

    /**
     * Get the model's videos in order.
     *
     * @return MorphMany
     */
    public function orderedVideos(): MorphMany
    {
        return $this->videos()
            ->orderBy('order', 'desc');
    }

    /**
     * Returns the Anime items in the user's library.
     *
     * @return BelongsToMany
     */
    function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, UserLibrary::class, 'trackable_id', 'user_id')
            ->using(UserLibrary::class)
            ->withTimestamps();
    }

    /**
     * Get the model's tags.
     *
     * @return HasManyThrough
     */
    public function tags(): HasManyThrough
    {
        return $this->hasManyThrough(Tag::class, MediaTag::class, 'taggable_id', 'id', 'id', 'tag_id')
            ->where('taggable_type', '=', self::class);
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
            ->with(['genres', 'mediaLanguages', 'mediaStat', 'themes', 'translations']);
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return EloquentCollection::make($models)->loadMissing(['genres', 'mediaLanguages', 'mediaStat', 'themes', 'translations']);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $anime = $this->toArray();
        unset($anime['media'], $anime['media_languages'], $anime['media_providers'], $anime['external_urls']);
        $anime['letter'] = str_index($this->original_title);
        $anime['audio_languages'] = $this->languageCodesSupporting(LanguageSupportType::Audio());
        $anime['subtitle_languages'] = $this->languageCodesSupporting(LanguageSupportType::Subtitles());
        $anime['languages'] = $this->translationLanguages
            ->map(fn (Language $language) => $language->toSearchableArray());
        $anime['media_stat'] = $this->mediaStat?->toSearchableArray();
        $anime['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $anime['country_of_origin'] = $this->countryOfOrigin?->toSearchableArray();
        $anime['tv_rating'] = $this->tvRating?->toSearchableArray();
        $anime['media_type'] = $this->mediaType?->toSearchableArray();
        $anime['source'] = $this->source?->toSearchableArray();
        $anime['status'] = $this->status?->toSearchableArray();
        $anime['genres'] = $this->genres
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
        $anime['themes'] = $this->themes
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
//        $anime['tags'] = $this->tags
//            ->map(function ($item) {
//                return $item->toSearchableArray();
//            });
        $anime['air_time_minutes'] = minutes_past_midnight($this->air_time);
        $anime['started_at'] = $this->started_at?->timestamp;
        $anime['ended_at'] = $this->ended_at?->timestamp;
        $anime['created_at'] = $this->created_at?->timestamp;
        $anime['updated_at'] = $this->updated_at?->timestamp;
        $anime['title_sort'] = natural_sort_key($this->title);

        if (empty($anime['rank_total'])) {
            unset($anime['rank_total']);
        }

        return $anime;
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('anime.details', $this))
            ->setChangeFrequency('daily')
            ->setLastModificationDate($this->updated_at);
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
            'view_count' => OrderOptions::amount(__('Views')),
            ...OrderOptions::dates(),
        ];

        return $order;
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $integerID = ['nullable', 'integer', 'min:1', 'max:2147483647'];
        $uniqueIntegerID = fn (string $column) => fn (Anime $anime) => [...$integerID, Rule::unique(self::TABLE_NAME, $column)->ignore($anime->id)];
        $textID = ['nullable', 'string', 'max:255'];
        $integerIDHelp = __('Numbers only.');

        return [
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('synonym_titles', __('Also Known As'), ContributionRisk::Low)
                ->help(__('Other names the anime is known by around the world.'))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:280']),
            ContributionField::column('copyright', __('Copyright'), ContributionRisk::Low)
                ->help(__('For example, © :year Kurozora.', ['year' => now()->year]))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->rules(['required', 'string', 'max:280']),
            ContributionField::column('original_title', __('Original Title'), ContributionRisk::Medium)
                ->help(__('The original title, romanized.'))
                ->rules(['required', 'string', 'max:280']),
            ContributionField::column('media_type_id', __('Media Type'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => TitleType::hasValue($value, false) ? TitleType::getName($value) : null)
                ->placeholders([1])
                ->help(__('The general type of the anime, like TV, Movie or Music.'))
                ->rules(['required', 'integer', Rule::in(array_keys(TitleType::names('anime')))]),
            ContributionField::column('source_id', __('Source'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Source::hasValue($value, false) ? Source::getName($value) : null)
                ->placeholders([1])
                ->help(__('What it’s adapted from, like Manga, Game or Original. Choose Unknown when there’s none, which is common for older anime.'))
                ->rules(['required', 'integer', Rule::in(Source::getValues())]),
            ContributionField::column('status_id', __('Airing Status'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Status::hasValue($value, false) ? Status::getName($value) : null)
                ->rules(['required', 'integer', Rule::in(array_keys(Status::names('anime')))]),
            ContributionField::column('country_id', __('Country of Origin'), ContributionRisk::Medium)
                ->namesFrom(Country::class)
                ->displayUsing(fn (mixed $value) => Country::hasValue($value) ? Country::getName($value) : null)
                ->help(__('Where it comes from, like Japan, Korea, China or the US.'))
                ->rules(['nullable', 'string', Rule::in(Country::getValues())]),
            ContributionField::column('duration', __('Duration'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing(fn (mixed $seconds) => is_numeric($seconds)
                    ? trans_choice(':count second|:count seconds', (int) $seconds)
                    : (string) $seconds)
                ->help(implode("\n", [
                    __('For series: the average runtime of one episode, in seconds.'),
                    __('For movies: the total runtime, in seconds.'),
                ]))
                ->rules(['required', 'integer', 'min:0', 'max:8388607']),
            ContributionField::column('air_day', __('Air Day'), ContributionRisk::Medium)
                ->namesFrom(DayOfWeek::class)
                ->help(__('The day of the week it airs in Japan.'))
                ->rules(['nullable', 'integer', Rule::in(DayOfWeek::getValues())]),
            ContributionField::column('air_time', __('Air Time'), ContributionRisk::Medium)
                ->normalizeUsing(fn (mixed $value) => preg_match('/^(\d{1,2}):(\d{2})$/', $value, $matches)
                    ? sprintf('%02d:%s:00', $matches[1], $matches[2])
                    : $value)
                ->placeholders(['09:00:00'])
                ->help(implode("\n", [
                    __('The time it airs in Japan, in Japan Standard Time (JST).'),
                    __('For example, 1:30 PM (13:30).'),
                ]))
                ->rules(['nullable', 'date_format:H:i:s']),
            ContributionField::column('air_season', __('Air Season'), ContributionRisk::Medium)
                ->namesFrom(SeasonOfYear::class)
                ->help(implode("\n", [
                    __('The season of the year it airs in.'),
                    __('Jan-Mar: Winter'),
                    __('Apr-Jun: Spring'),
                    __('Jul-Sep: Summer'),
                    __('Oct-Dec: Fall'),
                ]))
                ->rules(['nullable', 'integer', Rule::in(SeasonOfYear::getValues())]),
            ContributionField::column('started_at', __('First Aired'), ContributionRisk::Medium)
                ->help(__('The date it first aired in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ContributionField::column('ended_at', __('Last Aired'), ContributionRisk::Medium)
                ->help(__('The date it last aired in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ...ContributionField::audienceFields(),
            ContributionField::column('season_count', __('Season Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of seasons.'))
                ->rules(['required', 'integer', 'min:0', 'max:2147483647']),
            ContributionField::column('episode_count', __('Episode Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of episodes.'))
                ->rules(['required', 'integer', 'min:0', 'max:2147483647']),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Anime $anime) => [
                    'required',
                    'string',
                    'max:280',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($anime->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($anime) {
                        if (PreviousSlug::isTakenByAnother($anime, (string) $value)) {
                            $fail(__('Another anime used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('external_urls', __('External Links'), ContributionRisk::High)
                ->help(__('Official websites and accounts, and pages about the anime on other websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('video_url', __('Video URL'), ContributionRisk::High)
                ->help(__('A link to the trailer.'))
                ->rules(['nullable', 'url:http,https', 'max:255']),
            ContributionField::column('mal_id', __(':x ID', ['x' => 'MyAnimeList']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('mal_id')),
            ContributionField::column('anidb_id', __(':x ID', ['x' => 'AniDB']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('anidb_id')),
            ContributionField::column('anilist_id', __(':x ID', ['x' => 'AniList']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('anilist_id')),
            ContributionField::column('animeplanet_id', __(':x ID', ['x' => 'Anime-Planet']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('animeplanet_id')),
            ContributionField::column('animeplanet_slug', __(':x Slug', ['x' => 'Anime-Planet']), ContributionRisk::High)
                ->rules($textID),
            ContributionField::column('anisearch_id', __(':x ID', ['x' => 'aniSearch']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('filler_id', __(':x ID', ['x' => 'Anime Filler List']), ContributionRisk::High)
                ->rules($textID),
            ContributionField::column('imdb_id', __(':x ID', ['x' => 'IMDb']), ContributionRisk::High)
                ->rules($textID),
            ContributionField::column('kitsu_id', __(':x ID', ['x' => 'Kitsu']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('kitsu_id')),
            ContributionField::column('livechart_id', __(':x ID', ['x' => 'LiveChart']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('notify_id', __(':x ID', ['x' => 'Notify']), ContributionRisk::High)
                ->rules(fn (Anime $anime) => [...$textID, Rule::unique(self::TABLE_NAME, 'notify_id')->ignore($anime->id)]),
            ContributionField::column('syoboi_id', __(':x ID', ['x' => 'Syoboi Calendar']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('trakt_id', __(':x ID', ['x' => 'Trakt']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('tvdb_id', __(':x ID', ['x' => 'TheTVDB']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            MediaContributionFields::genres(),
            MediaContributionFields::themes(),
            MediaContributionFields::tags(),
            MediaContributionFields::studios('studios', __('Studios'), 'is_studio', __('The studios that animated it.')),
            MediaContributionFields::studios('producers', __('Producers'), 'is_producer', __('The companies that produced it, usually its sponsors.')),
            MediaContributionFields::studios('licensors', __('Licensors'), 'is_licensor', __('The companies that license it.')),
            MediaContributionFields::studios('publishers', __('Publishers'), 'is_publisher', __('The companies that publish it.')),
            MediaContributionFields::studios('developers', __('Developers'), 'is_developer', __('The companies that develop it.')),
            MediaContributionFields::languages('audio_languages', __('Audio Languages'), LanguageSupportType::Audio, __('The languages you can watch it in.')),
            MediaContributionFields::languages('subtitle_languages', __('Subtitle Languages'), LanguageSupportType::Subtitles, __('The languages its subtitles come in.')),
            MediaContributionFields::languages('interface_languages', __('Interface Languages'), LanguageSupportType::Interface, __('The languages of its menus.')),
            MediaContributionFields::languages('text_languages', __('Text Languages'), LanguageSupportType::Text, __('The languages its text comes in.')),
            MediaContributionFields::franchises(),
            MediaContributionFields::relatedTitles(),
            MediaContributionFields::staff(),
            MediaContributionFields::cast(),
            MediaContributionFields::songs(),
            MediaContributionFields::videos(),
            MediaContributionFields::watchLinks(),
            ContributionField::imageList(MediaCollection::Poster, __('Posters'), ContributionRisk::High),
            ContributionField::imageList(MediaCollection::Banner, __('Banners'), ContributionRisk::High),
            ContributionField::imageList(MediaCollection::Logo, __('Logos'), ContributionRisk::High),
            ContributionField::imageOrder(MediaCollection::Poster, __('Poster Order'), ContributionRisk::High)
                ->rules(['nullable', 'array', 'max:50'], ['string', 'uuid']),
            ContributionField::imageOrder(MediaCollection::Banner, __('Banner Order'), ContributionRisk::High)
                ->rules(['nullable', 'array', 'max:50'], ['string', 'uuid']),
            ContributionField::imageOrder(MediaCollection::Logo, __('Logo Order'), ContributionRisk::High)
                ->rules(['nullable', 'array', 'max:50'], ['string', 'uuid']),
        ];
    }

    /**
     * The filterable properties.
     *
     * @return array[]
     */
    public static function webSearchFilters(): array
    {
        return once(fn () => static::makeWebSearchFilters());
    }

    /**
     * Makes the filterable properties.
     *
     * @return array[]
     */
    protected static function makeWebSearchFilters(): array
    {
        $preferredTvRating = request()->tvRating();
        if ($preferredTvRating <= 0) {
            $preferredTvRating = 4;
        }

        $indexedValues = IndexedValues::offeredBy(self::class);
        $filter = [];

        if (auth()->check()) {
            $filter['library_status'] = [
                'title' => __('Library Status'),
                'type' => 'multiselect',
                'options' => UserLibraryStatus::asAnimeSelectArray(),
                'selected' => null,
            ];
        }

        $filter += [
            'media_type_id' => [
                'title' => __('Media Type'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => FilterOptions::indexed(TitleType::names('anime'), $indexedValues['media_type_id']),
                'selected' => null,
            ],
            'status_id' => [
                'title' => __('Status'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Status::names('anime'), $indexedValues['status_id']),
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
            ...FilterOptions::languageFilters([
                'audio_languages' => __('Audio'),
                'subtitle_languages' => __('Subtitles'),
            ], $indexedValues),
            'genres:id' => [
                'title' => __('Genres'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Genre::sortByName(Genre::all())->pluck('name', 'id')->all(), $indexedValues['genres.id']),
                'selected' => null
            ],
            'themes:id' => [
                'title' => __('Themes'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Theme::sortByName(Theme::all())->pluck('name', 'id')->all(), $indexedValues['themes.id']),
                'selected' => null
            ],
            'source_id' => [
                'title' => __('Source'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Source::names(), $indexedValues['source_id']),
                'selected' => null,
            ],
            'country_id' => [
                'title' => __('Country of Origin'),
                'type' => 'multiselect',
                'options' => FilterOptions::countries($indexedValues['country_id']),
                'selected' => null,
            ],
            'air_season' => [
                'title' => __('Air Season'),
                'type' => 'multiselect',
                'options' => SeasonOfYear::asSelectArray(),
                'selected' => null,
            ],
            'air_day' => [
                'title' => __('Air Day'),
                'type' => 'multiselect',
                'options' => DayOfWeek::asSelectArray(),
                'selected' => null,
            ],
            'air_time_part' => [
                'title' => __('Air Time'),
                'type' => 'multiselect',
                'options' => FilterOptions::dayParts(),
                'subtitles' => FilterOptions::dayPartHours(),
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
            'season_count' => [
                'title' => __('Seasons'),
                'type' => 'range',
                'options' => FilterOptions::SEASON_COUNTS,
                'selected' => null,
            ],
            'episode_count' => [
                'title' => __('Episodes'),
                'type' => 'range',
                'options' => FilterOptions::EPISODE_COUNTS,
                'selected' => null,
            ],
        ];

        return $filter;
    }
}
