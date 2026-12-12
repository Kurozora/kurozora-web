<?php

namespace App\Support\Journal;

class JournalSeries
{
    /**
     * The id of the anime.
     *
     * @var int $animeID
     */
    public int $animeID;

    /**
     * The wall-clock time the user started the anime.
     *
     * @var int $startTimestamp
     */
    public int $startTimestamp;

    /**
     * The wall-clock time the user finished or stopped watching the anime.
     *
     * @var int|null $endTimestamp
     */
    public ?int $endTimestamp;

    /**
     * The wall-clock time of the user's latest session of the anime.
     *
     * @var int $lastActivity
     */
    public int $lastActivity;

    /**
     * Whether the user finished the anime.
     *
     * @var bool $isCompleted
     */
    public bool $isCompleted;

    /**
     * Whether the user is still watching the anime.
     *
     * @var bool $isOngoing
     */
    public bool $isOngoing;

    /**
     * The number of episodes watched for the first time.
     *
     * @var int $firstWatchEpisodeCount
     */
    public int $firstWatchEpisodeCount;

    /**
     * The lane of the anime in the graph.
     *
     * @var int $lane
     */
    public int $lane = 0;

    /**
     * The index of the anime's lane color.
     *
     * @var int $colorIndex
     */
    public int $colorIndex = 0;

    /**
     * Create a new series.
     *
     * @param int      $animeID
     * @param int      $startTimestamp
     * @param int|null $endTimestamp
     * @param int      $lastActivity
     * @param bool     $isCompleted
     * @param bool     $isOngoing
     * @param int      $firstWatchEpisodeCount
     */
    public function __construct(int $animeID, int $startTimestamp, ?int $endTimestamp, int $lastActivity, bool $isCompleted, bool $isOngoing, int $firstWatchEpisodeCount)
    {
        $this->animeID = $animeID;
        $this->startTimestamp = $startTimestamp;
        $this->endTimestamp = $endTimestamp;
        $this->lastActivity = $lastActivity;
        $this->isCompleted = $isCompleted;
        $this->isOngoing = $isOngoing;
        $this->firstWatchEpisodeCount = $firstWatchEpisodeCount;
    }

    /**
     * The wall-clock time the anime's lane ends.
     *
     * @return int
     */
    public function laneEnd(): int
    {
        return $this->isOngoing ? PHP_INT_MAX : $this->lastActivity;
    }
}
