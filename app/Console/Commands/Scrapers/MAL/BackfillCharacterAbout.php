<?php

namespace App\Console\Commands\Scrapers\MAL;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;
use App\Spiders\MAL\CharacterSpider;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Telescope\Telescope;
use Pulse;
use RoachPHP\Roach;
use RoachPHP\Spider\Configuration\Overrides;

class BackfillCharacterAbout extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:mal_backfill_character_about
                            {--limit= : Cap the number of characters scraped}
                            {--days=1 : Skip characters scraped within this many days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape characters that have a MAL id but no about, most viewed first.';

    /**
     * The number of characters scraped per spider run.
     *
     * @var int
     */
    protected const int CHUNK_SIZE = 1000;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $days = (int) $this->option('days');

        $query = Character::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereNotNull('mal_id')
            ->whereDoesntHave('translations', function (Builder $query) {
                $query->where('locale', '=', 'en')
                    ->whereNotNull('about')
                    ->where('about', '!=', '');
            })
            ->where('updated_at', '<', now()->subDays($days))
            ->orderByDesc('view_count')
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $malIDs = $query->pluck('mal_id');

        if ($malIDs->isEmpty()) {
            $this->info('No characters to scrape.');
            return Command::SUCCESS;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();
        Anime::disableSearchSyncing();
        Manga::disableSearchSyncing();
        Character::disableSearchSyncing();
        Person::disableSearchSyncing();

        logger()->channel('stderr')->debug('Scraping ' . $malIDs->count() . ' character(s) from MAL.');

        $baseURL = config('scraper.domains.mal.character');
        $scrapedCount = 0;

        foreach ($malIDs->chunk(self::CHUNK_SIZE) as $chunk) {
            $urls = $chunk->map(function ($malID) use ($baseURL) {
                return $baseURL . '/' . $malID;
            })->values()->all();

            Roach::startSpider(CharacterSpider::class, new Overrides(startUrls: $urls));

            $scrapedCount += $chunk->count();
            logger()->channel('stderr')->info('Scraped ' . $scrapedCount . ' of ' . $malIDs->count() . ' characters.');
        }

        Anime::enableSearchSyncing();
        Manga::enableSearchSyncing();
        Character::enableSearchSyncing();
        Person::enableSearchSyncing();
        Pulse::startRecording();
        Telescope::startRecording();

        $this->info('Scraped ' . $malIDs->count() . ' characters.');

        return Command::SUCCESS;
    }
}
