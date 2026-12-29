<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Holds every translation of small lookups for the length of a request.
 */
class SharedTranslations
{
    /**
     * The loaded translations by model, connection, language and entry.
     *
     * @var array
     */
    private array $translations = [];

    /**
     * The translation of an entry in a language.
     *
     * @param Model  $entry
     * @param string $locale
     * @param string $fallbackLocale
     *
     * @return Model|null
     */
    public function find(Model $entry, string $locale, string $fallbackLocale): ?Model
    {
        $translationClass = $entry->getTranslationModelName();
        $connection = $entry->getConnection()->getName();

        if (!isset($this->translations[$translationClass][$connection][$locale])) {
            $this->load($entry, $connection, array_unique([$locale, $fallbackLocale]));
        }

        return $this->translations[$translationClass][$connection][$locale]->get($entry->getKey());
    }

    /**
     * Drop the loaded translations of a model.
     *
     * @param string $translationClass
     *
     * @return void
     */
    public function forget(string $translationClass): void
    {
        unset($this->translations[$translationClass]);
    }

    /**
     * Load the missing languages of an entry's model.
     *
     * @param Model    $entry
     * @param string   $connection
     * @param string[] $locales
     *
     * @return void
     */
    private function load(Model $entry, string $connection, array $locales): void
    {
        $translationClass = $entry->getTranslationModelName();
        $localeKey = $entry->getLocaleKey();
        $locales = array_values(array_diff($locales, array_keys($this->translations[$translationClass][$connection] ?? [])));

        $translations = $translationClass::on($connection)
            ->whereIn($localeKey, $locales)
            ->get()
            ->groupBy($localeKey);

        foreach ($locales as $locale) {
            $this->translations[$translationClass][$connection][$locale] = $translations->get($locale, new Collection)
                ->keyBy($entry->getTranslationRelationKey());
        }
    }
}
