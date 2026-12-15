<?php

namespace App\Processors\MAL;

use App\Enums\Importer;
use App\Enums\MediaCollection;
use App\Events\BareBonesAnimeAdded;
use App\Events\BareBonesMangaAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Models\Character;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Models\Person;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\CharacterItem;
use DB;
use Exception;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;
use Throwable;

class CharacterProcessor extends CustomItemProcessor
{
    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            CharacterItem::class
        ];
    }

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');

        logger()->channel('stderr')->info('🔄 [MAL_ID:CHARACTER:' . $malID . '] Processing ' . $malID);

        $character = Character::withoutGlobalScopes()
            ->with(['translations'])
            ->firstWhere('mal_id', '=', $malID);

        $imageURL = $item->get('imageURL');
        $name = $item->get('name') ?: $character?->name;
        $japaneseName = $item->get('japaneseName');
        $alternativeNames = $this->getAlternativeNames($item->get('alternativeNames'), $character);
        $about = $this->getAbout($item->get('about'));
        $animes = $item->get('animes') ?? [];
        $mangas = $item->get('mangas') ?? [];
        $people = $item->get('people') ?? [];
        $attributes = [];

        // Collect conditional attributes
        if (! empty($japaneseName)) {
            $attributes = array_merge($attributes, [
                'ja' => [
                    'name' => $japaneseName,
                ],
            ]);
        }

        if (empty($name)) {
            logger()->channel('stderr')->error('❌ [MAL_ID:CHARACTER:' . $malID . '] Missing character name; skipping . ');

            return $item;
        }

        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        if (empty($character)) {
            if ($isDryRun) {
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:CHARACTER:' . $malID . '] Would create ' . $name);
                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('🖨 [MAL_ID:CHARACTER:' . $malID . '] Creating character');

            $character = Character::withoutGlobalScopes()
                ->create(array_merge([
                    'mal_id' => $malID,
                    'name' => $name,
                    'nicknames' => $alternativeNames,
                    'about' => $about
                ], $attributes));
            logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $malID . '] Done creating character');
        } else {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:CHARACTER:' . $malID . '] Updating attributes');
            $newAlternativeNames = collect($character->nicknames ?? [])
                ->merge($alternativeNames ?? [])
                ->map(fn ($alternativeName) => trim((string) $alternativeName))
                ->filter()
                ->unique()
                ->values()
                ->all();

            // Cast lists own the name, and a value MAL doesn't have keeps the current one.
            $result = app(ContributionService::class)->import($character, array_merge(array_filter([
                'mal_id' => $malID,
                'nicknames' => $newAlternativeNames ?: null,
                'about' => $about,
            ], fn ($value) => $value !== null), $attributes), Importer::MyAnimeList);

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:CHARACTER:' . $malID . '] ' . $line);
                }

                $counts = $result['counts'];
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:CHARACTER:' . $malID . '] ' . $counts['applied'] . ' would change, ' . $counts['suggested'] . ' would be suggested, ' . $counts['locked'] . ' locked, ' . $counts['refused'] . ' refused, ' . $counts['unchanged'] . ' unchanged. Stopped before saving anything, including the picture.');

                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $malID . '] Done updating attributes');
        }

        // Add poster image
        $this->addProfileImage($imageURL, $character);

        // Add anime relations
        $this->addAnimes($animes, $character);

        // Add manga relations
        $this->addMangas($mangas, $character);

        // Add people relations
        $this->addPeople($people, $character);

        // Mark as scraped so backfills can skip it within their retention window.
        $character->touch();

        logger()->channel('stderr')->info('✅️ [MAL_ID:CHARACTER:' . $malID . '] Done processing character');
        return $item;
    }

    /**
     * Get the alternative names.
     *
     * @param ?array         $alternativeNames
     * @param Character|null $character
     *
     * @return array|null
     */
    private function getAlternativeNames(?array $alternativeNames, ?Character $character): ?array
    {
        if (empty($alternativeNames)) {
            return null;
        }

        $newAlternativeNames = collect($character?->nicknames ?? [])
            ->merge($alternativeNames)
            ->map(fn ($alternativeName) => trim((string) $alternativeName))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return count($newAlternativeNames) ? $newAlternativeNames : null;
    }

    /**
     * The 'about' string of the character.
     *
     * @param string|null $about
     *
     * @return ?string
     */
    private function getAbout(?string $about): ?string
    {
        $about = str($about ?? '')
            ->before('No voice actors have been added to this character.')
            ->replace('No biography written.', '')
            ->trim()
            ->value();
        $about = empty($about) ? null : $about;

        if (!empty($about)) {
            $about = preg_replace_array('/\(Source:[^ ]*|\)$/i', ['Source', ''], $about);
        }

        return $about;
    }

    /**
     * Add anime relations
     *
     * @param array     $animes
     * @param Character $character
     *
     * @return void
     */
    private function addAnimes(array $animes, Character $character): void
    {
        if (empty($animes)) {
            return;
        }

        $animesCollection = collect($animes);

        // Add missing anime
        try {
            $animeIDs = $animesCollection->pluck('id');
            $animes = Anime::withoutGlobalScopes()->whereIn('mal_id', $animeIDs->toArray());
            $missingAnimeIDs = $animeIDs->diff($animes->pluck('mal_id'));

            if ($missingAnimeIDs->isNotEmpty()) {
                logger()->channel('stderr')->debug('↔️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Adding anime');

                DB::transaction(function () use ($animesCollection, $missingAnimeIDs) {
                    $missingAnimeIDs->each(function ($missingAnimeID) use ($animesCollection) {
                        $missingAnime = $animesCollection->firstWhere('id', '=', $missingAnimeID);

                        $anime = Anime::create([
                            'mal_id' => $missingAnime['id'],
                            'original_title' => $missingAnime['name']
                        ]);

                        event(new BareBonesAnimeAdded($anime));
                    });
                });

                logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Done adding anime staff');
            }
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:CHARACTER:' . $character->mal_id . '] Failed adding anime staff: ' . $e->getMessage());
        }
    }

    /**
     * Add manga relations
     *
     * @param array     $mangas
     * @param Character $character
     *
     * @return void
     */
    private function addMangas(array $mangas, Character $character): void
    {
        if (empty($mangas)) {
            return;
        }

        $mangasCollection = collect($mangas);

        // Add missing manga
        try {
            $mangaIDs = $mangasCollection->pluck('id');
            $mangas = Manga::withoutGlobalScopes()->whereIn('mal_id', $mangaIDs->toArray());
            $missingMangaIDs = $mangaIDs->diff($mangas->pluck('mal_id'));

            if ($missingMangaIDs->isNotEmpty()) {
                logger()->channel('stderr')->debug('↔️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Adding manga');

                DB::transaction(function () use ($mangasCollection, $missingMangaIDs) {
                    $missingMangaIDs->each(function ($missingMangaID) use ($mangasCollection) {
                        $missingManga = $mangasCollection->firstWhere('id', '=', $missingMangaID);

                        $manga = Manga::create([
                            'mal_id' => $missingManga['id'],
                            'original_title' => $missingManga['name']
                        ]);

                        event(new BareBonesMangaAdded($manga));
                    });
                });

                logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Done adding manga');
            }
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:CHARACTER:' . $character->mal_id . '] Failed adding manga: ' . $e->getMessage());
        }
    }

    /**
     * Add people relations
     *
     * @param array     $people
     * @param Character $character
     *
     * @return void
     */
    private function addPeople(array $people, Character $character): void
    {
        if (empty($people)) {
            return;
        }

        $peopleCollection = collect($people);

        // Add missing manga
        try {
            $personIDs = $peopleCollection->pluck('id');
            $people = Person::withoutGlobalScopes()->whereIn('mal_id', $personIDs->toArray());
            $missingPersonIDs = $personIDs->diff($people->pluck('mal_id'));

            if ($missingPersonIDs->isNotEmpty()) {
                logger()->channel('stderr')->debug('↔️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Adding person');

                DB::transaction(function () use ($peopleCollection, $missingPersonIDs) {
                    $missingPersonIDs->each(function ($missingPersonID) use ($peopleCollection) {
                        $missingPerson = $peopleCollection->firstWhere('id', '=', $missingPersonID);
                        $name = $this->getName($missingPerson['name']);

                        // first_name is a NOT NULL column; skip actors MAL gives no name for.
                        if (empty($name[0])) {
                            return;
                        }

                        $person = Person::create([
                            'mal_id' => $missingPerson['id'],
                            'first_name' => $name[0],
                            'last_name' => $name[1] ?? null,
                        ]);

                        event(new BareBonesPersonAdded($person));
                    });
                });

                logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Done adding person');
            }
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:CHARACTER:' . $character->mal_id . '] Failed adding person: ' . $e->getMessage());
        }
    }

    /**
     * Get the name of the person.
     *
     * @param null|string $name
     *
     * @return array
     */
    private function getName(?string $name): array
    {
        if (empty($name)) {
            return [];
        }

        return array_reverse(explode(', ', $name));
    }

    /**
     * Download and link the given image to the specified character.
     *
     * @param string|null $imageUrl
     * @param Character   $character
     *
     * @return void
     */
    private function addProfileImage(?string $imageUrl, Character $character): void
    {
        if (!empty($imageUrl) && empty($character->getFirstMedia(MediaCollection::Profile))) {
            try {
                logger()->channel('stderr')->debug('🌄 [MAL_ID:CHARACTER:' . $character->mal_id . '] Adding profile image');

                $character->updateImageMedia(MediaCollection::Profile(), $imageUrl, $character->name, ['source_url' => $imageUrl]);

                logger()->channel('stderr')->debug('✅️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Done adding profile image');
            } catch (Exception $e) {
                logger()->channel('stderr')->error('❌️ [MAL_ID:CHARACTER:' . $character->mal_id . '] Failed adding profile image: ' . $e->getMessage());
            }
        }
    }
}
