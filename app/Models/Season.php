<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Support\ContributionField;
use App\Support\SoftDeleteCascade;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\HasViews;
use App\Traits\Model\TvRated;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

class Season extends KModel implements HasMedia, Sitemapable
{
    use Contributable,
        HasFactory,
        HasPublicID,
        HasTranslations,
        HasViews,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        SoftDeletes,
        TvRated;

    // Maximum relationships fetch limit
    const int MAXIMUM_RELATIONSHIPS_LIMIT = 10;

    // TVDB series whose season mappings and episode links are maintained by hand
    const array HAND_MAPPED_TVDB_IDS = [
        81797, // One Piece
        72454, // Detective Conan
        76703, // Pokémon
    ];

    // Table name
    const string TABLE_NAME = 'seasons';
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
            'is_nsfw' => 'bool',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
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

        SoftDeleteCascade::register(static::class, fn (Season $season) => Episode::withoutGlobalScopes()->where('season_id', '=', $season->id));
        static::softDeleted(fn (Season $season) => Episode::withoutGlobalScopes()->where('season_id', '=', $season->id)->unsearchable());
        static::restored(fn (Season $season) => Episode::withoutGlobalScopes()->where('season_id', '=', $season->id)->whereNull('deleted_at')->searchable());

        static::creating(function (Season $season) {
            if (!is_null($season->tv_rating_id) && !is_null($season->is_nsfw)) {
                return;
            }

            $anime = $season->relationLoaded('anime')
                ? $season->anime
                : $season->anime()->first(['tv_rating_id', 'is_nsfw']);

            if (!$anime) {
                return;
            }

            $season->tv_rating_id = $anime->tv_rating_id;
            $season->is_nsfw = $anime->is_nsfw;
        });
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
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Poster)
            ->useFallbackUrl($this->anime?->getFirstMediaFullUrl(MediaCollection::Poster()) ?? '')
            ->singleFile();
    }

    /**
     * Returns the Anime that owns the season
     *
     * @return BelongsTo
     */
    public function anime(): BelongsTo
    {
        return $this->belongsTo(Anime::class)
            ->withoutGlobalScopes();
    }

    /**
     * Returns the episodes associated with the season
     *
     * @return HasMany
     */
    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)
            ->withoutGlobalScopes();
    }

    /**
     * Returns the episodes associated with the season
     *
     * @return HasManyThrough
     */
    public function episodesMediaStats(): HasManyThrough
    {
        return $this->hasManyThrough(MediaStat::class, Episode::class, 'season_id', 'model_id')
            ->where('model_type', '=', Episode::class);
    }

    /**
     * Returns the cast of the season's episodes.
     *
     * @return Builder
     */
    public function episodeCast(): Builder
    {
        return MediaCast::where('model_type', '=', Episode::class)
            ->whereIn('model_id', $this->episodes()->select(Episode::TABLE_NAME . '.id'));
    }

    /**
     * Returns the characters cast in the season's episodes.
     *
     * @return Builder
     */
    public function episodeCharacters(): Builder
    {
        return Character::whereIn('id', Casting::select('character_id')->whereIn('id', $this->episodeCast()->select('casting_id')));
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param  Model|\Illuminate\Database\Eloquent\Relations\Relation  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): Builder
    {
        return $this->withoutGlobalScopesExceptSoftDeletes(parent::resolveRouteBindingQuery($query, $value, $field));
    }

    /**
     * The column naming the anime a new season belongs to.
     *
     * @return string
     */
    public static function contributionParentKey(): string
    {
        return 'anime_id';
    }

    /**
     * The relation to the anime a new season belongs to.
     *
     * @return string
     */
    public static function contributionParentRelation(): string
    {
        return 'anime';
    }

    /**
     * The values a new season of the anime starts with.
     *
     * @param Model $anime
     *
     * @return array
     */
    public static function contributionCreateDefaults(Model $anime): array
    {
        return [
            'tv_rating_id' => $anime->getAttribute('tv_rating_id'),
            'is_nsfw' => (bool) $anime->getAttribute('is_nsfw'),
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
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Low)
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->help(__('Usually the name of the story arc. When it has none, Season and its number.'))
                ->rules(['required', 'string', 'max:255']),
            ContributionField::column('started_at', __('First Aired'), ContributionRisk::Medium)
                ->help(__('When its first episode aired in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d H:i:s']),
            ContributionField::column('ended_at', __('Last Aired'), ContributionRisk::Medium)
                ->help(__('When its last episode aired in Japan.'))
                ->rules(['nullable', 'date_format:Y-m-d H:i:s']),
            ...ContributionField::audienceFields(),
            ContributionField::column('number', __('Season Number'), ContributionRisk::High)
                ->help(__('Its place among the anime’s seasons.'))
                ->rules(fn (Season $season) => [
                    'required',
                    'integer',
                    'min:1',
                    'max:2147483647',
                    Rule::unique(self::TABLE_NAME, 'number')->where('anime_id', $season->anime_id)->ignore($season->id),
                ]),
            ContributionField::column('anime_id', __('Anime'), ContributionRisk::High)
                ->displayUsing(fn (mixed $animeID) => is_numeric($animeID)
                    ? (Anime::withoutGlobalScopes()->with('translation')->find($animeID)?->title ?? (string) $animeID)
                    : (string) $animeID)
                ->rules([
                    'required',
                    'integer',
                    Rule::exists(Anime::TABLE_NAME, 'id')->whereNull('deleted_at'),
                ]),
            ContributionField::column('tvdb_season', __('TVDB Season'), ContributionRisk::High)
                ->help(__('The TVDB season this season takes its episodes from. TVDB season 0 holds the specials.'))
                ->rules(['nullable', 'integer', 'min:0', 'max:127']),
            ContributionField::column('tvdb_episode_offset', __('TVDB Episode Offset'), ContributionRisk::High)
                ->help(__('Subtracted from a TVDB episode number to get the episode number in this season.'))
                ->rules(['nullable', 'integer', 'min:-32768', 'max:32767']),
            ContributionField::imageList(MediaCollection::Poster, __('Poster'), ContributionRisk::High, true),
        ];
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('seasons.episodes', $this))
            ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at);
    }
}
