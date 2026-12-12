<?php

namespace App\Support\Journal;

use Carbon\CarbonImmutable;

class JournalDay
{
    /**
     * The day formatted as `Y-m-d`.
     *
     * @var string $key
     */
    public string $key;

    /**
     * The start of the day in the user's time zone.
     *
     * @var CarbonImmutable $date
     */
    public CarbonImmutable $date;

    /**
     * The sessions of the day, newest first.
     *
     * @var JournalEntry[] $sessions
     */
    public array $sessions;

    /**
     * The entries of the day, one per anime, with the viewings logged without a date last.
     *
     * @var JournalEntry[] $entries
     */
    public array $entries;

    /**
     * Create a new day.
     *
     * @param string          $key
     * @param CarbonImmutable $date
     * @param JournalEntry[]  $sessions
     * @param JournalEntry[]  $entries
     */
    public function __construct(string $key, CarbonImmutable $date, array $sessions, array $entries)
    {
        $this->key = $key;
        $this->date = $date;
        $this->sessions = $sessions;
        $this->entries = $entries;
    }

    /**
     * The viewings listed on the day.
     *
     * @return JournalViewing[]
     */
    public function viewings(): array
    {
        return array_merge(...array_map(fn (JournalEntry $entry) => $entry->viewings, $this->entries));
    }
}
