<?php

namespace App\Console\Commands\Fixers;

use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Models\UserWatchedEpisode;
use App\Support\AnimeListEpisodeMappings;
use DB;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Throwable;

class TvdbEpisodeOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:tvdb_episode_order {seasonIDs? : Comma-separated season IDs} {--dry-run : Preview without writing} {--revert= : Restore the seasons saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Renumber episodes scraped in TVDB order to the broadcast order from anime-list, then unmap the season from TVDB.';

    /**
     * The episode columns a fix changes and a revert restores.
     *
     * @var string[]
     */
    protected const array EPISODE_COLUMNS = ['number', 'number_total', 'next_episode_id', 'previous_episode_id', 'deleted_at', 'updated_at'];

    /**
     * The season columns a fix changes and a revert restores.
     *
     * @var string[]
     */
    protected const array SEASON_COLUMNS = ['tvdb_season', 'tvdb_episode_offset', 'updated_at'];

    /**
     * Execute the console command.
     *
     * @return int
     * @throws JsonException
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('revert') !== null) {
            return $this->revert($this->option('revert'), $dryRun);
        }

        $file = storage_path('app/anime-list-master.xml');

        if (empty($this->argument('seasonIDs'))) {
            $this->error('Pass the season IDs to fix, or --revert with a snapshot file.');
            return Command::FAILURE;
        }

        if (!is_file($file)) {
            $this->error('Place anime-list-master.xml in storage/app first.');
            return Command::FAILURE;
        }

        $episodeMappings = AnimeListEpisodeMappings::fromFile($file);
        $seasonIDs = array_filter(array_map('intval', explode(',', $this->argument('seasonIDs'))));
        $snapshotFile = storage_path('app/tvdb-episode-order/' . now()->format('Y-m-d-His') . '.json');
        $snapshots = collect();

        foreach ($seasonIDs as $seasonID) {
            $this->fixSeason($seasonID, $episodeMappings, $dryRun, $snapshotFile, $snapshots);
        }

        if ($snapshots->isNotEmpty()) {
            $this->info('Saved the previous values to ' . $snapshotFile);
            $this->info('Undo with: php artisan fix:tvdb_episode_order --revert=' . $snapshotFile);
        }

        return Command::SUCCESS;
    }

    /**
     * Renumber the episodes of one season.
     *
     * @param int        $seasonID
     * @param Collection $episodeMappings
     * @param bool       $dryRun
     * @param string     $snapshotFile
     * @param Collection $snapshots
     *
     * @return void
     * @throws JsonException
     */
    protected function fixSeason(int $seasonID, Collection $episodeMappings, bool $dryRun, string $snapshotFile, Collection $snapshots): void
    {
        $season = Season::withoutGlobalScopes()->whereNull('deleted_at')->find($seasonID);
        $anime = $season === null ? null : Anime::withoutGlobalScopes()->find($season->anime_id);
        $mapping = $anime === null ? null : $episodeMappings->get((int) $anime->anidb_id);

        if ($season === null || $season->tvdb_season === null) {
            $this->warn("Season $seasonID: not found or not mapped to TVDB. Skipped.");
            return;
        }

        if ($mapping === null || $mapping['tvdb_id'] !== (int) $anime->tvdb_id || $mapping['tvdb_season'] !== (int) $season->tvdb_season) {
            $this->warn("Season $seasonID: anime-list has no matching entry for anime {$anime->id}. Skipped.");
            return;
        }

        $storedOffset = (int) $season->tvdb_episode_offset;
        $plan = Episode::withoutGlobalScopes()
            ->with(['translation'])
            ->where('season_id', '=', $season->id)
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->get()
            ->map(function (Episode $episode) use ($season, $mapping, $storedOffset) {
                $tvdbEpisode = $episode->number + $storedOffset;
                $episodeKey = $season->tvdb_season . ':' . $tvdbEpisode;

                return [
                    'episode' => $episode,
                    'tvdb_episode' => $tvdbEpisode,
                    'target' => array_key_exists($episodeKey, $mapping['map']) ? $mapping['map'][$episodeKey] : $tvdbEpisode - $mapping['offset'],
                ];
            });
        $removals = $plan->whereNull('target');
        $kept = $plan->whereNotNull('target');
        $moves = $kept->filter(fn (array $step) => $step['target'] !== $step['episode']->number);

        $this->line("Season $seasonID ({$anime->original_title}): " . $removals->count() . ' special(s) to remove, ' . $moves->count() . ' episode(s) to renumber');

        foreach ($plan as $step) {
            $this->line(sprintf('  #%d (TVDB E%d) → %s  %s', $step['episode']->number, $step['tvdb_episode'], $step['target'] === null ? 'removed' : '#' . $step['target'], $step['episode']->title));
        }

        if ($kept->contains(fn (array $step) => $step['target'] < 1) || $kept->pluck('target')->duplicates()->isNotEmpty()) {
            $this->error("Season $seasonID: the new numbers would be invalid or collide. Skipped.");
            return;
        }

        $usedRemovals = $removals->filter(function (array $step) {
            $hasViewings = UserWatchedEpisode::where('episode_id', '=', $step['episode']->id)->exists();

            $hasCredits = $step['episode']->mediaCasts()->withTrashed()->exists() || $step['episode']->mediaStaff()->exists();

            return $hasViewings || $hasCredits || $step['episode']->mediaRatings()->exists();
        });

        if ($usedRemovals->isNotEmpty()) {
            $this->error("Season $seasonID: specials to remove have viewings, ratings, cast or staff (" . $usedRemovals->map(fn (array $step) => '#' . $step['episode']->number)->join(', ') . '). Skipped.');
            return;
        }

        if ($dryRun) {
            $this->warn("🧪 DRY-RUN: season $seasonID left unchanged.");
            return;
        }

        // Save every value the fix changes.
        $removalIDs = $removals->map(fn (array $step) => $step['episode']->id)->values()->all();
        $linkedEpisodes = Episode::withoutGlobalScopes()
            ->where(function ($query) use ($removalIDs) {
                $query->whereIn('next_episode_id', $removalIDs)
                    ->orWhereIn('previous_episode_id', $removalIDs);
            })
            ->get();
        $snapshots->push([
            'season' => ['id' => $season->id] + Arr::only($season->getRawOriginal(), self::SEASON_COLUMNS),
            'episodes' => $plan->pluck('episode')
                ->merge($linkedEpisodes)
                ->unique('id')
                ->map(fn (Episode $episode) => ['id' => $episode->id] + Arr::only($episode->getRawOriginal(), self::EPISODE_COLUMNS))
                ->values()
                ->all(),
        ]);
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::put($snapshotFile, json_encode($snapshots->all(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($season, $removals, $moves) {
            foreach ($removals as $step) {
                $episode = $step['episode'];

                Episode::withoutGlobalScopes()->where('next_episode_id', '=', $episode->id)->update(['next_episode_id' => $episode->next_episode_id]);
                Episode::withoutGlobalScopes()->where('previous_episode_id', '=', $episode->id)->update(['previous_episode_id' => $episode->previous_episode_id]);
                Episode::withoutGlobalScopes()->whereKey($episode->id)->update(['number' => -$episode->id]);
                $episode->delete();
            }

            foreach ($moves as $step) {
                Episode::withoutGlobalScopes()->whereKey($step['episode']->id)->update(['number' => -$step['episode']->number]);
            }

            foreach ($moves as $step) {
                $episode = $step['episode'];

                Episode::withoutGlobalScopes()->whereKey($episode->id)->update([
                    'number' => $step['target'],
                    'number_total' => $episode->number_total - ($episode->number - $step['target']),
                ]);
            }

            Season::withoutGlobalScopes()->whereKey($season->id)->update([
                'tvdb_season' => null,
                'tvdb_episode_offset' => null,
            ]);
        });

        $this->updateSearchIndex($moves->map(fn (array $step) => $step['episode']->id)->values()->all());
        $this->info("Season $seasonID: renumbered and unmapped from TVDB.");
    }

    /**
     * Restore the seasons saved in a snapshot file.
     *
     * @param string $snapshotFile
     * @param bool   $dryRun
     *
     * @return int
     * @throws JsonException
     */
    protected function revert(string $snapshotFile, bool $dryRun): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        foreach (json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR) as $snapshot) {
            $seasonID = $snapshot['season']['id'];
            $rows = collect($snapshot['episodes']);
            $currentEpisodes = Episode::withoutGlobalScopes()
                ->with(['translation'])
                ->whereIn('id', $rows->pluck('id')->all())
                ->get()
                ->keyBy('id');

            $this->line("Season $seasonID: back to TVDB season " . ($snapshot['season']['tvdb_season'] ?? 'none') . ', offset ' . ($snapshot['season']['tvdb_episode_offset'] ?? 'none'));

            foreach ($rows as $row) {
                $current = $currentEpisodes->get($row['id']);

                if ($current === null) {
                    $this->line("  episode {$row['id']}: no longer exists");
                } else if ($current->deleted_at !== null && $row['deleted_at'] === null) {
                    $this->line("  #{$row['number']} restored  {$current->title}");
                } else if ((int) $current->number !== (int) $row['number']) {
                    $this->line("  #{$current->number} → #{$row['number']}  {$current->title}");
                }
            }

            if ($dryRun) {
                $this->warn("🧪 DRY-RUN: season $seasonID left unchanged.");
                continue;
            }

            try {
                DB::transaction(function () use ($snapshot, $rows) {
                    // Free the original numbers first.
                    foreach ($rows as $row) {
                        Episode::withoutGlobalScopes()
                            ->whereKey($row['id'])
                            ->where('number', '!=', $row['number'])
                            ->update(['number' => -$row['id']]);
                    }

                    foreach ($rows as $row) {
                        Episode::withoutGlobalScopes()
                            ->whereKey($row['id'])
                            ->update(Arr::only($row, self::EPISODE_COLUMNS));
                    }

                    Season::withoutGlobalScopes()
                        ->whereKey($snapshot['season']['id'])
                        ->update(Arr::only($snapshot['season'], self::SEASON_COLUMNS));
                });
            } catch (Throwable $throwable) {
                $this->error("Season $seasonID: not restored. " . $throwable->getMessage());
                continue;
            }

            $this->updateSearchIndex($rows->pluck('id')->all());
            $this->info("Season $seasonID: restored.");
        }

        return Command::SUCCESS;
    }

    /**
     * Send the current state of the given episodes to the search index.
     *
     * @param int[] $episodeIDs
     *
     * @return void
     */
    protected function updateSearchIndex(array $episodeIDs): void
    {
        try {
            Episode::withoutGlobalScopes()
                ->whereIn('id', $episodeIDs)
                ->whereNull('deleted_at')
                ->get()
                ->searchable();
        } catch (Throwable $throwable) {
            $this->warn('Search index not updated: ' . $throwable->getMessage());
        }
    }
}
