<?php

namespace App\Console\Commands\Scrapers\MAL;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Person;
use App\Spiders\MAL\EpisodeSpider;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Laravel\Telescope\Telescope;
use Pulse;
use RoachPHP\Roach;
use RoachPHP\Spider\Configuration\Overrides;

class EpisodeCharacters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:mal_episode_characters
                            {malID? : The id of the anime. Accepts an array of comma separated IDs; every anime with episodes when omitted}
                            {--limit= : Cap the number of anime scraped}
                            {--fresh : Include anime checked in the last 30 days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape the characters, voice actors, and staff of each anime episode from MAL.';

    /**
     * The number of days a checked anime is skipped for.
     */
    private const int CHECKED_DAYS = 30;

    /**
     * The number of anime scraped per spider run.
     */
    private const int CHUNK_SIZE = 10;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $skipsChecked = !$this->option('fresh');
        $cache = Cache::store('file');

        $malIDs = $this->argument('malID') !== null
            ? collect(explode(',', $this->argument('malID')))
                ->map(fn (string $malID) => trim($malID))
                ->filter()
            : Anime::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->whereNotNull('mal_id')
                ->whereHas('episodes')
                ->orderBy('id')
                ->pluck('mal_id')
                ->when($skipsChecked, function (Collection $malIDs) use ($cache) {
                    return $malIDs->reject(fn ($malID) => $cache->has($this->checkedKey($malID)));
                })
                ->when($limit !== null, fn (Collection $malIDs) => $malIDs->take($limit));
        $malIDs = $malIDs->values();

        if ($malIDs->isEmpty()) {
            $this->info('No anime to scrape.');
            return Command::SUCCESS;
        }

        // Backfills touch too many rows for monitoring or search indexing to be worth the overhead.
        Pulse::stopRecording();
        Telescope::stopRecording();
        Character::disableSearchSyncing();
        Person::disableSearchSyncing();

        $malIDs->chunk(self::CHUNK_SIZE)->each(function (Collection $chunk) use ($cache) {
            $urls = $chunk->map(fn ($malID) => str(config('scraper.domains.mal.anime_episodes'))->replace(':x', $malID)->value());

            Roach::startSpider(EpisodeSpider::class, new Overrides(startUrls: $urls->values()->all()));

            $chunk->each(fn ($malID) => $cache->put($this->checkedKey($malID), true, now()->addDays(self::CHECKED_DAYS)));
        });

        Character::enableSearchSyncing();
        Person::enableSearchSyncing();
        Pulse::startRecording();
        Telescope::startRecording();

        $this->info('Scraped the episodes of ' . $malIDs->count() . ' anime.');

        return Command::SUCCESS;
    }

    /**
     * The cache key marking an anime as checked.
     *
     * @param int|string $malID
     *
     * @return string
     */
    private function checkedKey(int|string $malID): string
    {
        return 'scrape:mal_episode_characters:' . $malID;
    }
}
