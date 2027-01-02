<?php

namespace App\Models;

use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MangaEdition extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'manga_editions';
    protected $table = self::TABLE_NAME;

    /**
     * Relations touched when an edition changes.
     *
     * @var string[]
     */
    protected $touches = ['manga'];

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        SoftDeleteCascade::register(static::class, fn (MangaEdition $edition) => Volume::withoutGlobalScopes()
            ->where('manga_edition_id', '=', $edition->id));

        static::updated(function (MangaEdition $edition) {
            if ($edition->wasChanged('manga_id')) {
                Volume::withoutGlobalScopes()
                    ->where('manga_edition_id', '=', $edition->id)
                    ->update(['manga_id' => $edition->manga_id]);
            }
        });
    }

    /**
     * The query of the manga's longest edition.
     *
     * @param int $mangaID
     *
     * @return Builder
     */
    public static function longestOf(int $mangaID): Builder
    {
        return static::where('manga_id', '=', $mangaID)
            ->orderBy('volume_count', 'desc')
            ->orderBy('id')
            ->limit(1);
    }

    /**
     * The manga's longest edition, or a new one when it has none.
     *
     * @param int $mangaID
     *
     * @return MangaEdition
     */
    public static function longestOrCreate(int $mangaID): MangaEdition
    {
        return static::longestOf($mangaID)->first() ?? static::create(['manga_id' => $mangaID]);
    }

    /**
     * Counts the volumes of an edition again.
     *
     * @param int $editionID
     *
     * @return void
     */
    public static function recountVolumes(int $editionID): void
    {
        static::withoutGlobalScopes()
            ->whereKey($editionID)
            ->update([
                'volume_count' => Volume::withoutGlobalScopes()
                    ->where('manga_edition_id', '=', $editionID)
                    ->whereNull('deleted_at')
                    ->count(),
            ]);
    }

    /**
     * The manga the edition collects.
     *
     * @return BelongsTo
     */
    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class)
            ->withoutGlobalScopes();
    }

    /**
     * The company that publishes the edition.
     *
     * @return BelongsTo
     */
    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class)
            ->withoutGlobalScopes();
    }

    /**
     * The volumes of the edition, in reading order.
     *
     * @return HasMany
     */
    public function volumes(): HasMany
    {
        return $this->hasMany(Volume::class)
            ->orderBy('number_total');
    }
}
