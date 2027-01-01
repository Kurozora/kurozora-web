<?php

namespace App\Support;

use Carbon\Month;
use Closure;
use Collator;
use Locale;

final class FilterOptions
{
    /**
     * The durations in seconds offered for something watched.
     *
     * @var int[]
     */
    const array SCREEN_DURATIONS = [300, 900, 1800, 2700, 3600, 7200, 10800];

    /**
     * The durations in seconds offered for something read.
     *
     * @var int[]
     */
    const array READ_DURATIONS = [300, 600, 900, 1800, 3600];

    /**
     * The durations in seconds offered for something played.
     *
     * @var int[]
     */
    const array PLAY_DURATIONS = [7200, 18000, 36000, 72000, 180000, 360000];

    /**
     * The season counts offered.
     *
     * @var string[]
     */
    const array SEASON_COUNTS = ['1-1' => '1', '2-3' => '2-3', '4-6' => '4-6', '7-' => '7+'];

    /**
     * The episode counts and numbers offered.
     *
     * @var string[]
     */
    const array EPISODE_COUNTS = ['1-1' => '1', '2-12' => '2-12', '13-26' => '13-26', '27-50' => '27-50', '51-100' => '51-100', '101-' => '100+'];

    /**
     * The volume counts offered.
     *
     * @var string[]
     */
    const array VOLUME_COUNTS = ['1-1' => '1', '2-5' => '2-5', '6-15' => '6-15', '16-30' => '16-30', '31-' => '31+'];

    /**
     * The chapter counts offered.
     *
     * @var string[]
     */
    const array CHAPTER_COUNTS = ['1-25' => '1-25', '26-100' => '26-100', '101-300' => '101-300', '301-' => '301+'];

    /**
     * The page counts offered.
     *
     * @var string[]
     */
    const array PAGE_COUNTS = ['1-50' => '1-50', '51-150' => '51-150', '151-400' => '151-400', '401-' => '401+'];

    /**
     * The edition counts offered.
     *
     * @var string[]
     */
    const array EDITION_COUNTS = ['1-1' => '1', '2-3' => '2-3', '4-' => '4+'];

    /**
     * The ages offered.
     *
     * @var string[]
     */
    const array AGES = ['0-12' => '0-12', '13-17' => '13-17', '18-29' => '18-29', '30-' => '30+'];

    /**
     * The given names limited to the indexed values, or all of them when none are known.
     *
     * @param string[] $names
     * @param array    $values
     *
     * @return string[]
     */
    public static function indexed(array $names, array $values): array
    {
        return $values === [] ? $names : array_intersect_key($names, array_flip($values));
    }

    /**
     * The language filters of a title.
     *
     * @param string[] $titles
     * @param array[]  $values
     *
     * @return array[]
     */
    public static function languageFilters(array $titles, array $values): array
    {
        $filters = [];

        foreach ($titles as $attribute => $title) {
            $codes = $values[$attribute];

            $filters[$attribute] = [
                'title' => $title,
                'section' => __('Languages'),
                'type' => 'multiselect',
                'options' => self::languages($codes),
                'suggested' => array_values(array_intersect(array_unique([app()->getLocale(), 'ja']), $codes)),
                'selected' => null,
            ];
        }

        return $filters;
    }

    /**
     * The names of the given languages keyed by their code, in alphabetical order.
     *
     * @param string[] $codes
     *
     * @return array
     */
    public static function languages(array $codes): array
    {
        return self::sortedNames($codes, fn (string $code, string $locale) => mb_ucfirst(Locale::getDisplayLanguage($code, $locale)));
    }

    /**
     * The names of the given countries keyed by their code, in alphabetical order.
     *
     * @param string[] $codes
     *
     * @return array
     */
    public static function countries(array $codes): array
    {
        return self::sortedNames($codes, fn (string $code, string $locale) => Locale::getDisplayRegion('-' . $code, $locale));
    }

    /**
     * The names of the given codes in alphabetical order.
     *
     * @param string[] $codes
     * @param Closure  $name
     *
     * @return array
     */
    private static function sortedNames(array $codes, Closure $name): array
    {
        $locale = app()->getLocale();
        $names = [];

        foreach ($codes as $code) {
            $names[$code] = $name($code, $locale);
        }

        new Collator($locale)->asort($names);

        return $names;
    }

    /**
     * The months of the year keyed by their number.
     *
     * @return array
     */
    public static function months(): array
    {
        return collect(Month::cases())
            ->mapWithKeys(fn (Month $month) => [$month->value => $month->name])
            ->all();
    }

    /**
     * The parts of the day keyed by the value the search filters read.
     *
     * @return array
     */
    public static function dayParts(): array
    {
        return [
            __('Late Night'),
            __('Morning'),
            __('Afternoon'),
            __('Evening'),
        ];
    }

    /**
     * The hours each part of the day spans.
     *
     * @return array
     */
    public static function dayPartHours(): array
    {
        return array_map(function (int $part) {
            [$startHour, $endHour] = ScheduleFilter::dayPartBounds($part);

            return now()->setTime($startHour, 0)->isoFormat('LT') . ' - ' . now()->setTime($endHour, 0)->isoFormat('LT');
        }, array_keys(self::dayParts()));
    }

    /**
     * The number and the unit a duration reads as.
     *
     * @param int $seconds
     *
     * @return array
     */
    public static function durationParts(int $seconds): array
    {
        return $seconds >= 3600
            ? [(int) round($seconds / 3600), __('hr')]
            : [(int) round($seconds / 60), __('min')];
    }
}
