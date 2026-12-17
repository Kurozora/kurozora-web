<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Jobs\RunCatalogImport;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CatalogRefreshService
{
    /**
     * The seconds before the same source of an entry can be refreshed again.
     *
     * @var int
     */
    const int REFRESH_INTERVAL = 600;

    /**
     * Whether entries of the entry's kind have sources to refresh from.
     *
     * @param Model $entry
     *
     * @return bool
     */
    public function isRefreshable(Model $entry): bool
    {
        return $entry instanceof Anime || $entry instanceof Manga || $entry instanceof Game || $entry instanceof Person || $entry instanceof Character || $entry instanceof Studio;
    }

    /**
     * The sources the entry can be refreshed from.
     *
     * @param Model $entry
     *
     * @return array The sources keyed by source.
     */
    public function sources(Model $entry): array
    {
        $source = fn (string $name, string $detail, ?string $missing, string $command, array $arguments) => [
            'name' => $name,
            'detail' => $detail,
            'missing' => $missing,
            'command' => $command,
            'arguments' => $arguments,
        ];
        $malMissing = blank($entry->getAttribute('mal_id')) ? __('Add the MAL ID first.') : null;

        return match (true) {
            $entry instanceof Anime => [
                'mal' => $source(__('MyAnimeList'), __('Details, people, characters, and images.'), $malMissing, 'scrape:mal_anime', ['malID' => (string) $entry->mal_id]),
                'tvdb_episodes' => $source(__('TVDB Episodes'), __('The episodes of the seasons mapped to TVDB.'), $this->missingTVDBSeasons($entry), 'scrape:tvdb_episode', ['tvdbID' => (string) $entry->tvdb_id, '--kurozora-season' => $this->tvdbSeasonIDs($entry)]),
                'tvdb_banner' => $source(__('TVDB Banner'), __('A banner for an anime without one.'), $this->missingTVDBBanner($entry), 'scrape:tvdb_banner', ['tvdbID' => (string) $entry->tvdb_id]),
                'filler' => $source(__('Anime Filler List'), __('Which episodes are filler.'), blank($entry->filler_id) ? __('Add the Anime Filler List ID first.') : null, 'scrape:anime_filler', ['slug' => (string) $entry->filler_id]),
            ],
            $entry instanceof Manga => [
                'mal' => $source(__('MyAnimeList'), __('Details, people, characters, and images.'), $malMissing, 'scrape:mal_manga', ['malID' => (string) $entry->mal_id]),
            ],
            $entry instanceof Game => [
                'igdb' => $source(__('IGDB'), __('Details, companies, platforms, and images.'), blank($entry->igdb_slug) ? __('Add the IGDB slug first.') : null, 'scrape:igdb_games', ['slugs' => [(string) $entry->igdb_slug]]),
            ],
            $entry instanceof Person => [
                'mal' => $source(__('MyAnimeList'), __('Details and images.'), $malMissing, 'scrape:mal_person', ['malID' => (string) $entry->mal_id]),
            ],
            $entry instanceof Character => [
                'mal' => $source(__('MyAnimeList'), __('Details and images.'), $malMissing, 'scrape:mal_character', ['malID' => (string) $entry->mal_id]),
            ],
            $entry instanceof Studio => [
                'banner' => $source(__('Banner From Titles'), __('A banner made from the posters of the studio’s best rated titles, for a studio without one.'), $this->missingStudioBanner($entry), 'generate:studio_banner', ['studioID' => (string) $entry->id]),
            ],
            default => [],
        };
    }

    /**
     * Refresh the entry from the sources in the background.
     *
     * @param Model $entry
     * @param array $sourceKeys
     * @param User  $editor
     *
     * @return int The number of sources that started.
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(Model $entry, array $sourceKeys, User $editor): int
    {
        if (!$editor->can('edit-catalog')) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        $sources = $this->sources($entry);
        $sourceKeys = array_values(array_unique(array_filter($sourceKeys, fn (mixed $key) => is_string($key))));

        if (empty($sourceKeys)) {
            throw ValidationException::withMessages(['sources' => __('Pick at least one source.')]);
        }

        foreach ($sourceKeys as $key) {
            if (!array_key_exists($key, $sources)) {
                throw ValidationException::withMessages(['sources' => __('Pick sources from the list.')]);
            }

            if ($sources[$key]['missing'] !== null) {
                throw ValidationException::withMessages(['sources' => $sources[$key]['missing']]);
            }

            if (RateLimiter::tooManyAttempts($this->limiterKey($entry, $key), 1)) {
                throw ValidationException::withMessages(['sources' => __(':x was refreshed a few minutes ago. Try again in :y minutes.', [
                    'x' => $sources[$key]['name'],
                    'y' => (int) ceil(RateLimiter::availableIn($this->limiterKey($entry, $key)) / 60),
                ])]);
            }
        }

        foreach ($sourceKeys as $key) {
            RateLimiter::hit($this->limiterKey($entry, $key), self::REFRESH_INTERVAL);
            RunCatalogImport::dispatch($sources[$key]['command'], $sources[$key]['arguments'], $editor->id);
        }

        return count($sourceKeys);
    }

    /**
     * Why the anime's episodes can't come from TVDB.
     *
     * @param Anime $anime
     *
     * @return string|null
     */
    private function missingTVDBSeasons(Anime $anime): ?string
    {
        if (blank($anime->tvdb_id)) {
            return __('Add the TVDB ID first.');
        }

        return $this->tvdbSeasonIDs($anime) === '' ? __('Map a season to TVDB first.') : null;
    }

    /**
     * Why the anime's banner can't come from TVDB.
     *
     * @param Anime $anime
     *
     * @return string|null
     */
    private function missingTVDBBanner(Anime $anime): ?string
    {
        if (blank($anime->tvdb_id)) {
            return __('Add the TVDB ID first.');
        }

        return $anime->media()->where('collection_name', '=', MediaCollection::Banner)->exists() ? __('It already has a banner.') : null;
    }

    /**
     * Why the studio's banner can't be made from its titles.
     *
     * @param Studio $studio
     *
     * @return string|null
     */
    private function missingStudioBanner(Studio $studio): ?string
    {
        return $studio->media()->where('collection_name', '=', MediaCollection::Banner)->exists() ? __('It already has a banner.') : null;
    }

    /**
     * The IDs of the anime's seasons mapped to TVDB.
     *
     * @param Anime $anime
     *
     * @return string
     */
    private function tvdbSeasonIDs(Anime $anime): string
    {
        return Season::withoutGlobalScopes()
            ->where('anime_id', '=', $anime->id)
            ->whereNull('deleted_at')
            ->whereNotNull('tvdb_season')
            ->pluck('id')
            ->implode(',');
    }

    /**
     * The rate limiter key of a source of the entry.
     *
     * @param Model  $entry
     * @param string $sourceKey
     *
     * @return string
     */
    private function limiterKey(Model $entry, string $sourceKey): string
    {
        return 'catalog-refresh:' . $entry->getMorphClass() . ':' . $entry->getKey() . ':' . $sourceKey;
    }
}
