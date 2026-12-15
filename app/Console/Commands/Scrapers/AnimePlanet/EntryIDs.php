<?php

namespace App\Console\Commands\Scrapers\AnimePlanet;

use App\Models\Anime;
use App\Models\Manga;
use App\Spiders\AnimePlanet\EntryIDSpider;
use App\Spiders\AnimePlanet\Http\CurlImpersonateClient;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Telescope\Telescope;
use Pulse;
use RoachPHP\Roach;
use RoachPHP\Spider\Configuration\Overrides;

class EntryIDs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:animeplanet_ids
                            {type=anime : The media type, either anime or manga}
                            {--all : Match against the full catalog instead of fetching each entry page}
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply Anime-Planet IDs over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape the Anime-Planet IDs of titles that only have a slug.';

    /**
     * The number of entry pages fetched per spider run.
     *
     * @var int
     */
    protected const int CHUNK_SIZE = 500;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $type = $this->argument('type');
        $modelClass = match ($type) {
            'anime' => Anime::class,
            'manga' => Manga::class,
            default => null,
        };

        if ($modelClass === null) {
            $this->error('The type must be either anime or manga.');
            return Command::INVALID;
        }

        $slugs = $this->missingIDQuery($modelClass)
            ->pluck('id', 'animeplanet_slug')
            ->all();

        if (empty($slugs)) {
            $this->info('No ' . $type . ' is missing an Anime-Planet ID.');
            return Command::SUCCESS;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $previousClient = config('roach.client');
        config(['roach.client' => CurlImpersonateClient::class]);

        if ($this->option('all')) {
            $this->info('Matching ' . count($slugs) . ' ' . $type . ' slug(s) against the catalog.');

            Roach::startSpider(EntryIDSpider::class, new Overrides(), [
                'type' => $type,
                'modelClass' => $modelClass,
                'slugs' => $slugs,
                'catalog' => true,
            ]);
        } else {
            foreach (array_chunk($slugs, self::CHUNK_SIZE, true) as $slugChunk) {
                $this->info('Fetching ' . count($slugChunk) . ' ' . $type . ' entry page(s).');

                Roach::startSpider(EntryIDSpider::class, new Overrides(), [
                    'type' => $type,
                    'modelClass' => $modelClass,
                    'slugs' => $slugChunk,
                ]);
            }
        }

        config(['roach.client' => $previousClient]);

        Pulse::startRecording();
        Telescope::startRecording();

        $missingCount = $this->missingIDQuery($modelClass)->count();

        $this->info($missingCount . ' ' . $type . ' still missing an Anime-Planet ID.');

        return Command::SUCCESS;
    }

    /**
     * The query for rows that have an Anime-Planet slug but no ID.
     *
     * @param class-string<Anime|Manga> $modelClass
     *
     * @return Builder
     */
    protected function missingIDQuery(string $modelClass): Builder
    {
        return $modelClass::withoutGlobalScopes()
            ->whereNotNull('animeplanet_slug')
            ->where('animeplanet_slug', '!=', '')
            ->whereNull('animeplanet_id');
    }
}
