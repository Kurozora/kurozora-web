<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Enums\MediaRelationType;
use App\Enums\Source;
use App\Enums\TitleType;
use App\Models\Anime;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Tag;
use App\Models\Theme;
use App\Services\ContributionService;
use App\Traits\Console\ReportsImports;
use Http;
use Illuminate\Console\Command;
use JsonMachine\Exception\InvalidArgumentException;
use JsonMachine\Items;
use JsonMachine\JsonDecoder\ExtJsonDecoder;
use Laravel\Telescope\Telescope;
use Pulse;

class ImportAnimeOfflineID extends Command
{
    use ReportsImports;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:anime_offline_ids
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply anime offline database values over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports anime ids from anime offline database.';

    /**
     * The number of offline database entries matched per query.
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

        $file = storage_path('app/anime-offline-database-minified.json');
        $fileSize = filesize($file);
        $animes = Items::fromFile($file, [
            'pointer' => '/data',
            'decoder' => new ExtJsonDecoder,
            'debug' => true
        ]);
//        $cutoff = 100;

        $progressBar = $this->output->createProgressBar($fileSize);
        $progressBar->start();

        $batch = [];

        foreach ($animes as $data) {
//            if ($animes->getPosition() < 60193478) {
//                continue;
//            }

            $sources = $this->filterSources($data->sources);

//            if (array_key_exists('mal_id', $sources)) {
//                if (!Anime::withoutGlobalScopes()
//                    ->where('mal_id', '=', $sources['mal_id'])->exists()) {
//                    $this->output->write($sources['mal_id'] . ',');
//                    $cutoff-=1;
//                }
//            }

//            if ($cutoff == 0) {
//                $cutoff = 100;
//                $this->newLine();
//                $this->info($animes->getPosition());
//                $this->newLine();
//            } else {
//                $this->output->writeln('Sources: ' . collect($sources)->join(','));
//            }

            if (array_key_exists('mal_id', $sources)) {
                $batch[] = [
                    'sources' => $sources,
                    'tags' => $data->tags,
                ];
            }

            if (count($batch) >= self::BATCH_SIZE) {
                $this->importBatch($batch);
                $batch = [];
            }

            $progress = $animes->getPosition();
//                echo intval($animes->getPosition() / $fileSize * 100) . ' %' . PHP_EOL;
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
     * Update the anime matching each entry's MAL ID and add its tags.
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
            ->whereIn('mal_id', array_column(array_column($batch, 'sources'), 'mal_id'))
//            ->whereDate('updated_at', '<', today())
            ->get()
            ->keyBy('mal_id');
        $isDryRun = ImportRun::current()?->is_dry_run ?? false;
        $reports = [];
        $labels = [];
        $tagsToAdd = [];

        foreach ($batch as ['sources' => $sources, 'tags' => $tags]) {
            $anime = $animes->get($sources['mal_id']);

            if (!empty($anime)
//                && $anime->tags()->count() == 0
            ) {
                if (!empty($anime->kitsu_id)) {
                    unset($sources['kitsu_id']);
                }
            } else {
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
                $sources = array_merge($sources, $this->getIDsFromNotify($sources['notify_id']));
            }

            $reports[] = [$anime, $sources];
            $labels[] = '[MAL_ID:ANIME:' . $anime->mal_id . ']';
            $tagsToAdd[] = [$tags, $anime];
        }

        $this->reportImports($labels, app(ContributionService::class)->importMany($reports, Importer::AnimeOfflineDatabase));

        if ($isDryRun) {
            return;
        }

        foreach ($tagsToAdd as [$tags, $anime]) {
            $this->addTags($tags, $anime);
        }
    }

    /**
     * Returns an array of the sources as key_id => id.
     *
     * @param array $sources
     * @return array
     */
    protected function filterSources(array $sources): array
    {
        if (empty($sources)) {
            return $sources;
        }

        $regexSearch = [
            'anidb_id' => '#https:\/\/anidb\.net\/anime\/(\w+)$#i',
            'anilist_id' => '#https:\/\/anilist\.co\/anime\/(\w+)$#i',
            'animeplanet_slug' => '#https:\/\/anime-planet\.com\/anime\/(.+)$#i',
            'anisearch_id' => '#https:\/\/anisearch\.com\/anime\/(\w+)$#i',
            'kitsu_id' => '#https:\/\/kitsu\.io\/anime\/(\w+)$#i',
            'livechart_id' => '#https:\/\/livechart\.me\/anime\/(\w+)$#i',
            'mal_id' => '#https:\/\/myanimelist\.net\/anime/(\w+)$#i',
            'notify_id' => '#https:\/\/notify\.moe\/anime/(\w+)$#i',
        ];
        $matchedSources = [];

        foreach ($regexSearch as $key => $regex) {
            $matchArray = preg_grep($regex, $sources);

            if (!empty($matchArray)) {
                foreach ($matchArray as $item) {
                    $matchCount = preg_match($regex, $item, $match);

                    if ($matchCount) {
                        $matchedSources[$key] = $match[1];
                    }
                }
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
        if (!array_key_exists('notify_id', $sources)) {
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
     * @param string $notifyID
     * @return array
     */
    protected function getIDsFromNotify(string $notifyID): array
    {
        $response = Http::timeout(5)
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
                    $cleanSources['tvdb_id'] = $this->getTVDBId($source['serviceId']);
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

    /**
     * Add tags to anime.
     *
     * @param array $tags
     * @param Anime $anime
     * @return void
     */
    protected function addTags(array $tags, Anime $anime): void
    {
        foreach($tags as $tagName) {
            $tagName = str($tagName)
                ->remove('Based on an', false)
                ->remove('Based on a', false)
                ->remove('Based on', false)
                ->trim()
                ->singular()
                ->ucfirst();

            if (Genre::withoutGlobalScopes()->where('original_name', '=', $tagName)->exists()) {
                continue;
            } else if (Theme::withoutGlobalScopes()->where('original_name', '=', $tagName)->exists()) {
                continue;
            } else if (collect(['anime', 'manga', 'game'])->contains(fn (string $type) => TitleType::fromName($tagName, $type) !== null)) {
                continue;
            } else if (MediaRelationType::fromName($tagName) !== null) {
                continue;
            } else if (Source::fromName($tagName) !== null) {
                continue;
            }

            $tag = Tag::withoutGlobalScopes()
                ->firstOrCreate([
                    'name' => $tagName
                ], [
                    'description' => null
                ]);

            $anime->mediaTags()->updateOrCreate([
                'tag_id' => $tag->id
            ]);
        }
    }
}
