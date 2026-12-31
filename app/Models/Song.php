<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Rules\ValidateAppleMusicSong;
use App\Support\ContributionField;
use App\Support\EntryPresentation;
use App\Support\LookupContributionFields;
use App\Support\OrderOptions;
use App\Support\SongArtistMatcher;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Actionable;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasMediaRatings;
use App\Traits\Model\HasMediaStat;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasTvRatedRelations;
use App\Traits\Model\HasViews;
use App\Traits\Model\Noteable;
use App\Traits\Model\RedirectsMergedEntries;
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
        RedirectsMergedEntries,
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
            self::artistsField(),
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
     * The people and characters who sing the song.
     *
     * @return ContributionField
     */
    public static function artistsField(): ContributionField
    {
        [$withImages, $firstImage] = EntryPresentation::callables();

        return ContributionField::rows('artists', __('Artists'), ContributionRisk::Medium, MediaArtist::class, 'model', ['character_id', 'person_id', 'language_id'], ['position'])
            ->through(Casting::class, 'casting_id', ['character_id', 'person_id', 'language_id'])
            ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                $characters = Character::withoutGlobalScopes()
                    ->with(['translation', ...$withImages(MediaCollection::Profile)])
                    ->whereKey(array_filter(array_column($entries, 'character_id')))
                    ->get()
                    ->keyBy('id');
                $people = Person::withoutGlobalScopes()
                    ->with($withImages(MediaCollection::Profile))
                    ->whereKey(array_filter(array_column($entries, 'person_id')))
                    ->get(['id', 'first_name', 'last_name'])
                    ->keyBy('id');
                $languageNames = Language::names();

                return array_map(function (array $entry) use ($characters, $people, $languageNames, $firstImage) {
                    $character = $characters->get($entry['character_id'] ?? 0);
                    $person = $people->get($entry['person_id'] ?? 0);

                    return [
                        'text' => self::artistCredit($character?->name, $person?->full_name),
                        'detail' => isset($entry['language_id']) ? $languageNames[$entry['language_id']] ?? null : null,
                        'images' => array_values(array_filter([
                            $character ? $firstImage($character, MediaCollection::Profile, 'person_poster') : null,
                            $person ? $firstImage($person, MediaCollection::Profile, 'person_poster') : null,
                        ])),
                    ];
                }, $entries);
            })
            ->rules(['nullable', 'array', 'max:50'], [
                'character_id' => ['nullable', 'required_without:artists.*.person_id', 'integer', Rule::exists(Character::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'person_id' => ['nullable', 'required_without:artists.*.character_id', 'integer', Rule::exists(Person::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'language_id' => ['nullable', 'integer', Rule::in(Language::getValues())],
                'position' => ['nullable', 'integer', 'min:1', 'max:1000'],
            ])
            ->help(__('A person who sings as themselves, a character, or a character and the person voicing them.'));
    }

    /**
     * How an artist reads in a credit.
     *
     * @param string|null $characterName
     * @param string|null $personName
     *
     * @return string
     */
    public static function artistCredit(?string $characterName, ?string $personName): string
    {
        return match (true) {
            filled($characterName) && filled($personName) => __(':character (CV: :person)', ['character' => $characterName, 'person' => $personName]),
            filled($characterName) => $characterName,
            filled($personName) => $personName,
            default => __('Unknown artist'),
        };
    }

    /**
     * A song title without its native script part, in a form that ignores case and punctuation.
     *
     * @param string|null $title
     *
     * @return string
     */
    public static function titleKey(?string $title): string
    {
        $romanizedTitle = strtr((string) $title, ['（' => '(', '）' => ')']);

        do {
            $previousTitle = $romanizedTitle;
            $romanizedTitle = preg_replace_callback('/\s*\(([^()]*)\)/u', fn (array $match) => preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u', $match[1]) === 1 ? '' : ' ' . $match[1], $romanizedTitle);
        } while ($romanizedTitle !== $previousTitle);

        $titleKey = SongArtistMatcher::nameKey($romanizedTitle);

        return $titleKey === '' ? SongArtistMatcher::nameKey($title) : $titleKey;
    }

    /**
     * An artist credit without voice actors and native script names, in a comparable form.
     *
     * @param string|null $artist
     *
     * @return string
     */
    public static function artistKey(?string $artist): string
    {
        $credit = preg_replace('/\s*\[[^\[\]]*]/u', '', strtr((string) SongArtistMatcher::cleanCredit($artist), ['（' => '(', '）' => ')', '【' => '[', '】' => ']']));

        do {
            $previousCredit = $credit;
            $credit = preg_replace_callback('/\s*\(([^()]*)\)/u', fn (array $match) => preg_match('/^\s*(?:CV|C\.V\.)\b|[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/iu', $match[1]) === 1 ? '' : ' ' . $match[1], $credit);
        } while ($credit !== $previousCredit);

        return SongArtistMatcher::nameKey($credit);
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
        return [
            'has_synced_lyrics' => [
                'title' => __('Synced Lyrics'),
                'type' => 'bool',
                'options' => [
                    __('Available'),
                    __('Missing'),
                ],
                'selected' => null,
            ],
        ];
    }

    /**
     * The check for approved synced lyrics the search index stores.
     *
     * @return array
     */
    protected static function syncedLyricsExistence(): array
    {
        return ['lyrics as has_synced_lyrics' => fn ($query) => $query->where('status', '=', 'approved')];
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
            ->with(['translations', 'mediaStat', 'artists' => ['character.translations', 'person']])
            ->withExists(self::syncedLyricsExistence());
    }

    /**
     * Modify the collection of models being made searchable.
     *
     * @param BaseCollection $models
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        return EloquentCollection::make($models)
            ->loadMissing(['translations', 'mediaStat', 'artists' => ['character.translations', 'person']])
            ->loadExists(self::syncedLyricsExistence());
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
        $song['artist_names'] = $this->artists
            ->flatMap(fn (MediaArtist $artist) => [
                ...($artist->character?->translations->pluck('name')->all() ?? []),
                $artist->person?->full_name,
                trim($artist->person?->family_name . $artist->person?->given_name),
            ])
            ->filter()
            ->unique()
            ->values()
            ->all();
        unset($song['artists']);
        $song['has_synced_lyrics'] = (int) ($this->getAttributes()['has_synced_lyrics'] ?? $this->lyrics()->where('status', '=', 'approved')->exists());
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
     * Get the people and characters who sing the song, in credit order.
     *
     * @return MorphMany
     */
    public function artists(): MorphMany
    {
        return $this->morphMany(MediaArtist::class, 'model')
            ->orderBy('position')
            ->orderBy('id');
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
     * Get the live action-songs relationship.
     *
     * @return MorphToMany
     */
    public function liveActions(): MorphToMany
    {
        return $this->viewableViaParent(
            $this->morphedByMany(LiveAction::class, 'model', MediaSong::class),
        )->withTimestamps();
    }

    /**
     * The addresses of the song on music services.
     *
     * @return array
     */
    public function serviceLinks(): array
    {
        return array_filter([
            'amazon' => $this->amazon_id ? config('services.amazon.music.albums') . $this->amazon_id : null,
            'deezer' => $this->deezer_id ? config('services.deezer.track') . $this->deezer_id : null,
            'spotify' => $this->spotify_id ? config('services.spotify.track') . $this->spotify_id : null,
            'youtube' => $this->youtube_id ? config('services.youtube.music.watch') . $this->youtube_id : null,
        ]);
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
