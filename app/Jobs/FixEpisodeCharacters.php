<?php

namespace App\Jobs;

use Artisan;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Re-scrapes the characters and staff of an anime's episodes.
 */
class FixEpisodeCharacters implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int $timeout
     */
    public int $timeout = 600;

    /**
     * The number of seconds the job stays unique.
     *
     * @var int $uniqueFor
     */
    public int $uniqueFor = 21600;

    /**
     * The MAL ID of the anime.
     *
     * @var string $malID
     */
    protected string $malID;

    /**
     * Create a new job instance.
     *
     * @param string $malID
     */
    public function __construct(string $malID)
    {
        $this->queue = 'fix';
        $this->malID = $malID;
    }

    /**
     * The unique ID of the job.
     *
     * @return string
     */
    public function uniqueId(): string
    {
        return $this->malID;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Artisan::call('scrape:mal_episode_characters', ['malID' => $this->malID]);
    }
}
