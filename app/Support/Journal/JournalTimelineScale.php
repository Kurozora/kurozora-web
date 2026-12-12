<?php

namespace App\Support\Journal;

class JournalTimelineScale
{
    /**
     * The start of the first day of the timeline.
     *
     * @var int $rangeStart
     */
    public int $rangeStart;

    /**
     * The start of the last day of the timeline.
     *
     * @var int $rangeEnd
     */
    public int $rangeEnd;

    /**
     * The start of each month inside the timeline.
     *
     * @var int[] $months
     */
    public array $months = [];

    /**
     * Create the scale of a timeline of the given anime.
     *
     * @param JournalSeries[] $series
     * @param int             $now
     */
    public function __construct(array $series, int $now)
    {
        $today = intdiv($now, 86400) * 86400;
        $earliestStart = empty($series) ? $today : min(array_map(fn (JournalSeries $series) => $series->startTimestamp, $series));

        $this->rangeStart = intdiv($earliestStart, 86400) * 86400 - 4 * 86400;
        $this->rangeEnd = $today + 5 * 86400;

        [$year, $month] = array_map('intval', explode('-', gmdate('Y-n', $this->rangeStart)));
        for ($monthStart = gmmktime(0, 0, 0, $month + 1, 1, $year); $monthStart < $this->rangeEnd; $monthStart = gmmktime(0, 0, 0, (int) gmdate('n', $monthStart) + 1, 1, (int) gmdate('Y', $monthStart))) {
            $this->months[] = $monthStart;
        }
    }

    /**
     * Returns the horizontal position of the given wall-clock time as a CSS percentage.
     *
     * @param int $timestamp
     *
     * @return string
     */
    public function x(int $timestamp): string
    {
        return round(($timestamp - $this->rangeStart) / max($this->rangeEnd - $this->rangeStart, 1) * 100, 3) . '%';
    }

    /**
     * The number of days in the timeline.
     *
     * @return int
     */
    public function dayCount(): int
    {
        return intdiv($this->rangeEnd - $this->rangeStart, 86400);
    }
}
