<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

class MediaStudio extends MorphPivot implements Sitemapable
{
    use HasFactory,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_studios';
    protected $table = self::TABLE_NAME;

    /**
     * The flags naming the roles a studio has on a title.
     *
     * @var string[]
     */
    const array ROLE_FLAGS = ['is_studio', 'is_producer', 'is_licensor', 'is_publisher', 'is_developer', 'is_serializer'];

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'is_licensor'   => 'boolean',
            'is_producer'   => 'boolean',
            'is_studio'     => 'boolean',
            'is_publisher'  => 'boolean',
            'is_developer'  => 'boolean',
            'is_serializer' => 'boolean',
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

        $refreshStudioTVRatings = function (MediaStudio $mediaStudio) {
            Studio::refreshTVRatings([$mediaStudio->getOriginal('studio_id'), $mediaStudio->studio_id], $mediaStudio->getConnectionName());
        };

        static::created($refreshStudioTVRatings);
        static::deleted($refreshStudioTVRatings);
        static::restored($refreshStudioTVRatings);
        static::updated(function (MediaStudio $mediaStudio) use ($refreshStudioTVRatings) {
            if ($mediaStudio->wasChanged(['studio_id', 'model_type', 'model_id'])) {
                $refreshStudioTVRatings($mediaStudio);
            }
        });
    }

    /**
     * Returns the anime belonging to the studio.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Returns the studio belonging to the anime.
     *
     * @return BelongsTo
     */
    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    /**
     * Convert the model to its sitemap representation.
     *
     * @return Url|string|array
     */
    public function toSitemapTag(): Url|string|array
    {
        return match ($this->model_type) {
            Anime::class => Url::create(route('anime.studios', $this->model))
                ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at),
            Manga::class => Url::create(route('manga.studios', $this->model))
                ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at),
            Game::class => Url::create(route('games.studios', $this->model))
                ->setChangeFrequency('weekly')
            ->setLastModificationDate($this->updated_at),
            LiveAction::class => Url::create(route('live-action.studios', $this->model))
                ->setChangeFrequency('weekly')
                ->setLastModificationDate($this->updated_at),
            default => [],
        };
    }
}
