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
 * Adds the upcoming anime missing from the catalog.
 */
class ScrapeUpcomingAnime implements ShouldQueue, ShouldBeUniqueUntilProcessing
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
    public int $uniqueFor = 3600;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        $this->queue = 'scrape';
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Artisan::call('scrape:mal_upcoming_anime');
    }
}
