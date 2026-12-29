<?php

namespace App\Processors\MAL;

use App\Enums\DayOfWeek;
use App\Enums\Importer;
use App\Enums\MediaCollection;
use App\Enums\MediaRelationType;
use App\Enums\SongType;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\StudioType;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Events\BareBonesAnimeAdded;
use App\Events\BareBonesMangaAdded;
use App\Events\BareBonesProducerAdded;
use App\Models\Anime;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Theme;
use App\Models\UnmappedImportValue;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use App\Spiders\MAL\Models\AnimeItem;
use App\Support\SongArtistMatcher;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

class AnimeProcessor extends CustomItemProcessor
{
    /**
     * The current item.
     *
     * @var ItemInterface|null
     */
    private ?ItemInterface $item = null;

    /**
     * The names of the current item that no enum case matches.
     *
     * @var array
     */
    private array $unmappedNames = [];

    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            AnimeItem::class
        ];
    }

    /**
     * The available attributes.
     *
     * @var string[]
     */
    private array $attributes = [
        'Synonyms',
        'Japanese',
        'English',
        'German',
        'Spanish',
        'French',
        'Type',
        'Episodes',
        'Status',
        'Aired',
        'Premiered',
        'Broadcast',
        'Producers',
        'Licensors',
        'Studios',
        'Source',
        'Genre',
        'Genres',
        'Theme',
        'Themes',
        'Demographic',
        'Duration',
        'Rating',
        'Score',
        'Ranked',
        'Popularity',
        'Members',
        'Favorites',
    ];

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');
        $this->item = $item;
        $this->unmappedNames = [
            MediaRelationType::class => [],
            Source::class => [],
            Status::class => [],
            TitleType::class => [],
        ];

        logger()->channel('stderr')->info('🔄 [MAL_ID:ANIME:' . $malID . '] Processing ' . $malID);

        $anime = Anime::withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        $originalTitle = $item->get('originalTitle');
        $synonymTitles = $this->getSynonymTitles($anime);
        $synopsis = $this->getSynopsis($item->get('synopsis'));
        $title = $this->getAttribute('English');
        $jaTitle = $this->getAttribute('Japanese');
        $deTitle = $this->getAttribute('German');
        $esTitle = $this->getAttribute('Spanish');
        $frTitle = $this->getAttribute('French');
        $episodeCount = $this->getAttribute('Episodes');
        $mediaType = $this->getAttribute('Type');
        $status = $this->getAttribute('Status');
        $source = $this->getAttribute('Source');
        $tvRating = $this->getRating($this->getAttribute('Rating'));
        $isNSFW = $tvRating === null ? null : $this->getIsNSFW($tvRating);
        $producers = $this->getAttribute('Producers');
        $licensors = $this->getAttribute('Licensors');
        $studios = $this->getAttribute('Studios');
        $genre = $this->getAttribute('Genre') ?? [];
        $genres = ($this->getAttribute('Genres') ?? []) + $genre;
        $theme = $this->getAttribute('Theme') ?? [];
        $themes = ($this->getAttribute('Themes') ?? []) + $theme;
        $demographics = $this->getAttribute('Demographic');
        $imageURL = $item->get('imageURL');
        $videoURL = $item->get('videoURL');
        $duration = $this->getAttribute('Duration');
        $aired = $this->getAttribute('Aired');
        $startedAt = $this->getStartedAt($aired);
        $endedAt = $this->getEndedAt($aired);
        $broadcast = $this->getAttribute('Broadcast');
        $airDay = $this->getAirDay($broadcast, $startedAt);
        $airTime = $this->getAirTime($broadcast);
        $airSeason = $this->getAirSeason($startedAt);
        $relations = $item->get('relations');
        $openingSongs = $item->get('openings');
        $endingSongs = $item->get('endings');
        $externalLinks = $item->get('externalLinks') ?? [];
        $attributes = [];

        // Collect conditional attributes
        if (!empty($jaTitle)) {
            $attributes = array_merge($attributes, [
                'ja' => [
                    'title' => $jaTitle,
                ],
            ]);
        }
        if (!empty($deTitle)) {
            $attributes = array_merge($attributes, [
                'de' => [
                    'title' => $deTitle,
                ],
            ]);
        }
        if (!empty($esTitle)) {
            $attributes = array_merge($attributes, [
                'es' => [
                    'title' => $esTitle,
                ],
            ]);
        }
        if (!empty($frTitle)) {
            $attributes = array_merge($attributes, [
                'fr' => [
                    'title' => $frTitle,
                ],
            ]);
        }

//        dd(array_merge([
//            'mal_id' => $malID,
//            'original_title' => $originalTitle,
//            'synonym_titles' => $synonymTitles,
//            'title' => $title ?? $originalTitle,
//            'synopsis' => $synopsis,
//            'episode_count' => $episodeCount,
//            'season_count' => 1,
//            'media_type_id' => $mediaType,
//            'status_id' => $status,
//            'source_id' => $source,
//            'video_url' => $videoURL,
//            'duration' => $duration,
//            'started_at' => $startedAt,
//            'ended_at' => $endedAt,
//            'air_day' => $airDay,
//            'air_time' => $airTime,
//            'air_season' => $airSeason,
//            'tv_rating_id' => $tvRating->id,
//            'is_nsfw' => $isNSFW,
//        ], $attributes));

        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        if (empty($anime)) {
            if ($isDryRun) {
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:ANIME:' . $malID . '] Would create ' . $originalTitle);
                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('🖨 [MAL_ID:ANIME:' . $malID . '] Creating anime');
            $anime = Anime::withoutGlobalScopes()
                ->create(array_merge([
                    'mal_id' => $malID,
                    'original_title' => $originalTitle,
                    'synonym_titles' => $synonymTitles,
                    'title' => $title ?? $originalTitle,
                    'synopsis' => $synopsis,
                    'episode_count' => $episodeCount,
                    'season_count' => 1,
                    'media_type_id' => $mediaType,
                    'status_id' => $status,
                    'source_id' => $source,
                    'video_url' => $videoURL,
                    'duration' => $duration,
                    'started_at' => $startedAt,
                    'ended_at' => $endedAt,
                    'air_day' => $airDay,
                    'air_time' => $airTime ?? '09:00',
                    'air_season' => $airSeason,
                    'tv_rating_id' => $tvRating?->value,
                    'is_nsfw' => $isNSFW ?? false,
                    'external_urls' => $externalLinks,
                ], $attributes));
            logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done creating anime');
        } else {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:ANIME:' . $malID . '] Updating attributes');
            $newTitle = $title ?? $originalTitle;
            $newEpisodeCount = empty($episodeCount) ? $anime->episode_count : $episodeCount;
            $newSeasonCount = $newEpisodeCount > 0 ? max($anime->season_count, 1) : $anime->season_count;
            $newDuration = empty($anime->duration) ? $duration : $anime->duration;
            $newEndedAt = $anime->ended_at ?? $endedAt;
            $newAirDay = $anime->loadMissing(['latestAiredEpisode', 'nextEpisode'])->generateAirDay() ?? $airDay;
            $newExternalLinks = array_values(array_unique(array_merge($anime->external_urls?->toArray() ?? [], $externalLinks)));

            if ($anime->mediaType?->is(TitleType::AnimeMovie) && $anime->status?->is(Status::AnimeCurrentlyAiring) && $newEndedAt != null) {
                // Movies stay in theaters about 13 weeks on average,
                // so we only mark them as finished after 13 weeks.
                $proposedEndedAt = $newEndedAt->copy()->addWeeks(13);
                $status = now() > $proposedEndedAt ? $status : Status::AnimeCurrentlyAiring;
            }

            // A value MAL doesn't have keeps the current one.
            $result = app(ContributionService::class)->import($anime, array_merge(array_filter([
                'mal_id' => $malID,
                'original_title' => $originalTitle,
                'synonym_titles' => $synonymTitles,
                'title' => $newTitle,
                'synopsis' => $synopsis,
                'episode_count' => $newEpisodeCount,
                'season_count' => $newSeasonCount,
                'media_type_id' => $mediaType,
                'status_id' => $status,
                'source_id' => $source,
                'video_url' => $videoURL,
                'duration' => $newDuration,
                'started_at' => $startedAt,
                'ended_at' => $newEndedAt,
                'air_day' => $newAirDay,
                'air_time' => $airTime,
                'air_season' => $airSeason,
                'tv_rating_id' => $tvRating?->value,
                'is_nsfw' => $isNSFW,
                'external_urls' => $newExternalLinks,
            ], fn ($value) => $value !== null), $attributes), Importer::MyAnimeList);

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:ANIME:' . $malID . '] ' . $line);
                }

                $counts = $result['counts'];
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:ANIME:' . $malID . '] ' . $counts['applied'] . ' would change, ' . $counts['suggested'] . ' would be suggested, ' . $counts['locked'] . ' locked, ' . $counts['refused'] . ' refused, ' . $counts['unchanged'] . ' unchanged. Stopped before saving anything, including the poster, studios, genres, relations and songs.');

                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done updating attributes');
        }

        // Add poster image
        logger()->channel('stderr')->debug('🌄 [MAL_ID:ANIME:' . $malID . '] Adding poster');
        $this->addPosterImage($imageURL, $anime);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done adding poster');

        // Add different studio relations
        logger()->channel('stderr')->debug('🏢 [MAL_ID:ANIME:' . $malID . '] Adding studios');
        $this->addStudios($producers, $anime, 'is_producer');
        $this->addStudios($licensors, $anime, 'is_licensor');
        $this->addStudios($studios, $anime, 'is_studio');
        logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done adding studios');

        // Add genre and theme relations
        logger()->channel('stderr')->debug('🎭 [MAL_ID:ANIME:' . $malID . '] Adding genres and themes');
        $this->addGenres($genres, $anime);
        $this->addGenres($demographics, $anime);
        $this->addThemes($themes, $anime);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done adding genres');

        // Add relations
        logger()->channel('stderr')->debug('↔️ [MAL_ID:ANIME:' . $malID . '] Adding relations');
        $this->addRelations($relations, $anime);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done adding relations');

        // Add songs
        logger()->channel('stderr')->debug('🎸 [MAL_ID:ANIME:' . $malID . '] Adding songs');
        $this->addSongs(SongType::Opening(), $openingSongs, $anime);
        $this->addSongs(SongType::Ending(), $endingSongs, $anime);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done adding songs');

        UnmappedImportValue::sync($anime, Importer::MyAnimeList(), $this->unmappedNames);

        logger()->channel('stderr')->info('✅️ [MAL_ID:ANIME:' . $malID . '] Done processing anime');
        return $item;
    }

    /**
     * Get the attribute
     *
     * @param string $attributeKey
     *
     * @return array|int|Stringable|string|null
     */
    private function getAttribute(string $attributeKey): array|int|Stringable|string|null
    {
        $attributes = $this->item->get('attributes');

        /** @var Stringable[] $attributes */
        foreach ($attributes as $attribute) {
            if ($attribute->startsWith($attributeKey . ':')) {
                $value = $this->getCleanAttribute($attribute->replaceFirst($attributeKey . ': ', ''));

                switch ($attributeKey) {
                    case 'Synonyms':
                        return explode(', ', $value);
                    case 'Japanese':
                    case 'English':
                    case 'German':
                    case 'Spanish':
                    case 'French':
                    case 'Aired':
                    case 'Broadcast':
                    case 'Rating':
                        return empty($value) ? null : $value;
                    case 'Episodes':
                        return is_numeric($value) ? (int) $value : 0;
                    case 'Type':
                        return $this->getMediaType($value);
                    case 'Status':
                        return $this->getStatus($value);
                    case 'Producers':
                    case 'Licensors':
                    case 'Studios':
                        return empty($value) ? [] : array_intersect($this->item->get('studios'), explode(', ', $value));
                    case 'Theme':
                    case 'Themes':
                    case 'Demographic':
                    case 'Genre':
                    case 'Genres':
                        $genres = explode(', ', $value);
                        foreach ($genres as $key => $genre) {
                            $genres[$key] = substr($genre, 0, strlen($genre) / 2);
                        }
                        return array_intersect($this->item->get('genres'), $genres);
                    case 'Source':
                        return $this->getSource($value);
                    case 'Duration':
                        return $this->getDuration($value);
                    case 'Premiered':
                    case 'Score':
                    case 'Ranked':
                    case 'Popularity':
                    case 'Members':
                    case 'Favorites':
                    default:
                        break;
                }
            }
        }

        return null;
    }

    /**
     * Cleans the attribute of unnecessary string.
     *
     * @param string $attribute
     *
     * @return string
     */
    private function getCleanAttribute(string $attribute): string
    {
        $attribute = str_replace(['None found', ', add some', '?', 'Unknown', 'per ep.'], '', $attribute);
        return trim($attribute);
    }

    /**
     * Get the media type.
     *
     * @param string $value
     *
     * @return int|null
     */
    private function getMediaType(string $value): ?int
    {
        $value = trim($value);

        if (empty($value) || $value === 'Unknown') {
            return null;
        }

        $mediaType = TitleType::fromName($value, 'anime');

        if ($mediaType === null) {
            logger()->channel('stderr')->warning('🧩 Holding unmapped anime media type: ' . $value);
            $this->unmappedNames[TitleType::class][] = $value;
        }

        return $mediaType?->value;
    }

    /**
     * Get the status.
     *
     * @param string $value
     *
     * @return int|null
     */
    private function getStatus(string $value): ?int
    {
        $value = trim($value);

        if (strtolower($value) === 'not yet aired') {
            $value = 'Not Airing Yet';
        }

        $status = Status::fromName($value, 'anime');

        if ($status === null) {
            logger()->channel('stderr')->warning('🧩 Holding unmapped anime status: ' . $value);
            $this->unmappedNames[Status::class][] = $value;
        }

        return $status?->value;
    }

    /**
     * Get the source.
     *
     * @param string $value
     *
     * @return int|null
     */
    private function getSource(string $value): ?int
    {
        $value = trim($value);

        if (empty($value) || $value === 'Unknown') {
            return null;
        }

        $source = Source::fromName($value);

        if ($source === null) {
            logger()->channel('stderr')->warning('🧩 Holding unmapped anime source: ' . $value);
            $this->unmappedNames[Source::class][] = $value;
        }

        return $source?->value;
    }

    /**
     * Get tv rating.
     *
     * @param string|null $value
     *
     * @return TvRating|null
     */
    private function getRating(?string $value): ?TvRating
    {
        if (empty($value)) {
            return null;
        }

        $value = str($value)
            ->match('/.+-/')
            ->replaceLast('-', '')
            ->trim()
            ->value();

        return match ($value) {
            'G', 'PG' => TvRating::AllAges(),
            'PG-13' => TvRating::PG12(),
            'R', 'R+' => TvRating::R15(),
            'Rx' => TvRating::R18(),
            default => null,
        };
    }

    /**
     * Get the duration of the anime.
     *
     * @param string $value
     *
     * @return int
     */
    private function getDuration(string $value): int
    {
        $seconds = 0;

        $duration = trim($value);
        if ($duration == '') {
            return $seconds;
        }

        // Count hour.
        $regex = '/\d+ hr./';
        preg_match($regex, $duration, $match);
        if (count($match)) {
            $h = preg_split('/\s/', $match[0]);
            $seconds += (int) $h[0] * 60 * 60;
        }

        // Count minute.
        $regex = '/\d+ min./';
        preg_match($regex, $duration, $match);
        if (count($match)) {
            $m = preg_split('/\s/', $match[0]);
            $seconds += (int) $m[0] * 60;
        }

        // Count seconds.
        $regex = '/\d+ sec./';
        preg_match($regex, $duration, $match);
        if (count($match)) {
            $s = preg_split('/\s/', $match[0]);
            $seconds += (int) $s[0];
        }

        return $seconds;
    }

    /**
     * Add the given genre to the anime if necessary.
     *
     * @param array|null       $genres
     * @param Model|Anime|null $anime
     *
     * @return void
     */
    private function addGenres(?array $genres, Model|Anime|null $anime): void
    {
        if (empty($genres)) {
            return;
        }

        $genreKeys = [];

        foreach ($genres as $genreID => $genreName) {
            $genre = Genre::withoutGlobalScopes()
                ->where(function ($query) use ($genreID, $genreName) {
                    $query->where('original_name', '=', $genreName)
                        ->orWhere('mal_id', '=', $genreID);
                })
                ->orderByRaw('original_name = ? DESC', [$genreName])
                ->first();

            if (!$genre) {
                $genre = Genre::create([
                    'mal_id'        => $genreID,
                    'original_name' => $genreName,
                    'name'          => $genreName,
                ]);
            }

            $genreKeys[] = $genre->id;
        }

        if ($anime !== null) {
            app(ContributionService::class)->importListAdditions($anime, 'genres', $genreKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Add the given theme to the anime if necessary.
     *
     * @param array|null       $themes
     * @param Model|Anime|null $anime
     *
     * @return void
     */
    private function addThemes(?array $themes, Model|Anime|null $anime): void
    {
        if (empty($themes)) {
            return;
        }

        $themeKeys = [];

        foreach ($themes as $themeID => $themeName) {
            $theme = Theme::withoutGlobalScopes()
                ->where(function ($query) use ($themeID, $themeName) {
                    $query->where('original_name', '=', $themeName)
                        ->orWhere('mal_id', '=', $themeID);
                })
                ->orderByRaw('original_name = ? DESC', [$themeName])
                ->first();

            if (!$theme) {
                $theme = Theme::create([
                    'mal_id'        => $themeID,
                    'original_name' => $themeName,
                    'name'          => $themeName,
                ]);
            }

            $themeKeys[] = $theme->id;
        }

        if ($anime !== null) {
            app(ContributionService::class)->importListAdditions($anime, 'themes', $themeKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Add the given studios to the anime if necessary.
     *
     * @param array|null       $malStudios
     * @param Model|Anime|null $anime
     * @param string           $attribute
     *
     * @return void
     */
    private function addStudios(?array $malStudios, Model|Anime|null $anime, string $attribute): void
    {
        if (empty($malStudios)) {
            return;
        }

        $studioKeys = [];

        foreach ($malStudios as $malStudioID => $malStudioName) {
            $studio = Studio::withoutGlobalScopes()
                ->firstOrCreate([
                    'mal_id' => $malStudioID,
                    'type' => StudioType::Anime,
                ], [
                    'name' => $malStudioName,
                ]);

            if ($studio->wasRecentlyCreated) {
                event(new BareBonesProducerAdded($studio));
            }

            if ($studio->trashed()) {
                $studio = $studio->successor_id === null ? null : Studio::withoutGlobalScopes()->find($studio->successor_id);
            }

            if ($studio !== null) {
                $studioKeys[] = $studio->id;
            }
        }

        if ($anime !== null) {
            $key = match ($attribute) {
                'is_producer' => 'producers',
                'is_licensor' => 'licensors',
                default => 'studios',
            };

            app(ContributionService::class)->importListAdditions($anime, $key, $studioKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Get the first airing date of the anime.
     *
     * @param string $aired
     *
     * @return Carbon|null
     */
    private function getStartedAt(string $aired): ?Carbon
    {
        $regex = '/to.+/';
        return $this->getAirDate($regex, $aired);
    }

    /**
     * Get the last airing date of the anime.
     *
     * @param string $aired
     *
     * @return Carbon|null
     */
    private function getEndedAt(string $aired): ?Carbon
    {
        $regex = '/(.+to)/';
        return $this->getAirDate($regex, $aired);
    }

    /**
     * Get the air date from the given string using the specified regex.
     *
     * @param string $regex
     * @param string $aired
     *
     * @return Carbon|null
     */
    private function getAirDate(string $regex, string $aired): ?Carbon
    {
        $str = preg_replace($regex, '', $aired);
        $str = trim(str_replace('to', '', $str));

        try {
            $date = Carbon::createFromFormat('M d, Y', $str);
            if ($date) {
                return $date;
            }
        } catch (Exception $exception) {
            try {
                $date = Carbon::createFromFormat('M Y', $str);
                if ($date) {
                    $date->day(1);
                    return $date;
                }
            } catch (Exception $exception) {
                try {
                    $date = Carbon::createFromFormat('Y', $str);
                    if ($date) {
                        $date->month(9)
                            ->day(1);
                        return $date;
                    }
                } catch (Exception $exception) {

                }
            }
        }

        return null;
    }

    /**
     * Get the synonym titles.
     *
     * @param Model|Anime|null $anime
     *
     * @return array|null
     */
    private function getSynonymTitles(Model|Anime|null $anime): ?array
    {
        $synonymTitles = $this->getAttribute('Synonyms') ?? [];
        $currentSynonymTitles = $anime?->synonym_titles?->toArray() ?? [];
        $newSynonymTitles = empty(count($synonymTitles)) ? $currentSynonymTitles : array_merge($currentSynonymTitles, $synonymTitles);

        return count($newSynonymTitles) ? array_values(array_unique($newSynonymTitles)) : null;
    }

    /**
     * The synopsis of the anime.
     *
     * @param string|null $synopsis
     *
     * @return ?string
     */
    private function getSynopsis(?string $synopsis): ?string
    {
        $synopsis = empty(trim($synopsis)) ? null : $synopsis;

        if (!empty($synopsis)) {
            if (str($synopsis)->contains('No synopsis information')) {
                $synopsis = null;
            } else if (str($synopsis)->contains(['[Written by MAL Rewrite]'])) {
                $synopsis = str($synopsis)->replaceLast('[Written by MAL Rewrite]', 'Source: MAL');
            } else {
                $synopsis = preg_replace_array('/\(Source:[^ ]*|\)$/i', ['Source:', ''], $synopsis);
            }

            $synopsis = str_replace('<br>', '', $synopsis);
        }

        return $synopsis;
    }

    /**
     * Get the air day.
     *
     * @param null|string $broadcast
     * @param Carbon|null $startedAt
     *
     * @return int|null
     */
    private function getAirDay(?string $broadcast, ?Carbon $startedAt): ?int
    {
        if (!empty($broadcast)) {
            $dayOfWeek = str($broadcast)
                ->match('/\b(([m|M]on|[t|T]ues|[w|W]ed(nes)?|[t|T]hur(s)?|[f|F]ri|[s|S]at(ur)?|[s|S]un)(days)?)\b/')
                ->replaceLast('s', '')
                ->value();

            try {
                return DayOfWeek::fromKey($dayOfWeek)->value;
            } catch (Exception $e) {
                // Continue guessing
            }
        }

        if (!empty($startedAt)) {
            return $startedAt->dayOfWeek;
        }

        return null;
    }

    /**
     * Get the air time.
     *
     * @param string|null $broadcast
     *
     * @return string|null
     */
    private function getAirTime(?string $broadcast): ?string
    {
        if (empty($broadcast) || $broadcast == 'Unknown') {
            return null;
        } else if (str($broadcast)->contains('at')) {
            $airTime = trim(preg_replace('/(.+ at)/', '', $broadcast));
            return trim(preg_replace('/(\(.+)/', '', $airTime));
        }
        return null;
    }

    /**
     * Get the air season.
     *
     * @param Carbon|null $startedAt
     *
     * @return int|null
     */
    private function getAirSeason(?Carbon $startedAt): ?int
    {
        if (empty($startedAt)) {
            return null;
        }

        return season_of_year($startedAt)->value;
    }

    /**
     * Add related media.
     *
     * @param array|null       $relations
     * @param Model|Anime|null $anime
     *
     * @return void
     */
    private function addRelations(?array $relations, Model|Anime|null $anime): void
    {
        $anime = clone $anime;

        if (empty($relations)) {
            return;
        }

        foreach ($relations as $relationTypeKey => $relationsArray) {
            $relationType = MediaRelationType::fromName($relationTypeKey);

            if ($relationType === null) {
                logger()->channel('stderr')->warning('🧩 Holding unmapped anime relation: ' . $relationTypeKey);
                $this->unmappedNames[MediaRelationType::class][] = $relationTypeKey;
                continue;
            }

            $mediaRelations = [];

            foreach ($relationsArray as $key => $relation) {
                $malID = $relation['mal_id'];
                $originalTitle = $relation['original_title'];
                $relatedModel = null;

                // Some relationships are empty URLs or a dash "-" as title,
                // likely due to the resource being deleted, but the
                // relationship is not removed correctly.
                if (empty($malID) || empty($originalTitle)) {
                    continue;
                }

                switch ($relation['type']) {
                    case 'anime':
                        if ($foundAnime = Anime::withoutGlobalScopes()
                            ->firstWhere([
                                'mal_id' => $malID,
                            ])) {
                            $relatedModel = $foundAnime;
                        } else {
                            $relatedModel = Anime::create([
                                'mal_id' => $malID,
                                'original_title' => $originalTitle
                            ]);

                            event(new BareBonesAnimeAdded($relatedModel));
                        }
                        break;
                    case 'manga':
                        if ($foundManga = Manga::withoutGlobalScopes()
                            ->firstWhere([
                                'mal_id' => $malID,
                            ])) {
                            $relatedModel = $foundManga;
                        } else {
                            $relatedModel = Manga::create([
                                'mal_id' => $malID,
                                'original_title' => $originalTitle
                            ]);

                            event(new BareBonesMangaAdded($relatedModel));
                        }
                        break;
                    default:
                        break;
                }

                $mediaRelations[] = [
                    'relation_id' => $relationType->value,
                    'related_type' => $relatedModel->getMorphClass(),
                    'related_id' => $relatedModel->id,
                ];
            }

            app(ContributionService::class)->importListAdditions($anime, 'relations', $mediaRelations, Importer::MyAnimeList);
        }
    }

    /**
     * Add related songs.
     *
     * @param SongType         $songType
     * @param array|null       $malSongs
     * @param Model|Anime|null $anime
     *
     * @return void
     */
    private function addSongs(SongType $songType, ?array $malSongs, Model|Anime|null $anime): void
    {
        if (empty($malSongs)) {
            return;
        }

        $mediaSongs = [];
        $listedSongs = $anime === null
            ? collect()
            : Song::whereIn('id', collect($anime->contributionValue('songs'))->pluck('song_id'))->get();
        $artistMatcher = SongArtistMatcher::forTitles(collect(array_filter([$anime])));

        foreach ($malSongs as $key => $malSong) {
            if (empty($malSong['title'])) {
                continue;
            }

            $identifierColumns = array_filter([
                'mal_id' => $malSong['mal_id'] ?? null,
                'amazon_id' => $malSong['amazon_id'] ?? null,
                'am_id' => $malSong['am_id'] ?? null,
                'spotify_id' => $malSong['spotify_id'] ?? null,
                'youtube_id' => $malSong['youtube_id'] ?? null,
            ], fn ($value) => $value !== null && $value !== '');
            $artistCredit = empty($malSong['artist'])
                ? null
                : trim(preg_replace(['/\s*\([^()]*\d[^()]*\)/u', '/\s+/u'], ['', ' '], $malSong['artist']));
            $song = $this->existingSong($identifierColumns, $malSong['title'], $artistCredit, $listedSongs);

            if ($song === false || ($song !== null && isset($mediaSongs[$song->id]))) {
                continue;
            }

            $song?->loadMissing('translations');

            // Normalize title
            $title = $malSong['title'];
            $romajiTitle = trim(preg_replace('/\s*\(.*?\)\s*/u', '', $title));

            preg_match('/\((.*?)\)/u', $title, $matches);
            $parenthesisTitle = $matches[1] ?? null;

            // Guess the locale of the title
            $localeMap = [];

            if ($parenthesisTitle) {
                if (preg_match('/[一-龯]/u', $parenthesisTitle)) {
                    $localeMap['ja'] = ['title' => $parenthesisTitle]; // Japanese
                } else if (preg_match('/\p{Hangul}/u', $parenthesisTitle)) {
                    $localeMap['ko'] = ['title' => $parenthesisTitle]; // Korean
                } else if (preg_match('/\p{Han}/u', $parenthesisTitle)) {
                    $localeMap['zh'] = ['title' => $parenthesisTitle]; // Chinese
                }
            }

            // Always add an English title
            $localeMap['en'] = ['title' => $romajiTitle];

            // Always populate Japanese, and fall back to romaji when no CJK/Hangul is detected
            if (!isset($localeMap['ja'])) {
                $localeMap['ja'] = ['title' => $parenthesisTitle ?: $romajiTitle];
            }

            if ($song === null) {
                $song = Song::create(array_merge($identifierColumns, $localeMap, [
                    'original_title' => $romajiTitle,
                    'artist' => mb_substr($artistCredit ?? 'Unknown', 0, 500),
                ]));
                $listedSongs->push($song);
            } else {
                $blankIdentifiers = array_filter($identifierColumns, fn ($value, string $column) => blank($song->getRawOriginal($column)), ARRAY_FILTER_USE_BOTH);
                $missingLocales = array_filter($localeMap, fn (array $attributes, string $locale) => !$song->hasTranslation($locale), ARRAY_FILTER_USE_BOTH);
                $song->fill(array_merge($blankIdentifiers, $missingLocales, blank($song->artist) && $artistCredit !== null ? ['artist' => mb_substr($artistCredit, 0, 500)] : []));

                if ($song->isDirty() || !empty($missingLocales)) {
                    $song->save();
                }
            }

            if ($anime !== null && $artistCredit !== null) {
                $artists = $artistMatcher->match($artistCredit)['matches'];

                if (!empty($artists)) {
                    app(ContributionService::class)->importListAdditions($song, 'artists', $artists, Importer::MyAnimeList);
                }
            }

            $mediaSongs[$song->id] = [
                'song_id' => $song->id,
                'type' => $songType->value,
                'position' => $key + 1,
                'episodes' => $malSong['episodes'] ?: null,
            ];
        }

        if ($anime === null || empty($mediaSongs)) {
            return;
        }

        $currentSongs = collect($anime->contributionValue('songs'));
        $linkedSongs = $currentSongs->map(fn (array $entry) => $entry['song_id'] . ':' . $entry['type'])->flip();
        $takenSlots = $currentSongs->map(fn (array $entry) => $entry['type'] . ':' . $entry['position'])->flip();
        $mediaSongs = array_filter($mediaSongs, fn (array $entry) => $linkedSongs->has($entry['song_id'] . ':' . $entry['type']) || !$takenSlots->has($entry['type'] . ':' . $entry['position']));

        app(ContributionService::class)->importListAdditions($anime, 'songs', array_values($mediaSongs), Importer::MyAnimeList);
    }

    /**
     * The song a MAL song already is in the catalog.
     *
     * @param array       $identifierColumns
     * @param string      $title
     * @param string|null $artistCredit
     * @param Collection  $listedSongs The songs the anime already lists.
     *
     * @return Song|false|null The song, false when it was deleted, or null when it's new.
     */
    private function existingSong(array $identifierColumns, string $title, ?string $artistCredit, Collection $listedSongs): Song|false|null
    {
        if (!empty($identifierColumns)) {
            $song = Song::withTrashed()
                ->where(function ($query) use ($identifierColumns) {
                    foreach ($identifierColumns as $column => $value) {
                        $query->orWhere($column, '=', $value);
                    }
                })
                ->orderByRaw('deleted_at IS NOT NULL')
                ->first();

            if ($song !== null) {
                return $song->trashed()
                    ? app(TitleMergeService::class)->mergedInto($song) ?? false
                    : $song;
            }
        }

        $titleKey = Song::titleKey($title);
        $artistKey = Song::artistKey($artistCredit);
        $listedSong = $listedSongs->first(fn (Song $song) => Song::titleKey($song->original_title) === $titleKey
            && in_array(Song::artistKey($song->artist), [$artistKey, '', 'unknown'], true));

        if ($listedSong !== null || $artistKey === '') {
            return $listedSong;
        }

        $artistPrefix = trim(preg_replace('/\s*[(\[].*$/u', '', $artistCredit));
        $threshold = max(2, (int) round(strlen($titleKey) * 0.1));

        if ($artistPrefix === '') {
            return null;
        }

        return Song::where('artist', 'like', addcslashes($artistPrefix, '%_\\') . '%')
            ->limit(500)
            ->get()
            ->first(fn (Song $candidate) => Song::artistKey($candidate->artist) === $artistKey
                && levenshtein(Song::titleKey($candidate->original_title), $titleKey) <= $threshold);
    }

    /**
     * Download and link the large version of the given image, or the image itself, to the specified anime.
     *
     * @param string|null         $imageURL
     * @param Model|Builder|Anime $anime
     *
     * @return void
     */
    private function addPosterImage(?string $imageURL, Model|Builder|Anime $anime): void
    {
        if (!empty($imageURL) && empty($anime->getFirstMedia(MediaCollection::Poster))) {
            $largeImageURL = preg_replace('/(\d)(\.jpg)$/', '$1l$2', $imageURL);

            foreach (array_unique([$largeImageURL, $imageURL]) as $url) {
                try {
                    $anime->updateImageMedia(MediaCollection::Poster(), $url, $anime->original_title, ['source_url' => $url]);
                    return;
                } catch (Exception $e) {
                    logger()->channel('stderr')->error($e->getMessage());
                }
            }
        }
    }

    /**
     * Determines whether the anime is NSFW.
     *
     * @param TvRating $tvRating
     *
     * @return bool
     */
    private function getIsNSFW(TvRating $tvRating): bool
    {
        return $tvRating->is(TvRating::R18);
    }
}
