<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Models\Manga;
use App\Services\ContributionService;
use App\Traits\Console\ReportsImports;
use Exception;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

class ImportMangaBakaAnimePlanetSlugs extends Command
{
    use ReportsImports;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:mangabaka_animeplanet_slugs
                            {path? : Path to the dump; defaults to the newest storage/app/mangabaka-series-*.jsonl.tar.gz}
                            {--dry-run : Show what would change without writing anything}
                            {--ignore-locks : Apply the dump\'s slug over fields people locked}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Backfills manga's Anime-Planet slug from MangaBaka's dump, matched by MyAnimeList ID.";

    /**
     * The number of matched manga written per query.
     *
     * @var int
     */
    protected const int BATCH_SIZE = 500;

    /**
     * Short, common words a title match ignores.
     *
     * @var string[]
     */
    protected const array STOPWORDS = ['no', 'wa', 'ga', 'wo', 'ni', 'de', 'to', 'the', 'a', 'an', 'of', 'and'];

    /**
     * The column's maximum slug length.
     *
     * @var int
     */
    protected const int MAX_SLUG_LENGTH = 280;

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
     * @throws Exception
     */
    public function handle(): int
    {
        $path = $this->argument('path') ?? $this->defaultDumpPath();

        if ($path === null || !is_file($path)) {
            $this->error('No dump found. Place one in storage/app or pass a path.');

            return Command::FAILURE;
        }

        $needed = Manga::withoutGlobalScopes()
            ->whereNotNull('mal_id')
            ->whereNull('animeplanet_slug')
            ->pluck('id', 'mal_id')
            ->all();

        if (empty($needed)) {
            $this->info('No manga is missing an Anime-Planet slug.');

            return Command::SUCCESS;
        }

        $directory = $this->extract($path);
        $batch = [];

        try {
            foreach ($this->readSeries($directory . '/series.jsonl') as $series) {
                $malID = $series['source']['my_anime_list']['id'] ?? null;
                $slug = $series['source']['anime_planet']['id'] ?? null;
                $title = $series['title'] ?? $series['romanized_title'] ?? null;

                if (!is_int($malID) || !isset($needed[$malID]) || !$this->isValidSlug($slug) || !is_string($title)) {
                    continue;
                }

                $batch[$needed[$malID]] = ['slug' => $slug, 'title' => $title];

                if (count($batch) >= self::BATCH_SIZE) {
                    $this->importBatch($batch);
                    $batch = [];
                }
            }
        } finally {
            File::deleteDirectory($directory);
        }

        $this->importBatch($batch);

        $this->newLine();
        $this->reportImportTotals();
        $this->info($this->rejectedCount . ' rejected for a title mismatch or a failed write.');

        return Command::SUCCESS;
    }

    /**
     * Report what the dump found for a batch of manga.
     *
     * @param array $batch
     *
     * @return void
     */
    protected function importBatch(array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $mangas = Manga::withoutGlobalScopes()
            ->whereKey(array_keys($batch))
            ->whereNull('animeplanet_slug')
            ->get();
        $reports = [];
        $labels = [];

        foreach ($mangas as $manga) {
            $match = $batch[$manga->id];

            if (!$this->titlesLookRelated($match['title'], $manga->original_title)) {
                logger()->channel('stderr')->warning('⚠️ [MANGABAKA:MANGA #' . $manga->id . ' mal_id=' . $manga->mal_id . ' "' . $manga->original_title . '"] Title mismatch, skipped: dump reports "' . $match['title'] . '"');
                $this->rejectedCount++;

                continue;
            }

            $reports[] = [$manga, ['animeplanet_slug' => $match['slug']]];
            $labels[] = '[MANGABAKA:MANGA #' . $manga->id . ' mal_id=' . $manga->mal_id . ' "' . $manga->original_title . '"]';
        }

        if (empty($reports)) {
            return;
        }

        try {
            $this->reportImports($labels, app(ContributionService::class)->importMany($reports, Importer::MangaBaka));
        } catch (Throwable $throwable) {
            logger()->channel('stderr')->error('⚠️ [MANGABAKA:MANGA] Batch of ' . count($reports) . ' failed, skipped: ' . $throwable->getMessage());
            $this->rejectedCount += count($reports);
        }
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

    /**
     * Resolve the newest dump in storage/app when no path is given.
     *
     * @return string|null
     */
    protected function defaultDumpPath(): ?string
    {
        $matches = glob(storage_path('app/mangabaka-series-*.jsonl.tar.gz')) ?: [];
        rsort($matches);

        return $matches[0] ?? null;
    }

    /**
     * Extract the dump's series file into a temporary directory.
     *
     * @param string $path
     *
     * @return string
     * @throws Exception
     */
    protected function extract(string $path): string
    {
        $directory = storage_path('app/mangabaka-' . Str::random(8));
        File::ensureDirectoryExists($directory);

        $command = 'tar -xzf ' . escapeshellarg($path) . ' -C ' . escapeshellarg($directory) . ' series.jsonl';
        $result = Process::timeout(600)->run(['bash', '-c', $command]);

        if ($result->failed()) {
            File::deleteDirectory($directory);

            throw new Exception('Failed to extract the dump: ' . $result->errorOutput());
        }

        return $directory;
    }

    /**
     * Stream the dump's series file.
     *
     * @param string $file
     *
     * @return Generator<array>
     */
    protected function readSeries(string $file): Generator
    {
        $handle = fopen($file, 'rb');

        if ($handle === false) {
            return;
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $series = json_decode($line, true);

                if (is_array($series)) {
                    yield $series;
                }
            }
        } finally {
            fclose($handle);
        }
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
}
