<?php

namespace App\Console\Commands\Fixers;

use App\Enums\StaffRole;
use App\Models\Casting;
use App\Models\MediaArtist;
use App\Models\MediaCast;
use App\Models\MediaSong;
use App\Models\MediaStaff;
use App\Models\Person;
use App\Models\Song;
use App\Support\SongArtistMatcher;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;
use Laravel\Telescope\Telescope;
use Pulse;
use Throwable;

class SongArtists extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:song_artists
                            {--song=* : Only these song IDs}
                            {--dry-run : List what would change without changing it}
                            {--revert= : Remove what a snapshot file says was added}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Link the people and characters named in song artist credits to the songs, using the cast and staff of their titles.';

    /**
     * The songs matched against their titles at once.
     *
     * @var int
     */
    const int BATCH_SIZE = 100;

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

        $snapshot = ['media_artists' => [], 'castings' => [], 'songs' => []];
        $counts = ['songs' => 0, 'linked' => 0, 'artists' => 0, 'unmatched' => 0, 'repaired' => 0];
        $snapshotFile = storage_path('app/song-artists/' . now()->format('Y-m-d-His') . '.json');
        $onlySongIDs = array_map('intval', $this->option('song'));

        Song::query()
            ->select(['id', 'original_title', 'artist'])
            ->whereNotNull('artist')
            ->whereDoesntHave('artists')
            ->when(!empty($onlySongIDs), fn ($query) => $query->whereKey($onlySongIDs))
            ->chunkById(2000, function (EloquentCollection $songs) use ($isDryRun, &$snapshot, &$counts) {
                foreach ($songs->chunk(self::BATCH_SIZE) as $batch) {
                    $this->linkBatch($batch, $isDryRun, $snapshot, $counts);
                }
            });

        if (!$isDryRun && (!empty($snapshot['media_artists']) || !empty($snapshot['songs']))) {
            File::ensureDirectoryExists(dirname($snapshotFile));
            File::put($snapshotFile, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        $this->info($counts['songs'] . ' song(s) read, ' . $counts['linked'] . ' linked to ' . $counts['artists'] . ' artist(s), ' . $counts['unmatched'] . ' name(s) without a match, ' . $counts['repaired'] . ' credit(s) repaired.');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing linked.');
        } else if (is_file($snapshotFile)) {
            $this->info('Saved what changed to ' . $snapshotFile);
            $this->info('Undo with: php artisan fix:song_artists --revert=' . $snapshotFile);
        }

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Link the artists of a batch of songs.
     *
     * @param Collection $songs
     * @param bool       $isDryRun
     * @param array      $snapshot
     * @param array      $counts
     *
     * @return void
     */
    protected function linkBatch(Collection $songs, bool $isDryRun, array &$snapshot, array &$counts): void
    {
        $titleLinks = MediaSong::whereIn('song_id', $songs->modelKeys())->get(['song_id', 'model_type', 'model_id']);
        $castingIDsByTitle = collect();
        $performerIDsByTitle = collect();

        foreach ($titleLinks->groupBy('model_type') as $morphClass => $links) {
            $titleIDs = $links->pluck('model_id')->unique()->all();

            foreach (MediaCast::where('model_type', '=', $morphClass)->whereIn('model_id', $titleIDs)->get(['model_type', 'model_id', 'casting_id']) as $mediaCast) {
                $castingIDsByTitle[$morphClass . ':' . $mediaCast->model_id] = ($castingIDsByTitle[$morphClass . ':' . $mediaCast->model_id] ?? collect())->push($mediaCast->casting_id);
            }

            foreach (MediaStaff::where('model_type', '=', $morphClass)->whereIn('model_id', $titleIDs)->where('staff_role_id', '=', StaffRole::ThemeSongPerformance)->get(['model_type', 'model_id', 'person_id']) as $mediaStaff) {
                $performerIDsByTitle[$morphClass . ':' . $mediaStaff->model_id] = ($performerIDsByTitle[$morphClass . ':' . $mediaStaff->model_id] ?? collect())->push($mediaStaff->person_id);
            }
        }

        $castings = Casting::whereKey($castingIDsByTitle->flatten()->unique()->all())->with(['character.translations', 'person'])->get()->keyBy('id');
        $performers = Person::whereKey($performerIDsByTitle->flatten()->unique()->all())->get()->keyBy('id');
        $titlesBySong = $titleLinks->groupBy('song_id');

        foreach ($songs as $song) {
            $counts['songs']++;
            $titleKeys = ($titlesBySong[$song->id] ?? collect())->map(fn (MediaSong $link) => $link->model_type . ':' . $link->model_id)->unique();
            $matcher = new SongArtistMatcher(
                $titleKeys->flatMap(fn (string $titleKey) => $castingIDsByTitle[$titleKey] ?? [])->unique()->map(fn (int|string $castingID) => $castings[$castingID] ?? null)->filter()->values(),
                $titleKeys->flatMap(fn (string $titleKey) => $performerIDsByTitle[$titleKey] ?? [])->unique()->map(fn (int|string $personID) => $performers[$personID] ?? null)->filter()->values()
            );
            $credit = SongArtistMatcher::cleanCredit($song->artist);
            $result = $matcher->match($credit);
            $isRepaired = $credit !== $song->artist;
            $counts['unmatched'] += count($result['unmatched']);

            $this->line('#' . $song->id . ' ' . $song->original_title . ' · ' . $credit
                . ($isRepaired ? ' (was “' . $song->artist . '”)' : '')
                . ': ' . (empty($result['matches']) ? 'no match' : implode(', ', array_map(fn (array $match) => $this->describe($match, $castings, $performers), $result['matches'])))
                . (empty($result['unmatched']) ? '' : ' · without a match: ' . implode(' | ', $result['unmatched'])));

            if ($isDryRun || (empty($result['matches']) && !$isRepaired)) {
                $counts['linked'] += empty($result['matches']) ? 0 : 1;
                $counts['artists'] += count($result['matches']);
                $counts['repaired'] += $isRepaired ? 1 : 0;
                continue;
            }

            try {
                DB::transaction(function () use ($song, $credit, $isRepaired, $result, &$snapshot) {
                    if ($isRepaired) {
                        $snapshot['songs'][] = ['id' => $song->id, 'artist' => $song->artist];
                        Song::whereKey($song->id)->update(['artist' => $credit]);
                    }

                    foreach ($result['matches'] as $match) {
                        $casting = Casting::firstOrCreate([
                            'character_id' => $match['character_id'],
                            'person_id' => $match['person_id'],
                            'language_id' => $match['language_id'],
                        ]);

                        if ($casting->wasRecentlyCreated) {
                            $snapshot['castings'][] = $casting->id;
                        }

                        $snapshot['media_artists'][] = MediaArtist::create([
                            'model_type' => $song->getMorphClass(),
                            'model_id' => $song->id,
                            'casting_id' => $casting->id,
                            'position' => $match['position'],
                        ])->id;
                    }
                });

                $counts['linked'] += empty($result['matches']) ? 0 : 1;
                $counts['artists'] += count($result['matches']);
                $counts['repaired'] += $isRepaired ? 1 : 0;
            } catch (Throwable $throwable) {
                $this->error('#' . $song->id . ' not linked. ' . $throwable->getMessage());
            }
        }
    }

    /**
     * How a matched artist reads.
     *
     * @param array      $match
     * @param Collection $castings
     * @param Collection $performers
     *
     * @return string
     */
    protected function describe(array $match, Collection $castings, Collection $performers): string
    {
        $person = $match['person_id'] === null ? null : ($performers[$match['person_id']] ?? $castings->first(fn (Casting $casting) => $casting->person_id === $match['person_id'])?->person);
        $character = $match['character_id'] === null ? null : $castings->first(fn (Casting $casting) => $casting->character_id === $match['character_id'])?->character;

        return Song::artistCredit($character?->name, $person?->full_name) . ' [' . ($match['character_id'] ?? '-') . '/' . ($match['person_id'] ?? '-') . ']';
    }

    /**
     * Remove what a snapshot file says was added.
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

        $this->line('Removes ' . count($snapshot['media_artists']) . ' artist link(s) and up to ' . count($snapshot['castings']) . ' casting(s), and puts back ' . count($snapshot['songs']) . ' credit(s).');

        if ($isDryRun) {
            $this->warn('🧪 DRY-RUN: nothing removed.');
            return Command::SUCCESS;
        }

        DB::transaction(function () use ($snapshot) {
            foreach (array_chunk($snapshot['media_artists'], 1000) as $mediaArtistIDs) {
                MediaArtist::withTrashed()->whereKey($mediaArtistIDs)->forceDelete();
            }

            foreach (array_chunk($snapshot['castings'], 1000) as $castingIDs) {
                Casting::whereKey($castingIDs)
                    ->whereDoesntHave('mediaCasts')
                    ->whereNotIn('id', MediaArtist::withTrashed()->select('casting_id'))
                    ->delete();
            }

            foreach ($snapshot['songs'] as $row) {
                Song::withTrashed()->whereKey($row['id'])->update(['artist' => $row['artist']]);
            }
        });

        $this->info('Removed.');

        return Command::SUCCESS;
    }
}
