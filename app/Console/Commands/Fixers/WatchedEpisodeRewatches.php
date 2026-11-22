<?php

namespace App\Console\Commands\Fixers;

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Enums\WatchState;
use App\Models\UserWatchedEpisode;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Telescope\Telescope;
use Pulse;

class WatchedEpisodeRewatches extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:watched_episode_rewatches';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Turns the rewatch counts of watched episodes into undated viewings';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        $chunkSize = 2000;
        $convertedRows = 0;
        $createdViewings = 0;

        UserWatchedEpisode::withoutGlobalScopes()
            ->where('rewatch_count', '>', 0)
            ->whereNotNull('completed_at')
            ->chunkById($chunkSize, function (Collection $watchedEpisodes) use (&$convertedRows, &$createdViewings) {
                $timestamp = now();
                $viewings = $watchedEpisodes->flatMap(function (UserWatchedEpisode $watchedEpisode) use ($timestamp) {
                    return array_fill(0, (int) $watchedEpisode->rewatch_count, [
                        'user_id' => $watchedEpisode->user_id,
                        'episode_id' => $watchedEpisode->episode_id,
                        'state' => WatchState::Completed,
                        'progress' => 100,
                        'completed_at' => $watchedEpisode->getRawOriginal('completed_at'),
                        'date_precision' => ViewingDatePrecision::Unknown,
                        'source' => ViewingSource::Unknown,
                        'batch_id' => (string) Str::ulid(),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                });

                DB::transaction(function () use ($watchedEpisodes, $viewings) {
                    foreach ($viewings->chunk(1000) as $chunk) {
                        UserWatchedEpisode::insert($chunk->values()->all());
                    }

                    UserWatchedEpisode::withoutGlobalScopes()
                        ->whereIn('id', $watchedEpisodes->modelKeys())
                        ->update(['rewatch_count' => 0]);
                });

                $convertedRows += $watchedEpisodes->count();
                $createdViewings += $viewings->count();
                $this->info('Converted ' . $convertedRows . ' watched episodes into ' . $createdViewings . ' undated viewings…');
            });

        Pulse::startRecording();
        Telescope::startRecording();

        $this->info('Done.');

        return Command::SUCCESS;
    }
}
