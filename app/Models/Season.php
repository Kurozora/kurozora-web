<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Traits\InteractsWithMediaExtension;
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
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

class Season extends KModel implements HasMedia, Sitemapable
{
    use HasFactory,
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
