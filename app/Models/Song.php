<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Rules\ValidateAppleMusicSong;
use App\Support\ContributionField;
use App\Support\LookupContributionFields;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\SearchFilterable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Validation\Rule;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Song extends KModel implements HasMedia, Sitemapable
{
    use Actionable,
        Contributable,
        HasFactory,
        HasMediaStat,
        HasSlug,
        HasTranslations,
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
    const string TABLE_NAME = 'songs';
    protected $table = self::TABLE_NAME;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'title',
        'lyrics',
    ];

    /**
     * Get the options for generating the slug.
     *
     * @return SlugOptions
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('original_title')
            ->saveSlugsTo('slug');
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        $textID = fn (string $column, string $service, string $help) => ContributionField::column($column, __(':x ID', ['x' => $service]), ContributionRisk::High)
            ->help($help)
            ->rules(fn (Song $song) => ['nullable', 'string', 'max:255', Rule::unique(self::TABLE_NAME, $column)->whereNull('deleted_at')->ignore($song->id)]);
        $integerID = fn (string $column, string $service, int $max) => ContributionField::column($column, __(':x ID', ['x' => $service]), ContributionRisk::High)
            ->help(__('Numbers only.'))
            ->rules(fn (Song $song) => ['nullable', 'integer', 'min:1', 'max:' . $max, Rule::unique(self::TABLE_NAME, $column)->whereNull('deleted_at')->ignore($song->id)]);

        return [
            ContributionField::column('copyright', __('Copyright'), ContributionRisk::Low)
                ->help(__('The copyright line of the release.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->rules(['nullable', 'string', 'max:280']),
            ContributionField::translation('lyrics', __('Lyrics'), ContributionRisk::Medium)
                ->help(__('The lyrics translated into the language.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('original_title', __('Original Title'), ContributionRisk::Medium)
                ->help(__('The title in its own language.'))
                ->rules(['required', 'string', 'max:255']),
            ContributionField::column('artist', __('Artist'), ContributionRisk::Medium)
                ->help(__('Who performs it, as the release credits them.'))
                ->rules(['nullable', 'string', 'max:500']),
            ContributionField::column('original_lyrics', __('Original Lyrics'), ContributionRisk::Medium)
                ->help(__('The lyrics in their own language.'))
                ->rules(['nullable', 'string', 'max:20000']),
            LookupContributionFields::slug(self::TABLE_NAME, __('Another song used this slug before.')),
            ContributionField::column('am_id', __(':x ID', ['x' => 'Apple Music']), ContributionRisk::High)
                ->help(__('Numbers only.'))
                ->riskUsing(fn (mixed $oldValue, mixed $newValue) => $newValue === null ? ContributionRisk::High : ContributionRisk::Medium)
                ->rules(fn (Song $song) => ['nullable', 'integer', 'min:1', 'max:' . PHP_INT_MAX, Rule::unique(self::TABLE_NAME, 'am_id')->whereNull('deleted_at')->ignore($song->id), new ValidateAppleMusicSong()]),
            $textID('amazon_id', 'Amazon Music', __('The letters and numbers after /albums/ or /tracks/.')),
            $integerID('deezer_id', 'Deezer', 4294967295),
            $integerID('mal_id', 'MyAnimeList', 4294967295),
            $textID('spotify_id', 'Spotify', __('The letters and numbers after /track/.')),
            $textID('youtube_id', 'YouTube', __('The letters and numbers after watch?v=.')),
            ContributionField::imageList(MediaCollection::Artwork, __('Artwork'), ContributionRisk::High, true),
            ContributionField::records(
                'synced_lyrics',
                __('Synced Lyrics'),
                ContributionRisk::Medium,
                'song_lyric_id',
                fn (Song $song) => SongLyric::where('song_id', '=', $song->id)
                    ->where('status', '=', 'approved')
                    ->pluck('id')
                    ->map(fn (int $id) => ['song_lyric_id' => $id])
                    ->all(),
                fn (Song $song, int $operation, array $entry) => SongLyric::applyContributionEntry($song, $operation, $entry),
            )
                ->describeRowsUsing(fn (array $entries) => SongLyric::presentations(array_map('intval', array_column($entries, 'song_lyric_id'))))
                ->rules(fn (Song $song) => ['nullable', 'array', function (string $attribute, mixed $value, Closure $fail) use ($song) {
                    $lyricIDs = array_values(array_unique(array_map(fn (mixed $entry) => (int) ($entry['song_lyric_id'] ?? 0), (array) $value)));

                    if (SongLyric::withTrashed()->where('song_id', '=', $song->id)->whereKey($lyricIDs)->count() !== count($lyricIDs)) {
                        $fail(__('The synced lyrics must belong to the song.'));
                    } else if (SongLyric::withTrashed()->whereKey($lyricIDs)->where('status', '=', 'pending')->where('submitted_by', '!=', auth()->id() ?? 0)->exists()) {
                        $fail(__('Only the person who added synced lyrics can suggest them.'));
                    }
                }]),
        ];
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Artwork)
            ->singleFile();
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
            'original_title' => [
                'title' => __('Title'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
                ],
                'selected' => null,
            ],
            'artist' => [
                'title' => __('Artist'),
                'options' => [
                    'Default' => null,
                    'A-Z' => 'asc',
                    'Z-A' => 'desc',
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
        return [];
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
            ->with(['translations', 'mediaStat']);
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return EloquentCollection::make($models)->loadMissing(['translations', 'mediaStat']);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        $song = $this->toArray();
        $song['letter'] = str_index($this->original_title);
        $song['translations'] = $this->translations
            ->select(['locale', 'title', 'lyrics']);
        $song['media_stat'] = $this->mediaStat?->toSearchableArray();
        $song['created_at'] = $this->created_at?->timestamp;
        $song['updated_at'] = $this->updated_at?->timestamp;

        if (empty($song['rank_total'])) {
            unset($song['rank_total']);
        }

        return $song;
    }

    /**
     * Get the media-songs relationship.
     *
     * @return HasMany
     */
    public function mediaSongs(): HasMany
    {
        return $this->hasMany(MediaSong::class);
    }

    /**
     * Get the song's synced lyrics across all sources.
     *
     * @return HasMany
     */
    public function lyrics(): HasMany
    {
        return $this->hasMany(SongLyric::class);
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
     * Get the anime-songs relationship.
     *
     * @return MorphToMany
     */
    public function anime(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(Anime::class, 'model', MediaSong::class),
        )->withTimestamps();
    }

    /**
     * Get the game-songs relationship.
     *
     * @return MorphToMany
     */
    public function games(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(Game::class, 'model', MediaSong::class),
        )->withTimestamps();
    }

    /**
     * The media rating relationship of the song.
     *
     * @return MorphMany
     */
    function ratings(): MorphMany
    {
        return $this->morphMany(MediaRating::class, 'model')
            ->where('model_type', Song::class);
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saved(function (Song $song): void {
            foreach (['en', 'ja'] as $locale) {
                SongTranslation::firstOrCreate(
                    [
                        'song_id' => $song->id,
                        'locale' => $locale,
                    ],
                    [
                        'title' => $song->original_title,
                    ]
                );
            }
        });
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('songs.details', $this))
            ->setChangeFrequency('daily')
            ->setLastModificationDate($this->updated_at);
    }
}
