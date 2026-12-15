<?php

namespace App\Console\Commands\Scrapers\MAL;

use App\Spiders\MAL\PersonSpider;
use Illuminate\Console\Command;
use Laravel\Telescope\Telescope;
use Pulse;
use RoachPHP\Roach;
use RoachPHP\Spider\Configuration\Overrides;

class Person extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:mal_person
                            {malID? : The id of the person. Accepts an array of comma separated IDs}
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply MyAnimeList values over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape person data from MAL for the given MAL ID.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $malIDs = $this->argument('malID');

        if (empty($malIDs)) {
            $malIDs = $this->ask('MAL id');
        }

        $malIDs = explode(',', $malIDs);

        if (empty($malIDs)) {
            $this->info('ID is empty. Exiting...');
            return Command::INVALID;
        }

        // Generate URLs
        $urls = [];
        foreach ($malIDs as $malID) {
            $urls[] = config('scraper.domains.mal.people') . '/' . $malID;
        }

        // Scrape
        Pulse::stopRecording();
        Telescope::stopRecording();

        Roach::startSpider(PersonSpider::class, new Overrides(startUrls: $urls));

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
