<?php

namespace App\Console\Commands\Fixers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\Game;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Services\ContributionService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Telescope\Telescope;
use Pulse;

class MediaSeason extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:media_season
                            {year? : The year whose anime, manga, and games should have their season and day fixed}
                            {--dry-run : Show what would change without writing anything}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix anime, manga, and games season and day based on their start date, and anime day based on their episodes.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $year = $this->argument('year');

        if (!is_null($year) && !is_numeric($year)) {
            $this->error('Year must be a numeric value.');
            return Command::INVALID;
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $isDryRun = (bool) $this->option('dry-run');
        $canPlan = !$isDryRun || (ImportRun::current()?->is_dry_run ?? false);
        $chunkSize = 2000;
        $scheduleColumns = [
            Anime::class => ['air_season', 'air_day', 'started_at'],
            Manga::class => ['publication_season', 'publication_day', 'started_at'],
            Game::class => ['publication_season', 'publication_day', 'published_at'],
        ];

        foreach ($scheduleColumns as $modelClass => [$seasonColumn, $dayColumn, $dateColumn]) {
            $checkedCount = 0;
            $fixedCount = 0;
            $lockedCount = 0;

            $modelClass::withoutGlobalScopes()
                ->select(['id', $seasonColumn, $dayColumn, $dateColumn])
                ->when($modelClass === Anime::class, function ($query) {
                    $query->with(['latestAiredEpisode', 'nextEpisode']);
                })
                ->when($year, function ($query) use ($dateColumn, $year) {
                    $query->whereYear($dateColumn, '=', $year);
                })
                ->chunkById($chunkSize, function (Collection $models) use ($modelClass, $seasonColumn, $dayColumn, $dateColumn, $isDryRun, $canPlan, &$checkedCount, &$fixedCount, &$lockedCount) {
                    $checkedCount += $models->count();
                    $schedules = [];

                    /** @var Model|Anime|Manga|Game $model */
                    foreach ($models as $model) {
                        $season = $model instanceof Anime
                            ? $model->generateAiringSeason()
                            : $model->generatePublishingSeason();
                        $day = $model->{$dateColumn}?->dayOfWeek;
                        $currentSeason = $model->getRawOriginal($seasonColumn);
                        $currentSeason = is_null($currentSeason) ? null : (int) $currentSeason;
                        $currentDay = $model->getRawOriginal($dayColumn);
                        $currentDay = is_null($currentDay) ? null : (int) $currentDay;

                        if ($model instanceof Anime) {
                            $day = $model->generateAirDay() ?? $currentDay ?? $day;
                        }

                        // A schedule the date can't tell keeps the current one.
                        $schedule = array_filter([
                            $seasonColumn => $season === $currentSeason ? null : $season,
                            $dayColumn => $day === $currentDay ? null : $day,
                        ], fn (?int $value) => $value !== null);

                        if (!empty($schedule)) {
                            $schedules[(int) $model->id] = $schedule;
                        }
                    }

                    if (empty($schedules)) {
                        return;
                    }

                    // Search indexes the saved entry with every column.
                    $reports = $modelClass::withoutGlobalScopes()
                        ->with('translations')
                        ->whereKey(array_keys($schedules))
                        ->get()
                        ->map(fn (Anime|Manga|Game $entry) => [$entry, $schedules[$entry->id]])
                        ->all();

                    if (!$canPlan) {
                        $fixedCount += count($reports);
                    } else {
                        foreach (app(ContributionService::class)->importMany($reports, Importer::Fixer) as $result) {
                            $fixedCount += $result['counts']['applied'] > 0 ? 1 : 0;
                            $lockedCount += $result['counts']['locked'];
                        }
                    }

                    $this->info(($isDryRun ? 'Checked ' : 'Fixed ') . class_basename($modelClass) . ' schedules up to ID ' . $models->last()->id);
                });

            $this->info(class_basename($modelClass) . ($year ? ' in ' . $year : '') . ': checked ' . $checkedCount . ', ' . ($isDryRun ? 'would fix ' : 'fixed ') . $fixedCount . ($lockedCount > 0 ? ', kept ' . $lockedCount . ' locked values' : ''));
        }

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
