<?php

namespace App\Services;

use App\Enums\Importer;
use App\Enums\ImportRunStatus;
use App\Models\ImportRun;
use App\Models\User;
use Illuminate\Support\Facades\Context;
use Symfony\Component\Console\Input\InputInterface;

class ImportRunTracker
{
    /**
     * The hidden context key queued jobs carry the run in.
     *
     * @var string
     */
    const string CONTEXT_KEY = 'import_run_id';

    /**
     * The commands that write the catalog and the importer each reads from.
     *
     * @var array
     */
    const array COMMANDS = [
        'fix:anime_details' => Importer::MyAnimeList,
        'fix:anime_scores' => Importer::MyAnimeList,
        'fix:manga_details' => Importer::MyAnimeList,
        'scrape:mal_anime' => Importer::MyAnimeList,
        'scrape:mal_anime_characters' => Importer::MyAnimeList,
        'scrape:mal_anime_season' => Importer::MyAnimeList,
        'scrape:mal_anime_stat' => Importer::MyAnimeList,
        'scrape:mal_anime_videos' => Importer::MyAnimeList,
        'scrape:mal_backfill_cast' => Importer::MyAnimeList,
        'scrape:mal_backfill_character_about' => Importer::MyAnimeList,
        'scrape:mal_backfill_media' => Importer::MyAnimeList,
        'scrape:mal_backfill_pictures' => Importer::MyAnimeList,
        'scrape:mal_backfill_videos' => Importer::MyAnimeList,
        'scrape:mal_character' => Importer::MyAnimeList,
        'scrape:mal_company' => Importer::MyAnimeList,
        'scrape:mal_episode_characters' => Importer::MyAnimeList,
        'scrape:mal_magazine' => Importer::MyAnimeList,
        'scrape:mal_magazines' => Importer::MyAnimeList,
        'scrape:mal_manga' => Importer::MyAnimeList,
        'scrape:mal_manga_adapted' => Importer::MyAnimeList,
        'scrape:mal_manga_characters' => Importer::MyAnimeList,
        'scrape:mal_person' => Importer::MyAnimeList,
        'scrape:mal_pictures' => Importer::MyAnimeList,
        'scrape:mal_producer' => Importer::MyAnimeList,
        'scrape:mal_top_anime' => Importer::MyAnimeList,
        'scrape:mal_top_manga' => Importer::MyAnimeList,
        'scrape:mal_upcoming_anime' => Importer::MyAnimeList,
        'scrape:mal_upcoming_manga' => Importer::MyAnimeList,
        'fix:anime_banner' => Importer::TheTVDB,
        'fix:anime_episodes' => Importer::TheTVDB,
        'scrape:tvdb_banner' => Importer::TheTVDB,
        'scrape:tvdb_episode' => Importer::TheTVDB,
        'fix:tvdb_episode_order' => Importer::AnimeLists,
        'import:anime_list_ids' => Importer::AnimeLists,
        'import:anime_list_seasons' => Importer::AnimeLists,
        'import:anime_season_ids' => Importer::AnimeLists,
        'import:anime_offline_ids' => Importer::AnimeOfflineDatabase,
        'scrape:animeplanet_ids' => Importer::AnimePlanet,
        'import:mangabaka_animeplanet_slugs' => Importer::MangaBaka,
        'import:wikidata_animeplanet_slugs' => Importer::Wikidata,
        'scrape:anime_filler' => Importer::AnimeFillerList,
        'import:games' => Importer::IGDB,
        'scrape:igdb_anime_games' => Importer::IGDB,
        'scrape:igdb_franchise_games' => Importer::IGDB,
        'scrape:igdb_games' => Importer::IGDB,
        'import:visual_novels' => Importer::VNDB,
        'scrape:youtube_video_published_dates' => Importer::YouTube,
        'fix:episode_air_times' => Importer::Fixer,
        'fix:media_casts' => Importer::Fixer,
        'fix:media_countries' => Importer::Fixer,
        'fix:media_season' => Importer::Fixer,
        'fix:media_song_order' => Importer::Fixer,
        'fix:media_tv_rating' => Importer::Fixer,
        'fix:person_name_qualifiers' => Importer::Fixer,
        'fix:person_names' => Importer::Fixer,
        'fix:season_mappings' => Importer::Fixer,
        'fix:studio_tv_rating' => Importer::Fixer,
        'import:anime_episodes' => Importer::Fixer,
        'import:episode_segments' => Importer::EpisodeSegments,
    ];

    /**
     * The catalog commands running in this process, innermost last.
     *
     * @var array
     */
    private array $commands = [];

    /**
     * The run a queued job carries.
     *
     * @var ImportRun|null
     */
    private ?ImportRun $carriedRun = null;

    /**
     * The run the current work belongs to.
     *
     * @return ImportRun|null
     */
    public function current(): ?ImportRun
    {
        if (!empty($this->commands)) {
            return end($this->commands)['run'];
        }

        $runID = Context::getHidden(self::CONTEXT_KEY);

        if ($runID === null) {
            return null;
        }

        if ($this->carriedRun?->id !== $runID) {
            $this->carriedRun = ImportRun::find($runID);
        }

        return $this->carriedRun;
    }

    /**
     * Open a run for a catalog command, or join the run of the same importer it runs within.
     *
     * @param string         $command
     * @param InputInterface $input
     *
     * @return void
     */
    public function start(string $command, InputInterface $input): void
    {
        $importer = self::COMMANDS[$command] ?? null;

        if ($importer === null) {
            return;
        }

        $currentRun = $this->current();

        if ($currentRun?->importer->is($importer)) {
            $this->commands[] = ['name' => $command, 'run' => $currentRun, 'isOpener' => false];
            return;
        }

        $user = auth()->user();
        $isDryRun = $this->hasFlag($input, 'dry-run') || ($currentRun?->is_dry_run ?? false);
        $attributes = [
            'importer' => $importer,
            'name' => $command,
            'started_by' => $user instanceof User ? $user->id : null,
            'is_forced' => $this->hasFlag($input, 'ignore-locks'),
            'is_dry_run' => $isDryRun,
            'status' => ImportRunStatus::Running,
            'started_at' => now(),
        ];
        $run = $isDryRun ? new ImportRun($attributes) : ImportRun::create($attributes);

        if ($run->exists) {
            Context::addHidden(self::CONTEXT_KEY, $run->id);
        }

        $this->commands[] = ['name' => $command, 'run' => $run, 'isOpener' => true, 'startedAt' => hrtime(true), 'parentRunID' => $currentRun?->id];
    }

    /**
     * Close the run a catalog command opened.
     *
     * @param string $command
     * @param int    $exitCode
     *
     * @return void
     */
    public function finish(string $command, int $exitCode): void
    {
        if (!isset(self::COMMANDS[$command]) || empty($this->commands) || end($this->commands)['name'] !== $command) {
            return;
        }

        $entry = array_pop($this->commands);

        if (!$entry['isOpener']) {
            return;
        }

        if ($entry['parentRunID'] === null) {
            Context::forgetHidden(self::CONTEXT_KEY);
        } else {
            Context::addHidden(self::CONTEXT_KEY, $entry['parentRunID']);
        }

        $run = $entry['run'];

        if (!$run->exists) {
            return;
        }

        $run->update([
            'status' => $exitCode === 0 ? ImportRunStatus::Finished : ImportRunStatus::Failed,
            'finished_at' => now(),
        ]);
        $run->addToStats([
            'duration_ms' => intdiv(hrtime(true) - $entry['startedAt'], 1_000_000),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1_048_576, 1),
        ], false);
    }

    /**
     * Whether the command was given the flag.
     *
     * @param InputInterface $input
     * @param string         $name
     *
     * @return bool
     */
    private function hasFlag(InputInterface $input, string $name): bool
    {
        return $input->hasOption($name) && (bool) $input->getOption($name);
    }
}
