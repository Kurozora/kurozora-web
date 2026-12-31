<?php

namespace App\Traits\Model;

use App\Models\MediaProvider;
use App\Support\SoftDeleteCascade;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasMediaProviders
{
    /**
     * Bootstrap the model with Providers.
     *
     * @return void
     */
    public static function bootHasMediaProviders(): void
    {
        SoftDeleteCascade::register(static::class, fn (Model $model) => $model->mediaProviders());
    }

    /**
     * Get the model's pages on streaming providers.
     *
     * @return MorphMany
     */
    public function mediaProviders(): MorphMany
    {
        return $this->morphMany(MediaProvider::class, 'model');
    }

    /**
     * Get the pages people can watch the model on, by provider name.
     *
     * @return Attribute
     */
    protected function watchLinks(): Attribute
    {
        return Attribute::get(function () {
            $coveredCountries = [];

            return $this->mediaProviders
                ->filter(fn (MediaProvider $mediaProvider) => $mediaProvider->provider !== null)
                ->sortBy([
                    fn (MediaProvider $first, MediaProvider $second) => strcasecmp($first->provider->original_name, $second->provider->original_name),
                    fn (MediaProvider $first, MediaProvider $second) => count($second->countries ?? []) <=> count($first->countries ?? []),
                    fn (MediaProvider $first, MediaProvider $second) => $first->id <=> $second->id,
                ])
                ->filter(function (MediaProvider $mediaProvider) use (&$coveredCountries) {
                    $covered = $coveredCountries[$mediaProvider->provider_id] ?? null;
                    $newCountries = array_diff($mediaProvider->countries ?? [], $covered ?? []);
                    $coveredCountries[$mediaProvider->provider_id] = [...($covered ?? []), ...$newCountries];

                    return $covered === null || $newCountries !== [];
                })
                ->values();
        });
    }
}
