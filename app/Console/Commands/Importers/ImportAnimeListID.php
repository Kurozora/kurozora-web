<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Services\ContributionService;
use App\Traits\Console\ReportsImports;
use Http;
use Illuminate\Console\Command;
use JsonMachine\Exception\InvalidArgumentException;
use JsonMachine\Items;
use JsonMachine\JsonDecoder\ExtJsonDecoder;
use Laravel\Telescope\Telescope;
use Pulse;

class ImportAnimeListID extends Command
{
    use ReportsImports;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:anime_list_ids
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply anime-list values over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports anime ids from anime-list.';

    /**
     * The number of list entries matched against the database per query.
     *
     * @var int
     */
    protected const int BATCH_SIZE = 500;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     * @throws InvalidArgumentException
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $file = storage_path('app/anime-list-full.json');
        $fileSize = filesize($file);
        $animes = Items::fromFile($file, [
            'pointer' => '',
            'decoder' => new ExtJsonDecoder,
            'debug' => true
        ]);

        $progressBar = $this->output->createProgressBar($fileSize);
        $progressBar->start();

        $batch = [];

        foreach ($animes as $data) {
//            if ($animes->getPosition() < 5268782) {
//                continue;
//            }

            $sources = $this->filterSources($data);

            if (array_key_exists('mal_id', $sources)) {
                $batch[] = $sources;
            }

            if (count($batch) >= self::BATCH_SIZE) {
                $this->importBatch($batch);
                $batch = [];
            }

            $progress = $animes->getPosition();
            $progressBar->setProgress($progress);
        }

        $this->importBatch($batch);

        $progressBar->finish();

        Pulse::startRecording();
        Telescope::startRecording();

        $this->newLine();
        $this->reportImportTotals();
        $this->call('scrape:animeplanet_ids', ['type' => 'anime']);

        return Command::SUCCESS;
    }

    /**
     * Update the anime matching each entry's MAL ID.
     *
     * @param array $batch
     * @return void
     */
    protected function importBatch(array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $animes = Anime::withoutGlobalScopes()
            ->whereIn('mal_id', array_column($batch, 'mal_id'))
//            ->whereDate('updated_at', '<', today())
            ->get()
            ->keyBy('mal_id');
        $reports = [];
        $labels = [];

        foreach ($batch as $sources) {
            $anime = $animes->get($sources['mal_id']);

            if (empty($anime)) {
                $this->output->info('Missing MAL ID: ' . $sources['mal_id']);
                $this->output->info('Missing anime: ' . print_r($sources, true));

                $this->call('scrape:mal_anime', ['malID' => $sources['mal_id']]);

                $anime = Anime::withoutGlobalScopes()
                    ->where('mal_id', '=', $sources['mal_id'])
                    ->first();

                // If it's still empty then it's a dead entry
                if (empty($anime)) {
                    continue;
                }

                $animes->put($sources['mal_id'], $anime);
            }

            // Check Notify.moe for other IDs
            if ($this->shouldRequestNotifyIDs($sources, $anime)) {
                $sources = array_merge($sources, $this->getIDsFromNotify($sources + ['notify_id' => $anime->notify_id]));
            }

            // Keep existing IDs
            foreach (['kitsu_id', 'tvdb_id'] as $column) {
                if (!empty($anime->{$column})) {
                    unset($sources[$column]);
                }
            }

            $reports[] = [$anime, $sources];
            $labels[] = '[MAL_ID:ANIME:' . $anime->mal_id . ']';
        }

        $this->reportImports($labels, app(ContributionService::class)->importMany($reports, Importer::AnimeLists));
    }

    /**
     * Returns an array of the sources as key_id => id.
     *
     * @param mixed $sources
     * @return array
     */
    protected function filterSources(mixed $sources): array
    {
        if (empty($sources)) {
            return $sources;
        }

        $idMapping = [
            'anidb_id' => 'anidb_id',
            'anilist_id' => 'anilist_id',
            'animeplanet_slug' => 'anime-planet_id',
            'anisearch_id' => 'anisearch_id',
            'imdb_id' => 'imdb_id',
            'kitsu_id' => 'kitsu_id',
            'livechart_id' => 'livechart_id',
            'mal_id' => 'mal_id',
            'tvdb_id' => 'tvdb_id',
        ];
        $matchedSources = [];

        // Collect all possible IDs
        foreach ($idMapping as $kurozoraID => $mapID) {
            if (!property_exists($sources, $mapID)) {
                continue;
            }

            $value = is_array($sources->{$mapID}) ? ($sources->{$mapID}[0] ?? null) : $sources->{$mapID};

            if ($value !== null && $value !== '') {
                $matchedSources[$kurozoraID] = $value;
            }
        }

        return $matchedSources;
    }

    /**
     * Whether the notify API could fill an ID the anime is still missing.
     *
     * @param array $sources
     * @param Anime $anime
     * @return bool
     */
    protected function shouldRequestNotifyIDs(array $sources, Anime $anime): bool
    {
        if (empty($sources['notify_id'] ?? $anime->notify_id)) {
            return false;
        }

        foreach (['imdb_id', 'syoboi_id', 'trakt_id', 'tvdb_id'] as $column) {
            if (empty($sources[$column] ?? $anime->{$column})) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns an array of the IDs from the notify API.
     *
     * @param array $ids
     * @return array
     */
    protected function getIDsFromNotify(array $ids): array
    {
        $notifyID = $ids['notify_id'];
        $response = Http::timeout(120)
            ->get('https://notify.moe/api/anime/' . $notifyID);
        $cleanSources = [];

        if ($response->failed()) {
            return $cleanSources;
        }

        $sources = $response->json('mappings');

        foreach ($sources as $source) {
            switch ($source['service']) {
                case 'imdb/anime':
                    $cleanSources['imdb_id'] = $source['serviceId'];
                    break;
                case 'thetvdb/anime':
                    if (!array_key_exists('tvdb_id', $ids)) {
                        $cleanSources['tvdb_id'] = $this->getTVDBId($source['serviceId']);
                    }
                    break;
                case 'shoboi/anime':
                    $cleanSources['syoboi_id'] = $source['serviceId'];
                    break;
                case 'trakt/anime':
                    $cleanSources['trakt_id'] = $source['serviceId'];
                    break;
                default: break;
            }
        }

        return $cleanSources;
    }

    /**
     * Cleans and returns the TVDB ID from the given string.
     *
     * @param string $id
     * @return string
     */
    protected function getTVDBId(string $id): string
    {
        $matchCount = preg_match('/^(\d+)\/.*/i', $id, $tvdbId);

        if ($matchCount) {
            return $tvdbId[1];
        }

        return $id;
    }
}
