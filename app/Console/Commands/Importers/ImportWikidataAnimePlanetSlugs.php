<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\Manga;
use App\Services\ContributionService;
use App\Traits\Console\ReportsImports;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class ImportWikidataAnimePlanetSlugs extends Command
{
    use ReportsImports;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:wikidata_animeplanet_slugs
                            {type=anime : The media type, either anime or manga}
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply Wikidata\'s slug over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Backfills a title's Anime-Planet slug from Wikidata, matched by MyAnimeList ID.";

    /**
     * The number of matched rows written per query.
     *
     * @var int
     */
    protected const int BATCH_SIZE = 500;

    /**
     * The endpoint the query runs against.
     *
     * @var string
     */
    protected const string ENDPOINT = 'https://query.wikidata.org/sparql';

    /**
     * The Anime-Planet and MyAnimeList properties per media type.
     *
     * @var array<string,array{0:string,1:string}>
     */
    protected const array PROPERTIES = [
        'anime' => ['wdt:P11349', 'wdt:P4086'],
        'manga' => ['wdt:P11348', 'wdt:P4087'],
    ];

    /**
     * The column's maximum slug length.
     *
     * @var int
     */
    protected const int MAX_SLUG_LENGTH = 280;

    /**
     * Short, common words a title match ignores.
     *
     * @var string[]
     */
    protected const array STOPWORDS = ['no', 'wa', 'ga', 'wo', 'ni', 'de', 'to', 'the', 'a', 'an', 'of', 'and'];

    /**
     * The number of matches rejected for a title mismatch or a failed write.
     *
     * @var int
     */
    protected int $rejectedCount = 0;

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

        $needed = $modelClass::withoutGlobalScopes()
            ->whereNotNull('mal_id')
            ->whereNull('animeplanet_slug')
            ->pluck('id', 'mal_id')
            ->all();

        if (empty($needed)) {
            $this->info('No ' . $type . ' is missing an Anime-Planet slug.');

            return Command::SUCCESS;
        }

        $batch = [];

        foreach ($this->fetchPairs($type) as $malID => $match) {
            if (isset($needed[$malID])) {
                $batch[$needed[$malID]] = $match;
            }
        }

        if (empty($batch)) {
            $this->info('No match found on Wikidata.');

            return Command::SUCCESS;
        }

        foreach (array_chunk($batch, self::BATCH_SIZE, true) as $chunk) {
            $this->importBatch($modelClass, $chunk);
        }

        $this->newLine();
        $this->reportImportTotals();
        $this->info($this->rejectedCount . ' rejected for a title mismatch or a failed write.');

        return Command::SUCCESS;
    }

    /**
     * Report what Wikidata found for a batch of rows.
     *
     * @param class-string<Anime|Manga> $modelClass
     * @param array                     $batch
     *
     * @return void
     */
    protected function importBatch(string $modelClass, array $batch): void
    {
        $entries = $modelClass::withoutGlobalScopes()
            ->whereKey(array_keys($batch))
            ->whereNull('animeplanet_slug')
            ->get();
        $reports = [];
        $labels = [];

        foreach ($entries as $entry) {
            $match = $batch[$entry->id];

            if (!$this->titlesLookRelated($match['title'], $entry->original_title)) {
                logger()->channel('stderr')->warning('⚠️ [WIKIDATA:' . class_basename($modelClass) . ' #' . $entry->id . ' mal_id=' . $entry->mal_id . ' "' . $entry->original_title . '"] Title mismatch, skipped: Wikidata reports "' . $match['title'] . '"');
                $this->rejectedCount++;

                continue;
            }

            $reports[] = [$entry, ['animeplanet_slug' => $match['slug']]];
            $labels[] = '[WIKIDATA:' . class_basename($modelClass) . ' #' . $entry->id . ' mal_id=' . $entry->mal_id . ' "' . $entry->original_title . '"]';
        }

        if (empty($reports)) {
            return;
        }

        try {
            $this->reportImports($labels, app(ContributionService::class)->importMany($reports, Importer::Wikidata));
        } catch (Throwable $throwable) {
            logger()->channel('stderr')->error('⚠️ [WIKIDATA:' . class_basename($modelClass) . '] Batch of ' . count($reports) . ' failed, skipped: ' . $throwable->getMessage());
            $this->rejectedCount += count($reports);
        }
    }

    /**
     * The MyAnimeList ID to slug and label pairs Wikidata holds for the given type.
     *
     * @param string $type
     *
     * @return array<int,array{slug:string,title:string}>
     */
    protected function fetchPairs(string $type): array
    {
        [$slugProperty, $malProperty] = self::PROPERTIES[$type];
        $query = 'SELECT ?ap ?mal ?itemLabel WHERE { ?item ' . $slugProperty . ' ?ap ; ' . $malProperty . ' ?mal . SERVICE wikibase:label { bd:serviceParam wikibase:language "en". } }';

        $response = Http::withUserAgent('Kurozora/1.0 (https://kurozora.app)')
            ->timeout(60)
            ->acceptJson()
            ->get(self::ENDPOINT, ['query' => $query]);
        $response->throw();

        $pairs = [];

        foreach ($response->json('results.bindings') ?? [] as $binding) {
            $malID = (int) ($binding['mal']['value'] ?? 0);
            $slug = $binding['ap']['value'] ?? null;
            $title = $binding['itemLabel']['value'] ?? null;

            if ($malID > 0 && $this->isValidSlug($slug) && is_string($title)) {
                $pairs[$malID] = ['slug' => $slug, 'title' => $title];
            }
        }

        return $pairs;
    }

    /**
     * Whether the given value is shaped like an Anime-Planet slug.
     *
     * @param mixed $slug
     *
     * @return bool
     */
    protected function isValidSlug(mixed $slug): bool
    {
        return is_string($slug)
            && strlen($slug) <= self::MAX_SLUG_LENGTH
            && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) === 1;
    }

    /**
     * Whether two titles share enough words to plausibly be the same title.
     *
     * @param string $first
     * @param string $second
     *
     * @return bool
     */
    protected function titlesLookRelated(string $first, string $second): bool
    {
        $words = array_intersect($this->significantWords($first), $this->significantWords($second));

        return !empty($words);
    }

    /**
     * The lowercase significant words of a title.
     *
     * @param string $title
     *
     * @return array<int,string>
     */
    protected function significantWords(string $title): array
    {
        $words = preg_split('/[^a-z0-9]+/', mb_strtolower($title)) ?: [];

        return array_values(array_filter(
            $words,
            fn (string $word) => mb_strlen($word) > 1 && !in_array($word, self::STOPWORDS, true),
        ));
    }
}
