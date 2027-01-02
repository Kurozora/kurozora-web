<?php

namespace App\Traits\Model;

trait HasReadingPosition
{
    /**
     * The column naming the list the entry has a position in.
     *
     * @return string
     */
    abstract protected static function readingListKey(): string;

    /**
     * The position after the last entry of the list.
     *
     * @param int|null $listID
     *
     * @return int
     */
    public static function nextNumberTotal(?int $listID): int
    {
        return 1 + (int) static::withoutGlobalScopes()
            ->where(static::readingListKey(), '=', $listID)
            ->whereNull('deleted_at')
            ->max('number_total');
    }

    /**
     * Put the entry last, or move the entries from its position on to make room.
     *
     * @return void
     */
    protected function takeReadingPosition(): void
    {
        $listID = $this->getAttribute(static::readingListKey());

        if ($this->number_total === null) {
            $this->number_total = static::nextNumberTotal($listID);
            return;
        }

        $entries = static::withoutGlobalScopes()
            ->where(static::readingListKey(), '=', $listID)
            ->whereNull('deleted_at');

        if ((clone $entries)->where('number_total', '=', $this->number_total)->exists()) {
            $entries->where('number_total', '>=', $this->number_total)
                ->toBase()
                ->increment('number_total');
        }
    }
}
