<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use JsonSerializable;

class PartialDate implements JsonSerializable
{
    /**
     * The year of the date.
     *
     * @var int|null
     */
    public readonly ?int $year;

    /**
     * The month of the date.
     *
     * @var int|null
     */
    public readonly ?int $month;

    /**
     * The day of the month of the date.
     *
     * @var int|null
     */
    public readonly ?int $day;

    /**
     * The year that holds every day of every month.
     *
     * @var int
     */
    const int LEAP_YEAR = 2000;

    /**
     * Create a new partial date.
     *
     * @param int|null $year
     * @param int|null $month
     * @param int|null $day
     */
    public function __construct(?int $year, ?int $month, ?int $day)
    {
        $this->year = $year;
        $this->month = $month;
        $this->day = $day;
    }

    /**
     * Create a partial date from its parts.
     *
     * @param int|null $year
     * @param int|null $month
     * @param int|null $day
     *
     * @return PartialDate|null
     */
    public static function fromParts(?int $year, ?int $month, ?int $day): ?PartialDate
    {
        if ($year === null && $month === null && $day === null) {
            return null;
        }

        return new PartialDate($year, $month, $day);
    }

    /**
     * Create a partial date from a complete date.
     *
     * @param CarbonInterface|null $date
     *
     * @return PartialDate|null
     */
    public static function fromDate(?CarbonInterface $date): ?PartialDate
    {
        return $date === null ? null : new PartialDate($date->year, $date->month, $date->day);
    }

    /**
     * Whether the year, month and day are all known.
     *
     * @return bool
     */
    public function isComplete(): bool
    {
        return $this->year !== null && $this->month !== null && $this->day !== null;
    }

    /**
     * The date, when every part is known.
     *
     * @return Carbon|null
     */
    public function toDate(): ?Carbon
    {
        return $this->isComplete() ? Carbon::create($this->year, $this->month, $this->day) : null;
    }

    /**
     * The first day the date can fall on.
     *
     * @return Carbon|null
     */
    public function earliest(): ?Carbon
    {
        return $this->year === null ? null : Carbon::create($this->year, $this->month ?? 1, $this->day ?? 1);
    }

    /**
     * The last day the date can fall on.
     *
     * @return Carbon|null
     */
    public function latest(): ?Carbon
    {
        if ($this->year === null) {
            return null;
        }

        $month = Carbon::create($this->year, $this->month ?? 12);

        return $this->day === null ? $month->endOfMonth()->startOfDay() : $month->day($this->day);
    }

    /**
     * The age in years on the given date or today, when the known parts settle it.
     *
     * @param PartialDate|null $end
     *
     * @return int|null
     */
    public function age(?PartialDate $end = null): ?int
    {
        $earliestEnd = $end === null ? today() : $end->earliest();

        if ($this->year === null || $earliestEnd === null) {
            return null;
        }

        $youngest = (int) $this->latest()->diffInYears($earliestEnd);
        $oldest = (int) $this->earliest()->diffInYears($end === null ? today() : $end->latest());

        return $youngest === $oldest ? $youngest : null;
    }

    /**
     * Whether the parts known to both dates are equal.
     *
     * @param PartialDate $other
     *
     * @return bool
     */
    public function isCompatibleWith(PartialDate $other): bool
    {
        return ($this->year === null || $other->year === null || $this->year === $other->year)
            && ($this->month === null || $other->month === null || $this->month === $other->month)
            && ($this->day === null || $other->day === null || $this->day === $other->day);
    }

    /**
     * The date with its unknown parts taken from the other date.
     *
     * @param PartialDate $other
     *
     * @return PartialDate
     */
    public function completedWith(PartialDate $other): PartialDate
    {
        return new PartialDate($this->year ?? $other->year, $this->month ?? $other->month, $this->day ?? $other->day);
    }

    /**
     * Whether both dates have the same parts.
     *
     * @param PartialDate|null $other
     *
     * @return bool
     */
    public function equals(?PartialDate $other): bool
    {
        return $other !== null && $this->year === $other->year && $this->month === $other->month && $this->day === $other->day;
    }

    /**
     * The date written out in the current language.
     *
     * @return string
     */
    public function format(): string
    {
        if ($this->month === null) {
            return $this->year === null ? '' : (string) $this->year;
        }

        $date = Carbon::create($this->year ?? self::LEAP_YEAR, $this->month, $this->day ?? 1);

        return match (true) {
            $this->day === null => $date->translatedFormat($this->year === null ? 'F' : 'F Y'),
            $this->year === null => $date->translatedFormat('d F'),
            default => $date->translatedFormat('d F Y'),
        };
    }

    /**
     * Specify the data which should be serialized to JSON.
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
        ];
    }
}
