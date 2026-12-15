<?php

namespace App\Processors\MAL;

use App\Enums\AstrologicalSign;
use App\Enums\Importer;
use App\Enums\MediaCollection;
use App\Enums\PersonRelationshipType;
use App\Events\BareBonesAnimeAdded;
use App\Events\BareBonesCharacterAdded;
use App\Events\BareBonesMangaAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Models\Character;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Models\Person;
use App\Models\PersonRelationship;
use App\Models\StaffRole;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\PersonItem;
use Carbon\Carbon;
use DB;
use Exception;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;
use Throwable;

class PersonProcessor extends CustomItemProcessor
{
    /**
     * The hosts that serve social media profiles.
     *
     * @var string[]
     */
    private const array SOCIAL_HOSTS = [
        'bilibili.com', 'bsky.app', 'deviantart.com', 'facebook.com', 'instagram.com',
        'mixi.jp', 'nicovideo.jp', 'nijie.info', 'pixiv.net', 'soundcloud.com',
        'threads.net', 'tiktok.com', 'tumblr.com', 'twitcasting.tv', 'twitter.com',
        'vk.com', 'weibo.cn', 'weibo.com', 'x.com', 'youtube.com',
    ];

    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            PersonItem::class
        ];
    }

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');

        logger()->channel('stderr')->info('🔄 [MAL_ID:PERSON:' . $malID . '] Processing ' . $malID);

        $person = Person::withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        $imageURL = $item->get('imageURL');
        $name = $this->getName($item->get('name'));
        $japaneseName = $this->getName($item->get('japaneseName'));
        $alternativeNames = $this->getAlternativeNames($item->get('alternativeNames'), $person);
        $about = $this->getAbout($item->get('about'));
        $birthdate = $this->getBirthday($item->get('birthday'));
        $websites = $item->get('websites') ?? [];
        $animeCharacters = $item->get('animeCharacters') ?? [];
        $animeStaff = $item->get('animeStaff') ?? [];
        $mangas = $item->get('mangas') ?? [];
        $marriages = $item->get('marriages') ?? [];
        $deceasedDate = $this->parseDate($item->get('deceasedDate'));

        if (empty($person) && empty($name[0])) {
            logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $malID . '] Missing person name; skipping . ');

            return $item;
        }

        $isDryRun = ImportRun::current()?->is_dry_run ?? false;

        if (empty($person)) {
            if ($isDryRun) {
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:PERSON:' . $malID . '] Would create ' . implode(' ', array_reverse($name)));
                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('🖨 [MAL_ID:PERSON:' . $malID . '] Creating person');
            $astrologicalSign = $this->getAstrologicalSign($birthdate);
            $newWebsites = $this->getWebsites($websites, null);

            $person = Person::withoutGlobalScopes()
                ->create([
                    'mal_id' => $malID,
                    'first_name' => $name[0] ?? null,
                    'last_name' => $name[1] ?? null,
                    'given_name' => $japaneseName[0] ?? null,
                    'family_name' => $japaneseName[1] ?? null,
                    'alternative_names' => $alternativeNames,
                    'about' => $about,
                    'birthdate' => $birthdate?->toDateString(),
                    'deceased_date' => $deceasedDate?->toDateString(),
                    'astrological_sign' => $astrologicalSign?->value,
                    'website_urls' => $newWebsites['website'],
                    'social_urls' => $newWebsites['social'],
                ]);
            logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $malID . '] Done creating person');
        } else {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:PERSON:' . $malID . '] Updating attributes');
            $newFirstName = empty($name[0]) ? $person->first_name : $name[0];
            $newLastName = empty($name[1]) ? $person->last_name : $name[1];
            $newGivenName = empty($japaneseName[0]) ? $person->given_name : $japaneseName[0];
            $newFamilyName = empty($japaneseName[1]) ? $person->family_name : $japaneseName[1];
            $newAlternativeNames = collect($person->alternative_names ?? [])
                ->merge($alternativeNames ?? [])
                ->map(fn ($alternativeName) => trim((string) $alternativeName))
                ->filter()
                ->unique()
                ->values()
                ->all();
            $newWebsites = $this->getWebsites($websites, $person);
            $newBirthdate = empty($birthdate) ? $person->birthdate : $birthdate;
            $newDeceasedDate = empty($deceasedDate) ? $person->deceased_date : $deceasedDate;

            // A value MAL doesn't have keeps the current one.
            $result = app(ContributionService::class)->import($person, array_filter([
                'mal_id' => $malID,
                'first_name' => $newFirstName,
                'last_name' => $newLastName,
                'given_name' => $newGivenName,
                'family_name' => $newFamilyName,
                'alternative_names' => $newAlternativeNames ?: null,
                'about' => blank($about) ? null : $about,
                'birthdate' => $newBirthdate?->toDateString(),
                'deceased_date' => $newDeceasedDate?->toDateString(),
                'website_urls' => $newWebsites['website'] ?: null,
                'social_urls' => $newWebsites['social'] ?: null,
            ], fn ($value) => $value !== null), Importer::MyAnimeList);

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:PERSON:' . $malID . '] ' . $line);
                }

                $counts = $result['counts'];
                logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:PERSON:' . $malID . '] ' . $counts['applied'] . ' would change, ' . $counts['suggested'] . ' would be suggested, ' . $counts['locked'] . ' locked, ' . $counts['refused'] . ' refused, ' . $counts['unchanged'] . ' unchanged. Stopped before saving anything, including the picture, credits and relationships.');

                return $item->drop('Dry run');
            }

            logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $malID . '] Done updating attributes');
        }

        // Add poster image
        $this->addProfileImage($imageURL, $person);

        // Add anime staff
        $this->addAnimeStaff($animeStaff, $person);

        // Add anime characters
        $this->addAnimeCharacters($animeCharacters, $person);

        // Add manga staff
        $this->addMangaStaff($mangas, $person);

        // Add relationships
        $this->addRelationships($marriages, $person);

        // Mark as scraped so backfills can skip it within their retention window.
        $person->touch();

        logger()->channel('stderr')->info('✅️ [MAL_ID:PERSON:' . $malID . '] Done processing person');
        return $item;
    }

    private function getName(?string $name): array
    {
        if (empty($name)) {
            return [];
        }

        return array_reverse(explode(', ', $name));
    }

    /**
     * Get the alternative names.
     *
     * @param ?array      $alternativeNames
     * @param Person|null $person
     *
     * @return array|null
     */
    private function getAlternativeNames(?array $alternativeNames, ?Person $person): ?array
    {
        if (empty($alternativeNames)) {
            return null;
        }

        $currentAlternativeNames = $person?->alternative_names?->toArray() ?? [];
        $newAlternativeNames = collect($currentAlternativeNames)
            ->merge($alternativeNames)
            ->map(fn ($alternativeName) => trim((string) $alternativeName))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return count($newAlternativeNames) ? $newAlternativeNames : null;
    }

    /**
     * Get the websites of the person, split into personal and social pages.
     *
     * @param null|array  $websites
     * @param null|Person $person
     *
     * @return array
     */
    private function getWebsites(?array $websites, ?Person $person): array
    {
        $urls = collect($websites ?? [])
            ->merge($person?->website_urls?->toArray() ?? [])
            ->merge($person?->social_urls?->toArray() ?? [])
            ->transform(function ($website) {
                return str($website)
                    ->trim()
                    ->replaceEnd('/', '')
                    ->value();
            })
            ->filter()
            ->unique();

        return [
            'website' => $urls->reject($this->isSocialUrl(...))
                ->values()
                ->toArray(),
            'social' => $urls->filter($this->isSocialUrl(...))
                ->values()
                ->toArray(),
        ];
    }

    /**
     * Determine whether a URL points at a social media profile.
     *
     * @param string $url
     *
     * @return bool
     */
    private function isSocialUrl(string $url): bool
    {
        $host = str(parse_url($url, PHP_URL_HOST) ?? '')
            ->lower()
            ->replaceStart('www.', '')
            ->value();

        foreach (self::SOCIAL_HOSTS as $socialHost) {
            if ($host === $socialHost || str_ends_with($host, '.' . $socialHost)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the astrological sign of the person.
     *
     * @param null|Carbon $birthdate
     *
     * @return null|AstrologicalSign
     */
    private function getAstrologicalSign(?Carbon $birthdate): ?AstrologicalSign
    {
        if (empty($birthdate)) {
            return null;
        }

        return AstrologicalSign::getFromDate($birthdate);
    }

    /**
     * The 'about' string of the person.
     *
     * @param string|null $about
     *
     * @return ?string
     */
    private function getAbout(?string $about): ?string
    {
        $about = empty(trim($about)) ? null : $about;

        if (!empty($about)) {
            $about = preg_replace_array('/\(Source:[^ ]*|\)$/i', ['Source', ''], $about);
        }

        return $about;
    }

    /**
     * The birthday string of the person.
     *
     * @param string|null $birthday
     *
     * @return ?Carbon
     */
    private function getBirthday(?string $birthday): ?Carbon
    {
        $str = empty(trim($birthday)) ? null : $birthday;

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
     * Add anime staff relations
     *
     * @param array  $staff
     * @param Person $person
     *
     * @return void
     */
    private function addAnimeStaff(array $staff, Person $person): void
    {
        if (empty($staff)) {
            return;
        }

        $staffCollection = collect($staff);
        $person = clone $person;
        $roles = $staffCollection->pluck('roles')->flatten()->unique();
        $staffRoles = StaffRole::withoutGlobalScopes()
            ->whereIn('name', $roles->toArray())
            ->get();

        // Add missing roles
        if ($staffRoles->count() !== $roles->count()) {
            $missingRoles = $roles->diff($staffRoles->pluck('name'));

            if ($missingRoles->isNotEmpty()) {
                logger()->channel('stderr')->error('🛠 [MAL_ID:PERSON:' . $person->mal_id . '] incorrect anime roles count');

                DB::transaction(function () use ($staffRoles, $missingRoles) {
                    $missingRoles->each(function ($missingRole) use ($staffRoles) {
                        $staffRole = StaffRole::firstOrCreate([
                            'name' => $missingRole
                        ], [
                            'description' => ''
                        ]);

                        $staffRoles->add($staffRole);
                    });
                });
            }
        }

        // Add missing staff
        try {
            logger()->channel('stderr')->debug('↔️ [MAL_ID:PERSON:' . $person->mal_id . '] Adding anime staff');

            DB::transaction(function () use ($staffRoles, $person, $staffCollection) {
                $staffCollection->each(function ($staff) use ($person, $staffRoles) {
                    if ($foundAnime = Anime::withoutGlobalScopes()
                        ->firstWhere([
                            'mal_id' => $staff['id'],
                        ])) {
                        $anime = $foundAnime;
                    } else {
                        $anime = Anime::create([
                            'mal_id' => $staff['id'],
                            'original_title' => $staff['name']
                        ]);

                        event(new BareBonesAnimeAdded($anime));
                    }

                    $roles = $staffRoles->whereIn('name', $staff['roles']);

                    app(ContributionService::class)->importListAdditions($anime, 'staff', $roles->map(fn (StaffRole $role) => [
                        'person_id' => $person->id,
                        'staff_role_id' => $role->id,
                    ])->values()->all(), Importer::MyAnimeList);
                });
            });

            logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $person->mal_id . '] Done adding anime staff');
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding anime staff: ' . $e->getMessage());
        }
    }

    /**
     * Add anime characters relations
     *
     * @param array  $characters
     * @param Person $person
     *
     * @return void
     */
    private function addAnimeCharacters(array $characters, Person $person): void
    {
        if (empty($characters)) {
            return;
        }

        $charactersCollection = collect($characters);
        $person = clone $person;
        $malIDs = $charactersCollection->pluck('id')->flatten()->unique();
        $characters = Character::withoutGlobalScopes()->whereIn('mal_id', $malIDs->toArray())
            ->get();

        if ($characters->count() !== $malIDs->count()) {
            // Add missing characters
            $missingCharacters = $malIDs->diff($characters->pluck('mal_id'));

            if ($missingCharacters->isNotEmpty()) {
                try {
                    logger()->channel('stderr')->debug('↔️ [MAL_ID:PERSON:' . $person->mal_id . '] Adding character');

                    DB::transaction(function () use ($missingCharacters, $charactersCollection) {
                        $missingCharacters->each(function ($missingCharacter) use ($charactersCollection) {
                            $character = $charactersCollection->firstWhere('id', '=', $missingCharacter);

                            $newCharacter = Character::create([
                                'mal_id' => $character['id'],
                                'name' => $character['name']
                            ]);

                            event(new BareBonesCharacterAdded($newCharacter));
                        });
                    });

                    logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $person->mal_id . '] Done adding anime character');
                } catch (Throwable $e) {
                    logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding anime character: ' . $e->getMessage());
                }
            }
        }

        // Ensure the anime the person voiced in exist so the anime side links the cast
        $animes = $charactersCollection->pluck('anime')
            ->filter(fn ($anime) => !empty($anime['id']));
        $animeIDs = $animes->pluck('id')->unique();
        $existingAnime = Anime::withoutGlobalScopes()->whereIn('mal_id', $animeIDs->toArray())
            ->get();
        $missingAnimeIDs = $animeIDs->diff($existingAnime->pluck('mal_id'));

        if ($missingAnimeIDs->isEmpty()) {
            return;
        }

        try {
            logger()->channel('stderr')->debug('↔️ [MAL_ID:PERSON:' . $person->mal_id . '] Adding anime');

            DB::transaction(function () use ($animes, $missingAnimeIDs) {
                $missingAnimeIDs->each(function ($missingAnimeID) use ($animes) {
                    $missingAnime = $animes->firstWhere('id', '=', $missingAnimeID);

                    $anime = Anime::create([
                        'mal_id' => $missingAnime['id'],
                        'original_title' => $missingAnime['name'],
                    ]);

                    event(new BareBonesAnimeAdded($anime));
                });
            });

            logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $person->mal_id . '] Done adding anime');
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding anime: ' . $e->getMessage());
        }
    }

    /**
     * Add manga staff relations
     *
     * @param array  $mangas
     * @param Person $person
     *
     * @return void
     */
    private function addMangaStaff(array $mangas, Person $person): void
    {
        if (empty($mangas)) {
            return;
        }

        $staffCollection = collect($mangas);
        $person = clone $person;
        $roles = $staffCollection->pluck('roles')->flatten()->unique();
        $staffRoles = StaffRole::withoutGlobalScopes()
            ->whereIn('name', $roles->toArray())
            ->get();

        // Add missing roles
        if ($staffRoles->count() !== $roles->count()) {
            $missingRoles = $roles->diff($staffRoles->pluck('name'));

            if ($missingRoles->isNotEmpty()) {
                logger()->channel('stderr')->error('🛠 [MAL_ID:PERSON:' . $person->mal_id . '] incorrect manga roles count');

                DB::transaction(function () use ($staffRoles, $missingRoles) {
                    $missingRoles->each(function ($missingRole) use ($staffRoles) {
                        $staffRole = StaffRole::firstOrCreate([
                            'name' => $missingRole
                        ], [
                            'description' => ''
                        ]);

                        $staffRoles->add($staffRole);
                    });
                });
            }
        }

        // Add missing staff
        try {
            logger()->channel('stderr')->debug('↔️ [MAL_ID:PERSON:' . $person->mal_id . '] Adding manga staff');

            DB::transaction(function () use ($staffRoles, $person, $staffCollection) {
                $staffCollection->each(function ($staff) use ($person, $staffRoles) {
                    if ($foundManga = Manga::withoutGlobalScopes()
                        ->firstWhere([
                            'mal_id' => $staff['id'],
                        ])) {
                        $manga = $foundManga;
                    } else {
                        $manga = Manga::create([
                            'mal_id' => $staff['id'],
                            'original_title' => $staff['name']
                        ]);

                        event(new BareBonesMangaAdded($manga));
                    }

                    $roles = $staffRoles->whereIn('name', $staff['roles']);

                    app(ContributionService::class)->importListAdditions($manga, 'staff', $roles->map(fn (StaffRole $role) => [
                        'person_id' => $person->id,
                        'staff_role_id' => $role->id,
                    ])->values()->all(), Importer::MyAnimeList);
                });
            });

            logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $person->mal_id . '] Done adding manga staff');
        } catch (Throwable $e) {
            logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding manga staff: ' . $e->getMessage());
        }
    }

    /**
     * Add the person's marriage relationships.
     */
    private function addRelationships(array $marriages, Person $person): void
    {
        if (empty($marriages)) {
            return;
        }

        $person = clone $person;

        foreach ($marriages as $marriage) {
            $spouseMalID = $marriage['id'] ?? null;

            if (empty($spouseMalID)) {
                continue;
            }

            try {
                $spouse = Person::withoutGlobalScopes()
                    ->firstWhere('mal_id', '=', $spouseMalID);

                if (empty($spouse)) {
                    // The bio only gives a display name; the full scrape corrects it.
                    $spouseName = trim((string) ($marriage['name'] ?? ''));

                    if ($spouseName === '') {
                        continue;
                    }

                    $spouse = Person::create([
                        'mal_id' => $spouseMalID,
                        'first_name' => $spouseName,
                    ]);

                    event(new BareBonesPersonAdded($spouse));
                }

                if ($spouse->id === $person->id) {
                    continue;
                }

                $startedOn = $this->parseDate($marriage['date'] ?? null)?->toDateString();

                // Store both directions so either person resolves the marriage.
                PersonRelationship::firstOrCreate([
                    'person_id' => $person->id,
                    'related_person_id' => $spouse->id,
                    'type' => PersonRelationshipType::Spouse,
                ], [
                    'started_on' => $startedOn,
                ]);
                PersonRelationship::firstOrCreate([
                    'person_id' => $spouse->id,
                    'related_person_id' => $person->id,
                    'type' => PersonRelationshipType::Spouse,
                ], [
                    'started_on' => $startedOn,
                ]);
            } catch (Throwable $e) {
                logger()->channel('stderr')->error('❌ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding relationship: ' . $e->getMessage());
            }
        }
    }

    /**
     * Parse a free-text date.
     */
    private function parseDate(?string $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['F j, Y', 'M j, Y', 'F Y', 'M Y', 'Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);

                if ($date) {
                    return $date;
                }
            } catch (Exception $e) {
            }
        }

        return null;
    }

    /**
     * Download and link the given image to the specified person.
     *
     * @param string|null $imageUrl
     * @param Person      $person
     *
     * @return void
     */
    private function addProfileImage(?string $imageUrl, Person $person): void
    {
        if (!empty($imageUrl) && empty($person->getFirstMedia(MediaCollection::Profile))) {
            try {
                logger()->channel('stderr')->debug('🌄 [MAL_ID:PERSON:' . $person->mal_id . '] Adding profile image');

                $person->updateImageMedia(MediaCollection::Profile(), $imageUrl, $person->full_name, ['source_url' => $imageUrl]);

                logger()->channel('stderr')->debug('✅️ [MAL_ID:PERSON:' . $person->mal_id . '] Done adding profile image');
            } catch (Exception $e) {
                logger()->channel('stderr')->error('❌️ [MAL_ID:PERSON:' . $person->mal_id . '] Failed adding profile image: ' . $e->getMessage());
            }
        }
    }
}
