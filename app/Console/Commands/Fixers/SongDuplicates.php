<?php

namespace App\Console\Commands\Fixers;

use App\Models\MediaRating;
use App\Models\MediaSong;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\TitleMerge;
use App\Models\User;
use App\Services\TitleMergeService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;
use Throwable;

class SongDuplicates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:song_duplicates
                            {--as= : The username of the owner the merges are recorded under}
                            {--song=* : Only the groups holding these song IDs}
                            {--dry-run : List what would change without changing it}
                            {--revert= : Undo the merges saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Merge songs imported more than once into one song, moving their titles, artists, lyrics and ratings.';

    /**
     * The note the merges are recorded with.
     *
     * @var string
     */
    const string NOTE = 'Merged a song that was imported more than once.';

    /**
     * The artist keys that name nobody.
     *
     * @var string[]
     */
    const array UNNAMED_ARTISTS = ['', 'unknown', 'artists various'];

    /**
     * Execute the console command.
     *
     * @param TitleMergeService $titleMergeService
     *
     * @return int
     * @throws JsonException
     */
    public function handle(TitleMergeService $titleMergeService): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $owner = $this->owner();

        if (!$isDryRun && $owner === null) {
            $this->error('Pass --as with the username of the owner.');
            return Command::FAILURE;
        }

        if ($this->option('revert') !== null) {
            return $this->revert($this->option('revert'), $isDryRun, $titleMergeService, $owner);
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $groups = $this->groups();
        $onlySongIDs = array_map('intval', $this->option('song'));

        if (!empty($onlySongIDs)) {
            $groups = $groups->filter(fn (Collection $group) => $group->pluck('id')->intersect($onlySongIDs)->isNotEmpty())->values();
        }

        $mergeIDs = [];
        $duplicateCount = 0;
        $snapshotFile = storage_path('app/song-duplicates/' . now()->format('Y-m-d-His') . '.json');

        foreach ($groups as $group) {
            $members = $this->rankedMembers($group);
            $keeper = $members->first();
            $this->line('#' . $keeper->id . ' ' . $keeper->original_title . ' · ' . ($keeper->artist ?? 'Unknown') . ' stays:');

            foreach ($members->skip(1) as $duplicate) {
                $duplicateCount++;
                $plan = $titleMergeService->plan($duplicate, $keeper);
                $planLines = empty($plan['blockers']) ? TitleMergeService::planLines($plan, 'song') : $plan['blockers'];
                $this->line('  #' . $duplicate->id . ' ' . $duplicate->original_title . ' · ' . ($duplicate->artist ?? 'Unknown') . ': ' . implode(' ', $planLines));

                if ($isDryRun || !empty($plan['blockers'])) {
                    continue;
                }

                try {
                    $mergeIDs[] = $titleMergeService->scheduleMerge($duplicate, $keeper, $owner, self::NOTE)->id;
                } catch (Throwable $throwable) {
                    $this->error('  #' . $duplicate->id . ' not merged. ' . $throwable->getMessage());
                }
            }

            if (!empty($mergeIDs)) {
                File::ensureDirectoryExists(dirname($snapshotFile));
                File::put($snapshotFile, json_encode(['merges' => $mergeIDs], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            }
        }

        $this->info($groups->count() . ' group(s), ' . $duplicateCount . ' duplicate(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing merged.');
        } else if (!empty($mergeIDs)) {
            $this->info(count($mergeIDs) . ' merged. Saved the merges to ' . $snapshotFile);
            $this->info('Undo with: php artisan fix:song_duplicates --as=' . $owner->username . ' --revert=' . $snapshotFile);
        }

        $this->resumeRecording();

        return Command::SUCCESS;
    }

    /**
     * The groups of live songs that are the same song.
     *
     * @return Collection
     */
    protected function groups(): Collection
    {
        $songs = collect();

        Song::select(['id', 'original_title', 'artist', 'am_id', 'view_count'])
            ->chunkById(2000, function (Collection $chunk) use ($songs) {
                foreach ($chunk as $song) {
                    $songs->put($song->id, $song);
                }
            });

        $parents = $songs->keys()->mapWithKeys(fn (int $songID) => [$songID => $songID])->all();
        $root = function (int $songID) use (&$parents, &$root): int {
            return $parents[$songID] === $songID ? $songID : $parents[$songID] = $root($parents[$songID]);
        };
        $join = function (int $songID, int $otherSongID) use (&$parents, $root) {
            $parents[$root($songID)] = $root($otherSongID);
        };
        $keys = $songs->map(fn (Song $song) => ['title' => Song::titleKey($song->original_title), 'artist' => Song::artistKey($song->artist)]);

        foreach ($songs->groupBy(fn (Song $song) => $keys[$song->id]['title'] . '|' . $keys[$song->id]['artist']) as $bucket) {
            $artistKey = $keys[$bucket->first()->id]['artist'];

            if ($keys[$bucket->first()->id]['title'] === '' || in_array($artistKey, self::UNNAMED_ARTISTS, true)) {
                continue;
            }

            foreach ($bucket->skip(1) as $song) {
                $join($song->id, $bucket->first()->id);
            }
        }

        $titleLinks = collect();

        MediaSong::select(['id', 'song_id', 'model_type', 'model_id'])
            ->chunkById(2000, function (Collection $chunk) use ($songs, $keys, $titleLinks) {
                foreach ($chunk as $link) {
                    if ($songs->has($link->song_id) && $keys[$link->song_id]['title'] !== '') {
                        $titleLinks->push(['bucket' => $link->model_type . ':' . $link->model_id . '|' . $keys[$link->song_id]['title'], 'song_id' => $link->song_id]);
                    }
                }
            });

        foreach ($titleLinks->groupBy('bucket') as $bucket) {
            $songIDs = $bucket->pluck('song_id')->unique()->values();

            foreach ($songIDs as $index => $songID) {
                foreach ($songIDs->slice($index + 1) as $otherSongID) {
                    if ($this->areArtistsAlike($keys[$songID]['artist'], $keys[$otherSongID]['artist'])) {
                        $join($songID, $otherSongID);
                    }
                }
            }
        }

        return $songs->groupBy(fn (Song $song) => $root($song->id))
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->values();
    }

    /**
     * Whether two artist credits could name the same singers.
     *
     * @param string $artistKey
     * @param string $otherArtistKey
     *
     * @return bool
     */
    protected function areArtistsAlike(string $artistKey, string $otherArtistKey): bool
    {
        return $artistKey === $otherArtistKey || in_array($artistKey, self::UNNAMED_ARTISTS, true) || in_array($otherArtistKey, self::UNNAMED_ARTISTS, true);
    }

    /**
     * The songs of a group with the one the others merge into first.
     *
     * @param Collection $group
     *
     * @return Collection
     */
    protected function rankedMembers(Collection $group): Collection
    {
        $songIDs = $group->pluck('id')->all();
        $syncedSongIDs = SongLyric::whereIn('song_id', $songIDs)->pluck('song_id')->flip();
        $ratingCounts = MediaRating::withoutGlobalScopes()
            ->where('model_type', '=', (new Song)->getMorphClass())
            ->whereIn('model_id', $songIDs)
            ->whereNull('deleted_at')
            ->selectRaw('model_id, count(*) as rating_count')
            ->groupBy('model_id')
            ->pluck('rating_count', 'model_id');

        return Song::whereKey($songIDs)
            ->get()
            ->sortBy(fn (Song $song) => [
                filled($song->am_id) ? 0 : 1,
                $syncedSongIDs->has($song->id) ? 0 : 1,
                -($ratingCounts[$song->id] ?? 0),
                -$song->view_count,
                $song->id,
            ])
            ->values();
    }

    /**
     * Undo the merges saved in a snapshot file.
     *
     * @param string            $snapshotFile
     * @param bool              $isDryRun
     * @param TitleMergeService $titleMergeService
     * @param User|null         $owner
     *
     * @return int
     * @throws JsonException
     */
    protected function revert(string $snapshotFile, bool $isDryRun, TitleMergeService $titleMergeService, ?User $owner): int
    {
        if (!is_file($snapshotFile)) {
            $this->error("Snapshot file $snapshotFile not found.");
            return Command::FAILURE;
        }

        $mergeIDs = json_decode(File::get($snapshotFile), true, flags: JSON_THROW_ON_ERROR)['merges'] ?? [];
        $merges = TitleMerge::whereKey($mergeIDs)->get()->keyBy('id');

        foreach (array_reverse($mergeIDs) as $mergeID) {
            $merge = $merges->get($mergeID);

            if ($merge === null || $merge->undone_at !== null) {
                $this->line('Merge ' . $mergeID . ' is gone or already undone.');
                continue;
            }

            $this->line('Merge ' . $mergeID . ': #' . $merge->duplicate_id . ' comes back from #' . $merge->keeper_id . '.');

            if ($isDryRun) {
                continue;
            }

            try {
                $titleMergeService->undoMerge($merge, $owner, 'Undid the song duplicate fix.');
            } catch (Throwable $throwable) {
                $this->error('Merge ' . $mergeID . ' not undone. ' . $throwable->getMessage());
            }
        }

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing undone.');
        }

        return Command::SUCCESS;
    }

    /**
     * The owner the merges are recorded under.
     *
     * @return User|null
     */
    protected function owner(): ?User
    {
        $username = $this->option('as');
        $user = $username === null ? null : User::where('username', '=', $username)->first();

        return $user?->isSuperAdmin() ? $user : null;
    }

    /**
     * Start recording requests again.
     *
     * @return void
     */
    protected function resumeRecording(): void
    {
        Pulse::startRecording();
        Telescope::startRecording();
    }
}
