<?php

namespace App\Console\Commands\Fixers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Services\ContributionService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Telescope\Telescope;
use Pulse;

class EpisodeAirTimes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:episode_air_times
                            {id? : The ID of the anime whose episodes should be fixed}
                            {--dry-run : List the episodes that would change without saving them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix the air time of single-season anime episodes to match their anime\'s air time.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $animeID = $this->argument('id');
        $isDryRun = (bool) $this->option('dry-run');

        Pulse::stopRecording();
        Telescope::stopRecording();

        $chunkSize = 500;
        $fixedCount = 0;
        $datedEpisodes = function ($query) {
            $query->whereNotNull(Episode::TABLE_NAME . '.started_at')
                ->whereNull(Episode::TABLE_NAME . '.deleted_at')
                ->whereNull(Season::TABLE_NAME . '.deleted_at');
        };

        Anime::withoutGlobalScopes()
            ->select(['id', 'original_title', 'air_time'])
            ->whereNull('deleted_at')
            ->whereNotNull('air_time')
            ->when($animeID, function ($query, $animeID) {
                $query->whereKey($animeID);
            })
            ->whereHas('seasons', function ($query) {
                $query->whereNull(Season::TABLE_NAME . '.deleted_at');
            }, '=', 1)
            ->whereHas('episodes', function ($query) use ($datedEpisodes) {
                $datedEpisodes($query);
                $query->whereRaw('TIME(CONVERT_TZ(' . Episode::TABLE_NAME . ".started_at, '+00:00', '+09:00')) <> " . Anime::TABLE_NAME . '.air_time');
            })
            ->with(['episodes' => function ($query) use ($datedEpisodes) {
                $datedEpisodes($query);
                $query->select([
                    Episode::TABLE_NAME . '.id',
                    Episode::TABLE_NAME . '.number_total',
                    Episode::TABLE_NAME . '.started_at',
                    Episode::TABLE_NAME . '.ended_at',
                ]);
            }])
            ->chunkById($chunkSize, function (Collection $animes) use ($isDryRun, &$fixedCount) {
                $reports = [];
                $changes = [];

                /** @var Anime $anime */
                foreach ($animes as $anime) {
                    /** @var Episode $episode */
                    foreach ($anime->episodes as $episode) {
                        $startedAt = $episode->started_at->copy()->setTimezone('Asia/Tokyo');
                        $fixedStartedAt = $startedAt->copy()->setTimeFromTimeString($anime->air_time);

                        if ($fixedStartedAt->equalTo($startedAt)) {
                            continue;
                        }

                        $shiftInSeconds = (int) $startedAt->diffInSeconds($fixedStartedAt);
                        $fixedEndedAt = $episode->ended_at?->copy()->addSeconds($shiftInSeconds);

                        $reports[] = [$episode, array_filter([
                            'started_at' => $fixedStartedAt,
                            'ended_at' => $fixedEndedAt,
                        ])];
                        $changes[] = sprintf('%s episode %d: %s to %s', $anime->original_title, $episode->number_total, $startedAt->format('D Y-m-d H:i T'), $fixedStartedAt->format('H:i T'));
                    }
                }

                if (empty($reports)) {
                    return;
                }

                // Search indexes the saved episode with every column.
                $fullEpisodes = Episode::withoutGlobalScopes()
                    ->with('translations')
                    ->whereKey(array_map(fn (array $report) => $report[0]->id, $reports))
                    ->get()
                    ->keyBy('id');
                $reports = array_map(fn (array $report) => [$fullEpisodes->get($report[0]->id), $report[1]], $reports);

                // Episodes whose air time people locked keep it.
                $results = $isDryRun
                    ? array_fill(0, count($reports), ['applied' => [true]])
                    : app(ContributionService::class)->importMany($reports, Importer::Fixer);

                foreach ($changes as $index => $change) {
                    if (empty($results[$index]['applied'])) {
                        $this->warn('Kept the locked air time of ' . $change);
                        continue;
                    }

                    $this->info(($isDryRun ? 'Would fix ' : 'Fixed ') . $change);
                    $fixedCount++;
                }
            });

        $this->info(($isDryRun ? 'Would fix ' : 'Fixed ') . $fixedCount . ' episodes.');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}
