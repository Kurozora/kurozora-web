<?php

namespace App\Console\Commands\Fixers;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\MediaStat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;

class MediaRatingAverages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:media_rating_averages {--dry-run : Write every change to a report without changing anything} {--revert= : Restore the averages saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear averages on titles with no votes, and average the imported votes of titles that have votes but no average.';

    /**
     * The models whose stats hold imported ratings.
     *
     * @var string[]
     */
    protected const array MODELS = [
        Anime::class,
        Game::class,
        LiveAction::class,
        Manga::class,
    ];

    /**
     * The number of rows written per update.
     *
     * @var int
     */
    protected const int CHUNK_SIZE = 2000;

    /**
     * Execute the console command.
     *
     * @return int
     * @throws JsonException
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($this->option('revert') !== null) {
            return $this->revert($this->option('revert'), $isDryRun);
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $changes = [];

        foreach (self::MODELS as $modelClass) {
            $minimum = $modelClass::MINIMUM_RATINGS_REQUIRED;
            $meanRating = (float) MediaRating::withoutGlobalScopes()
                ->where('model_type', '=', $modelClass)
                ->avg('rating');

            MediaStat::withoutGlobalScopes()
                ->where('model_type', '=', $modelClass)
                ->where(function ($query) {
                    $query->where(function ($query) {
                        $query->where('rating_count', '=', 0)
                            ->where('rating_average', '>', 0);
                    })
                        ->orWhere(function ($query) {
                            $query->where('rating_count', '>', 0)
                                ->where('rating_average', '=', 0);
                        });
                })
                ->chunkById(self::CHUNK_SIZE, function ($mediaStats) use ($modelClass, $minimum, $meanRating, &$changes) {
                    foreach ($mediaStats as $mediaStat) {
                        $changes[] = [
                            'id' => $mediaStat->id,
                            'model' => class_basename($modelClass),
                            'model_id' => $mediaStat->model_id,
                            'old' => (float) $mediaStat->rating_average,
                            'new' => $this->importedAverage($mediaStat, $minimum, $meanRating),
                        ];
                    }
                });
        }

        $this->line(sprintf('  %-8s %10s %10s', 'Model', 'Cleared', 'Averaged'));
        foreach (self::MODELS as $modelClass) {
            $modelChanges = collect($changes)->where('model', '=', class_basename($modelClass));
            $this->line(sprintf('  %-8s %10d %10d', class_basename($modelClass), $modelChanges->where('new', '=', 0.0)->count(), $modelChanges->where('new', '>', 0.0)->count()));
        }

        if (empty($changes)) {
            $this->info('No average needs fixing.');
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        foreach (array_slice($changes, 0, 20) as $change) {
            $this->line(sprintf('  %s %d: %.4f → %.4f', $change['model'], $change['model_id'], $change['old'], $change['new']));
        }

        if ($isDryRun) {
            $reportFile = storage_path('app/media-rating-averages/dry-run-' . now()->format('Y-m-d-His') . '.csv');
            $this->writeReport($reportFile, $changes);
            $this->warn('🧪 DRY-RUN: nothing changed. Every change is listed in ' . $reportFile);
            $this->resumeRecording();
            return Command::SUCCESS;
        }

        $snapshotFile = storage_path('app/media-rating-averages/' . now()->format('Y-m-d-His') . '.json');
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode(array_map(fn (array $change) => ['id' => $change['id'], 'rating_average' => $change['old']], $changes), JSON_THROW_ON_ERROR));

        $this->writeAverages(array_column($changes, 'new', 'id'));

        $this->info('Fixed ' . count($changes) . ' average(s).');
        $this->info('Saved the old averages to ' . $snapshotFile);
        $this->info('Undo with: php artisan fix:media_rating_averages --revert=' . $snapshotFile);
        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * The weighted average of a title's imported votes.
     *
     * @param MediaStat $mediaStat
     * @param int       $minimum
     * @param float     $meanRating
     *
     * @return float
     */
    protected function importedAverage(MediaStat $mediaStat, int $minimum, float $meanRating): float
    {
        $voteCount = 0;
        $starTotal = 0.0;

        foreach (range(1, 10) as $bucket) {
            $votes = (int) $mediaStat->{'rating_' . $bucket};
            $voteCount += $votes;
            $starTotal += $votes * $bucket / 2;
        }

        if ($voteCount === 0) {
            return 0.0;
        }

        $basicAverage = $starTotal / $voteCount;

        return ($voteCount / ($voteCount + $minimum)) * $basicAverage
            + ($minimum / ($voteCount + $minimum)) * $meanRating;
    }

    /**
     * Writes the given averages keyed by media stat ID.
     *
     * @param array<int, float> $averages
     *
     * @return void
     */
    protected function writeAverages(array $averages): void
    {
        foreach (array_chunk($averages, self::CHUNK_SIZE, true) as $chunk) {
            $cases = collect($chunk)->map(fn (float $average, int $id) => 'WHEN ' . $id . ' THEN ' . $average)->implode(' ');

            DB::transaction(function () use ($chunk, $cases) {
                MediaStat::withoutGlobalScopes()
                    ->whereKey(array_keys($chunk))
                    ->update(['rating_average' => DB::raw('CASE id ' . $cases . ' END')]);
            });
        }
    }

    /**
     * Writes every change to a report file.
     *
     * @param string $reportFile
     * @param array  $changes
     *
     * @return void
     */
    protected function writeReport(string $reportFile, array $changes): void
    {
        File::ensureDirectoryExists(dirname($reportFile));
        $lines = ['model,model_id,media_stat_id,old_average,new_average'];

        foreach ($changes as $change) {
            $lines[] = implode(',', [$change['model'], $change['model_id'], $change['id'], $change['old'], $change['new']]);
        }

        File::put($reportFile, implode(PHP_EOL, $lines) . PHP_EOL);
    }

    /**
     * Restores the averages saved in a snapshot file.
     *
     * @param string $snapshotFile
     * @param bool   $isDryRun
     *
     * @return int
     * @throws JsonException
     */
    protected function revert(string $snapshotFile, bool $isDryRun): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $snapshot = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR);
        $this->line('Restores ' . count($snapshot) . ' average(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing restored.');
            return Command::SUCCESS;
        }

        $this->writeAverages(array_map('floatval', array_column($snapshot, 'rating_average', 'id')));
        $this->info('Restored ' . count($snapshot) . ' average(s).');

        return Command::SUCCESS;
    }

    /**
     * Resumes Pulse and Telescope recording.
     *
     * @return void
     */
    protected function resumeRecording(): void
    {
        Pulse::startRecording();
        Telescope::startRecording();
    }
}
