<?php

namespace App\Console\Commands\Fixers;

use App\Enums\StudioType;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\Manga;
use App\Models\MediaStudio;
use App\Models\Studio;
use Illuminate\Console\Command;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\LazyCollection;
use JsonException;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Telescope\Telescope;

class MangaSerializers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:manga_serializers
                            {--dry-run : Report what would change without writing it}
                            {--revert= : Restore the links saved in a snapshot file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Turns the imported publishers of manga into serializers and corrects the ones linked to an anime company.';

    /**
     * The number of links handled per query.
     *
     * @var int
     */
    private const int CHUNK_SIZE = 2000;

    /**
     * Execute the console command.
     *
     * @return int
     * @throws JsonException
     */
    public function handle(): int
    {
        Pulse::stopRecording();
        Telescope::stopRecording();

        try {
            if ($this->option('dry-run')) {
                $this->warn('Dry run. Nothing will be written.');
            }

            if ($this->option('revert') !== null) {
                return $this->revert((string) $this->option('revert'));
            }

            $this->convert();
        } finally {
            Pulse::startRecording();
            Telescope::startRecording();
        }

        return Command::SUCCESS;
    }

    /**
     * Turn the imported publishers into serializers.
     *
     * @return void
     */
    private function convert(): void
    {
        $snapshotFile = storage_path('app/manga-serializers/' . now()->format('Y-m-d-His') . '.jsonl');
        $counts = ['converted' => 0, 'moved' => 0, 'removed' => 0, 'skipped' => 0];
        $studioIDs = [];

        DB::table(MediaStudio::TABLE_NAME)
            ->join(Studio::TABLE_NAME, Studio::TABLE_NAME . '.id', '=', MediaStudio::TABLE_NAME . '.studio_id')
            ->leftJoin(Studio::TABLE_NAME . ' as magazines', function (JoinClause $join) {
                $join->on('magazines.mal_id', '=', Studio::TABLE_NAME . '.mal_id')
                    ->where('magazines.type', '=', StudioType::Manga)
                    ->whereNull('magazines.deleted_at');
            })
            ->where(MediaStudio::TABLE_NAME . '.model_type', '=', (new Manga)->getMorphClass())
            ->where(MediaStudio::TABLE_NAME . '.is_publisher', '=', true)
            ->whereNull(MediaStudio::TABLE_NAME . '.deleted_at')
            ->whereNotNull(Studio::TABLE_NAME . '.mal_id')
            ->select([MediaStudio::TABLE_NAME . '.id', MediaStudio::TABLE_NAME . '.model_id', MediaStudio::TABLE_NAME . '.studio_id', Studio::TABLE_NAME . '.type', 'magazines.id as magazine_id'])
            ->chunkById(self::CHUNK_SIZE, function (Collection $links) use ($snapshotFile, &$counts, &$studioIDs) {
                $plan = $this->plan($links);

                foreach ($plan as $outcome => $plannedLinks) {
                    $counts[$outcome] += $plannedLinks->count();
                }

                $studioIDs += $plan['moved']->merge($plan['removed'])
                    ->flatMap(fn (object $link) => [$link->studio_id, $link->magazine_id])
                    ->flip()
                    ->all();

                if (!$this->option('dry-run')) {
                    $this->saveSnapshot($snapshotFile, $links->diffKeys($plan['skipped'])->map(fn (object $link) => ['link' => $link->id, 'studio_id' => $link->studio_id]));
                    $this->apply($plan);
                }
            }, MediaStudio::TABLE_NAME . '.id', 'id');

        $changeCount = $this->convertChanges($snapshotFile);

        $this->line('  ' . $counts['converted'] . ' publishers turned into serializers.');
        $this->line('  ' . $counts['moved'] . ' moved from an anime company to the right magazine, ' . $counts['removed'] . ' removed because the magazine is already there.');
        $this->line('  ' . $counts['skipped'] . ' left alone, ' . $changeCount . ' past import(s) relabeled.');

        if ($this->option('dry-run') || !is_file($snapshotFile)) {
            return;
        }

        $this->line('  ' . Studio::refreshTVRatings(array_keys($studioIDs)) . ' companies with a new age rating.');
        $this->info('Undo with: php artisan fix:manga_serializers --revert=' . $snapshotFile);
    }

    /**
     * Sort links by what has to happen to them.
     *
     * @param Collection $links
     *
     * @return array<string, Collection>
     */
    private function plan(Collection $links): array
    {
        $misplacedLinks = $links->where('type', '!=', StudioType::Manga)->whereNotNull('magazine_id');
        $linkedMagazines = $misplacedLinks->isEmpty() ? collect() : DB::table(MediaStudio::TABLE_NAME)
            ->where('model_type', '=', (new Manga)->getMorphClass())
            ->whereIn('model_id', $misplacedLinks->pluck('model_id'))
            ->get(['model_id', 'studio_id'])
            ->keyBy(fn (object $link) => $link->model_id . '-' . $link->studio_id);
        [$removedLinks, $movedLinks] = $misplacedLinks->partition(fn (object $link) => $linkedMagazines->has($link->model_id . '-' . $link->magazine_id));

        return [
            'converted' => $links->where('type', '=', StudioType::Manga),
            'moved' => $movedLinks,
            'removed' => $removedLinks,
            'skipped' => $links->where('type', '!=', StudioType::Manga)->whereNull('magazine_id'),
        ];
    }

    /**
     * Write planned changes to the links.
     *
     * @param array<string, Collection> $plan
     *
     * @return void
     */
    private function apply(array $plan): void
    {
        DB::transaction(function () use ($plan) {
            DB::table(MediaStudio::TABLE_NAME)
                ->whereIn('id', $plan['converted']->merge($plan['moved'])->pluck('id'))
                ->update(['is_serializer' => true, 'is_publisher' => false]);

            DB::table(MediaStudio::TABLE_NAME)
                ->whereIn('id', $plan['removed']->pluck('id'))
                ->update(['deleted_at' => now()]);

            foreach ($plan['moved']->groupBy('magazine_id') as $magazineID => $movedLinks) {
                DB::table(MediaStudio::TABLE_NAME)
                    ->whereIn('id', $movedLinks->pluck('id'))
                    ->update(['studio_id' => $magazineID]);
            }
        });
    }

    /**
     * Move the importer's past publisher changes to serializers.
     *
     * @param string $snapshotFile
     *
     * @return int
     */
    private function convertChanges(string $snapshotFile): int
    {
        $changeIDs = DB::table(ContributionChange::TABLE_NAME)
            ->join(Contribution::TABLE_NAME, Contribution::TABLE_NAME . '.id', '=', ContributionChange::TABLE_NAME . '.contribution_id')
            ->where(ContributionChange::TABLE_NAME . '.model_type', '=', (new Manga)->getMorphClass())
            ->where(ContributionChange::TABLE_NAME . '.field', '=', 'publishers')
            ->whereNull(Contribution::TABLE_NAME . '.user_id')
            ->pluck(ContributionChange::TABLE_NAME . '.id');

        if (!$this->option('dry-run') && $changeIDs->isNotEmpty()) {
            $this->saveSnapshot($snapshotFile, $changeIDs->map(fn (int $changeID) => ['change' => $changeID]));

            foreach ($changeIDs->chunk(self::CHUNK_SIZE) as $chunkedIDs) {
                DB::table(ContributionChange::TABLE_NAME)->whereIn('id', $chunkedIDs)->update(['field' => 'serializers']);
            }
        }

        return $changeIDs->count();
    }

    /**
     * Add lines to the snapshot file.
     *
     * @param string     $snapshotFile
     * @param Collection $lines
     *
     * @return void
     */
    private function saveSnapshot(string $snapshotFile, Collection $lines): void
    {
        File::ensureDirectoryExists(dirname($snapshotFile));
        File::append($snapshotFile, $lines->map(fn (array $line) => json_encode($line, JSON_THROW_ON_ERROR) . PHP_EOL)->implode(''));
    }

    /**
     * Restore the links saved in a snapshot file.
     *
     * @param string $snapshotFile
     *
     * @return int
     */
    private function revert(string $snapshotFile): int
    {
        if (!is_file($snapshotFile)) {
            $this->error('No file at ' . $snapshotFile . '.');

            return Command::FAILURE;
        }

        $counts = ['links' => 0, 'changes' => 0];
        $studioIDs = [];

        LazyCollection::make(fn () => yield from File::lines($snapshotFile)->filter())
            ->map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
            ->chunk(self::CHUNK_SIZE)
            ->each(function (LazyCollection $chunk) use (&$counts, &$studioIDs) {
                $lines = $chunk->collect();
                $previousStudioIDs = $lines->whereNotNull('link')->pluck('studio_id', 'link');
                $changeIDs = $lines->pluck('change')->filter();
                $changedLinks = DB::table(MediaStudio::TABLE_NAME)
                    ->whereIn('id', $previousStudioIDs->keys())
                    ->get(['id', 'studio_id', 'deleted_at'])
                    ->filter(fn (object $link) => $link->deleted_at !== null || $link->studio_id !== $previousStudioIDs[$link->id]);
                $counts['links'] += $previousStudioIDs->count();
                $counts['changes'] += $changeIDs->count();

                foreach ($changedLinks as $link) {
                    $studioIDs[$link->studio_id] = true;
                    $studioIDs[$previousStudioIDs[$link->id]] = true;
                }

                if ($this->option('dry-run')) {
                    return;
                }

                DB::transaction(function () use ($previousStudioIDs, $changedLinks, $changeIDs) {
                    foreach ($changedLinks->groupBy(fn (object $link) => $previousStudioIDs[$link->id]) as $studioID => $links) {
                        DB::table(MediaStudio::TABLE_NAME)
                            ->whereIn('id', $links->pluck('id'))
                            ->update(['studio_id' => $studioID, 'deleted_at' => null]);
                    }

                    DB::table(MediaStudio::TABLE_NAME)
                        ->whereIn('id', $previousStudioIDs->keys())
                        ->update(['is_serializer' => false, 'is_publisher' => true]);
                    DB::table(ContributionChange::TABLE_NAME)
                        ->whereIn('id', $changeIDs)
                        ->update(['field' => 'publishers']);
                });
            });

        if (!$this->option('dry-run')) {
            Studio::refreshTVRatings(array_keys($studioIDs));
        }

        $this->line('  ' . $counts['links'] . ' link(s) and ' . $counts['changes'] . ' past import(s) restored.');

        return Command::SUCCESS;
    }
}
