<?php

namespace App\Console\Commands\Importers;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\Season;
use App\Services\ContributionService;
use App\Support\AnimeListEpisodeMappings;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use JsonMachine\Exception\InvalidArgumentException;
use JsonMachine\Items;
use JsonMachine\JsonDecoder\ExtJsonDecoder;
use Laravel\Telescope\Telescope;
use Pulse;

class ImportAnimeListSeasons extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:anime_list_seasons {--dry-run : Preview without writing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map single-season anime to their TVDB season and episode offset from anime-list.';

    /**
     * The number of IDs matched against the database per query.
     *
     * @var int
     */
    protected const int BATCH_SIZE = 1000;

    /**
     * Execute the console command.
     *
     * @return int
     * @throws InvalidArgumentException
     */
    public function handle(): int
    {
        $file = storage_path('app/anime-list-full.json');
        $masterFile = storage_path('app/anime-list-master.xml');

        if (!is_file($file) || !is_file($masterFile)) {
            $this->error('Place anime-list-full.json and anime-list-master.xml in storage/app first.');
            return Command::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        Pulse::stopRecording();
        Telescope::stopRecording();

        $entries = $this->entries($file);
        $animes = $this->animes($entries);
        $entries = $this->resolve($entries, $animes);
        $entries = $this->skipBroadcastOrderExceptions($entries, AnimeListEpisodeMappings::fromFile($masterFile));
        $entries = $this->guardRanges($entries);
        $mappable = $entries->where('status', '=', 'mappable');

        $this->table(['Status', 'Entries'], $entries->countBy('status')->sortKeys()->map(fn (int $count, string $status) => [$status, $count])->values()->all());

        if ($dryRun) {
            $this->warn('🧪 DRY-RUN: ' . $mappable->count() . ' season(s) would be mapped.');

            foreach ($mappable->take(25) as $entry) {
                $this->line('  anime ' . $entry['anime_id'] . ' (MAL ' . $entry['mal_id'] . ') → tvdb ' . $entry['tvdb_id'] . ' season ' . $entry['tvdb_season'] . ' offset ' . $entry['offset']);
            }

            foreach ($entries->where('status', '=', 'mapped differently') as $entry) {
                $this->line('  mapped differently: anime ' . $entry['anime_id'] . ' (MAL ' . $entry['mal_id'] . '), the list has tvdb ' . $entry['tvdb_id'] . ' season ' . $entry['tvdb_season'] . ' offset ' . $entry['offset']);
            }
        } else {
            // Only blank mappings and IDs are filled, the first entry per anime winning.
            $blankSeasons = Season::withoutGlobalScopes()
                ->whereKey($mappable->pluck('season_id')->unique()->values())
                ->whereNull('tvdb_season')
                ->get()
                ->keyBy('id');
            $animesWithoutTVDBID = Anime::withoutGlobalScopes()
                ->whereKey($mappable->pluck('anime_id')->unique()->values())
                ->whereNull('tvdb_id')
                ->get()
                ->keyBy('id');
            $contributionService = app(ContributionService::class);

            $contributionService->importMany($mappable->unique('season_id')
                ->filter(fn (array $entry) => $blankSeasons->has($entry['season_id']))
                ->map(fn (array $entry) => [$blankSeasons->get($entry['season_id']), [
                    'tvdb_season' => $entry['tvdb_season'],
                    'tvdb_episode_offset' => $entry['offset'],
                ]])
                ->values()
                ->all(), Importer::AnimeLists);
            $contributionService->importMany($mappable->unique('anime_id')
                ->filter(fn (array $entry) => $animesWithoutTVDBID->has($entry['anime_id']))
                ->map(fn (array $entry) => [$animesWithoutTVDBID->get($entry['anime_id']), ['tvdb_id' => $entry['tvdb_id']]])
                ->values()
                ->all(), Importer::AnimeLists);

            $this->info('Mapped ' . $mappable->count() . ' season(s).');
        }

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }

    /**
     * Read the list entries that place an anime in a regular TVDB season.
     *
     * @param string $file
     *
     * @return Collection
     * @throws InvalidArgumentException
     */
    protected function entries(string $file): Collection
    {
        $entries = collect();

        foreach (Items::fromFile($file, ['decoder' => new ExtJsonDecoder(true)]) as $data) {
            $tvdbID = $data['tvdb_id'] ?? null;
            $tvdbSeason = $data['season']['tvdb'] ?? null;

            if (!is_int($tvdbID) || !is_int($tvdbSeason) || $tvdbSeason < 1 || in_array($tvdbID, Season::HAND_MAPPED_TVDB_IDS, true)) {
                continue;
            }

            $entries->push([
                'mal_id' => is_int($data['mal_id'] ?? null) ? $data['mal_id'] : null,
                'anidb_id' => is_int($data['anidb_id'] ?? null) ? $data['anidb_id'] : null,
                'tvdb_id' => $tvdbID,
                'tvdb_season' => $tvdbSeason,
                'offset' => (int) ($data['episode_offset']['tvdb'] ?? 0),
            ]);
        }

        return $entries;
    }

    /**
     * Get the anime the entries point to, with their seasons.
     *
     * @param Collection $entries
     *
     * @return Collection
     */
    protected function animes(Collection $entries): Collection
    {
        $animes = collect();
        $columns = ['id', 'mal_id', 'anidb_id', 'tvdb_id'];
        $withSeasons = ['seasons' => function ($query) {
            $query->withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->select(['id', 'anime_id', 'tvdb_season', 'tvdb_episode_offset']);
        }];

        foreach (['mal_id', 'anidb_id'] as $column) {
            foreach ($entries->pluck($column)->filter()->unique()->chunk(self::BATCH_SIZE) as $ids) {
                $animes = $animes->merge(Anime::withoutGlobalScopes()
                    ->whereNull('deleted_at')
                    ->whereIn($column, $ids->values()->all())
                    ->with($withSeasons)
                    ->get($columns));
            }
        }

        return $animes->unique('id')->values();
    }

    /**
     * Match each entry to its anime and season, and mark whether it can be mapped.
     *
     * @param Collection $entries
     * @param Collection $animes
     *
     * @return Collection
     */
    protected function resolve(Collection $entries, Collection $animes): Collection
    {
        $animesByMalID = $animes->whereNotNull('mal_id')->keyBy('mal_id');
        $animesByAniDBID = $animes->whereNotNull('anidb_id')->keyBy('anidb_id');

        $entries = $entries->map(function (array $entry) use ($animesByMalID, $animesByAniDBID) {
            $anime = $animesByMalID->get($entry['mal_id']) ?? $animesByAniDBID->get($entry['anidb_id']);

            return $entry + ['anime' => $anime, 'anime_id' => $anime?->id];
        });
        $entriesPerAnime = $entries->whereNotNull('anime_id')->countBy('anime_id');

        return $entries->map(function (array $entry) use ($entriesPerAnime) {
            $anime = $entry['anime'];
            $seasons = $anime?->seasons ?? collect();
            $season = $seasons->first();

            $entry['status'] = match (true) {
                $anime === null => 'missing anime',
                $entriesPerAnime->get($anime->id) > 1 => 'several entries per anime',
                $anime->tvdb_id !== null && (int) $anime->tvdb_id !== $entry['tvdb_id'] => 'different tvdb id',
                $seasons->isEmpty() => 'no season',
                $seasons->count() > 1 => 'several seasons',
                $season->tvdb_season !== null && (int) $season->tvdb_season === $entry['tvdb_season'] && (int) $season->tvdb_episode_offset === $entry['offset'] => 'already mapped',
                $season->tvdb_season !== null => 'mapped differently',
                default => 'mappable',
            };
            $entry['season_id'] = $season?->id;
            unset($entry['anime']);

            return $entry;
        });
    }

    /**
     * Unmark entries whose TVDB episode order differs from the broadcast order.
     *
     * @param Collection $entries
     * @param Collection $episodeMappings
     *
     * @return Collection
     */
    protected function skipBroadcastOrderExceptions(Collection $entries, Collection $episodeMappings): Collection
    {
        return $entries->map(function (array $entry) use ($episodeMappings) {
            $mapping = $episodeMappings->get($entry['anidb_id']);

            if ($entry['status'] === 'mappable' && $mapping !== null && $mapping['tvdb_id'] === $entry['tvdb_id'] && !empty($mapping['map'])) {
                $entry['status'] = 'not in broadcast order';
            }

            return $entry;
        });
    }

    /**
     * Unmark entries whose episode range would run into an unmapped later cour or repeat a mapped one.
     *
     * @param Collection $entries
     *
     * @return Collection
     */
    protected function guardRanges(Collection $entries): Collection
    {
        $mappedOffsets = Season::withoutGlobalScopes()
            ->join('animes', 'animes.id', '=', 'seasons.anime_id')
            ->whereNull('seasons.deleted_at')
            ->whereNotNull('seasons.tvdb_season')
            ->whereIn('animes.tvdb_id', $entries->pluck('tvdb_id')->unique()->values()->all())
            ->get(['animes.tvdb_id', 'seasons.tvdb_season', 'seasons.tvdb_episode_offset'])
            ->groupBy(fn ($season) => $season->tvdb_id . ':' . $season->tvdb_season)
            ->map(fn (Collection $seasons) => $seasons->map(fn ($season) => (int) $season->tvdb_episode_offset)->unique()->values());

        return $entries
            ->groupBy(fn (array $entry) => $entry['tvdb_id'] . ':' . $entry['tvdb_season'])
            ->flatMap(function (Collection $group, string $key) use ($mappedOffsets) {
                $presentOffsets = $mappedOffsets->get($key, collect());
                $mappableOffsets = $group->where('status', '=', 'mappable')->countBy('offset');
                $isBlocked = false;

                return $group->sortByDesc('offset')
                    ->map(function (array $entry) use ($presentOffsets, $mappableOffsets, &$isBlocked) {
                        if ($entry['status'] === 'mappable') {
                            if ($presentOffsets->contains($entry['offset']) || $mappableOffsets->get($entry['offset']) > 1) {
                                $entry['status'] = 'offset taken';
                            } else if ($isBlocked) {
                                $entry['status'] = 'later cour unmapped';
                            }
                        }

                        if ($entry['status'] !== 'mappable' && !$presentOffsets->contains($entry['offset'])) {
                            $isBlocked = true;
                        }

                        return $entry;
                    });
            })
            ->values();
    }
}
