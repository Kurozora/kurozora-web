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
use App\Traits\Model\HasMediaGameModes;
use App\Traits\Model\HasMediaGenres;
use App\Traits\Model\HasMediaLanguages;
use App\Traits\Model\HasMediaPlatforms;
use App\Traits\Model\HasMediaPlayerPerspectives;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaRelations;
use App\Traits\Model\HasMediaSongs;
use App\Traits\Model\HasMediaStaff;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasMediaStudios;
use App\Traits\Model\HasMediaTags;
use App\Traits\Model\HasMediaThemes;
use App\Traits\Model\HasMediaTools;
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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\SlugOptions;

class Game extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        Favorable,
        HasExploreCategoryItems,
        HasFactory,
        HasMediaCasts,
        HasMediaFranchises,
        HasMediaGameModes,
        HasMediaGenres,
        HasMediaLanguages,
        HasMediaPlatforms,
        HasMediaPlayerPerspectives,
        HasMediaRatings,
        HasMediaRelations,
        HasMediaSongs,
        HasMediaStaff,
        HasMediaStat,
        HasMediaStudios,
        HasMediaTags,
        HasMediaThemes,
        HasMediaTools,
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

    // Table name
    const string TABLE_NAME = 'games';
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
            'published_at' => 'date',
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
            'source_id' => 1,
            'status_id' => 12,
            'tv_rating_id' => 1,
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
        $seconds = ['required', 'integer', 'min:0', 'max:16777215'];
        $secondsDisplay = fn (mixed $seconds) => is_numeric($seconds)
            ? trans_choice(':count second|:count seconds', (int) $seconds)
            : (string) $seconds;

        return [
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('synonym_titles', __('Also Known As'), ContributionRisk::Low)
                ->help(__('Other names the game is known by around the world.'))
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
                ->help(__('The general type of the game, like DLC or Mod.'))
                ->rules(['required', 'integer', Rule::in(array_keys(TitleType::names('game')))]),
            ContributionField::column('source_id', __('Source'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Source::hasValue($value, false) ? Source::getName($value) : null)
                ->placeholders([1])
                ->help(__('What it’s adapted from, like Light Novel, Game or Original. Choose Unknown when there’s none, which is common for older games.'))
                ->rules(['required', 'integer', Rule::in(Source::getValues())]),
            ContributionField::column('status_id', __('Publishing Status'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Status::hasValue($value, false) ? Status::getName($value) : null)
                ->placeholders([12])
                ->rules(['required', 'integer', Rule::in(array_keys(Status::names('game')))]),
            ContributionField::column('country_id', __('Country of Origin'), ContributionRisk::Medium)
                ->namesFrom(Country::class)
                ->displayUsing(fn (mixed $value) => Country::hasValue($value) ? Country::getName($value) : null)
                ->help(__('Where it comes from, like Japan, Korea, China or the US.'))
                ->rules(['nullable', 'string', Rule::in(Country::getValues())]),
            ContributionField::column('duration', __('Time to Beat'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing($secondsDisplay)
                ->help(__('How long it takes to finish the main story, in seconds.'))
                ->rules($seconds),
            ContributionField::column('time_to_beat_hastily', __('Time to Beat Hastily'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing($secondsDisplay)
                ->help(__('How long it takes to finish while rushing, in seconds.'))
                ->rules($seconds),
            ContributionField::column('time_to_beat_completely', __('Time to Beat Completely'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing($secondsDisplay)
                ->help(__('How long it takes to finish everything, in seconds.'))
                ->rules($seconds),
            ContributionField::column('publication_day', __('Release Day'), ContributionRisk::Medium)
                ->namesFrom(DayOfWeek::class)
                ->help(__('The day of the week it released in Japan.'))
                ->rules(['nullable', 'integer', Rule::in(DayOfWeek::getValues())]),
            ContributionField::column('publication_season', __('Release Season'), ContributionRisk::Medium)
                ->namesFrom(SeasonOfYear::class)
                ->help(implode("\n", [
                    __('The season of the year it released in.'),
                    __('Jan-Mar: Winter'),
                    __('Apr-Jun: Spring'),
                    __('Jul-Sep: Summer'),
                    __('Oct-Dec: Fall'),
                ]))
                ->rules(['nullable', 'integer', Rule::in(SeasonOfYear::getValues())]),
            ContributionField::column('published_at', __('Release Date'), ContributionRisk::Medium)
                ->help(__('The date it first released.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ...ContributionField::audienceFields(),
            ContributionField::column('edition_count', __('Edition Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of editions.'))
                ->rules(['required', 'integer', 'min:0', 'max:2147483647']),
            ContributionField::column('parent_id', __('Edition Of'), ContributionRisk::High)
                ->displayUsing(fn (mixed $gameID) => is_numeric($gameID)
                    ? (Game::withoutGlobalScopes()->with('translation')->find($gameID)?->title ?? (string) $gameID)
                    : (string) $gameID)
                ->help(__('The game this is an edition of. Usually set when it’s a mod or DLC of another game.'))
                ->rules(fn (Game $game) => [
                    'nullable',
                    'integer',
                    Rule::exists(self::TABLE_NAME, 'id')->whereNull('deleted_at'),
                    function (string $attribute, mixed $value, Closure $fail) use ($game) {
                        $ancestorID = (int) $value;

                        for ($depth = 0; $ancestorID !== 0 && $depth < 20; $depth++) {
                            if ($ancestorID === $game->id) {
                                $fail(__('A game can’t be an edition of itself or of its own editions.'));
                                return;
                            }

                            $ancestorID = (int) Game::withoutGlobalScopes()->whereKey($ancestorID)->value('parent_id');
                        }
                    },
                ]),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Game $game) => [
                    'required',
                    'string',
                    'max:280',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($game->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($game) {
                        if (PreviousSlug::isTakenByAnother($game, (string) $value)) {
                            $fail(__('Another game used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('website_urls', __('External Links'), ContributionRisk::High)
                ->help(__('Official websites and accounts, and pages about the game on other websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
            ContributionField::column('video_url', __('Video URL'), ContributionRisk::High)
                ->help(__('A link to the trailer.'))
                ->rules(['nullable', 'url:http,https', 'max:255']),
            ContributionField::column('igdb_id', __(':x ID', ['x' => 'IGDB']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules(fn (Game $game) => [...$integerID, Rule::unique(self::TABLE_NAME, 'igdb_id')->ignore($game->id)]),
            ContributionField::column('igdb_slug', __(':x Slug', ['x' => 'IGDB']), ContributionRisk::High)
                ->rules(fn (Game $game) => ['nullable', 'string', 'max:255', Rule::unique(self::TABLE_NAME, 'igdb_slug')->ignore($game->id)]),
            ContributionField::column('vndb_id', __(':x ID', ['x' => 'VNDB']), ContributionRisk::High)
                ->help(__('The letter v followed by numbers.'))
                ->rules(fn (Game $game) => ['nullable', 'string', 'regex:/^v\d+$/', 'max:255', Rule::unique(self::TABLE_NAME, 'vndb_id')->ignore($game->id)]),
            MediaContributionFields::genres(),
            MediaContributionFields::themes(),
            MediaContributionFields::tags(),
            MediaContributionFields::studios('developers', __('Developers'), 'is_developer', __('The companies that make it.')),
            MediaContributionFields::studios('publishers', __('Publishers'), 'is_publisher', __('The companies that publish it.')),
            MediaContributionFields::studios('studios', __('Studios'), 'is_studio', __('The studios that make it.')),
            MediaContributionFields::studios('producers', __('Producers'), 'is_producer', __('The companies that produce it.')),
            MediaContributionFields::studios('licensors', __('Licensors'), 'is_licensor', __('The companies that license it.')),
            MediaContributionFields::languages('audio_languages', __('Audio Languages'), LanguageSupportType::Audio, __('The languages you can hear it in.')),
            MediaContributionFields::languages('subtitle_languages', __('Subtitle Languages'), LanguageSupportType::Subtitles, __('The languages of its subtitles.')),
            MediaContributionFields::languages('interface_languages', __('Interface Languages'), LanguageSupportType::Interface, __('The languages of its menus.')),
            MediaContributionFields::languages('text_languages', __('Text Languages'), LanguageSupportType::Text, __('The languages its text comes in.')),
            MediaContributionFields::franchises(),
            MediaContributionFields::tools(),
            MediaContributionFields::platforms(),
            MediaContributionFields::gameModes(),
            MediaContributionFields::playerPerspectives(),
            MediaContributionFields::relatedTitles(),
            MediaContributionFields::staff(),
            MediaContributionFields::cast(),
            MediaContributionFields::songs(),
            MediaContributionFields::videos(),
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
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Game $game) {
            if (!isset($game->getAttributes()['publication_season'])) {
                $game->publication_season = $game->generatePublishingSeason();
            }

            foreach (static::defaultLookups() as $column => $id) {
                $game->{$column} ??= $id;
            }
        });

        static::saving(function (Game $game) {
            if ($game->exists && !array_key_exists('tv_rating_id', $game->getAttributes())) {
                return;
            }

            $game->tv_rating_id ??= $game->getOriginal('tv_rating_id') ?? 1;
        });

        static::updated(function (Game $game) {
            if ($game->wasChanged('slug') && $game->getOriginal('slug') !== null) {
                PreviousSlug::recordChange($game, $game->getOriginal('slug'), $game->slug);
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
     * The Schema.org type for this entity.
     *
     * @return string
     */
    public function schemaType(): string
    {
        return 'VideoGame';
    }

    /**
     * Returns the reason the given user may not rate the game.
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
     * Returns the reason the game may not be rated, given whether the user tracks it.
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
     * The canonical URL for this entity.
     *
     * @return string
     */
    public function schemaUrl(): string
    {
        return route('games.details', $this);
    }

    /**
     * The prefix for the Schema.org keywords field.
     *
     * @return string
     */
    public function schemaKeywordsPrefix(): string
    {
        return 'game';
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
            __('Games'),
            route('games.index'),
            BreadcrumbNode::home(),
        );
    }

    /**
     * The release date.
     *
     * @return ?CarbonInterface
     */
    protected function schemaDatePublished(): ?CarbonInterface
    {
        return $this->published_at;
    }

    /**
     * The season in which the game published.
     *
     * @return ?int
     */
    public function generatePublishingSeason(): ?int
    {
        $publishedAt = $this->published_at;

        if (empty($publishedAt)) {
            return null;
        }

        return season_of_year($publishedAt)->value;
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
     * Whether another game uses the slug now or used it before.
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
            'published_at' => [
                'title' => __('First Published'),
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
            'edition_count' => OrderOptions::amount(__('Editions')),
            'view_count' => OrderOptions::amount(__('Views')),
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
                'options' => UserLibraryStatus::asGameSelectArray(),
                'selected' => null,
            ];
        }

        $filter += [
            'media_type_id' => [
                'title' => __('Media Type'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => FilterOptions::indexed(TitleType::names('game'), $indexedValues['media_type_id']),
                'selected' => null,
            ],
            'status_id' => [
                'title' => __('Status'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Status::names('game'), $indexedValues['status_id']),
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
                'options' => FilterOptions::PLAY_DURATIONS,
                'selected' => null,
            ],
            ...FilterOptions::languageFilters([
                'audio_languages' => __('Audio'),
                'subtitle_languages' => __('Subtitles'),
                'interface_languages' => __('Interface'),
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
            'publication_season' => [
                'title' => __('Publication Season'),
                'type' => 'multiselect',
                'options' => SeasonOfYear::asSelectArray(),
                'selected' => null,
            ],
            'publication_day' => [
                'title' => __('Publication Day'),
                'type' => 'multiselect',
                'options' => DayOfWeek::asSelectArray(),
                'selected' => null,
            ],
            'published_at' => [
                'title' => __('First Published'),
                'type' => 'date',
                'selected' => null,
            ],
            'edition_count' => [
                'title' => __('Editions'),
                'type' => 'range',
                'options' => FilterOptions::EDITION_COUNTS,
                'selected' => null,
            ],
        ];

        return $filter;
    }

    /**
     * Get the season in which the game is published.
     *
     * @param int|null $value
     * @return SeasonOfYear|null
     */
    public function getPublicationSeasonAttribute(?int $value): ?SeasonOfYear
    {
        if (is_null($value)) {
            return null;
        }

        // Publication season is sometimes seen as a string.
        return SeasonOfYear::fromValue((int) $value);
    }

    /**
     * Set the season in which the game is published.
     *
     * @param int|null $value
     * @return void
     */
    public function setPublicationSeasonAttribute(?int $value): void
    {
        $this->attributes['publication_season'] = $value;
    }

    /**
     * The publication day of the show.
     *
     * @param int|null $value
     * @return DayOfWeek|null
     */
    public function getPublicationDayAttribute(?int $value): ?DayOfWeek
    {
        return isset($value) ? DayOfWeek::fromValue($value) : null;
    }

    /**
     * The publication day of the game in the user's timezone.
     *
     * @return DayOfWeek|null
     */
    public function getLocalPublicationDayAttribute(): ?DayOfWeek
    {
        $publicationDay = $this->publication_day?->value;

        if (is_null($publicationDay)) {
            return null;
        }

        $publicationDate = now('Asia/Tokyo')
            ->startOfWeek(CarbonInterface::SUNDAY)
            ->addDays($publicationDay)
            ->setTimeFromTimeString($this->publication_time ?? '09:00');

        return DayOfWeek::fromValue($publicationDate->inUserTimezone()->dayOfWeek);
    }

    /**
     * The publication date object of the game.
     *
     * @return null|Carbon
     */
    public function getPublicationDateAttribute(): ?Carbon
    {
        if (empty($this->published_at)) {
            return null;
        }

        $releaseDate = Carbon::parse($this->published_at->toDateString(), 'Asia/Tokyo')
            ->setTimeFromTimeString($this->publication_time ?? '09:00');

        return $releaseDate->isFuture() ? $releaseDate->inUserTimezone() : null;
    }

    /**
     * The publication date and time of the manga as a string.
     *
     * @return null|string
     */
    public function getPublicationStringAttribute(): ?string
    {
        if ($publicationDate = $this->publication_date) {
            return __(':day at :time', ['day' => $publicationDate->translatedFormat('l'), 'time' => $publicationDate->format('H:i T')]);
        }

        return null;
    }

    /**
     * The time from now until the publication.
     *
     * @return string
     */
    public function getTimeUntilPublicationAttribute(): string
    {
        if ($publicationDate = $this->publication_date) {
            return Carbon::now()->inUserTimezone()
                ->until($publicationDate, CarbonInterface::DIFF_RELATIVE_TO_NOW, true, 3);
        }

        return '';
    }

    /**
     * A summary of the game's information.
     *
     * Example: 'Game · E (Everyone) · 25vol · 25min · 2016'
     *
     * @return string
     */
    public function getInformationSummaryAttribute(): string
    {
        $informationSummary = $this->mediaType->name . ' · ' . $this->tvRating->name;
        $editionCount = $this->edition_count ?? null;
        $duration = $this->duration_string;
        $publishedAt = $this->published_at;
        $publicationSeason = $this->publication_season?->description;

        if (!empty($editionCount)) {
            $informationSummary .= ' · ' . $editionCount . ' ' . trans_choice('{1} edition|editions', $editionCount);
        }
        if (!empty($duration)) {
            $informationSummary .= ' · ' . $duration;
        }
        if (!empty($publishedAt)) {
            $informationSummary .= ' · ' . trim($publicationSeason . ' ' . $publishedAt->format('Y'));
        }

        return $informationSummary;
    }

    /**
     * Get the game's duration as a humanly readable string, empty when unknown.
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
     * Get the game's total runtime. (duration)
     *
     * @return int
     */
    public function getDurationTotalAttribute(): int
    {
        return $this->duration;
    }

    /**
     * Get the game's total runtime as a humanly readable string. (duration)
     *
     * @return string
     * @throws Exception
     */
    public function getDurationTotalStringAttribute(): string
    {
        return $this->duration_string;
    }

    /**
     * The game's adaptation source.
     *
     * @return Attribute
     */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => Source::coerce((int) $this->source_id));
    }

    /**
     * The game's publishing status.
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn () => ($status = Status::coerce((int) $this->status_id))?->type === 'game' ? $status : null);
    }

    /**
     * The game's country of origin.
     *
     * @return Attribute
     */
    protected function countryOfOrigin(): Attribute
    {
        return Attribute::get(fn () => Country::coerce($this->country_id));
    }

    /**
     * The game's media type.
     *
     * @return Attribute
     */
    protected function mediaType(): Attribute
    {
        return Attribute::get(fn () => ($type = TitleType::coerce((int) $this->media_type_id))?->type === 'game' ? $type : null);
    }

    /**
     * The game's media type.
     *
     * @return BelongsTo
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'parent_id')
            ->withoutGlobalScopes();
    }

    /**
     * The languages the game is translated into.
     *
     * @return Attribute
     */
    protected function translationLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->translations
            ->map(fn (GameTranslation $translation) => $translation->language)
            ->filter()
            ->unique(fn (Language $language) => $language->value)
            ->values());
    }

    /**
     * Get the model's tags.
     *
     * @return HasManyThrough
     */
    public function tags(): HasManyThrough
    {
        return $this->hasManyThrough(Tag::class, MediaTag::class, 'taggable_id', 'id', 'id', 'tag_id')
            ->where('taggable_type', '=', Manga::class);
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
        $game = $this->toArray();
        unset($game['media'], $game['media_languages']);
        $game['letter'] = str_index($this->original_title);
        $game['audio_languages'] = $this->languageCodesSupporting(LanguageSupportType::Audio());
        $game['subtitle_languages'] = $this->languageCodesSupporting(LanguageSupportType::Subtitles());
        $game['interface_languages'] = $this->languageCodesSupporting(LanguageSupportType::Interface());
        $game['languages'] = $this->translationLanguages
            ->map(fn (Language $language) => $language->toSearchableArray());
        $game['media_stat'] = $this->mediaStat?->toSearchableArray();
        $game['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $game['country_of_origin'] = $this->countryOfOrigin?->toSearchableArray();
        $game['tv_rating'] = $this->tvRating?->toSearchableArray();
        $game['media_type'] = $this->mediaType?->toSearchableArray();
        $game['source'] = $this->source?->toSearchableArray();
        $game['status'] = $this->status?->toSearchableArray();
        $game['genres'] = $this->genres
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
        $game['themes'] = $this->themes
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
//        $game['tags'] = $this->tags
//            ->map(function ($item) {
//                return $item->toSearchableArray();
//            });
        $game['published_at'] = $this->published_at?->timestamp;
        $game['created_at'] = $this->created_at?->timestamp;
        $game['updated_at'] = $this->updated_at?->timestamp;
        $game['title_sort'] = natural_sort_key($this->title);

        if (empty($game['rank_total'])) {
            unset($game['rank_total']);
        }

        return $game;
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
     * Eloquent builder scope that limits the query to games with a trailer.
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

        return $query->leftJoin(MediaStat::TABLE_NAME, MediaStat::TABLE_NAME . '.model_id', '=', self::TABLE_NAME . '.id')
            ->where(MediaStat::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->orderBy(MediaStat::TABLE_NAME . '.in_progress_count', 'desc')
            ->orderBy(MediaStat::TABLE_NAME . '.rating_average', 'desc')
            ->limit($limit)
            ->select(self::TABLE_NAME . '.*');
    }

    /**
     * Eloquent builder scope that limits the query to upcoming games.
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

        return $query->where(self::TABLE_NAME . '.published_at', '>=', yesterday())
            ->orderBy(self::TABLE_NAME . '.published_at')
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to newly added games.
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
     * Eloquent builder scope that limits the query to recently updated games.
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
     * Eloquent builder scope that limits the query to upcoming games.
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

        return $query->where(self::TABLE_NAME . '.publication_season', '=', season_of_year(today()->addDays(3))->value)
            ->whereYear(self::TABLE_NAME . '.published_at', '=', today()->addDays(3)->year)
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to games with scheduled release.
     *
     * @param Builder $query
     * @param array   $dateRanges
     *
     * @return Builder
     */
    public static function scopeWithSchedule(Builder $query, array $dateRanges)
    {
        return $query->select(self::TABLE_NAME . '.*')
            ->whereIn('published_at', $dateRanges)
            ->groupBy(self::TABLE_NAME . '.id') // standard grouping to remove duplicates
            ->orderBy(self::TABLE_NAME . '.original_title')
            ->limit(25);
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('games.details', $this))
            ->setChangeFrequency('daily')
            ->setLastModificationDate($this->updated_at);
    }
}
