<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\ImportRun;
use App\Models\Season;
use App\Services\ContributionService;
use App\Traits\Console\ReportsImports;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Telescope\Telescope;
use Pulse;

class ImportEpisodeSegments extends Command
{
    use ReportsImports;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:episode_segments
                            {path? : Path to the CSV file, storage/app/episode-segments.csv by default}
                            {--dry-run : List what would be filled in without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills in when the opening and ending of episodes start and end and corrects rounded runtimes, matched by MyAnimeList ID and episode number.';

    /**
     * The segment each imported type fills in.
     *
     * @var array
     */
    protected const array SEGMENTS = [
        'op' => 'opening',
        'ed' => 'ending',
    ];

    /**
     * The columns the file needs.
     *
     * @var string[]
     */
    protected const array COLUMNS = ['anime_id', 'episode_number', 'skip_type', 'votes', 'start_time', 'end_time', 'episode_length'];

    /**
     * The number of anime handled per query.
     *
     * @var int
     */
    protected const int CHUNK_SIZE = 25;

    /**
     * The votes at which a submission counts as rejected.
     *
     * @var int
     */
    protected const int REJECTED_VOTES = -2;

    /**
     * The shortest segment, in seconds.
     *
     * @var int
     */
    protected const int MINIMUM_LENGTH = 5;

    /**
     * The share two submissions overlap by when they agree.
     *
     * @var float
     */
    protected const float AGREEING_OVERLAP = 0.8;

    /**
     * The largest difference between the runtime of a submission and the episode, in seconds.
     *
     * @var int
     */
    protected const int RUNTIME_TOLERANCE = 60;

    /**
     * The largest difference between two submitted runtimes that agree, in seconds.
     *
     * @var int
     */
    protected const int AGREEING_RUNTIME = 2;

    /**
     * The most a stored runtime can be off to be corrected, in seconds.
     *
     * @var int
     */
    protected const int RUNTIME_CORRECTION = 300;

    /**
     * The most a stored runtime can be off to be corrected, as a share of it.
     *
     * @var float
     */
    protected const float RUNTIME_CORRECTION_SHARE = 0.25;

    /**
     * The share two submissions overlap by when they describe the same segment.
     *
     * @var float
     */
    protected const float SHARING_OVERLAP = 0.5;

    /**
     * The shortest stretch worth keeping of submissions that disagree, in seconds.
     *
     * @var int
     */
    protected const int MINIMUM_SHARED_LENGTH = 30;

    /**
     * The number of segments or submissions left out, by reason.
     *
     * @var array
     */
    protected array $leftOut = [
        'submissions rejected or outside the limits' => 0,
        'segments without a matching episode' => 0,
        'segments measured on another runtime' => 0,
        'segments whose submissions contradict each other' => 0,
        'episodes whose opening and ending overlap' => 0,
        'segments already filled in' => 0,
    ];

    /**
     * Execute the console command.
     *
     * @param ContributionService $contributionService
     *
     * @return int
     */
    public function handle(ContributionService $contributionService): int
    {
        $path = $this->argument('path') ?? storage_path('app/episode-segments.csv');
        $submissions = is_file($path) ? $this->readSubmissions($path) : null;

        if ($submissions === null) {
            $this->error('No CSV file with the columns ' . implode(', ', self::COLUMNS) . ' at ' . $path . '.');

            return Command::FAILURE;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        // Anything listening to queries would keep the values of whole batches in memory.
        $eventDispatcher = DB::connection()->getEventDispatcher();
        DB::connection()->unsetEventDispatcher();

        foreach (array_chunk($submissions, self::CHUNK_SIZE, true) as $chunk) {
            $this->importChunk(array_map($this->segmentsByNumber(...), $chunk), $contributionService);
        }

        foreach ($this->leftOut as $reason => $count) {
            $this->line('Left out: ' . number_format($count) . ' ' . $reason . '.');
        }

        $this->reportImportTotals();

        DB::connection()->setEventDispatcher($eventDispatcher);
        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * The usable submissions of each MyAnimeList ID, one per line.
     *
     * @param string $path
     *
     * @return array|null
     */
    protected function readSubmissions(string $path): ?array
    {
        $file = fopen($path, 'rb');

        if ($file === false) {
            return null;
        }

        $positions = array_flip(fgetcsv($file, escape: '') ?: []);

        if (!empty(array_diff(self::COLUMNS, array_keys($positions)))) {
            fclose($file);

            return null;
        }

        $submissions = [];

        while (($row = fgetcsv($file, escape: '')) !== false) {
            $segment = self::SEGMENTS[$row[$positions['skip_type']] ?? ''] ?? null;

            if ($segment === null) {
                continue;
            }

            $number = (float) $row[$positions['episode_number']];
            $votes = (int) $row[$positions['votes']];
            $start = (float) $row[$positions['start_time']];
            $end = (float) $row[$positions['end_time']];
            $runtime = (float) $row[$positions['episode_length']];

            if (floor($number) !== $number
                || $votes <= self::REJECTED_VOTES
                || $start < 0
                || $end > $runtime
                || $end - $start < self::MINIMUM_LENGTH
                || $end - $start > $this->maximumLength($segment, $runtime)) {
                $this->leftOut['submissions rejected or outside the limits']++;
                continue;
            }

            $malID = (int) $row[$positions['anime_id']];
            $submissions[$malID] = ($submissions[$malID] ?? '') . implode(',', [(int) $number, $segment, $start, $end, $runtime, $votes]) . "\n";
        }

        fclose($file);

        return $submissions;
    }

    /**
     * The submissions of an anime by episode number and segment.
     *
     * @param string $submissions
     *
     * @return array
     */
    protected function segmentsByNumber(string $submissions): array
    {
        $segments = [];

        foreach (explode("\n", rtrim($submissions)) as $submission) {
            [$number, $segment, $start, $end, $runtime, $votes] = explode(',', $submission);
            $segments[(int) $number][$segment][] = [(float) $start, (float) $end, (float) $runtime, (int) $votes];
        }

        return $segments;
    }

    /**
     * The longest a segment runs in an episode of the given runtime, in seconds.
     *
     * @param string $segment
     * @param float  $runtime
     *
     * @return int
     */
    protected function maximumLength(string $segment, float $runtime): int
    {
        return match (true) {
            $runtime < 2 * 60 => 40,
            $runtime < 12 * 60 => 2 * 60,
            $runtime < 35 * 60 => $segment === 'ending' ? 4 * 60 : 3 * 60,
            default => 8 * 60,
        };
    }

    /**
     * Fill in the segments of the given anime.
     *
     * @param array               $submissions
     * @param ContributionService $contributionService
     *
     * @return void
     */
    protected function importChunk(array $submissions, ContributionService $contributionService): void
    {
        $episodesByAnime = $this->episodes(array_keys($submissions));
        $reports = [];
        $labels = [];

        foreach ($submissions as $malID => $segmentsByNumber) {
            $matches = $this->matches($episodesByAnime[$malID] ?? new Collection, $segmentsByNumber);

            foreach ($matches as [$episode, $segments]) {
                $attributes = $this->attributes($episode, $segments);

                if (!empty($attributes)) {
                    $reports[] = [$episode, $attributes];
                    $labels[] = '[MAL_ID:' . $malID . ' episode ' . $episode->number_total . ']';
                }
            }
        }

        $results = Episode::withoutSyncingToSearch(fn () => $contributionService->importMany($reports, Importer::EpisodeSegments, true));
        $this->reportImports($labels, $results);

        // Search only holds the runtime.
        $changedIDs = array_map(
            fn (int $index) => $reports[$index][0]->getKey(),
            array_keys(array_filter($results, fn (array $result) => isset($result['applied']['duration']))),
        );

        if (!empty($changedIDs) && !ImportRun::current()?->is_dry_run) {
            Episode::withoutGlobalScopes()->whereKey($changedIDs)->get()->searchable();
        }
    }

    /**
     * Each episode of an anime with the segments submitted for it.
     *
     * @param Collection $episodes
     * @param array      $segmentsByNumber
     *
     * @return array
     */
    protected function matches(Collection $episodes, array $segmentsByNumber): array
    {
        $episodesByNumber = $episodes->groupBy('number_total');
        $matches = [];

        // The number within the season wins over the one within the series.
        if ($episodes->unique('season_id')->count() === 1) {
            $episodesByNumber = $episodes->groupBy('number')->union($episodesByNumber);
        }

        foreach ($segmentsByNumber as $number => $segments) {
            $candidates = $episodesByNumber[$number] ?? [];

            if (count($candidates) !== 1) {
                $this->leftOut['segments without a matching episode'] += count($segments);
                continue;
            }

            $episode = $candidates[0];
            $matches[$episode->getKey()] = [$episode, array_merge_recursive($matches[$episode->getKey()][1] ?? [], $segments)];
        }

        return $matches;
    }

    /**
     * The regular episodes of the given anime by MyAnimeList ID.
     *
     * @param int[] $malIDs
     *
     * @return Collection
     */
    protected function episodes(array $malIDs): Collection
    {
        return Episode::withoutGlobalScopes()
            ->select(Episode::TABLE_NAME . '.*')
            ->addSelect(Anime::TABLE_NAME . '.mal_id as anime_mal_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->join(Anime::TABLE_NAME, Anime::TABLE_NAME . '.id', '=', Season::TABLE_NAME . '.anime_id')
            ->whereIn(Anime::TABLE_NAME . '.mal_id', $malIDs)
            ->where(Season::TABLE_NAME . '.number', '>', 0)
            ->whereNull([Episode::TABLE_NAME . '.deleted_at', Season::TABLE_NAME . '.deleted_at', Anime::TABLE_NAME . '.deleted_at'])
            ->get()
            ->mapToGroups(function (Episode $episode) {
                $malID = $episode->getAttribute('anime_mal_id');
                $episode->offsetUnset('anime_mal_id');

                return [$malID => $episode->syncOriginal()];
            });
    }

    /**
     * The columns to fill in from the submitted segments.
     *
     * @param Episode $episode
     * @param array   $segments
     *
     * @return array
     */
    protected function attributes(Episode $episode, array $segments): array
    {
        $attributes = [];
        $runtime = $this->runtime($episode, array_merge(...array_values($segments)));

        foreach ($segments as $segment => $submissions) {
            if ($episode->getAttribute($segment . '_start') !== null || $episode->getAttribute($segment . '_end') !== null) {
                $this->leftOut['segments already filled in']++;
                continue;
            }

            $submissions = array_values(array_filter(
                $submissions,
                fn (array $submission) => $runtime !== null && abs($submission[2] - $runtime) <= self::RUNTIME_TOLERANCE,
            ));

            if (empty($submissions)) {
                $this->leftOut['segments measured on another runtime']++;
                continue;
            }

            $submission = $this->pick($submissions);

            if ($submission === null) {
                $this->leftOut['segments whose submissions contradict each other']++;
                continue;
            }

            $attributes[$segment . '_start'] = (int) ceil($submission[0]);
            $attributes[$segment . '_end'] = (int) floor($submission[1]);
        }

        $runtimeAttributes = $runtime === null || $runtime === $episode->duration ? [] : ['duration' => $runtime];

        // A larger correction needs a segment to back it.
        $loneAttributes = (int) $episode->duration === 0 || abs($runtime - $episode->duration) <= self::RUNTIME_TOLERANCE ? $runtimeAttributes : [];

        if (empty($attributes)) {
            return $loneAttributes;
        }

        // An opening that plays over the credits is the episode's ending.
        if (isset($attributes['opening_start'], $attributes['ending_start'])
            && $this->overlap([$attributes['opening_start'], $attributes['opening_end']], [$attributes['ending_start'], $attributes['ending_end']]) >= self::AGREEING_OVERLAP) {
            unset($attributes['opening_start'], $attributes['opening_end']);
        }

        $openingEnd = $attributes['opening_end'] ?? $episode->getAttribute('opening_end');
        $endingStart = $attributes['ending_start'] ?? $episode->getAttribute('ending_start');

        if ($openingEnd !== null && $endingStart !== null && $openingEnd > $endingStart) {
            $this->leftOut['episodes whose opening and ending overlap']++;

            return $loneAttributes;
        }

        return $runtimeAttributes + $attributes;
    }

    /**
     * The runtime of the episode in seconds.
     *
     * @param Episode $episode
     * @param array   $submissions
     *
     * @return int|null
     */
    protected function runtime(Episode $episode, array $submissions): ?int
    {
        $duration = (int) $episode->duration;
        $runtimes = array_column($submissions, 2);
        $agreeingCount = fn (float $runtime) => count(array_filter($runtimes, fn (float $other) => abs($other - $runtime) <= self::RUNTIME_TOLERANCE));

        if ($duration > 0 && $agreeingCount($duration) > 0) {
            // Only a runtime in whole minutes is rounded.
            return $duration % 60 === 0 ? $this->measuredRuntime($episode, $submissions, $duration) ?? $duration : $duration;
        }

        usort($submissions, fn (array $first, array $second) => [$agreeingCount($second[2]), $second[3]] <=> [$agreeingCount($first[2]), $first[3]]);
        $runtime = $this->measuredRuntime($episode, $submissions, $submissions[0][2]) ?? (int) round($submissions[0][2]);

        return $duration === 0 || abs($runtime - $duration) <= min(self::RUNTIME_CORRECTION, $duration * self::RUNTIME_CORRECTION_SHARE) ? $runtime : null;
    }

    /**
     * The runtime most submissions near the given one agree on.
     *
     * @param Episode $episode
     * @param array   $submissions
     * @param float   $nearRuntime
     *
     * @return int|null
     */
    protected function measuredRuntime(Episode $episode, array $submissions, float $nearRuntime): ?int
    {
        // A runtime that ends before a stored segment does can't be right.
        $lastEnd = max(array_map(fn (string $segment) => (int) $episode->getAttribute($segment . '_end'), ['opening', 'ending', 'recap']));
        $submissions = array_filter(
            $submissions,
            fn (array $submission) => abs($submission[2] - $nearRuntime) <= self::RUNTIME_TOLERANCE && round($submission[2]) >= $lastEnd,
        );
        $picked = null;
        $pickedRank = [0, 0];

        foreach ($submissions as $submission) {
            $agreeing = count(array_filter($submissions, fn (array $other) => abs($other[2] - $submission[2]) <= self::AGREEING_RUNTIME));
            $rank = [$agreeing, $submission[3]];

            if ($picked === null || $rank > $pickedRank) {
                $picked = (int) round($submission[2]);
                $pickedRank = $rank;
            }
        }

        return $picked;
    }

    /**
     * The submission most others agree with, or the stretch several share when none agree.
     *
     * @param array $submissions
     *
     * @return array|null
     */
    protected function pick(array $submissions): ?array
    {
        $picked = null;
        $pickedRank = [0, 0];

        foreach ($submissions as $index => $submission) {
            $agreeing = 0;

            foreach ($submissions as $otherIndex => $other) {
                if ($index !== $otherIndex && $this->overlap($submission, $other) >= self::AGREEING_OVERLAP) {
                    $agreeing++;
                }
            }

            $rank = [$agreeing, $submission[3]];

            if ($picked === null || $rank > $pickedRank) {
                $picked = $submission;
                $pickedRank = $rank;
            }
        }

        return count($submissions) > 1 && $pickedRank[0] === 0 ? $this->sharedStretch($submissions) : $picked;
    }

    /**
     * The stretch most submissions share, or null when they have too little in common.
     *
     * @param array $submissions
     *
     * @return array|null
     */
    protected function sharedStretch(array $submissions): ?array
    {
        $picked = null;
        $pickedRank = [1, 0];

        foreach ($submissions as $submission) {
            $sharing = array_filter($submissions, fn (array $other) => $this->overlap($submission, $other) >= self::SHARING_OVERLAP);
            $start = max(array_column($sharing, 0));
            $end = min(array_column($sharing, 1));
            $rank = [count($sharing), $submission[3]];

            if ($rank[0] > 1 && $rank > $pickedRank && $end - $start >= self::MINIMUM_SHARED_LENGTH) {
                $picked = [$start, $end];
                $pickedRank = $rank;
            }
        }

        return $picked;
    }

    /**
     * The share of the longer submission that both cover.
     *
     * @param array $first
     * @param array $second
     *
     * @return float
     */
    protected function overlap(array $first, array $second): float
    {
        $shared = min($first[1], $second[1]) - max($first[0], $second[0]);

        return max(0, $shared) / max($first[1] - $first[0], $second[1] - $second[0]);
    }
}
