<?php

namespace App\Support\Journal;

use App\Enums\ViewingDatePrecision;
use Carbon\CarbonImmutable;

class JournalViewing
{
    /**
     * The id of the viewing.
     *
     * @var int $id
     */
    public int $id;

    /**
     * The id of the watched episode.
     *
     * @var int $episodeID
     */
    public int $episodeID;

    /**
     * The id of the episode's anime.
     *
     * @var int $animeID
     */
    public int $animeID;

    /**
     * The number of the episode's season.
     *
     * @var int $seasonNumber
     */
    public int $seasonNumber;

    /**
     * The number of the episode in its season.
     *
     * @var int $number
     */
    public int $number;

    /**
     * The number of the episode across the anime.
     *
     * @var int $numberTotal
     */
    public int $numberTotal;

    /**
     * The precision of the viewing's date.
     *
     * @var int $datePrecision
     */
    public int $datePrecision;

    /**
     * The source of the viewing.
     *
     * @var int $source
     */
    public int $source;

    /**
     * The moment the episode was watched or logged as a Unix timestamp.
     *
     * @var int $timestamp
     */
    public int $timestamp;

    /**
     * The wall-clock time of the viewing in the user's time zone.
     *
     * @var int $localTimestamp
     */
    public int $localTimestamp;

    /**
     * The day the viewing is listed on.
     *
     * @var string $dayKey
     */
    public string $dayKey;

    /**
     * Whether the episode was watched before this viewing.
     *
     * @var bool $isRewatch
     */
    public bool $isRewatch = false;

    /**
     * Create a new viewing.
     *
     * @param object   $row
     * @param callable $offset
     */
    public function __construct(object $row, callable $offset)
    {
        $this->id = (int) $row->id;
        $this->episodeID = (int) $row->episode_id;
        $this->animeID = (int) $row->anime_id;
        $this->seasonNumber = (int) $row->season_number;
        $this->number = (int) $row->number;
        $this->numberTotal = (int) $row->number_total;
        $this->datePrecision = (int) $row->date_precision;
        $this->source = (int) $row->source;

        [$year, $month, $day, $hour, $minute, $second] = sscanf($row->completed_at, '%d-%d-%d %d:%d:%d');
        $this->timestamp = gmmktime($hour, $minute, $second, $month, $day, $year);

        // A viewing dated to the day keeps its calendar date in every time zone.
        $this->localTimestamp = $this->datePrecision === ViewingDatePrecision::Day
            ? gmmktime(0, 0, 0, $month, $day, $year)
            : $this->timestamp + $offset($this->timestamp);
        $this->dayKey = gmdate('Y-m-d', $this->localTimestamp);
    }

    /**
     * Whether the viewing has a known date.
     *
     * @return bool
     */
    public function isDated(): bool
    {
        return $this->datePrecision !== ViewingDatePrecision::Unknown;
    }

    /**
     * Whether the viewing's time of day is known.
     *
     * @return bool
     */
    public function hasTime(): bool
    {
        return $this->datePrecision === ViewingDatePrecision::Exact;
    }

    /**
     * The date of the viewing in the given time zone.
     *
     * @param string $timezone
     *
     * @return CarbonImmutable
     */
    public function date(string $timezone): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampUTC($this->localTimestamp)->shiftTimezone($timezone);
    }
}
