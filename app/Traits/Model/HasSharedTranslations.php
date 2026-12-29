<?php

namespace App\Traits\Model;

use App\Support\SharedTranslations;
use Collator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

trait HasSharedTranslations
{
    use HasTranslations {
        getTranslationByLocaleKey as getLoadedTranslationByLocaleKey;
        getTranslationOrNew as getLoadedTranslationOrNew;
    }

    /**
     * The entries sorted by their name in the current language.
     *
     * @param Collection $entries
     *
     * @return Collection
     */
    public static function sortByName(Collection $entries): Collection
    {
        $collator = new Collator(app()->getLocale());

        return $entries
            ->sort(fn (Model $first, Model $second) => $collator->compare((string) $first->name, (string) $second->name))
            ->values();
    }

    /**
     * Narrow the query to the entries with a name containing the search in any language.
     *
     * @param Builder $query
     * @param string  $search
     *
     * @return void
     */
    public function scopeWhereNameContains(Builder $query, string $search): void
    {
        $prefix = addcslashes($search, '%_\\') . '%';
        $column = $this->qualifyColumn('original_name');

        $query->where(fn (Builder $query) => $query->where($column, 'like', '%' . $prefix)
            ->orWhereHas('translations', fn (Builder $query) => $query->where('name', 'like', '%' . $prefix)))
            ->orderByRaw($column . ' = ? DESC, ' . $column . ' LIKE ? DESC', [$search, $prefix])
            ->orderBy($column);
    }

    /**
     * Get the translation in the given locale for editing, or a new one.
     *
     * @param string|null $locale
     *
     * @return Model
     */
    public function getTranslationOrNew(?string $locale = null): Model
    {
        // Only the model's own translations are saved with it.
        if ($this->exists) {
            $this->loadMissing('translations');
        }

        return $this->getLoadedTranslationOrNew($locale);
    }

    /**
     * Get the translation by locale key.
     *
     * @param string $key
     *
     * @return Model|null
     */
    protected function getTranslationByLocaleKey(string $key): ?Model
    {
        if (!$this->exists || $this->relationLoaded('translation') || $this->relationLoaded('translations')) {
            return $this->getLoadedTranslationByLocaleKey($key);
        }

        return app(SharedTranslations::class)->find($this, $key, $this->getFallbackLocale() ?? $key);
    }
}
