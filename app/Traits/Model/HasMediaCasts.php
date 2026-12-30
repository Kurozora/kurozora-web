<?php

namespace App\Traits\Model;

use App\Enums\Language;
use App\Models\Casting;
use App\Models\Character;
use App\Models\MediaCast;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait HasMediaCasts
{
    /**
     * Bootstrap the model with Casts.
     *
     * @return void
     */
    public static function bootHasMediaCasts(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaCasts());
    }

    /**
     * Get the model's cast.
     *
     * @return MorphMany
     */
    public function mediaCasts(): MorphMany
    {
        return $this->morphMany(MediaCast::class, 'model');
    }

    /**
     * Get the model's cast.
     *
     * @return MorphMany
     */
    public function cast(): MorphMany
    {
        return $this->mediaCasts();
    }

    /**
     * Get the model's cast voiced in the given language.
     *
     * @param Language|null $language
     *
     * @return MorphMany
     */
    public function castIn(?Language $language): MorphMany
    {
        $originLanguageID = Language::fromCode($this->originLanguage())?->value;
        $languageID = $language?->value ?? $this->castLanguages()->first()?->value;

        $characterLanguage = DB::table(Casting::TABLE_NAME . ' as sibling_castings')
            ->join(MediaCast::TABLE_NAME . ' as sibling_media_casts', 'sibling_media_casts.casting_id', '=', 'sibling_castings.id')
            ->whereColumn('sibling_castings.character_id', '=', Casting::TABLE_NAME . '.character_id')
            ->where('sibling_media_casts.model_type', '=', $this->getMorphClass())
            ->where('sibling_media_casts.model_id', '=', $this->getKey())
            ->whereNull('sibling_media_casts.deleted_at')
            ->selectRaw('coalesce(sibling_castings.language_id, 0)')
            ->orderByRaw('case when sibling_castings.language_id = ? then 0 when sibling_castings.language_id = ? then 1 when sibling_castings.language_id is null then 2 else 3 end', [$languageID ?? 0, $originLanguageID ?? 0])
            ->orderBy('sibling_castings.language_id')
            ->limit(1);

        return $this->mediaCasts()
            ->select(MediaCast::TABLE_NAME . '.*')
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->where(DB::raw('coalesce(' . Casting::TABLE_NAME . '.language_id, 0)'), '=', $characterLanguage);
    }

    /**
     * Get the languages the model's cast is voiced in, original language first.
     *
     * @return Collection
     */
    public function castLanguages(): Collection
    {
        $positions = array_flip(array_keys(Language::names()));
        $originLanguage = $this->originLanguage();

        return $this->mediaCasts()
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->whereNotNull(Casting::TABLE_NAME . '.language_id')
            ->distinct()
            ->pluck(Casting::TABLE_NAME . '.language_id')
            ->map(fn (int|string $languageID) => Language::coerce((int) $languageID))
            ->filter()
            ->sortBy(fn (Language $language) => [$language->code !== $originLanguage, $positions[$language->value]])
            ->values();
    }

    /**
     * Get the castings of the characters voiced by a single person in the given language, by character ID.
     *
     * @param Collection $characterIDs
     * @param int        $languageID
     *
     * @return Collection
     */
    public function soleCastings(Collection $characterIDs, int $languageID): Collection
    {
        if ($characterIDs->isEmpty()) {
            return collect();
        }

        return Casting::query()
            ->whereIn('character_id', $characterIDs->unique()->values()->all())
            ->where('language_id', '=', $languageID)
            ->whereHas('person')
            ->whereHas('mediaCasts', function ($query) {
                $query->where('model_type', '=', $this->getMorphClass())
                    ->where('model_id', '=', $this->getKey());
            })
            ->get()
            ->groupBy('character_id')
            ->filter(fn (Collection $castings) => $castings->count() === 1)
            ->map(fn (Collection $castings) => $castings->first());
    }

    /**
     * Get the model's characters.
     *
     * @return HasManyThrough
     */
    public function characters(): HasManyThrough
    {
        return $this->hasManyThrough(Character::class, Casting::class, MediaCast::TABLE_NAME . '.model_id', 'id', 'id', 'character_id')
            ->join(MediaCast::TABLE_NAME, MediaCast::TABLE_NAME . '.casting_id', '=', Casting::TABLE_NAME . '.id')
            ->where(MediaCast::TABLE_NAME . '.model_type', '=', $this->getMorphClass())
            ->whereNull(MediaCast::TABLE_NAME . '.deleted_at')
            ->distinct([Character::TABLE_NAME . '.id']);
    }

    /**
     * Get the model's castings.
     *
     * @return MorphToMany
     */
    public function castings(): MorphToMany
    {
        return $this->morphToMany(Casting::class, 'model', MediaCast::class)
            ->withPivot('cast_role_id')
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
