<?php

namespace App\Console\Commands\Scrapers\MAL;

use App\Spiders\MAL\CastSpider;
use Illuminate\Console\Command;
use Laravel\Telescope\Telescope;
use Pulse;
use RoachPHP\Roach;
use RoachPHP\Spider\Configuration\Overrides;

class AnimeCharacters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:mal_anime_characters
                            {malID? : The id of the anime. Accepts an array of comma separated IDs}
                            {--ignore-locks : Apply MyAnimeList names and casts over ones people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape anime characters from MAL.';

    /**
     * Execute the console command.
     *
     * @return int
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
            $urls[] = str(config('scraper.domains.mal.anime_characters'))
                ->replace(':x', $malID)
                ->value();
        }

        // Scrape
        Pulse::stopRecording();
        Telescope::stopRecording();

        Roach::startSpider(CastSpider::class, new Overrides(startUrls: $urls));

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
