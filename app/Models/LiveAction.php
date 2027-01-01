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
use App\Support\BreadcrumbNode;
use App\Support\ContributionField;
use App\Support\FilterOptions;
use App\Support\IndexedValues;
use App\Support\MediaContributionFields;
use App\Support\OrderOptions;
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
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasVideos;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\IcalendarGenerator\Components\Event;
use Spatie\IcalendarGenerator\Properties\TextProperty;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class LiveAction extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        Favorable,
        HasExploreCategoryItems,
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
        Remindable,
        Searchable,
        SearchFilterable,
        SoftDeletes,
        Trackable,
        TvRated {
            HasSlug::otherRecordExistsWithSlug as currentRecordExistsWithSlug;
        }

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // Table name
    const string TABLE_NAME = 'live_actions';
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
            'website_urls' => AsArrayObject::class,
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
            'media_type_id' => TitleType::LiveActionUnknown,
            'source_id' => Source::Unknown,
            'status_id' => Status::LiveActionToBeAnnounced,
            'tv_rating_id' => TvRating::NotRated,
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

        static::creating(function (LiveAction $liveAction) {
            if (!isset($liveAction->getAttributes()['air_season'])) {
                $liveAction->air_season = $liveAction->generateAiringSeason();
            }

            foreach (static::defaultLookups() as $column => $id) {
                $liveAction->{$column} ??= $id;
            }
        });

        static::saving(function (LiveAction $liveAction) {
            if ($liveAction->exists && !array_key_exists('tv_rating_id', $liveAction->getAttributes())) {
                return;
            }

            $liveAction->tv_rating_id ??= $liveAction->getOriginal('tv_rating_id') ?? TvRating::NotRated;
        });

        static::updated(function (LiveAction $liveAction) {
            if ($liveAction->wasChanged('slug') && $liveAction->getOriginal('slug') !== null) {
                PreviousSlug::recordChange($liveAction, $liveAction->getOriginal('slug'), $liveAction->slug);
            }
        });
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
     * Returns the reason the given user may not rate the live action.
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
     * Returns the reason the live action may not be rated, given whether the user tracks it.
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
        return (int) $this->media_type_id === TitleType::LiveActionMovie ? 'Movie' : 'TVSeries';
    }

    /**
     * The canonical URL for this entity.
     *
     * @return string
     */
    public function schemaUrl(): string
    {
        return route('live-action.details', $this);
    }

    /**
     * The prefix for the Schema.org keywords field.
     *
     * @return string
     */
    public function schemaKeywordsPrefix(): string
    {
        return 'live action';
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
        return new BreadcrumbNode(__('Live Action'), route('live-action.index'), BreadcrumbNode::home());
    }

    /**
     * The premiere date.
     *
     * @return ?CarbonInterface
     */
    protected function schemaDatePublished(): ?CarbonInterface
    {
        return $this->started_at;
    }

    /**
     * The season in which the live action aired.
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
     * Whether another live action uses the slug now or used it before.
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
     * Get the season in which the live action aired.
     *
     * @param int|null $value
     * @return SeasonOfYear|null
     */
    public function getAirSeasonAttribute(?int $value): ?SeasonOfYear
    {
        return is_null($value) ? null : SeasonOfYear::fromValue((int) $value);
    }

    /**
     * Set the season in which the live action airs.
     *
     * @param int|null $value
     * @return void
     */
    public function setAirSeasonAttribute(?int $value): void
    {
        $this->attributes['air_season'] = $value;
    }

    /**
     * The air day of the live action.
     *
     * @param int|null $value
     * @return DayOfWeek|null
     */
    public function getAirDayAttribute(?int $value): ?DayOfWeek
    {
        return isset($value) ? DayOfWeek::fromValue($value) : null;
    }

    /**
     * The upcoming premiere date in the user's timezone.
     *
     * @return null|Carbon
     */
    public function getBroadcastDateAttribute(): ?Carbon
    {
        if (empty($this->started_at)) {
            return null;
        }

        $now = Carbon::now();
        $horizon = $now->max($this->started_at)->copy()->addDays(8);

        return ($this->releaseDates($now, $horizon)[0] ?? null)?->inUserTimezone();
    }

    /**
     * The next release as a string, without a time when none is known.
     *
     * @return null|string
     */
    public function getBroadcastStringAttribute(): ?string
    {
        if ($broadcastDate = $this->broadcast_date) {
            if (empty($this->air_time)) {
                return $broadcastDate->translatedFormat('l');
            }

            return __(':day at :time', ['day' => $broadcastDate->translatedFormat('l'), 'time' => $broadcastDate->format('H:i T')]);
        }

        return null;
    }

    /**
     * The time from now until the premiere.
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
     * The moments the live action releases between the given moments.
     *
     * @param Carbon $from
     * @param Carbon $to
     *
     * @return Carbon[]
     */
    public function releaseDates(Carbon $from, Carbon $to): array
    {
        if (empty($this->started_at)) {
            return [];
        }

        $premiereDate = Carbon::parse($this->started_at->toDateString(), 'Asia/Tokyo')
            ->setTimeFromTimeString($this->air_time ?? '09:00');
        $lastWeek = $this->air_day !== null ? max(0, (int) $this->episode_count - 1) : 0;
        $releaseDates = [];

        for ($week = max(0, (int) floor($premiereDate->diffInWeeks($from))); $week <= $lastWeek; $week++) {
            $releaseDate = $premiereDate->copy()->addWeeks($week);
            $isPastFinale = $week > 0 && $this->ended_at !== null && $releaseDate->toDateString() > $this->ended_at->toDateString();

            if ($isPastFinale || $releaseDate->gt($to)) {
                break;
            }

            if ($releaseDate->gte($from)) {
                $releaseDates[] = $releaseDate;
            }
        }

        return $releaseDates;
    }

    /**
     * The calendar events of the releases between the given moments.
     *
     * @param Carbon $from
     * @param Carbon $to
     *
     * @return Event[]
     */
    public function calendarEvents(Carbon $from, Carbon $to): array
    {
        $appDomain = config('app.domain');

        return array_map(function (Carbon $releaseDate) use ($appDomain) {
            $event = Event::create($this->title)
                ->description($this->synopsis ?? '')
                ->organizer('reminder@' . $appDomain, config('app.name'))
                ->startsAt($releaseDate)
                ->endsAt($releaseDate->copy()->addSeconds($this->duration ?? 0))
                ->uniqueIdentifier('live-action-' . $this->id . '-' . $releaseDate->toDateString() . '@' . $appDomain)
                ->appendProperty(TextProperty::create('URL', $this->schemaUrl()));

            return empty($this->air_time) ? $event->fullDay() : $event;
        }, $this->releaseDates($from, $to));
    }

    /**
     * Whether the live action releases on the given day in Japan.
     *
     * @param string $date
     *
     * @return bool
     */
    public function isReleasedOn(string $date): bool
    {
        $day = Carbon::parse($date, 'Asia/Tokyo');

        return $this->releaseDates($day->copy()->startOfDay(), $day->copy()->endOfDay()) !== [];
    }

    /**
     * A summary of the live action's information.
     *
     * @return string
     */
    public function getInformationSummaryAttribute(): string
    {
        $informationSummary = $this->mediaType->name . ' · ' . $this->tvRating->name;

        if (!empty($this->episode_count)) {
            $informationSummary .= ' · ' . $this->episode_count . ' ' . trans_choice('{1} episode|episodes', $this->episode_count);
        }
        if (!empty($this->duration_string)) {
            $informationSummary .= ' · ' . $this->duration_string;
        }
        if (!empty($this->started_at)) {
            $informationSummary .= ' · ' . trim($this->air_season?->description . ' ' . $this->started_at->format('Y'));
        }

        return $informationSummary;
    }

    /**
     * Get the duration as a humanly readable string.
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
     * Get the total runtime as a humanly readable string.
     *
     * @return string
     * @throws Exception
     */
    public function getDurationTotalStringAttribute(): string
    {
        if (empty($this->duration)) {
            return '';
        }

        return CarbonInterval::seconds($this->duration_total)->cascade()->forHumans();
    }

    /**
     * Get the total runtime of every episode.
     *
     * @return int
     */
    public function getDurationTotalAttribute(): int
    {
        return $this->duration * max(1, (int) $this->episode_count);
    }

    /**
     * The languages the live action is translated into.
     *
     * @return Attribute
     */
    protected function translationLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->translations
            ->map(fn (LiveActionTranslation $translation) => $translation->language)
            ->filter()
            ->unique(fn (Language $language) => $language->value)
            ->values());
    }

    /**
     * The live action's adaptation source.
     *
     * @return Attribute
     */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => Source::coerce((int) $this->source_id));
    }

    /**
     * The live action's airing status.
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn () => ($status = Status::coerce((int) $this->status_id))?->type === 'live-action' ? $status : null);
    }

    /**
     * The live action's country of origin.
     *
     * @return Attribute
     */
    protected function countryOfOrigin(): Attribute
    {
        return Attribute::get(fn () => Country::coerce($this->country_id));
    }

    /**
     * The live action's media type.
     *
     * @return Attribute
     */
    protected function mediaType(): Attribute
    {
        return Attribute::get(fn () => ($type = TitleType::coerce((int) $this->media_type_id))?->type === 'live-action' ? $type : null);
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
        $liveAction = $this->toArray();
        unset($liveAction['media'], $liveAction['media_languages'], $liveAction['media_providers'], $liveAction['website_urls']);
        $liveAction['letter'] = str_index($this->original_title);
        $liveAction['audio_languages'] = $this->languageCodesSupporting(LanguageSupportType::Audio());
        $liveAction['subtitle_languages'] = $this->languageCodesSupporting(LanguageSupportType::Subtitles());
        $liveAction['languages'] = $this->translationLanguages
            ->map(fn (Language $language) => $language->toSearchableArray());
        $liveAction['media_stat'] = $this->mediaStat?->toSearchableArray();
        $liveAction['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $liveAction['country_of_origin'] = $this->countryOfOrigin?->toSearchableArray();
        $liveAction['tv_rating'] = $this->tvRating?->toSearchableArray();
        $liveAction['media_type'] = $this->mediaType?->toSearchableArray();
        $liveAction['source'] = $this->source?->toSearchableArray();
        $liveAction['status'] = $this->status?->toSearchableArray();
        $liveAction['genres'] = $this->genres
            ->map(fn (Genre $genre) => $genre->toSearchableArray());
        $liveAction['themes'] = $this->themes
            ->map(fn (Theme $theme) => $theme->toSearchableArray());
        $liveAction['air_time_minutes'] = minutes_past_midnight($this->air_time);
        $liveAction['started_at'] = $this->started_at?->timestamp;
        $liveAction['ended_at'] = $this->ended_at?->timestamp;
        $liveAction['created_at'] = $this->created_at?->timestamp;
        $liveAction['updated_at'] = $this->updated_at?->timestamp;
        $liveAction['title_sort'] = natural_sort_key($this->title);

        if (empty($liveAction['rank_total'])) {
            unset($liveAction['rank_total']);
        }

        return $liveAction;
    }

    /**
     * Eloquent builder scope that loads what the API resource reads.
     *
     * @param Builder   $query
     * @param User|null $user
     *
     * @return Builder
     */
    public function scopeWithResourceRelations(Builder $query, ?User $user): Builder
    {
        return $query->with(['genres', 'mediaLanguages', 'media', 'mediaStat', 'studios', 'themes', 'translation'])
            ->withDistinctCount('mediaLanguages as supported_languages_count', 'language_id')
            ->when($user, function (Builder $query, User $user) {
                $query->with([
                    'mediaRatings' => fn ($query) => $query->where('user_id', '=', $user->id),
                    'library' => fn ($query) => $query->where('user_id', '=', $user->id),
                ])
                    ->withExists([
                        'favoriters as isFavorited' => fn ($query) => $query->where('user_id', '=', $user->id),
                        'reminderers as isReminded' => fn ($query) => $query->where('user_id', '=', $user->id),
                    ]);
            });
    }

    /**
     * Eloquent builder scope that limits the query to titles with a trailer.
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
     * Eloquent builder scope that limits the query to the most popular titles.
     *
     * @param Builder $query
     * @param int $limit
     * @param int|null $status
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeMostPopular(Builder $query, int $limit = 10, ?int $status = Status::LiveActionCurrentlyAiring, bool $nsfwAllowed = false): Builder
    {
        if (!empty($status)) {
            $query->where(self::TABLE_NAME . '.status_id', $status);
        }

        return $this->allowingNSFW($query, $nsfwAllowed)
            ->leftJoin(MediaStat::TABLE_NAME, MediaStat::TABLE_NAME . '.model_id', '=', self::TABLE_NAME . '.id')
            ->where(MediaStat::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->orderBy(MediaStat::TABLE_NAME . '.in_progress_count', 'desc')
            ->orderBy(MediaStat::TABLE_NAME . '.rating_average', 'desc')
            ->limit($limit)
            ->select(self::TABLE_NAME . '.*');
    }

    /**
     * Eloquent builder scope that limits the query to upcoming titles.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeUpcoming(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->where(self::TABLE_NAME . '.started_at', '>=', yesterday())
            ->orderBy(self::TABLE_NAME . '.started_at')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to newly added titles.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyAdded(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->orderBy(self::TABLE_NAME . '.created_at', 'desc')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to recently updated titles.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyUpdated(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->orderBy(self::TABLE_NAME . '.updated_at', 'desc')
            ->where(self::TABLE_NAME . '.created_at', '<', today())
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to recently finished titles.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeRecentlyFinished(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->orderBy(self::TABLE_NAME . '.ended_at', 'desc')
            ->where(self::TABLE_NAME . '.ended_at', '<=', today()->subDay())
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
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->where(self::TABLE_NAME . '.air_season', '=', season_of_year(today()->addDays(3))->value)
            ->whereYear(self::TABLE_NAME . '.started_at', '=', today()->addDays(3)->year)
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to titles continuing since past seasons.
     *
     * @param Builder $query
     * @param int $limit
     * @param bool $nsfwAllowed
     * @return Builder
     */
    public function scopeOngoing(Builder $query, int $limit = 10, bool $nsfwAllowed = false): Builder
    {
        return $this->allowingNSFW($query, $nsfwAllowed)
            ->where(self::TABLE_NAME . '.air_season', '!=', season_of_year()->value)
            ->where(self::TABLE_NAME . '.started_at', '<=', now())
            ->where(self::TABLE_NAME . '.status_id', '=', Status::LiveActionCurrentlyAiring)
            ->orderBy(self::TABLE_NAME . '.started_at', 'desc')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to titles releasing on the given days.
     *
     * @param Builder $query
     * @param string[] $dates
     * @return Builder
     */
    public function scopeWithSchedule(Builder $query, array $dates): Builder
    {
        $startedAt = self::TABLE_NAME . '.started_at';

        return $query->where(function (Builder $query) use ($dates, $startedAt) {
            $query->whereIn($startedAt, $dates);

            foreach ($dates as $date) {
                $query->orWhere(function (Builder $query) use ($date, $startedAt) {
                    $query->whereNotNull(self::TABLE_NAME . '.air_day')
                        ->where($startedAt, '<', $date)
                        ->where(function (Builder $query) use ($date) {
                            $query->whereNull(self::TABLE_NAME . '.ended_at')
                                ->orWhere(self::TABLE_NAME . '.ended_at', '>=', $date);
                        })
                        ->whereRaw('MOD(DATEDIFF(?, ' . $startedAt . '), 7) = 0', [$date])
                        ->whereRaw('DATEDIFF(?, ' . $startedAt . ') < ' . self::TABLE_NAME . '.episode_count * 7', [$date]);
                });
            }
        })
            ->orderBy(self::TABLE_NAME . '.air_time')
            ->orderBy(self::TABLE_NAME . '.original_title');
    }

    /**
     * Leaves adult titles out unless they're allowed.
     *
     * @param Builder $query
     * @param bool    $nsfwAllowed
     *
     * @return Builder
     */
    private function allowingNSFW(Builder $query, bool $nsfwAllowed): Builder
    {
        return $nsfwAllowed ? $query : $query->where(self::TABLE_NAME . '.is_nsfw', false);
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create($this->schemaUrl())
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
        return [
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
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $uniqueIntegerID = fn (string $column) => fn (LiveAction $liveAction) => ['nullable', 'integer', 'min:1', 'max:2147483647', Rule::unique(self::TABLE_NAME, $column)->ignore($liveAction->id)];

        return [
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('synonym_titles', __('Also Known As'), ContributionRisk::Low)
                ->help(__('Other names the live action is known by around the world.'))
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
                ->placeholders([TitleType::LiveActionUnknown])
                ->help(__('The general type of the live action, like TV or Movie.'))
                ->rules(['required', 'integer', Rule::in(array_keys(TitleType::names('live-action')))]),
            ContributionField::column('source_id', __('Source'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Source::hasValue($value, false) ? Source::getName($value) : null)
                ->placeholders([Source::Unknown])
                ->help(__('What it’s adapted from, like Manga, Game or Original.'))
                ->rules(['required', 'integer', Rule::in(Source::getValues())]),
            ContributionField::column('status_id', __('Airing Status'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Status::hasValue($value, false) ? Status::getName($value) : null)
                ->placeholders([Status::LiveActionToBeAnnounced])
                ->rules(['required', 'integer', Rule::in(array_keys(Status::names('live-action')))]),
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
                ->help(__('The day of the week it airs in its country of origin.'))
                ->rules(['nullable', 'integer', Rule::in(DayOfWeek::getValues())]),
            ContributionField::column('air_time', __('Air Time'), ContributionRisk::Medium)
                ->normalizeUsing(fn (mixed $value) => preg_match('/^(\d{1,2}):(\d{2})$/', $value, $matches)
                    ? sprintf('%02d:%s:00', $matches[1], $matches[2])
                    : $value)
                ->help(__('The time it airs, in Japan Standard Time (JST).'))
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
                ->help(__('The date it first aired or premiered.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ContributionField::column('ended_at', __('Last Aired'), ContributionRisk::Medium)
                ->help(__('The date it last aired.'))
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
                ->rules(fn (LiveAction $liveAction) => [
                    'required',
                    'string',
                    'max:280',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($liveAction->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($liveAction) {
                        if (PreviousSlug::isTakenByAnother($liveAction, (string) $value)) {
                            $fail(__('Another live action used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('website_urls', __('External Links'), ContributionRisk::High)
                ->help(__('Official websites and accounts, and pages about the live action on other websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('video_url', __('Video URL'), ContributionRisk::High)
                ->help(__('A link to the trailer.'))
                ->rules(['nullable', 'url:http,https', 'max:255']),
            ContributionField::column('imdb_id', __(':x ID', ['x' => 'IMDb']), ContributionRisk::High)
                ->help(__('The letters tt followed by numbers.'))
                ->rules(fn (LiveAction $liveAction) => ['nullable', 'string', 'regex:/^tt\d+$/', 'max:255', Rule::unique(self::TABLE_NAME, 'imdb_id')->ignore($liveAction->id)]),
            ContributionField::column('tmdb_movie_id', __(':x ID', ['x' => 'TMDB Movie']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->rules($uniqueIntegerID('tmdb_movie_id')),
            ContributionField::column('tmdb_tv_id', __(':x ID', ['x' => 'TMDB TV']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->rules($uniqueIntegerID('tmdb_tv_id')),
            ContributionField::column('wikidata_id', __(':x ID', ['x' => 'Wikidata']), ContributionRisk::High)
                ->help(__('The letter Q followed by numbers.'))
                ->rules(fn (LiveAction $liveAction) => ['nullable', 'string', 'regex:/^Q\d+$/', 'max:255', Rule::unique(self::TABLE_NAME, 'wikidata_id')->ignore($liveAction->id)]),
            MediaContributionFields::genres(),
            MediaContributionFields::themes(),
            MediaContributionFields::tags(),
            MediaContributionFields::studios('studios', __('Studios'), 'is_studio', __('The studios that made it.')),
            MediaContributionFields::studios('producers', __('Producers'), 'is_producer', __('The companies that produced it, usually its sponsors.')),
            MediaContributionFields::studios('licensors', __('Licensors'), 'is_licensor', __('The companies that license it.')),
            MediaContributionFields::studios('publishers', __('Publishers'), 'is_publisher', __('The companies that publish it.')),
            MediaContributionFields::languages('audio_languages', __('Audio Languages'), LanguageSupportType::Audio, __('The languages you can watch it in.')),
            MediaContributionFields::languages('subtitle_languages', __('Subtitle Languages'), LanguageSupportType::Subtitles, __('The languages its subtitles come in.')),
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
                'options' => FilterOptions::indexed(TitleType::names('live-action'), $indexedValues['media_type_id']),
                'selected' => null,
            ],
            'status_id' => [
                'title' => __('Status'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Status::names('live-action'), $indexedValues['status_id']),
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

        return $filter + [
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
            'episode_count' => [
                'title' => __('Episodes'),
                'type' => 'range',
                'options' => FilterOptions::EPISODE_COUNTS,
                'selected' => null,
            ],
        ];
    }
}
