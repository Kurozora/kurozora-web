<?php

namespace App\Support\Journal;

class JournalEntry
{
    /**
     * The id of the entry, unique on the page.
     *
     * @var string $id
     */
    public string $id;

    /**
     * The id of the anime.
     *
     * @var int $animeID
     */
    public int $animeID;

    /**
     * The viewings of the entry, oldest first.
     *
     * @var JournalViewing[] $viewings
     */
    public array $viewings;

    /**
     * Whether the viewings were marked together.
     *
     * @var bool $isBatch
     */
    public bool $isBatch;

    /**
     * Whether the user started the anime in the entry.
     *
     * @var bool $isStarted
     */
    public bool $isStarted = false;

    /**
     * Whether the user finished the anime in the entry.
     *
     * @var bool $isCompleted
     */
    public bool $isCompleted = false;

    /**
     * Create a new entry.
     *
     * @param string           $id
     * @param int              $animeID
     * @param JournalViewing[] $viewings
     * @param bool|null        $isBatch
     */
    public function __construct(string $id, int $animeID, array $viewings, ?bool $isBatch = null)
    {
        $this->id = $id;
        $this->animeID = $animeID;
        $this->viewings = $viewings;
        $this->isBatch = $isBatch ?? self::isMarkedTogether($viewings);
    }

    /**
     * Whether the given viewings were marked at the same moment.
     *
     * @param JournalViewing[] $viewings
     *
     * @return bool
     */
    public static function isMarkedTogether(array $viewings): bool
    {
        if (count($viewings) < 2) {
            return false;
        }

        foreach ($viewings as $viewing) {
            if ($viewing->timestamp !== $viewings[0]->timestamp) {
                return false;
            }
        }

        return true;
    }

    /**
     * The opaque key of the entry used in markup.
     *
     * @return string
     */
    public function key(): string
    {
        return substr(md5($this->id), 0, 16);
    }

    /**
     * Whether the viewings of the entry have a date.
     *
     * @return bool
     */
    public function isDated(): bool
    {
        return ($this->viewings[0] ?? null)?->isDated() ?? false;
    }

    /**
     * Whether every viewing of the entry is a rewatch.
     *
     * @return bool
     */
    public function isRewatch(): bool
    {
        foreach ($this->viewings as $viewing) {
            if (!$viewing->isRewatch) {
                return false;
            }
        }

        return true;
    }

    /**
     * The wall-clock time of the first viewing.
     *
     * @return int
     */
    public function startTimestamp(): int
    {
        return $this->viewings[0]->localTimestamp;
    }

    /**
     * The day of the first viewing.
     *
     * @return string
     */
    public function dayKey(): string
    {
        return $this->viewings[0]->dayKey;
    }
}
