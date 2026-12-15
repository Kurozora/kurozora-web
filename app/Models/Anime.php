<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use App\Enums\ContributionRisk;
use App\Enums\DayOfWeek;
use App\Enums\LanguageSupportType;
use App\Enums\MediaCollection;
use App\Embeds\YouTubeEmbed;
use App\Enums\SeasonOfYear;
use App\Enums\SongType;
use App\Enums\VideoType;
use App\Enums\UserLibraryStatus;
use App\Scopes\TvRatingScope;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\Favorable;
use App\Traits\Model\HasMediaCasts;
use App\Traits\Model\HasMediaFranchises;
use App\Traits\Model\HasMediaGenres;
use App\Traits\Model\HasMediaLanguages;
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
use App\Support\EntryPresentation;
use App\Support\Media\ImageTransformingFileAdder;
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
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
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
        HasFactory,
        HasMediaCasts,
        HasMediaFranchises,
        HasMediaGenres,
        HasMediaLanguages,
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
    const array RELATED_TYPES = [Anime::class, Manga::class, Game::class];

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
        return $user->hasNotTracked($this)
            ? __('Please add ":x" to your library first.', ['x' => $this->title])
            : null;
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
     * Ge the anime's duration as a humanly readable string.
     *
     * @return string
     * @throws Exception
     */
    public function getDurationStringAttribute(): string
    {
        $runtime = $this->duration ?? 0;
        return CarbonInterval::seconds($runtime)->cascade()->forHumans();
    }

    /**
     * Get the anime's total runtime as a humanly readable string. (duration * episodes)
     *
     * @return string
     * @throws Exception
     */
    public function getDurationTotalStringAttribute(): string
    {
        if (empty($this->episode_count)) {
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
     * The languages of this Anime
     *
     * @return HasManyThrough
     */
    public function languages(): HasManyThrough
    {
        return $this->hasManyThrough(Language::class, AnimeTranslation::class, 'anime_id', 'code', 'id', 'locale');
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
                    ->whereRaw('COALESCE(' . self::TABLE_NAME . '.air_time, ?) >= ?', ['00:00:00', $startOfDay->format('H:i:s')]);
            })
                ->orWhere(function (Builder $query) use ($endOfDay) {
                    $query->where(self::TABLE_NAME . '.air_day', '=', $endOfDay->dayOfWeek)
                        ->whereRaw('COALESCE(' . self::TABLE_NAME . '.air_time, ?) < ?', ['00:00:00', $endOfDay->format('H:i:s')]);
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
     * The anime's adaptation source.
     *
     * @return BelongsTo
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class)->where('type', '=', 'anime');
    }

    /**
     * The anime's country of origin.
     *
     * @return BelongsTo
     */
    public function countryOfOrigin(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id', 'code');
    }

    /**
     * The anime's media type.
     *
     * @return BelongsTo
     */
    public function mediaType(): BelongsTo
    {
        return $this->belongsTo(MediaType::class);
    }

    /**
     * The anime's adaptation source.
     *
     * @return BelongsTo
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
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
            ->with(['genres', 'languages', 'mediaStat', 'mediaType', 'source', 'status', 'themes', 'translations', 'tvRating', 'countryOfOrigin']);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $anime = $this->toArray();
        unset($anime['media'], $anime['external_urls']);
        $anime['letter'] = str_index($this->original_title);
        $anime['languages'] = $this->languages
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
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
        [$withImages, $firstImage, $titleDetail] = EntryPresentation::callables();
        $studioID = ['integer', Rule::exists(Studio::TABLE_NAME, 'id')->whereNull('deleted_at')];
        $languageID = ['integer', Rule::exists(Language::TABLE_NAME, 'id')];
        $stagedImages = fn (string $collection) => fn (Anime $anime) => [
            'nullable',
            'array',
            'max:10',
            function (string $attribute, mixed $value, Closure $fail) use ($anime, $collection) {
                $uuids = array_filter(array_map(fn (mixed $entry) => is_array($entry) ? ($entry['uuid'] ?? null) : null, (array) $value), 'is_string');
                $knownCount = $anime->media()
                    ->whereIn('uuid', $uuids)
                    ->whereIn('collection_name', [$collection, ImageTransformingFileAdder::STAGED_PREFIX . $collection, ImageTransformingFileAdder::REMOVED_PREFIX . $collection])
                    ->count();

                if ($knownCount !== count((array) $value)) {
                    $fail(__('Upload the image again.'));
                }
            },
        ];
        $imageProperties = [
            'uuid' => ['required', 'string'],
            'background_color' => ['nullable', 'hex_color'],
            'text_color_1' => ['nullable', 'hex_color'],
            'text_color_2' => ['nullable', 'hex_color'],
            'text_color_3' => ['nullable', 'hex_color'],
            'text_color_4' => ['nullable', 'hex_color'],
            'width' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'height' => ['nullable', 'integer', 'min:1', 'max:20000'],
        ];
        $describeImages = fn (array $entries) => array_map(fn (array $entry) => [
            'text' => implode(' · ', array_filter([
                $entry['width'] !== null && $entry['height'] !== null ? $entry['width'] . '×' . $entry['height'] : null,
                $entry['background_color'] === null ? null : __('Background :x', ['x' => $entry['background_color']]),
            ])) ?: __('Image'),
            'detail' => null,
            'images' => [],
        ], $entries);

        return [
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('synonym_titles', __('Also Known As'), ContributionRisk::Low)
                ->help(__('Other names the anime is known by around the world.'))
                ->rules(['nullable', 'array', 'max:100'], ['string', 'max:280']),
            ContributionField::column('copyright', __('Copyright'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->rules(['required', 'string', 'max:280']),
            ContributionField::column('original_title', __('Original Title'), ContributionRisk::Medium)
                ->rules(['required', 'string', 'max:280']),
            ContributionField::column('media_type_id', __('Media Type'), ContributionRisk::Medium)
                ->namesFrom(MediaType::class)
                ->placeholders([1])
                ->rules(['required', 'integer', Rule::exists(MediaType::TABLE_NAME, 'id')->where('type', 'anime')]),
            ContributionField::column('source_id', __('Source'), ContributionRisk::Medium)
                ->namesFrom(Source::class)
                ->placeholders([1])
                ->rules(['required', 'integer', Rule::exists(Source::TABLE_NAME, 'id')]),
            ContributionField::column('status_id', __('Airing Status'), ContributionRisk::Medium)
                ->namesFrom(Status::class)
                ->rules(['required', 'integer', Rule::exists(Status::TABLE_NAME, 'id')->where('type', 'anime')]),
            ContributionField::column('country_id', __('Country of Origin'), ContributionRisk::Medium)
                ->namesFrom(Country::class, 'code')
                ->rules(['nullable', 'string', Rule::exists(Country::TABLE_NAME, 'code')]),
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
                ->help(__('The time it airs in Japan, in Japan Standard Time (JST).'))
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
            // A lower rating shows the anime to more accounts.
            ContributionField::column('tv_rating_id', __('TV Rating'), ContributionRisk::High)
                ->namesFrom(TvRating::class)
                ->placeholders([1])
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => $newValue === null || ($oldValue !== null && $newValue > $oldValue)
                    ? ContributionRisk::Medium
                    : ContributionRisk::High)
                ->rules(['required', 'integer', Rule::exists(TvRating::TABLE_NAME, 'id')]),
            ContributionField::column('is_nsfw', __('NSFW'), ContributionRisk::High)
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => $newValue
                    ? ContributionRisk::Medium
                    : ContributionRisk::High)
                ->help(__('Not suitable for viewers under the age of 18.'))
                ->rules(['required', 'boolean']),
            ContributionField::column('episode_count', __('Episode Count'), ContributionRisk::High)
                ->placeholders([0])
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
            // An NSFW genre or theme hides the anime from some accounts.
            ContributionField::relation('genres', __('Genres'), ContributionRisk::Medium, Genre::class, MediaGenre::class, 'genre_id', 'model')
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => Genre::withoutGlobalScopes()->whereKey((array) ($newValue ?? $oldValue))->where('is_nsfw', '=', true)->exists()
                    ? ContributionRisk::High
                    : ContributionRisk::Medium)
                ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Genre::TABLE_NAME, 'id')->whereNull('deleted_at')]),
            ContributionField::relation('themes', __('Themes'), ContributionRisk::Medium, Theme::class, MediaTheme::class, 'theme_id', 'model')
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => Theme::withoutGlobalScopes()->whereKey((array) ($newValue ?? $oldValue))->where('is_nsfw', '=', true)->exists()
                    ? ContributionRisk::High
                    : ContributionRisk::Medium)
                ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Theme::TABLE_NAME, 'id')->whereNull('deleted_at')]),
            // A new tag's name shows on the site as typed.
            ContributionField::relation('tags', __('Tags'), ContributionRisk::Medium, Tag::class, MediaTag::class, 'tag_id', 'taggable')
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => array_any((array) $newValue, fn (mixed $entry) => is_string($entry))
                    ? ContributionRisk::High
                    : ContributionRisk::Medium)
                ->help(__('Pick a tag, or type a new one to create it.'))
                ->rules(['nullable', 'array', 'max:100'], [
                    function (string $attribute, mixed $value, Closure $fail) {
                        if (is_int($value)) {
                            if (!Tag::whereKey($value)->exists()) {
                                $fail(__('This tag doesn’t exist anymore.'));
                            }
                        } else if (!is_string($value) || mb_strlen($value) > 50) {
                            $fail(__('A tag can be up to 50 characters long.'));
                        }
                    },
                ]),
            ContributionField::relation('studios', __('Studios'), ContributionRisk::Medium, Studio::class, MediaStudio::class, 'studio_id', 'model')
                ->pivotFlag('is_studio', MediaStudio::ROLE_FLAGS)
                ->help(__('The studios that animated it.'))
                ->rules(['nullable', 'array', 'max:30'], $studioID),
            ContributionField::relation('producers', __('Producers'), ContributionRisk::Medium, Studio::class, MediaStudio::class, 'studio_id', 'model')
                ->pivotFlag('is_producer', MediaStudio::ROLE_FLAGS)
                ->help(__('The companies that produced it, usually its sponsors.'))
                ->rules(['nullable', 'array', 'max:30'], $studioID),
            ContributionField::relation('licensors', __('Licensors'), ContributionRisk::Medium, Studio::class, MediaStudio::class, 'studio_id', 'model')
                ->pivotFlag('is_licensor', MediaStudio::ROLE_FLAGS)
                ->help(__('The companies that license it.'))
                ->rules(['nullable', 'array', 'max:30'], $studioID),
            ContributionField::relation('audio_languages', __('Audio Languages'), ContributionRisk::Medium, Language::class, MediaLanguage::class, 'language_id', 'model')
                ->pivotWhere(['type' => LanguageSupportType::Audio])
                ->help(__('The languages you can watch it in.'))
                ->rules(['nullable', 'array', 'max:30'], $languageID),
            ContributionField::relation('subtitle_languages', __('Subtitle Languages'), ContributionRisk::Medium, Language::class, MediaLanguage::class, 'language_id', 'model')
                ->pivotWhere(['type' => LanguageSupportType::Subtitles])
                ->help(__('The languages its subtitles come in.'))
                ->rules(['nullable', 'array', 'max:30'], $languageID),
            ContributionField::rows('relations', __('Related Titles'), ContributionRisk::Medium, MediaRelation::class, 'model', ['relation_id', 'related_type', 'related_id'])
                ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage, $titleDetail) {
                    $relationNames = Relation::whereKey(array_column($entries, 'relation_id'))->pluck('name', 'id');
                    $titles = [];

                    foreach (collect($entries)->groupBy('related_type') as $type => $group) {
                        if (in_array($type, self::RELATED_TYPES, true)) {
                            $titles[$type] = $type::withoutGlobalScopes()
                                ->with(['translation', ...$withImages(MediaCollection::Poster)])
                                ->whereKey($group->pluck('related_id'))
                                ->get()
                                ->keyBy(fn (Model $title) => $title->getKey());
                        }
                    }

                    return array_map(function (array $entry) use ($titles, $relationNames, $firstImage, $titleDetail) {
                        $title = ($titles[$entry['related_type']] ?? collect())->get($entry['related_id']);

                        return [
                            'text' => __(':x: :y', [
                                'x' => $relationNames[$entry['relation_id']] ?? __('Related'),
                                'y' => $title?->title ?? __('Unknown title'),
                            ]),
                            'detail' => $title === null ? null : $titleDetail($title),
                            'images' => [$firstImage($title, MediaCollection::Poster, 'anime_poster')],
                        ];
                    }, $entries);
                })
                ->rules(['nullable', 'array', 'max:100'], [
                    'relation_id' => ['required', 'integer', Rule::exists(Relation::TABLE_NAME, 'id')],
                    'related_type' => ['required', Rule::in(self::RELATED_TYPES)],
                    'related_id' => ['required', 'integer', 'min:1'],
                ]),
            ContributionField::rows('staff', __('Staff'), ContributionRisk::Medium, MediaStaff::class, 'model', ['person_id', 'staff_role_id'])
                ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                    $roleNames = StaffRole::whereKey(array_column($entries, 'staff_role_id'))->pluck('name', 'id');
                    $people = Person::withoutGlobalScopes()
                        ->with($withImages(MediaCollection::Profile))
                        ->whereKey(array_column($entries, 'person_id'))
                        ->get(['id', 'first_name', 'last_name', 'family_name', 'given_name'])
                        ->keyBy('id');

                    return array_map(function (array $entry) use ($people, $roleNames, $firstImage) {
                        $person = $people->get($entry['person_id']);

                        return [
                            'text' => __(':x: :y', [
                                'x' => $roleNames[$entry['staff_role_id']] ?? __('Staff'),
                                'y' => $person?->full_name ?: __('Unknown person'),
                            ]),
                            'detail' => trim($person?->family_name . $person?->given_name) ?: null,
                            'images' => [$firstImage($person, MediaCollection::Profile, 'person_poster')],
                        ];
                    }, $entries);
                })
                ->rules(['nullable', 'array', 'max:500'], [
                    'person_id' => ['required', 'integer', Rule::exists(Person::TABLE_NAME, 'id')->whereNull('deleted_at')],
                    'staff_role_id' => ['required', 'integer', Rule::exists(StaffRole::TABLE_NAME, 'id')],
                ]),
            ContributionField::rows('cast', __('Cast'), ContributionRisk::Medium, MediaCast::class, 'model', ['character_id', 'person_id', 'language_id', 'cast_role_id'])
                ->through(Casting::class, 'casting_id', ['character_id', 'person_id', 'language_id'])
                ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                    $characters = Character::withoutGlobalScopes()
                        ->with(['translation', ...$withImages(MediaCollection::Profile)])
                        ->whereKey(array_column($entries, 'character_id'))
                        ->get()
                        ->keyBy('id');
                    $people = Person::withoutGlobalScopes()
                        ->with($withImages(MediaCollection::Profile))
                        ->whereKey(array_filter(array_column($entries, 'person_id')))
                        ->get(['id', 'first_name', 'last_name'])
                        ->keyBy('id');
                    $languageNames = Language::whereKey(array_filter(array_column($entries, 'language_id')))->pluck('name', 'id');
                    $roleNames = CastRole::whereKey(array_column($entries, 'cast_role_id'))->pluck('name', 'id');

                    return array_map(function (array $entry) use ($characters, $people, $languageNames, $roleNames, $firstImage) {
                        $character = $characters->get($entry['character_id']);
                        $person = $people->get($entry['person_id']);

                        return [
                            'text' => __(':character: :person (:language), :role', [
                                'character' => $character?->name ?: __('Unknown character'),
                                'person' => $person?->full_name ?: __('No voice actor'),
                                'language' => $languageNames[$entry['language_id']] ?? __('Unknown language'),
                                'role' => $roleNames[$entry['cast_role_id']] ?? __('Cast'),
                            ]),
                            'detail' => null,
                            'images' => [
                                $firstImage($character, MediaCollection::Profile, 'person_poster'),
                                $firstImage($person, MediaCollection::Profile, 'person_poster'),
                            ],
                        ];
                    }, $entries);
                })
                ->rules(['nullable', 'array', 'max:200'], [
                    'character_id' => ['required', 'integer', Rule::exists(Character::TABLE_NAME, 'id')->whereNull('deleted_at')],
                    'person_id' => ['nullable', 'integer', Rule::exists(Person::TABLE_NAME, 'id')->whereNull('deleted_at')],
                    'language_id' => ['nullable', 'integer', Rule::exists(Language::TABLE_NAME, 'id')],
                    'cast_role_id' => ['required', 'integer', Rule::exists(CastRole::TABLE_NAME, 'id')],
                ]),
            ContributionField::rows('songs', __('Songs'), ContributionRisk::Medium, MediaSong::class, 'model', ['song_id', 'type'], ['position', 'episodes'])
                ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                    $songs = Song::withoutGlobalScopes()
                        ->with(['translation', ...$withImages(MediaCollection::Artwork)])
                        ->whereKey(array_column($entries, 'song_id'))
                        ->get()
                        ->keyBy('id');

                    return array_map(function (array $entry) use ($songs, $firstImage) {
                        $song = $songs->get($entry['song_id']);
                        $description = __(':type :position: :title', [
                            'type' => SongType::hasValue($entry['type']) ? SongType::getDescription($entry['type']) : __('Song'),
                            'position' => $entry['position'] ?? '',
                            'title' => $song?->title ?: __('Unknown song'),
                        ]);

                        return [
                            'text' => $entry['episodes'] === null ? $description : __(':x (Episodes :y)', ['x' => $description, 'y' => $entry['episodes']]),
                            'detail' => $song?->artist ?: null,
                            'images' => [$firstImage($song, MediaCollection::Artwork, 'music_album')],
                            'isSquare' => true,
                            'musicID' => $song?->am_id,
                        ];
                    }, $entries);
                })
                ->rules(['nullable', 'array', 'max:100'], [
                    'song_id' => ['required', 'integer', Rule::exists(Song::TABLE_NAME, 'id')->whereNull('deleted_at')],
                    'type' => ['required', 'integer', Rule::in(SongType::getValues())],
                    'position' => ['nullable', 'integer', 'min:1', 'max:1000'],
                    'episodes' => ['nullable', 'string', 'max:255'],
                ]),
            ContributionField::rows('videos', __('Videos'), ContributionRisk::High, Video::class, 'videoable', ['source', 'code'], ['type', 'language_id', 'is_sub', 'is_dub', 'order'])
                ->normalizeUsing(function (array $row) {
                    if (array_key_exists('url', $row)) {
                        $row['source'] = YouTubeEmbed::class;
                        $row['code'] = YouTubeEmbed::videoID((string) $row['url']) ?? $row['url'];
                    }

                    return $row;
                })
                ->describeRowsUsing(function (array $entries) {
                    $languageNames = Language::whereKey(array_filter(array_column($entries, 'language_id')))->pluck('name', 'id');

                    return array_map(fn (array $entry) => __(':type: :link (:language)', [
                        'type' => VideoType::hasValue($entry['type']) ? VideoType::getDescription($entry['type']) : __('Video'),
                        'link' => $entry['source'] === YouTubeEmbed::class ? 'youtube.com/watch?v=' . $entry['code'] : $entry['code'],
                        'language' => $languageNames[$entry['language_id']] ?? __('Unknown language'),
                    ]), $entries);
                })
                ->help(__('Paste a YouTube link.'))
                ->rules(['nullable', 'array', 'max:20'], [
                    'source' => ['required', Rule::in([YouTubeEmbed::class])],
                    'code' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{11}$/'],
                    'type' => ['required', 'integer', Rule::in(VideoType::getValues())],
                    'language_id' => ['nullable', 'integer', Rule::exists(Language::TABLE_NAME, 'id')],
                    'is_sub' => ['nullable', 'boolean'],
                    'is_dub' => ['nullable', 'boolean'],
                    'order' => ['nullable', 'integer', 'min:0', 'max:1000'],
                ]),
            ContributionField::images(MediaCollection::Poster, __('Posters'), ContributionRisk::High)
                ->describeRowsUsing($describeImages)
                ->rules($stagedImages(MediaCollection::Poster), $imageProperties),
            ContributionField::images(MediaCollection::Banner, __('Banners'), ContributionRisk::High)
                ->describeRowsUsing($describeImages)
                ->rules($stagedImages(MediaCollection::Banner), $imageProperties),
            ContributionField::images(MediaCollection::Logo, __('Logos'), ContributionRisk::High)
                ->describeRowsUsing($describeImages)
                ->rules($stagedImages(MediaCollection::Logo), $imageProperties),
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

        $filter = [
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
            'duration' => [
                'title' => __('Duration (seconds)'),
                'type' => 'duration',
                'selected' => null,
            ],
            'country_id' => [
                'title' => __('Country of Origin'),
                'type' => 'multiselect',
                'options' => [
                    'cn' => 'China',
                    'jp' => 'Japan',
                    'kr' => 'Korea',
                    'us' => 'United States',
                ],
                'selected' => null,
            ],
            'tv_rating_id' => [
                'title' => __('TV Rating'),
                'type' => 'multiselect',
                'options' => TvRating::where('id', '<=', $preferredTvRating)->pluck('name', 'id'),
                'selected' => null,
            ],
            'media_type_id' => [
                'title' => __('Media Type'),
                'type' => 'multiselect',
                'options' => MediaType::where('type', 'anime')->pluck('name', 'id'),
                'selected' => null,
            ],
            'source_id' => [
                'title' => __('Source'),
                'type' => 'multiselect',
                'options' => Source::all()->pluck('name', 'id'),
                'selected' => null,
            ],
            'status_id' => [
                'title' => __('Airing Status'),
                'type' => 'multiselect',
                'options' => Status::where('type', 'anime')->pluck('name', 'id'),
                'selected' => null,
            ],
            'genres:id' => [
                'title' => __('Genres'),
                'type' => 'multiselect',
                'options' => Genre::all()->sortBy('name')->pluck('name', 'id'),
                'selected' => null
            ],
            'themes:id' => [
                'title' => __('Themes'),
                'type' => 'multiselect',
                'options' => Theme::all()->sortBy('name')->pluck('name', 'id'),
                'selected' => null
            ],
            'air_time' => [
                'title' => __('Air Time'),
                'type' => 'time',
                'selected' => null,
            ],
            'air_day' => [
                'title' => __('Air Day'),
                'type' => 'multiselect',
                'options' => DayOfWeek::asSelectArray(),
                'selected' => null,
            ],
            'air_season' => [
                'title' => __('Air Season'),
                'type' => 'multiselect',
                'options' => SeasonOfYear::asSelectArray(),
                'selected' => null,
            ],
            'season_count' => [
                'title' => __('Season Count'),
                'type' => 'number',
                'selected' => null,
            ],
            'episode_count' => [
                'title' => __('Episode Count'),
                'type' => 'number',
                'selected' => null,
            ],
        ];

        if (auth()->check()) {
            $filter['library_status'] = [
                'title' => __('Library Status'),
                'type' => 'multiselect',
                'options' => UserLibraryStatus::asAnimeSelectArray(),
                'selected' => null,
            ];
        }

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

        return $filter;
    }
}
