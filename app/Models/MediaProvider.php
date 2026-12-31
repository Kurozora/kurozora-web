<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Locale;

class MediaProvider extends MorphPivot
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_providers';
    protected $table = self::TABLE_NAME;

    /**
     * The most countries named before only their number is shown.
     *
     * @var int
     */
    const int MAXIMUM_NAMED_COUNTRIES = 2;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The countries the title is available in.
     *
     * @return Attribute
     */
    protected function countries(): Attribute
    {
        return Attribute::make(
            get: fn (?string $countries) => self::countryCodes($countries),
            set: function (array|string|null $countries) {
                $countryCodes = self::countryCodes($countries);

                return $countryCodes === null ? null : json_encode($countryCodes, JSON_THROW_ON_ERROR);
            },
        );
    }

    /**
     * The country codes in a list, a stored value or typed text.
     *
     * @param array|string|null $countries
     *
     * @return string[]|null
     */
    public static function countryCodes(array|string|null $countries): ?array
    {
        if (is_string($countries)) {
            $countries = json_validate($countries) ? (array) json_decode($countries, true) : preg_split('/[\s,]+/', $countries, flags: PREG_SPLIT_NO_EMPTY);
        }

        $countryCodes = array_unique(array_map(strtolower(...), $countries ?? []));
        sort($countryCodes);

        return $countryCodes ?: null;
    }

    /**
     * Returns the model in the media provider.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The provider belonging to the media provider.
     *
     * @return BelongsTo
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * The names of the countries the title is available in, in the current language.
     *
     * @return Attribute
     */
    protected function countryNames(): Attribute
    {
        return Attribute::get(fn () => collect($this->countries)
            ->map(fn (string $country) => Locale::getDisplayRegion('-' . strtoupper($country), app()->getLocale()))
            ->sort()
            ->values());
    }

    /**
     * Where the title is available, or null when it isn't known.
     *
     * @return Attribute
     */
    protected function countrySummary(): Attribute
    {
        return Attribute::get(function () {
            $count = count($this->countries ?? []);

            return match (true) {
                $count === 0 => null,
                $count <= self::MAXIMUM_NAMED_COUNTRIES => localized_list($this->country_names),
                default => trans_choice('{1} :x country|[2,*] :x countries', $count, ['x' => $count]),
            };
        });
    }
}
