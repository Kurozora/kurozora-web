<?php

namespace App\Processors\MAL;

use App\Enums\Country;
use App\Enums\Importer;
use App\Enums\MediaCollection;
use App\Enums\MediaRelationType;
use App\Enums\Source;
use App\Enums\StaffRole;
use App\Enums\Status;
use App\Enums\StudioType;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Events\BareBonesAnimeAdded;
use App\Events\BareBonesMangaAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Models\Genre;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Studio;
use App\Models\Theme;
use App\Models\UnmappedImportValue;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\MangaItem;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Stringable;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

class MangaProcessor extends CustomItemProcessor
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
     * The publication types mapped to their country of origin.
     *
     * @var string[]
     */
    private const array TYPE_COUNTRIES = [
        'manga' => Country::Japan,
        'doujinshi' => Country::Japan,
        'light novel' => Country::Japan,
        'novel' => Country::Japan,
        'one-shot' => Country::Japan,
        'manhwa' => Country::SouthKorea,
        'manhua' => Country::China,
        'oel' => Country::UnitedStates,
    ];

    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            MangaItem::class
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
        'Volumes',
        'Chapters',
        'Status',
        'Published',
        'Serialization',
        'Source',
        'Genre',
        'Genres',
        'Theme',
        'Themes',
        'Demographic',
        'Authors',
        'Rating',
        'Score',
        'Ranked',
        'Popularity',
        'Members',
        'Favorites',
    ];

    /**
     * The available NSFW genres.
     *
     * @var string[]
     */
    protected array $nsfwGenres = [
        'Ecchi',
        'Erotica',
        'Harem',
        'Reverse Harem',
        'Hentai',
        'Yaoi',
        'Yuri',
    ];

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');
        $this->item = $item;
        $this->unmappedNames = [
            MediaRelationType::class => [],
            Source::class => [],
            StaffRole::class => [],
            Status::class => [],
            TitleType::class => [],
        ];

        logger()->channel('stderr')->info('🔄 [MAL_ID:MANGA:' . $malID . '] Processing ' . $malID);

        $manga = Manga::withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        $originalTitle = $item->get('originalTitle');
        $synonymTitles = $this->getSynonymTitles($manga);
        $synopsis = $this->getSynopsis($item->get('synopsis'));
        $title = $this->getAttribute('English');
        $jaTitle = $this->getAttribute('Japanese');
        $deTitle = $this->getAttribute('German');
        $esTitle = $this->getAttribute('Spanish');
        $frTitle = $this->getAttribute('French');
        $volumeCount = $this->getAttribute('Volumes');
        $chapterCount = $this->getAttribute('Chapters');
        $mediaType = $this->getAttribute('Type');
        $country = $this->getCountryOfOrigin();
        $status = $this->getAttribute('Status');
        $source = $this->getAttribute('Source');
        $studios = $this->getAttribute('Serialization');
        $authors = $this->getAttribute('Authors');
        $genre = $this->getAttribute('Genre') ?? [];
        $genres = ($this->getAttribute('Genres') ?? []) + $genre;
        $theme = $this->getAttribute('Theme') ?? [];
        $themes = ($this->getAttribute('Themes') ?? []) + $theme;
        $tvRating = $this->getRating($this->getAttribute('Rating'), $genres, $themes);
        $isNSFW = $this->getIsNSFW($tvRating, $genres, $themes);
        $demographics = $this->getAttribute('Demographic');
        $imageURL = $item->get('imageURL');
        $published = $this->getAttribute('Published');
        $startedAt = $this->getStartedAt($published);
        $endedAt = $this->getEndedAt($published);
        $publicationDay = $this->getPublicationDay($startedAt);
        $publication = $this->getAttribute('Publication');
        $publicationTime = $this->getPublicationTime($publication);
        $publicationSeason = $this->getPublicationSeason($startedAt);
        $relations = $item->get('relations');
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
//            'volume_count' => $volumeCount,
//            'chapter_count' => $chapterCount,
//            'page_count' => $chapterCount * 18,
//            'media_type_id' => $mediaType,
//            'status_id' => $status,
//            'started_at' => $startedAt,
//            'ended_at' => $endedAt,
//            'publication_day' => $publicationDay,
//            'publication_time' => $publicationTime,
//            'publication_season' => $publicationSeason,
//            'tv_rating_id' => $tvRating->id,
//            'is_nsfw' => $isNSFW,
//            'studio' => $studios,
//            'authors' => $authors,
//        ], $attributes));

        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        if (empty($manga)) {
            if ($isDryRun) {
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:MANGA:' . $malID . '] Would create ' . $originalTitle);
                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('🖨 [MAL_ID:MANGA:' . $malID . '] Creating manga');
            $manga = Manga::withoutGlobalScopes()
                ->create(array_merge([
                    'mal_id' => $malID,
                    'original_title' => $originalTitle,
                    'synonym_titles' => $synonymTitles,
                    'title' => $title ?? $originalTitle,
                    'synopsis' => $synopsis,
                    'volume_count' => $volumeCount,
                    'chapter_count' => $chapterCount,
                    'page_count' => $chapterCount * 18,
                    'media_type_id' => $mediaType,
                    'country_id' => $country ?? Country::Japan,
                    'status_id' => $status,
                    'source_id' => 2, // 2 = Original
                    'duration' => 240, // Default 240 seconds (4 minutes)
                    'started_at' => $startedAt,
                    'ended_at' => $endedAt,
                    'publication_day' => $publicationDay,
                    'publication_time' => $publicationTime ?? '07:00',
                    'publication_season' => $publicationSeason,
                    'tv_rating_id' => $tvRating?->value,
                    'is_nsfw' => $isNSFW,
                    'external_urls' => $externalLinks,
                ], $attributes));
            logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done creating manga');
        } else {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:MANGA:' . $malID . '] Updating attributes');
            $newTitle = $title ?? $originalTitle;
            $newVolumeCount = empty($volumeCount) ? $manga->volume_count : $volumeCount;
            $newChapterCount = empty($chapterCount) ? $manga->chapter_count : $chapterCount;
            $newPageCount = empty($manga->page_count) ? $newChapterCount * 18 : $manga->page_count;
            $newDuration = empty($manga->duration) ? 240 : $manga->duration;
            $newEndedAt = $manga->ended_at ?? $endedAt;
            $newExternalLinks = array_values(array_unique(array_merge($manga->external_urls?->toArray() ?? [], $externalLinks)));

            // A value MAL doesn't have keeps the current one.
            $result = app(ContributionService::class)->import($manga, array_merge(array_filter([
                'mal_id' => $malID,
                'original_title' => $originalTitle,
                'synonym_titles' => $synonymTitles,
                'title' => $newTitle,
                'synopsis' => $synopsis,
                'volume_count' => $newVolumeCount,
                'chapter_count' => $newChapterCount,
                'page_count' => $newPageCount,
                'media_type_id' => $mediaType,
                'country_id' => $country ?? $manga->country_id,
                'status_id' => $status,
                'source_id' => $source,
                'duration' => $newDuration,
                'started_at' => $startedAt,
                'ended_at' => $newEndedAt,
                'publication_day' => $publicationDay,
                'publication_time' => $publicationTime,
                'publication_season' => $publicationSeason,
                'tv_rating_id' => $tvRating?->value,
                'is_nsfw' => $isNSFW ?: null,
                'external_urls' => $newExternalLinks,
            ], fn ($value) => $value !== null), $attributes), Importer::MyAnimeList);

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:MANGA:' . $malID . '] ' . $line);
                }

                $counts = $result['counts'];
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:MANGA:' . $malID . '] ' . $counts['applied'] . ' would change, ' . $counts['suggested'] . ' would be suggested, ' . $counts['locked'] . ' locked, ' . $counts['refused'] . ' refused, ' . $counts['unchanged'] . ' unchanged. Stopped before saving anything, including the poster, serializers, genres, authors and relations.');

                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done updating attributes');
        }

        // Add poster image
        logger()->channel('stderr')->debug('🌄 [MAL_ID:MANGA:' . $malID . '] Adding poster');
        $this->addPosterImage($imageURL, $manga);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done adding poster');

        // Add different studio relations
        logger()->channel('stderr')->debug('🏢 [MAL_ID:MANGA:' . $malID . '] Adding studios');
        $this->addSerializers($studios, $manga);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done adding studios');

        // Add genre and theme relations
        logger()->channel('stderr')->debug('🎭 [MAL_ID:MANGA:' . $malID . '] Adding genres and themes');
        $this->addGenres($genres + ($demographics ?? []), $manga);
        $this->addThemes($themes, $manga);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done adding genres');

        // Add author relations
        logger()->channel('stderr')->debug('🧑 [MAL_ID:MANGA:' . $malID . '] Adding authors');
        $this->addAuthors($authors, $manga);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done adding authors');

        // Add relations
        logger()->channel('stderr')->debug('↔️ [MAL_ID:MANGA:' . $malID . '] Adding relations');
        $this->addRelations($relations, $manga);
        logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done adding relations');

        UnmappedImportValue::sync($manga, Importer::MyAnimeList(), $this->unmappedNames);

        logger()->channel('stderr')->info('✅️ [MAL_ID:MANGA:' . $malID . '] Done processing manga');
        return $item;
    }

    /**
     * Get the attribute
     *
     * @param string $attributeKey
     * @return array|int|Stringable|string|null
     */
    private function getAttribute(string $attributeKey): array|int|Stringable|string|null
    {
        $attributes = $this->item->get('attributes');

        /** @var Stringable[] $attributes */
        foreach ($attributes as $attribute) {
            if ($attribute->startsWith($attributeKey . ':')) {
                $uncleanAttribute = $attribute->replaceFirst($attributeKey . ': ', '');
                $value = $this->getCleanAttribute($uncleanAttribute);
                switch ($attributeKey) {
                    case 'Synonyms':
                        return explode(', ', $value);
                    case 'Japanese':
                    case 'English':
                    case 'German':
                    case 'Spanish':
                    case 'French':
                    case 'Published':
                        return empty($value) ? null : $value;
                    case 'Volumes':
                    case 'Chapters':
                        return is_numeric($value) ? (int) $value : 0;
                    case 'Type':
                        return $this->getMediaType($value);
                    case 'Status':
                        return $this->getStatus($value);
                    case 'Serialization':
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
                    case 'Authors':
                        if (!empty($value)) {
                            // Necessary since authors can have special characters, like "?", in their name
                            $value = $uncleanAttribute;
                        }

                        $authors = explode('),', $value);
                        foreach ($authors as $key => $author) {
                            $authors[$key] = [
                                'name' => str($author)->replaceMatches('/\((?:.(?!\())+$/', '')
                                    ->trim()
                                    ->value(),
                                'role' => str($author)->match('/\((?:.(?!\())+$/')
                                    ->replace(['(', ')'], '')
                                    ->trim()
                                    ->value()
                            ];
                        }

                        if (empty($author)) {
                            return [];
                        }

                        $newAuthors = [];
                        foreach ($authors as $author) {
                            $intersectedAuthor = array_intersect($this->item->get('authors'), $author);
                            $newAuthors[key($intersectedAuthor)] = $author;
                        }
                        return $newAuthors;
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
     * @return string
     */
    private function getCleanAttribute(string $attribute): string
    {
        $attribute = str_replace(['None', 'None found', ', add some', '?', 'Unknown', 'per ep.'], '', $attribute);
        return trim($attribute);
    }

    /**
     * Get the media type.
     *
     * @param string $value
     * @return int|null
     */
    private function getMediaType(string $value): ?int
    {
        $value = trim($value);

        if (empty($value) || $value === 'Unknown') {
            return null;
        }

        $mediaType = TitleType::fromName($value, 'manga');

        if ($mediaType === null) {
            logger()->channel('stderr')->warning('🧩 Holding unmapped manga media type: ' . $value);
            $this->unmappedNames[TitleType::class][] = $value;
        }

        return $mediaType?->value;
    }

    /**
     * Get the country of origin.
     *
     * @return string|null
     */
    private function getCountryOfOrigin(): ?string
    {
        /** @var Stringable[] $attributes */
        $attributes = $this->item->get('attributes');

        foreach ($attributes as $attribute) {
            if ($attribute->startsWith('Type:')) {
                $type = $this->getCleanAttribute($attribute->replaceFirst('Type: ', ''));

                return self::TYPE_COUNTRIES[strtolower($type)] ?? null;
            }
        }

        return null;
    }

    /**
     * Get the status.
     *
     * @param string $value
     * @return int|null
     */
    private function getStatus(string $value): ?int
    {
        $value = trim($value);
        $value = match (strtolower($value)) {
            'not yet published' => 'Not Published Yet',
            'publishing' => 'Currently Publishing',
            'finished' => 'Finished Publishing',
            default => $value
        };
        $status = Status::fromName($value, 'manga');

        if ($status === null) {
            logger()->channel('stderr')->warning('🧩 Holding unmapped manga status: ' . $value);
            $this->unmappedNames[Status::class][] = $value;
        }

        return $status?->value;
    }

    /**
     * Get the source.
     *
     * @param string $value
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
            logger()->channel('stderr')->warning('🧩 Holding unmapped manga source: ' . $value);
            $this->unmappedNames[Source::class][] = $value;
        }

        return $source?->value;
    }

    /**
     * Get tv rating.
     *
     * @param string|null $value
     * @param array|null $genres
     * @param array|null $themes
     * @return TvRating|null
     */
    private function getRating(?string $value, ?array $genres, ?array $themes): ?TvRating
    {
        $haystack = collect($genres)->merge($themes);

        if ($haystack->contains('Hentai') || $haystack->contains('Erotica')) {
            return TvRating::R18();
        }

        if ($haystack->contains('Ecchi')) {
            return TvRating::R15();
        }

        return null;
    }

    /**
     * Get the duration of the manga.
     *
     * @param string $value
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
     * Add the given genre to the manga if necessary.
     *
     * @param array|null $genres
     * @param Model|Manga|null $manga
     * @return void
     */
    private function addGenres(?array $genres, Model|Manga|null $manga): void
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

        if ($manga !== null) {
            app(ContributionService::class)->importListAdditions($manga, 'genres', $genreKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Add the given theme to the manga if necessary.
     *
     * @param array|null $themes
     * @param Model|Manga|null $manga
     * @return void
     */
    private function addThemes(?array $themes, Model|Manga|null $manga): void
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

        if ($manga !== null) {
            app(ContributionService::class)->importListAdditions($manga, 'themes', $themeKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Add the given serializers to the manga if necessary.
     *
     * @param array|null $malStudios
     * @param Model|Manga|null $manga
     * @return void
     */
    private function addSerializers(?array $malStudios, Model|Manga|null $manga): void
    {
        if (empty($malStudios)) {
            return;
        }

        $studioKeys = [];

        foreach ($malStudios as $malStudioID => $malStudioName) {
            $studio = Studio::withoutGlobalScopes()
                ->firstOrCreate([
                    'mal_id' => $malStudioID,
                    'type' => StudioType::Manga,
                ], [
                    'name' => $malStudioName,
                ]);

            if ($studio->trashed()) {
                $studio = $studio->successor_id === null ? null : Studio::withoutGlobalScopes()->find($studio->successor_id);
            }

            if ($studio !== null) {
                $studioKeys[] = $studio->id;
            }
        }

        if ($manga !== null) {
            app(ContributionService::class)->importListAdditions($manga, 'serializers', $studioKeys, Importer::MyAnimeList);
        }
    }

    /**
     * Add the given authors to the manga if necessary.
     *
     * @param array|null $malAuthors
     * @param Model|Manga|null $manga
     * @return void
     */
    private function addAuthors(?array $malAuthors, Model|Manga|null $manga): void
    {
        if (empty($malAuthors)) {
            return;
        }

        $staffEntries = [];

        foreach ($malAuthors as $malAuthorID => $malAuthor) {
            $nameComponents = collect(explode(',', $malAuthor['name']));
            $firstName = $nameComponents->last();
            $lastName = $nameComponents->first() !== $firstName ? $nameComponents->first() : null;

            $person = Person::withoutGlobalScopes()
                ->firstOrCreate([
                    'mal_id' => $malAuthorID
                ], [
                    'first_name' => $firstName,
                    'last_name' => $lastName
                ]);

            if ($person->wasRecentlyCreated) {
                event(new BareBonesPersonAdded($person));
            }

            if (empty($malAuthorID)) {
                logger()->critical('Found an issue for manga: ' . $manga->id);
                logger()->critical('Author: ' . $firstName . ' ' . $lastName);
            }

            $staffRole = StaffRole::fromName($malAuthor['role']);

            if ($staffRole === null) {
                logger()->channel('stderr')->warning('🧩 Holding unmapped manga staff role: ' . $malAuthor['role']);
                $this->unmappedNames[StaffRole::class][] = trim($malAuthor['role']);
                continue;
            }

            $staffEntries[] = [
                'person_id' => $person->id,
                'staff_role_id' => $staffRole->value,
            ];
        }

        if ($manga !== null) {
            app(ContributionService::class)->importListAdditions($manga, 'staff', $staffEntries, Importer::MyAnimeList);
        }
    }

    /**
     * Add related media.
     *
     * @param array|null $relations
     * @param Model|Manga|null $manga
     * @return void
     */
    private function addRelations(?array $relations, Model|Manga|null $manga): void
    {
        if (empty($relations) || $manga === null) {
            return;
        }

        $mediaRelations = [];

        foreach ($relations as $relationTypeKey => $relationsArray) {
            $relationType = MediaRelationType::fromName($relationTypeKey);

            if ($relationType === null) {
                logger()->channel('stderr')->warning('🧩 Holding unmapped manga relation: ' . $relationTypeKey);
                $this->unmappedNames[MediaRelationType::class][] = $relationTypeKey;
                continue;
            }

            foreach ($relationsArray as $relation) {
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
                        continue 2;
                }

                $mediaRelations[] = [
                    'relation_id' => $relationType->value,
                    'related_type' => $relatedModel->getMorphClass(),
                    'related_id' => $relatedModel->id,
                ];
            }
        }

        app(ContributionService::class)->importListAdditions($manga, 'relations', $mediaRelations, Importer::MyAnimeList);
    }

    /**
     * Get the first publishing date of the manga.
     *
     * @param string $published
     * @return Carbon|null
     */
    private function getStartedAt(string $published): ?Carbon
    {
        $regex = '/to.+/';
        return $this->getPublicationDate($regex, $published);
    }

    /**
     * Get the last publishing date of the manga.
     *
     * @param string $published
     * @return Carbon|null
     */
    private function getEndedAt(string $published): ?Carbon
    {
        $regex = '/(.+to)/';
        return $this->getPublicationDate($regex, $published);
    }

    /**
     * Get the publication date from the given string using the specified regex.
     *
     * @param string $regex
     * @param string $published
     * @return Carbon|null
     */
    private function getPublicationDate(string $regex, string $published): ?Carbon
    {
        $str = preg_replace($regex, '', $published);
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
                        $date->month(1)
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
     * @param Model|Manga|null $manga
     * @return array|null
     */
    private function getSynonymTitles(Model|Manga|null $manga): ?array
    {
        $synonymTitles = $this->getAttribute('Synonyms') ?? [];
        $currentSynonymTitles = $manga?->synonym_titles?->toArray() ?? [];
        $newSynonymTitles = empty(count($synonymTitles)) ? $currentSynonymTitles : array_merge($currentSynonymTitles, $synonymTitles);

        return count($newSynonymTitles) ? array_values(array_unique($newSynonymTitles)) : null;
    }

    /**
     * The synopsis of the manga.
     *
     * @param string|null $synopsis
     * @return ?string
     */
    private function getSynopsis(?string $synopsis): ?string
    {
        $synopsis = empty(trim($synopsis ?? '')) ? null : $synopsis;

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
     * Get the publication day.
     *
     * @param Carbon|null $startedAt
     * @return int|null
     */
    private function getPublicationDay(?Carbon $startedAt): ?int
    {
        if (empty($startedAt)) {
            return null;
        }

        return $startedAt->dayOfWeek;
    }

    /**
     * Get the publication time.
     *
     * @param string|null $publication
     * @return string|null
     */
    private function getPublicationTime(?string $publication): ?string
    {
        if (empty($publication) || $publication == 'Unknown') {
            return null;
        } else if (str($publication)->contains('at')) {
            $publicationTime = trim(preg_replace('/(.+ at)/', '', $publication));
            return trim(preg_replace('/(\(.+)/', '', $publicationTime));
        }
        return null;
    }

    /**
     * Get the publication season.
     *
     * @param Carbon|null $startedAt
     * @return int|null
     */
    private function getPublicationSeason(?Carbon $startedAt): ?int
    {
        if (empty($startedAt)) {
            return null;
        }

        return season_of_year($startedAt)->value;
    }

    /**
     * Download and link the large version of the given image, or the image itself, to the specified manga.
     *
     * @param string|null $imageURL
     * @param Model|Builder|Manga $manga
     * @return void
     */
    private function addPosterImage(?string $imageURL, Model|Builder|Manga $manga): void
    {
        if (!empty($imageURL) && empty($manga->getFirstMedia(MediaCollection::Poster))) {
            $largeImageURL = preg_replace('/(\d)(\.jpg)$/', '$1l$2', $imageURL);

            foreach (array_unique([$largeImageURL, $imageURL]) as $url) {
                try {
                    $manga->updateImageMedia(MediaCollection::Poster(), $url, $manga->original_title, ['source_url' => $url]);
                    return;
                } catch (Exception $e) {
                    logger()->channel('stderr')->error($e->getMessage());
                }
            }
        }
    }

    /**
     * Determines whether the manga is NSFW.
     *
     * @param TvRating|null $tvRating
     * @param array|null    $genres
     * @param array|null    $themes
     * @return bool
     */
    private function getIsNSFW(?TvRating $tvRating, ?array $genres, ?array $themes): bool
    {
        if ($tvRating?->is(TvRating::R18)) {
            return true;
        }

        $isNSFW = false;
        $haystack = collect($genres)->merge($themes);

        foreach ($this->nsfwGenres as $nsfwGenre) {
            if (!$isNSFW) {
                $isNSFW = $haystack->contains($nsfwGenre);
            }
        }

        return $isNSFW;
    }
}
