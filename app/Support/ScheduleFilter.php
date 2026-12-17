<?php

namespace App\Support;

use Exception;

final class ScheduleFilter
{
    /**
     * Compiles weekdays in the viewer's timezone into a Meilisearch expression.
     *
     * @param string $dayField
     * @param array  $days
     * @param array  $searchFilters
     *
     * @return string|null
     */
    public static function days(string $dayField, array $days, array $searchFilters): ?string
    {
        if (empty($days)) {
            return null;
        }

        $timeField = $dayField === 'air_day' ? 'air_time_minutes' : 'publication_time_minutes';
        $timeField = in_array($timeField, $searchFilters, true) ? $timeField : null;
        $shift = self::minutesBehindJapan();

        $expressions = array_map(function ($day) use ($dayField, $timeField, $shift) {
            return self::localDayExpression($dayField, $timeField, (int) $day, $shift);
        }, $days);

        return '(' . implode(' OR ', $expressions) . ')';
    }

    /**
     * Compiles parts of the day in the viewer's timezone into a Meilisearch expression.
     *
     * @param string $timeField
     * @param array  $parts
     *
     * @return string|null
     */
    public static function dayParts(string $timeField, array $parts): ?string
    {
        $shift = self::minutesBehindJapan();
        $defaultMinutes = minutes_past_midnight('09:00');
        $ranges = [];

        foreach ($parts as $part) {
            foreach (self::dayPartRanges((int) $part, $shift) as $range) {
                $ranges[] = sprintf('(%s >= %d AND %s < %d)', $timeField, $range[0], $timeField, $range[1]);

                if ($range[0] <= $defaultMinutes && $defaultMinutes < $range[1]) {
                    $ranges[] = sprintf('%s IS NULL', $timeField);
                }
            }
        }

        return empty($ranges) ? null : '(' . implode(' OR ', $ranges) . ')';
    }

    /**
     * Compiles a time of day in the viewer's timezone into a Meilisearch expression.
     *
     * @param string $field
     * @param string $time
     *
     * @return string|null
     */
    public static function time(string $field, string $time): ?string
    {
        $localMinutes = minutes_past_midnight($time);

        if ($localMinutes === null) {
            return null;
        }

        $timeField = $field === 'air_time' ? 'air_time_minutes' : 'publication_time_minutes';
        $japanMinutes = (($localMinutes + self::minutesBehindJapan()) % 1440 + 1440) % 1440;

        if ($japanMinutes === minutes_past_midnight('09:00')) {
            return sprintf('(%s = %d OR %s IS NULL)', $timeField, $japanMinutes, $timeField);
        }

        return sprintf('%s = %d', $timeField, $japanMinutes);
    }

    /**
     * Compiles a single weekday into a Japanese broadcast window.
     *
     * @param string      $dayField
     * @param string|null $timeField
     * @param int         $localDay
     * @param int         $shift
     *
     * @return string
     */
    private static function localDayExpression(string $dayField, ?string $timeField, int $localDay, int $shift): string
    {
        $start = ((($localDay * 1440) + $shift) % 10080 + 10080) % 10080;
        $defaultStart = (($start - minutes_past_midnight('09:00')) % 10080 + 10080) % 10080;
        $defaultDay = intdiv($defaultStart + 1439, 1440) % 7;

        if ($timeField === null) {
            return sprintf('%s = %d', $dayField, $defaultDay);
        }

        $day = intdiv($start, 1440);
        $offset = $start % 1440;

        if ($offset === 0) {
            return sprintf('%s = %d', $dayField, $day);
        }

        return sprintf(
            '((%s = %d AND %s >= %d) OR (%s = %d AND %s < %d) OR (%s = %d AND %s IS NULL))',
            $dayField,
            $day,
            $timeField,
            $offset,
            $dayField,
            ($day + 1) % 7,
            $timeField,
            $offset,
            $dayField,
            $defaultDay,
            $timeField
        );
    }

    /**
     * Returns the Japanese minute ranges a part of day covers.
     *
     * @param int $part
     * @param int $shift
     *
     * @return array
     */
    private static function dayPartRanges(int $part, int $shift): array
    {
        $bounds = match ($part) {
            0 => [23, 6],
            1 => [6, 12],
            2 => [12, 18],
            3 => [18, 23],
            default => null,
        };

        if ($bounds === null) {
            return [];
        }

        [$startHour, $endHour] = $bounds;
        $localRanges = $startHour > $endHour
            ? [[$startHour * 60, 1440], [0, $endHour * 60]]
            : [[$startHour * 60, $endHour * 60]];

        $ranges = [];

        foreach ($localRanges as [$start, $end]) {
            $shiftedStart = (($start + $shift) % 1440 + 1440) % 1440;
            $shiftedEnd = (($end + $shift) % 1440 + 1440) % 1440;

            if ($shiftedEnd === 0) {
                $shiftedEnd = 1440;
            }

            if ($shiftedStart < $shiftedEnd) {
                $ranges[] = [$shiftedStart, $shiftedEnd];
                continue;
            }

            $ranges[] = [$shiftedStart, 1440];

            if ($shiftedEnd > 0 && $shiftedEnd < 1440) {
                $ranges[] = [0, $shiftedEnd];
            }
        }

        return array_values(array_filter($ranges, fn ($range) => $range[0] < $range[1]));
    }

    /**
     * Returns the minutes Japan runs ahead of the requester.
     *
     * @return int
     */
    private static function minutesBehindJapan(): int
    {
        $timezone = request()?->attributes->get('formatTimezone', 'UTC') ?? 'UTC';
        $now = now();

        try {
            $userOffset = $now->copy()->setTimezone($timezone)->utcOffset();
        } catch (Exception $exception) {
            $userOffset = 0;
        }

        return $now->copy()->setTimezone('Asia/Tokyo')->utcOffset() - $userOffset;
    }
}
