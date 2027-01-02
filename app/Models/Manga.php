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
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryProgressUnit;
use App\Enums\UserLibraryStatus;
use App\Support\BreadcrumbNode;
use App\Support\ContributionField;
use App\Support\FilterOptions;
use App\Support\IndexedValues;
use App\Support\MediaContributionFields;
use App\Support\OrderOptions;
use App\Support\SoftDeleteCascade;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\Favorable;
use App\Traits\Model\HasExploreCategoryItems;
use App\Traits\Model\HasMediaCasts;
use App\Traits\Model\HasMediaFranchises;
use App\Traits\Model\HasMediaGenres;
use App\Traits\Model\HasMediaLanguages;
use App\Traits\Model\HasMediaPublishers;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaRelations;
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

class Manga extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        Favorable,
        HasExploreCategoryItems,
        HasFactory,
        HasMediaCasts,
        HasMediaFranchises,
        HasMediaGenres,
        HasMediaLanguages,
        HasMediaPublishers,
        HasMediaRatings,
        HasMediaRelations,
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

    // Table name
    const string TABLE_NAME = 'mangas';
    protected $table = self::TABLE_NAME;

    /**
     * The media types shown as novels.
     *
     * @var int[]
     */
    const array NOVEL_TYPES = [TitleType::MangaNovel, TitleType::MangaLightNovel];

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
            'media_type_id' => 8,
            'source_id' => 1,
            'status_id' => 6,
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
        $uniqueIntegerID = fn (string $column) => fn (Manga $manga) => [...$integerID, Rule::unique(self::TABLE_NAME, $column)->ignore($manga->id)];
        $integerIDHelp = __('Numbers only.');
        $count = ['required', 'integer', 'min:0', 'max:2147483647'];

        return [
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('tagline', __('Tagline'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('synonym_titles', __('Also Known As'), ContributionRisk::Low)
                ->help(__('Other names the manga is known by around the world.'))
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
                ->help(__('The general type of the manga, like Manga, Manhwa or One-shot.'))
                ->rules(['required', 'integer', Rule::in(array_keys(TitleType::names('manga')))]),
            ContributionField::column('source_id', __('Source'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Source::hasValue($value, false) ? Source::getName($value) : null)
                ->placeholders([1])
                ->help(__('What it’s adapted from, like Light Novel, Game or Original. Choose Unknown when there’s none, which is common for older manga.'))
                ->rules(['required', 'integer', Rule::in(Source::getValues())]),
            ContributionField::column('status_id', __('Publishing Status'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $value) => Status::hasValue($value, false) ? Status::getName($value) : null)
                ->rules(['required', 'integer', Rule::in(array_keys(Status::names('manga')))]),
            ContributionField::column('country_id', __('Country of Origin'), ContributionRisk::Medium)
                ->namesFrom(Country::class)
                ->displayUsing(fn (mixed $value) => Country::hasValue($value) ? Country::getName($value) : null)
                ->help(__('Where it comes from, like Japan, Korea, China or the US.'))
                ->rules(['nullable', 'string', Rule::in(Country::getValues())]),
            ContributionField::column('duration', __('Reading Time'), ContributionRisk::Medium)
                ->placeholders([0])
                ->displayUsing(fn (mixed $seconds) => is_numeric($seconds)
                    ? trans_choice(':count second|:count seconds', (int) $seconds)
                    : (string) $seconds)
                ->help(implode("\n", [
                    __('The average time it takes to read one chapter, in seconds.'),
                    __('Usually 240 seconds.'),
                ]))
                ->rules(['required', 'integer', 'min:0', 'max:16777215']),
            ContributionField::column('publication_day', __('Publication Day'), ContributionRisk::Medium)
                ->namesFrom(DayOfWeek::class)
                ->help(__('The day of the week it publishes in Japan.'))
                ->rules(['nullable', 'integer', Rule::in(DayOfWeek::getValues())]),
            ContributionField::column('publication_time', __('Publication Time'), ContributionRisk::Medium)
                ->normalizeUsing(fn (mixed $value) => preg_match('/^(\d{1,2}):(\d{2})$/', $value, $matches)
                    ? sprintf('%02d:%s:00', $matches[1], $matches[2])
                    : $value)
                ->placeholders(['07:00:00'])
                ->help(implode("\n", [
                    __('The time it publishes in Japan, in Japan Standard Time (JST).'),
                    __('For example, 1:30 PM (13:30).'),
                ]))
                ->rules(['nullable', 'date_format:H:i:s']),
            ContributionField::column('publication_season', __('Publication Season'), ContributionRisk::Medium)
                ->namesFrom(SeasonOfYear::class)
                ->help(implode("\n", [
                    __('The season of the year it publishes in.'),
                    __('Jan-Mar: Winter'),
                    __('Apr-Jun: Spring'),
                    __('Jul-Sep: Summer'),
                    __('Oct-Dec: Fall'),
                ]))
                ->rules(['nullable', 'integer', Rule::in(SeasonOfYear::getValues())]),
            ContributionField::column('started_at', __('First Published'), ContributionRisk::Medium)
                ->help(__('The date it first published in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ContributionField::column('ended_at', __('Last Published'), ContributionRisk::Medium)
                ->help(__('The date it last published in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ...ContributionField::audienceFields(),
            ContributionField::column('volume_count', __('Volume Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of volumes.'))
                ->rules($count),
            ContributionField::column('chapter_count', __('Chapter Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of chapters.'))
                ->rules($count),
            ContributionField::column('page_count', __('Page Count'), ContributionRisk::High)
                ->placeholders([0])
                ->help(__('The total number of pages.'))
                ->rules($count),
            ContributionField::column('slug', __('Slug'), ContributionRisk::High)
                ->help(__('Lowercase letters, numbers and dashes.'))
                ->rules(fn (Manga $manga) => [
                    'required',
                    'string',
                    'max:280',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique(self::TABLE_NAME, 'slug')->ignore($manga->id),
                    function (string $attribute, mixed $value, Closure $fail) use ($manga) {
                        if (PreviousSlug::isTakenByAnother($manga, (string) $value)) {
                            $fail(__('Another manga used this slug before.'));
                        }
                    },
                ]),
            ContributionField::column('external_urls', __('External Links'), ContributionRisk::High)
                ->help(__('Official websites and accounts, and pages about the manga on other websites.'))
                ->rules(['nullable', 'array', 'max:50'], ['url:http,https', 'max:2048']),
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
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::column('anisearch_id', __(':x ID', ['x' => 'aniSearch']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($integerID),
            ContributionField::column('kitsu_id', __(':x ID', ['x' => 'Kitsu']), ContributionRisk::High)
                ->help($integerIDHelp)
                ->rules($uniqueIntegerID('kitsu_id')),
            MediaContributionFields::genres(),
            MediaContributionFields::themes(),
            MediaContributionFields::tags(),
            MediaContributionFields::studios('serializers', __('Serialized In'), 'is_serializer', __('The magazines and platforms that release its chapters.')),
            MediaContributionFields::publishers(),
            MediaContributionFields::studios('studios', __('Studios'), 'is_studio', __('The studios that make it.')),
            MediaContributionFields::studios('producers', __('Producers'), 'is_producer', __('The companies that produce it.')),
            MediaContributionFields::studios('licensors', __('Licensors'), 'is_licensor', __('The companies that license it.')),
            MediaContributionFields::studios('developers', __('Developers'), 'is_developer', __('The companies that develop it.')),
            MediaContributionFields::languages('languages', __('Text Languages'), LanguageSupportType::Text, __('The languages you can read it in.')),
            MediaContributionFields::languages('audio_languages', __('Audio Languages'), LanguageSupportType::Audio, __('The languages you can hear it in.')),
            MediaContributionFields::languages('subtitle_languages', __('Subtitle Languages'), LanguageSupportType::Subtitles, __('The languages its subtitles come in.')),
            MediaContributionFields::languages('interface_languages', __('Interface Languages'), LanguageSupportType::Interface, __('The languages of its menus.')),
            MediaContributionFields::franchises(),
            MediaContributionFields::relatedTitles(),
            MediaContributionFields::staff(),
            MediaContributionFields::cast(),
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

        SoftDeleteCascade::register(static::class, fn (Manga $manga) => Volume::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id));
        SoftDeleteCascade::register(static::class, fn (Manga $manga) => MangaEdition::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id));
        SoftDeleteCascade::register(static::class, fn (Manga $manga) => Chapter::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id));

        static::creating(function (Manga $manga) {
            if (!isset($manga->getAttributes()['publication_season'])) {
                $manga->publication_season = $manga->generatePublishingSeason();
            }

            foreach (static::defaultLookups() as $column => $id) {
                $manga->{$column} ??= $id;
            }
        });

        static::saving(function (Manga $manga) {
            if ($manga->exists && !array_key_exists('tv_rating_id', $manga->getAttributes())) {
                return;
            }

            $manga->tv_rating_id ??= $manga->getOriginal('tv_rating_id') ?? 1;
        });

        static::updated(function (Manga $manga) {
            if ($manga->wasChanged('slug') && $manga->getOriginal('slug') !== null) {
                PreviousSlug::recordChange($manga, $manga->getOriginal('slug'), $manga->slug);
            }
        });
    }

    /**
     * The library kind the title is shown under.
     *
     * @return int
     */
    public function libraryKind(): int
    {
        return in_array((int) $this->media_type_id, self::NOVEL_TYPES, true)
            ? UserLibraryKind::Novel
            : UserLibraryKind::Manga;
    }

    /**
     * The media types that belong to the other library kind.
     *
     * @param int $kind
     *
     * @return int[]
     */
    public static function typesOutsideKind(int $kind): array
    {
        return $kind === UserLibraryKind::Novel
            ? array_values(array_diff(array_keys(TitleType::names('manga')), self::NOVEL_TYPES))
            : self::NOVEL_TYPES;
    }

    /**
     * The search index filter that keeps the titles of the given library kind.
     *
     * @param int $kind
     *
     * @return string
     */
    public static function indexFilter(int $kind): string
    {
        return 'media_type_id NOT IN [' . implode(', ', self::typesOutsideKind($kind)) . ']';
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
        return 'Book';
    }

    /**
     * Returns the reason the given user may not rate the manga.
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
     * Returns the reason the manga may not be rated, given whether the user tracks it.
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
        return $this->libraryKind() === UserLibraryKind::Novel
            ? route('novels.details', $this)
            : route('manga.details', $this);
    }

    /**
     * The prefix for the Schema.org keywords field.
     *
     * @return string
     */
    public function schemaKeywordsPrefix(): string
    {
        return $this->libraryKind() === UserLibraryKind::Novel ? 'novel' : 'manga';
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
        return $this->libraryKind() === UserLibraryKind::Novel
            ? new BreadcrumbNode(__('Novels'), route('novels.index'), BreadcrumbNode::home())
            : new BreadcrumbNode(__('Manga'), route('manga.index'), BreadcrumbNode::home());
    }

    /**
     * The trailer embed URL.
     *
     * @return ?string
     */
    protected function schemaTrailerUrl(): ?string
    {
        return null;
    }

    /**
     * The season in which the manga published.
     *
     * @return ?int
     */
    public function generatePublishingSeason(): ?int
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
     * Whether another manga uses the slug now or used it before.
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
            'started_at' => [
                'title' => __('First Published'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Last Published'),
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
     * @param int|null $kind
     *
     * @return array[]
     */
    public static function webSearchFilters(?int $kind = null): array
    {
        return once(fn () => static::makeWebSearchFilters($kind));
    }

    /**
     * Makes the filterable properties.
     *
     * @param int|null $kind
     *
     * @return array[]
     */
    protected static function makeWebSearchFilters(?int $kind): array
    {
        $preferredTvRating = request()->tvRating();
        if ($preferredTvRating <= 0) {
            $preferredTvRating = 4;
        }

        $indexedValues = IndexedValues::offeredBy(self::class, $kind);
        $filter = [];

        if (auth()->check()) {
            $filter['library_status'] = [
                'title' => __('Library Status'),
                'type' => 'multiselect',
                'options' => UserLibraryStatus::asMangaSelectArray(),
                'selected' => null,
            ];
        }

        $filter += [
            'media_type_id' => [
                'title' => __('Media Type'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => FilterOptions::indexed(TitleType::names('manga'), $indexedValues['media_type_id']),
                'selected' => null,
            ],
            'status_id' => [
                'title' => __('Status'),
                'type' => 'multiselect',
                'options' => FilterOptions::indexed(Status::names('manga'), $indexedValues['status_id']),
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
                'options' => FilterOptions::READ_DURATIONS,
                'selected' => null,
            ],
            ...FilterOptions::languageFilters(['text_languages' => __('Language')], $indexedValues),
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
            'publication_time_part' => [
                'title' => __('Publication Time'),
                'type' => 'multiselect',
                'options' => FilterOptions::dayParts(),
                'subtitles' => FilterOptions::dayPartHours(),
                'selected' => null,
            ],
            'started_at' => [
                'title' => __('First Published'),
                'type' => 'date',
                'selected' => null,
            ],
            'ended_at' => [
                'title' => __('Last Published'),
                'type' => 'date',
                'selected' => null,
            ],
            'volume_count' => [
                'title' => __('Volumes'),
                'type' => 'range',
                'options' => FilterOptions::VOLUME_COUNTS,
                'selected' => null,
            ],
            'chapter_count' => [
                'title' => __('Chapters'),
                'type' => 'range',
                'options' => FilterOptions::CHAPTER_COUNTS,
                'selected' => null,
            ],
            'page_count' => [
                'title' => __('Pages'),
                'type' => 'range',
                'options' => FilterOptions::PAGE_COUNTS,
                'selected' => null,
            ],
        ];

        return $filter;
    }

    /**
     * Get the season in which the manga is published.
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
     * Set the season in which the manga is published.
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
     * The publication day of the manga in the user's timezone.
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
     * The publication date object of the manga.
     *
     * @return null|Carbon
     */
    public function getPublicationDateAttribute(): ?Carbon
    {
        $publicationDay = $this->publication_day?->value;
        $publicationTime = $this->publication_time;

        if (is_null($publicationDay) && empty($publicationTime)) {
            return null;
        }

        if ($this->started_at) {
            $premiereDate = Carbon::parse($this->started_at->toDateString(), 'Asia/Tokyo')
                ->setTimeFromTimeString($publicationTime ?? '00:00');

            if ($premiereDate->isFuture()) {
                return $premiereDate->inUserTimezone();
            }
        }

        $publicationDate = now('Asia/Tokyo')
            ->setTimeFromTimeString($publicationTime ?? '00:00');

        if ($publicationDate->dayOfWeek !== (int) $publicationDay || $publicationDate->isPast()) {
            $publicationDate = now('Asia/Tokyo')
                ->next((int) $publicationDay)
                ->setTimeFromTimeString($publicationTime ?? '00:00');
        }

        return $publicationDate->inUserTimezone();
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
     * A summary of the manga's information.
     *
     * Example: 'Manga · E (Everyone) · 25vol · 25min · 2016'
     *
     * @return string
     */
    public function getInformationSummaryAttribute(): string
    {
        $informationSummary = $this->mediaType->name . ' · ' . $this->tvRating->name;
        $volumeCount = $this->volume_count ?? null;
        $duration = $this->duration_string;
        $startedAt = $this->started_at;
        $publicationSeason = $this->publication_season?->description;

        if (!empty($volumeCount)) {
            $informationSummary .= ' · ' . $volumeCount . ' ' . trans_choice('{1} volume|volumes', $volumeCount);
        }
        if (!empty($duration)) {
            $informationSummary .= ' · ' . $duration;
        }
        if (!empty($startedAt)) {
            $informationSummary .= ' · ' . trim($publicationSeason . ' ' . $startedAt->format('Y'));
        }

        return $informationSummary;
    }

    /**
     * Get the manga's duration as a humanly readable string, empty when unknown.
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
     * Get the manga's total runtime. (duration * pages)
     *
     * @return int
     */
    public function getDurationTotalAttribute(): int
    {
        if (empty($this->page_count)) {
            return $this->duration;
        }

        return $this->duration * $this->page_count;
    }

    /**
     * Get the manga's total runtime as a humanly readable string. (duration * pages)
     *
     * @return string
     * @throws Exception
     */
    public function getDurationTotalStringAttribute(): string
    {
        if (empty($this->duration) || empty($this->page_count)) {
            return $this->duration_string;
        }

        return CarbonInterval::seconds($this->duration * $this->page_count)->cascade()->forHumans();
    }

    /**
     * The manga's adaptation source.
     *
     * @return Attribute
     */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => Source::coerce((int) $this->source_id));
    }

    /**
     * The manga's publishing status.
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn () => ($status = Status::coerce((int) $this->status_id))?->type === 'manga' ? $status : null);
    }

    /**
     * The manga's country of origin.
     *
     * @return Attribute
     */
    protected function countryOfOrigin(): Attribute
    {
        return Attribute::get(fn () => Country::coerce($this->country_id));
    }

    /**
     * The manga's media type.
     *
     * @return Attribute
     */
    protected function mediaType(): Attribute
    {
        return Attribute::get(fn () => ($type = TitleType::coerce((int) $this->media_type_id))?->type === 'manga' ? $type : null);
    }

    /**
     * The unit readers usually track the manga in.
     *
     * Novels come out in volumes and rarely list chapters, so they are
     * tracked by volume. Everything else is tracked by chapter.
     *
     * @return UserLibraryProgressUnit
     */
    public function defaultProgressUnit(): UserLibraryProgressUnit
    {
        return match ((int) $this->media_type_id) {
            TitleType::MangaNovel, TitleType::MangaLightNovel => UserLibraryProgressUnit::Volume(),
            default => UserLibraryProgressUnit::Chapter(),
        };
    }

    /**
     * The languages the manga is translated into.
     *
     * @return Attribute
     */
    protected function translationLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->translations
            ->map(fn (MangaTranslation $translation) => $translation->language)
            ->filter()
            ->unique(fn (Language $language) => $language->value)
            ->values());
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
     * The editions the manga was published in, with the longest first.
     *
     * @return HasMany
     */
    public function editions(): HasMany
    {
        return $this->hasMany(MangaEdition::class)
            ->orderBy('volume_count', 'desc')
            ->orderBy('id');
    }

    /**
     * The volumes of the manga's longest edition, in reading order.
     *
     * @return HasMany
     */
    public function volumes(): HasMany
    {
        return $this->hasMany(Volume::class)
            ->where(Volume::TABLE_NAME . '.manga_edition_id', '=', fn ($query) => $query->select('id')
                ->from(MangaEdition::TABLE_NAME)
                ->whereColumn(MangaEdition::TABLE_NAME . '.manga_id', Volume::TABLE_NAME . '.manga_id')
                ->whereNull(MangaEdition::TABLE_NAME . '.deleted_at')
                ->orderBy('volume_count', 'desc')
                ->orderBy('id')
                ->limit(1))
            ->orderBy('number_total');
    }

    /**
     * The manga's chapters, in reading order.
     *
     * @return HasMany
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)
            ->orderBy('number_total');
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
        $manga = $this->toArray();
        unset($manga['media'], $manga['media_languages'], $manga['external_urls']);
        $manga['letter'] = str_index($this->original_title);
        $manga['text_languages'] = $this->languageCodesSupporting(LanguageSupportType::Text());
        $manga['languages'] = $this->translationLanguages
            ->map(fn (Language $language) => $language->toSearchableArray());
        $manga['media_stat'] = $this->mediaStat?->toSearchableArray();
        $manga['translations'] = $this->translations
            ->select(['locale', 'title', 'synopsis', 'tagline']);
        $manga['country_of_origin'] = $this->countryOfOrigin?->toSearchableArray();
        $manga['tv_rating'] = $this->tvRating?->toSearchableArray();
        $manga['media_type'] = $this->mediaType?->toSearchableArray();
        $manga['source'] = $this->source?->toSearchableArray();
        $manga['status'] = $this->status?->toSearchableArray();
        $manga['genres'] = $this->genres
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
        $manga['themes'] = $this->themes
            ->map(function ($item) {
                return $item->toSearchableArray();
            });
//        $manga['tags'] = $this->tags
//            ->map(function ($item) {
//                return $item->toSearchableArray();
//            });
        $manga['publication_time_minutes'] = minutes_past_midnight($this->publication_time);
        $manga['started_at'] = $this->started_at?->timestamp;
        $manga['ended_at'] = $this->ended_at?->timestamp;
        $manga['created_at'] = $this->created_at?->timestamp;
        $manga['updated_at'] = $this->updated_at?->timestamp;
        $manga['title_sort'] = natural_sort_key($this->title);

        if (empty($manga['rank_total'])) {
            unset($manga['rank_total']);
        }

        return $manga;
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
     * Eloquent builder scope that limits the query to one of the two library kinds.
     *
     * @param Builder $query
     * @param int     $kind
     *
     * @return Builder
     */
    public function scopeOfLibraryKind(Builder $query, int $kind): Builder
    {
        return $query->whereIn(self::TABLE_NAME . '.media_type_id', self::NOVEL_TYPES, not: $kind !== UserLibraryKind::Novel);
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
     * Eloquent builder scope that limits the query to upcoming mangas.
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
     * Eloquent builder scope that limits the query to newly added mangas.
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
     * Eloquent builder scope that limits the query to recently updated mangas.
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
     * Eloquent builder scope that limits the query to recently finished mangas.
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
            ->where(self::TABLE_NAME . '.ended_at', '<=', today())
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to mangas continuing since past season(s).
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

        return $query->where(self::TABLE_NAME . '.publication_season', '!=', season_of_year()->value)
            ->whereYear(self::TABLE_NAME . '.started_at', '!=', now()->year)
            ->where(self::TABLE_NAME . '.started_at', '<=', now())
            ->where(self::TABLE_NAME . '.status_id', '=', 8)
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

        return $query->where(self::TABLE_NAME . '.publication_season', '=', season_of_year(today()->addDays(3))->value)
            ->whereYear(self::TABLE_NAME . '.started_at', '=', today()->addDays(3)->year)
            ->limit($limit);
    }

    /**
     * Eloquent builder scope that limits the query to manga with scheduled chapters.
     *
     * @param Builder $query
     * @param int[]   $publicationDays
     *
     * @return Builder
     */
    public static function scopeWithSchedule(Builder $query, array $publicationDays)
    {
        return $query->select(self::TABLE_NAME . '.*')
            ->where('status_id', 8)
            ->whereIn('publication_day', $publicationDays)
            ->groupBy(self::TABLE_NAME . '.id') // standard grouping to remove duplicates
            ->orderBy('publication_time')
            ->limit(25);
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
}
