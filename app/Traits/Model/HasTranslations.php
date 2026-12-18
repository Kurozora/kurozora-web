<?php

namespace App\Traits\Model;

use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait HasTranslations
{
    use Translatable {
        getAttribute as getTranslatableAttribute;
    }

    /**
     * Get an attribute from the model.
     *
     * @param string $key
     *
     * @return mixed
     */
    public function getAttribute($key)
    {
        if (!$this->isTranslationAttribute($key)) {
            return str_contains($key, ':')
                ? $this->getTranslatableAttribute($key)
                : parent::getAttribute($key);
        }

        $translation = $this->getTranslation($this->locale());

        if ($translation === null) {
            return $this->getAttributeValue($key);
        }

        $value = $translation->getAttribute($key);

        if ($this->isEmptyTranslatableAttribute($key, $value) && $this->usePropertyFallback()) {
            $value = $this->getTranslation($this->getFallbackLocale(), false)?->getAttribute($key);
        }

        if ($this->hasGetMutator($key)) {
            $this->attributes[$key] = $value;

            return $this->getAttributeValue($key);
        }

        return $value;
    }

    /**
     * Get the translation in the given locale, or in a fallback locale.
     *
     * @param string|null $locale
     * @param bool|null   $withFallback
     *
     * @return Model|null
     */
    public function getTranslation(?string $locale = null, ?bool $withFallback = null): ?Model
    {
        $locale = $locale ?: $this->locale();

        if ($translation = $this->getTranslationByLocaleKey($locale)) {
            return $translation;
        }

        if (!($withFallback ?? $this->useFallback())) {
            return null;
        }

        $configFallbackLocale = $this->getFallbackLocale();
        $fallbackLocale = $this->getFallbackLocale($locale);

        if ($fallbackLocale) {
            if ($translation = $this->getTranslationByLocaleKey($fallbackLocale)) {
                return $translation;
            }

            if (is_string($configFallbackLocale) && $fallbackLocale !== $configFallbackLocale && $translation = $this->getTranslationByLocaleKey($configFallbackLocale)) {
                return $translation;
            }
        }

        if ($configFallbackLocale === null) {
            foreach ($this->getLocalesHelper()->all() as $configuredLocale) {
                if ($locale !== $configuredLocale && $fallbackLocale !== $configuredLocale && $translation = $this->getTranslationByLocaleKey($configuredLocale)) {
                    return $translation;
                }
            }
        }

        return null;
    }

    /**
     * The model's translation relationship.
     *
     * @return HasOne
     */
    public function translation(): HasOne
    {
        $locale = $this->locale();
        $column = $this->getTranslationsTable() . '.' . $this->getLocaleKey();

        if (!$this->useFallback()) {
            return $this->hasOne($this->getTranslationModelName(), $this->getTranslationRelationKey())
                ->where($column, $locale);
        }

        $locales = array_values(array_unique(array_filter([
            $locale,
            $this->getFallbackLocale($locale),
            $this->getFallbackLocale(),
        ])));

        $cases = collect($locales)
            ->map(fn($l, $index) => "WHEN ? THEN $index")
            ->implode(' ');

        return $this->hasOne($this->getTranslationModelName(), $this->getTranslationRelationKey())
            ->whereIn($column, $locales)
            ->orderByRaw("CASE $column $cases END", $locales);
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
        if ($this->relationLoaded('translation')) {
            $translation = $this->getRelation('translation');

            if ($translation && $translation->getAttribute($this->getLocaleKey()) == $key) {
                return $translation;
            }

            if (!$this->relationLoaded('translations')) {
                return null;
            }
        }

        return $this->translations->firstWhere($this->getLocaleKey(), $key);
    }
}
