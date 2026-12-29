<?php

namespace App\Traits\Model;

use App\Enums\Language;
use App\Enums\LanguageSupportType;
use App\Models\MediaLanguage;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait HasMediaLanguages
{
    /**
     * Bootstrap the model with Languages.
     *
     * @return void
     */
    public static function bootHasMediaLanguages(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaLanguages());
    }

    /**
     * Get the model's media languages.
     *
     * @return MorphMany
     */
    public function mediaLanguages(): MorphMany
    {
        return $this->morphMany(MediaLanguage::class, 'model');
    }

    /**
     * Load the number of distinct languages the model supports.
     *
     * @return static
     */
    public function loadSupportedLanguagesCount(): static
    {
        return $this->loadCount(['mediaLanguages as supported_languages_count' => fn (Builder $query) => $query->select(DB::raw('count(distinct language_id)'))]);
    }

    /**
     * Get the languages the model is voiced in.
     *
     * @return Attribute
     */
    protected function audioLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->languagesSupporting(LanguageSupportType::Audio()));
    }

    /**
     * Get the languages the model is subtitled in.
     *
     * @return Attribute
     */
    protected function subtitleLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->languagesSupporting(LanguageSupportType::Subtitles()));
    }

    /**
     * Get the languages the model's interface is translated into.
     *
     * @return Attribute
     */
    protected function interfaceLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->languagesSupporting(LanguageSupportType::Interface()));
    }

    /**
     * Get the languages the model's text is published in.
     *
     * @return Attribute
     */
    protected function textLanguages(): Attribute
    {
        return Attribute::get(fn () => $this->languagesSupporting(LanguageSupportType::Text()));
    }

    /**
     * Get the codes of the languages the model supports for the given support type.
     *
     * @param LanguageSupportType $type
     * @return array
     */
    protected function languageCodesSupporting(LanguageSupportType $type): array
    {
        return $this->mediaLanguages
            ->filter(fn (MediaLanguage $mediaLanguage) => $mediaLanguage->type->is($type))
            ->map(fn (MediaLanguage $mediaLanguage) => $mediaLanguage->language?->code)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Get the language the model was originally made in.
     *
     * @return string|null
     */
    public function originLanguage(): ?string
    {
        return origin_language($this->country_id);
    }

    /**
     * Get the language to lead with.
     *
     * @return Language|null
     */
    public function primaryLanguage(): ?Language
    {
        $languages = $this->sortedLanguages($this->mediaLanguages->pluck('language'));

        return $languages->firstWhere('code', '=', icu_locale())
            ?? $languages->firstWhere('code', '=', $this->originLanguage())
            ?? $languages->first();
    }

    /**
     * Get the support types of the model's primary language.
     *
     * @return Collection
     */
    public function primaryLanguageTypes(): Collection
    {
        $primary = $this->primaryLanguage();

        if ($primary === null) {
            return collect();
        }

        return $this->mediaLanguages
            ->where('language_id', '=', $primary->value)
            ->pluck('type')
            ->map(fn (LanguageSupportType $type) => $type->value)
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Get the languages the model supports for the given support type.
     *
     * @param LanguageSupportType $type
     * @return Collection
     */
    protected function languagesSupporting(LanguageSupportType $type): Collection
    {
        return $this->sortedLanguages($this->mediaLanguages
            ->filter(fn (MediaLanguage $mediaLanguage) => $mediaLanguage->type->is($type))
            ->pluck('language'));
    }

    /**
     * The distinct languages in alphabetical order.
     *
     * @param Collection $languages
     * @return Collection
     */
    private function sortedLanguages(Collection $languages): Collection
    {
        $positions = array_flip(array_keys(Language::names()));

        return $languages->filter()
            ->unique(fn (Language $language) => $language->value)
            ->sortBy(fn (Language $language) => $positions[$language->value])
            ->values();
    }
}
