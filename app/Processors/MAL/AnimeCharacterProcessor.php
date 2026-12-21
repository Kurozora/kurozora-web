<?php

namespace App\Processors\MAL;

use App\Events\BareBonesCharacterAdded;
use App\Events\BareBonesPersonAdded;
use App\Models\Anime;
use App\Enums\CastRole;
use App\Enums\Importer;
use App\Enums\Language;
use App\Enums\StaffRole;
use App\Models\Character;
use App\Models\ImportRun;
use App\Models\Person;
use App\Models\UnmappedImportValue;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\AnimeCharacterItem;
use DB;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

final class AnimeCharacterProcessor extends CustomItemProcessor
{
    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            AnimeCharacterItem::class
        ];
    }

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');
        logger()->channel('stderr')->info('🔄 [MAL_ID:ANIME:' . $malID . '] Processing characters');

        if (ImportRun::current()?->is_dry_run ?? false) {
            $reportedCast = collect($item->get('cast'));
            $reportedStaff = collect($item->get('staff'));
            $characterIDs = $reportedCast->pluck('character.id')->filter()->unique();
            $personIDs = $reportedCast->pluck('actors')->collapse()->pluck('id')->merge($reportedStaff->pluck('id'))->filter()->unique();
            $newCharacterCount = $characterIDs->count() - Character::withoutGlobalScopes()->whereIn('mal_id', $characterIDs->all())->count();
            $newPersonCount = $personIDs->count() - Person::withoutGlobalScopes()->whereIn('mal_id', $personIDs->all())->count();
            logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:ANIME:' . $malID . '] Would create ' . $newCharacterCount . ' characters and ' . $newPersonCount . ' people, and check ' . $reportedCast->count() . ' cast and ' . $reportedStaff->count() . ' staff entries.');

            return $item->drop('Dry run');
        }

        $anime = Anime::with(['mediaCasts.casting'])
            ->withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        if (empty($anime)) {
            logger()->channel('stderr')->error('❌ [MAL_ID:ANIME:' . $malID . '] Missing anime; skipping characters.');
            return $item;
        }

        $animeCast = $anime->mediaCasts;
        $cast = collect($item->get('cast'));
        $staff = collect($item->get('staff'));
        $unmappedNames = [
            CastRole::class => [],
            Language::class => [],
            StaffRole::class => [],
        ];

//        dd([
//            'id' => $id,
//            'cast' => $cast,
//            'staff' => $staff
//        ]);

        foreach ($cast->chunk(100) as $castChunk) {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:ANIME:' . $malID . '] Updating characters');

            $characterIDs = $castChunk->pluck('character.id');
            $characters = Character::withoutGlobalScopes()
                ->with(['mediaStat', 'translations'])
                ->whereIn('mal_id', $characterIDs->toArray())
                ->get();

            // Rename characters to their cast names
            $castNames = $castChunk->pluck('character.name', 'character.id');
            $characters->each(function (Character $character) use ($castNames) {
                $castName = $castNames->get($character->mal_id);

                if (!empty($castName) && $character->name !== $castName) {
                    app(ContributionService::class)->import($character, ['name' => $castName], Importer::MyAnimeList);
                }
            });

            if ($characters->count() !== $characterIDs->count()) {
                $missingIDs = $characterIDs->diff($characters->pluck('mal_id'));

                if ($missingIDs->isNotEmpty()) {
                    logger()->channel('stderr')->error('🛠 [MAL_ID:ANIME:' . $malID . '] incorrect character count');

                    DB::transaction(function () use ($castChunk, $characters, $missingIDs) {
                        $missingIDs->each(function ($missingID) use ($castChunk, $characters) {
                            $characterCast = $castChunk->firstWhere('character.id', '=', $missingID);

                            $character = Character::create([
                                'mal_id' => $missingID,
                                'name' => $characterCast['character']['name'],
                                'ja' => [
                                    'name' => $characterCast['character']['name'],
                                ]
                            ]);

                            $characters->add($character);

                            event(new BareBonesCharacterAdded($character));
                        });
                    });
                }
            }

            $actors = $castChunk->pluck('actors.*')->collapse();
            $actorIDs = $actors->pluck('id');
            $people = Person::withoutGlobalScopes()
                ->whereIn('mal_id', $actorIDs->toArray())
                ->get();
            $this->renamePeople($people, $actors->pluck('name', 'id'));

            if ($people->count() !== $actorIDs->count()) {
                $missingIDs = $actorIDs->diff($people->pluck('mal_id'))->unique();

                if ($missingIDs->isNotEmpty()) {
                    logger()->channel('stderr')->error('🛠 [MAL_ID:ANIME:' . $malID . '] incorrect people count');

                    DB::transaction(function () use ($actors, $people, $missingIDs) {
                        $missingIDs->each(function ($missingID) use ($actors, $people) {
                            $voiceActor = $actors->firstWhere('id', '=', $missingID);
                            $name = explode(', ', $voiceActor['name']); // Lastname, Firstname
                            $firstName = array_key_exists(1, $name)
                                ? trim($name[1])
                                : (empty($name[0] ?? null)
                                    ? null
                                    : trim($name[0])
                                );
                            $lastName = array_key_exists(1, $name)
                                ? (empty($name[0] ?? null)
                                    ? null
                                    : trim($name[0])
                                )
                                : null;

                            $person = Person::create([
                                'mal_id' => $missingID,
                                'first_name' => $firstName,
                                'last_name' => $lastName,
                            ]);

                            $people->add($person);

                            event(new BareBonesPersonAdded($person));
                        });
                    });
                }
            }

            $languages = $actors->pluck('language')
                ->filter()
                ->unique()
                ->mapWithKeys(fn (string $languageName) => [$languageName => Language::fromName($languageName)]);
            $unmappedLanguages = $languages->filter(fn (?Language $language) => $language === null)->keys();

            if ($unmappedLanguages->isNotEmpty()) {
                logger()->channel('stderr')->warning('🧩 [MAL_ID:ANIME:' . $malID . '] Holding unmapped cast languages: ' . $unmappedLanguages->implode(', '));
                array_push($unmappedNames[Language::class], ...$unmappedLanguages->all());
            }

            $castEntries = [];
            $castChunk->each(function ($newCast) use ($anime, $languages, $malID, $characters, $people, $animeCast, &$castEntries, &$unmappedNames) {
                $characterID = $newCast['character']['id'];
                $character = $characters->firstWhere('mal_id', '=', $characterID);

                $actorIDs = collect($newCast['actors'])->pluck('id');
                $actors = $people->filter(function (Person $person) use ($actorIDs) {
                    return $actorIDs->contains($person->mal_id);
                });

                $currentCast = collect($animeCast->where('casting.character_id', '=', $character->id)->all());

                if ($currentCast->count() !== $actors->count()) {
                    $actorIDs = $actors->pluck('id');
                    $castPersonIDs = $currentCast->pluck('casting.person_id');
                    $missingIDs = $actorIDs->diff($castPersonIDs)->unique();

                    if ($missingIDs->isNotEmpty()) {
                        logger()->channel('stderr')->error('🛠 [MAL_ID:ANIME:' . $malID . '] incorrect cast count');

                        $castRoleName = match ($newCast['cast_role']) {
                            'Main' => 'Protagonist',
                            'Supporting' => 'Supporting Character',
                            default => $newCast['cast_role']
                        };
                        $castRole = CastRole::fromName($castRoleName);

                        if ($castRole === null) {
                            logger()->channel('stderr')->warning('🧩 [MAL_ID:ANIME:' . $malID . '] Holding unmapped cast role: ' . $castRoleName);
                            $unmappedNames[CastRole::class][] = $castRoleName;
                            return;
                        }

                        DB::transaction(function () use ($newCast, $actors, $languages, $castRole, $character, $missingIDs, &$castEntries) {
                            $missingIDs->each(function ($missingID) use ($newCast, $actors, $languages, $castRole, $character, &$castEntries) {
                                $actor = $actors->firstWhere('id', '=', $missingID);
                                $newCastActor = collect($newCast['actors'])->firstWhere('id', '=', $actor->mal_id);
                                $language = $languages->get($newCastActor['language'] ?? '');

                                if (empty($language)) {
                                    return;
                                }

                                $castEntries[] = [
                                    'character_id' => $character->id,
                                    'person_id' => $missingID,
                                    'language_id' => $language->value,
                                    'cast_role_id' => $castRole->value,
                                ];
                            });
                        });
                    }
                }
            });

            app(ContributionService::class)->importListAdditions($anime, 'cast', $castEntries, Importer::MyAnimeList);
            $castEntries = [];

            logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done updating characters');
        }

        foreach ($staff->chunk(100) as $staffChunk) {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:ANIME:' . $malID . '] Updating staff');
            $ids = $staffChunk->pluck('id');
            $people = Person::withoutGlobalScopes()
                ->whereIn('mal_id', $ids->toArray())
                ->get();
            $this->renamePeople($people, $staffChunk->pluck('name', 'id'));

            if ($people->count() !== $ids->count()) {
                logger()->channel('stderr')->error('🛠 [MAL_ID:ANIME:' . $malID . '] incorrect staff count');
                $missingIDs = $ids->diff($people->pluck('mal_id'));

                DB::transaction(function () use ($staffChunk, $people, $missingIDs) {
                    $missingIDs->each(function ($missingID) use ($staffChunk, $people) {
                        $staff = $staffChunk->firstWhere('id', '=', $missingID);
                        $name = explode(', ', $staff['name']); // Lastname, Firstname

                        $person = Person::create([
                            'mal_id' => $missingID,
                            'first_name' => array_key_exists(1, $name) ? $name[1] : $name[0] ?? null,
                            'last_name' => array_key_exists(1, $name) ? $name[0] ?? null : null,
                        ]);

                        $people->add($person);

                        event(new BareBonesPersonAdded($person));
                    });
                });
            }

            $staffEntries = [];
            $staffChunk->each(function ($staff) use ($malID, $people, &$staffEntries, &$unmappedNames) {
                $id = $staff['id'];
                $person = $people->firstWhere('mal_id', '=', $id);

                foreach (explode(', ', $staff['role']) as $roleName) {
                    $staffRole = StaffRole::fromName($roleName);

                    if ($staffRole === null) {
                        logger()->channel('stderr')->warning('🧩 [MAL_ID:ANIME:' . $malID . '] Holding unmapped staff role: ' . $roleName);
                        $unmappedNames[StaffRole::class][] = trim($roleName);
                        continue;
                    }

                    $staffEntries[] = [
                        'person_id' => $person->id,
                        'staff_role_id' => $staffRole->value,
                    ];
                }
            });

            app(ContributionService::class)->importListAdditions($anime, 'staff', $staffEntries, Importer::MyAnimeList);

            logger()->channel('stderr')->debug('✅️ [MAL_ID:ANIME:' . $malID . '] Done updating staff');
        }

        UnmappedImportValue::sync($anime, Importer::MyAnimeList(), $unmappedNames);

        logger()->channel('stderr')->info('✅️ [MAL_ID:ANIME:' . $malID . '] Done processing characters');
        return $item;
    }

    /**
     * Updates the names of the given people to the ones MAL lists them by.
     *
     * @param EloquentCollection $people
     * @param Collection         $names
     *
     * @return void
     */
    private function renamePeople(EloquentCollection $people, Collection $names): void
    {
        $people->each(function (Person $person) use ($names) {
            $name = explode(', ', $names->get($person->mal_id) ?? ''); // Lastname, Firstname

            if (count($name) !== 2) {
                return;
            }

            $firstName = trim($name[1]);
            $lastName = trim($name[0]);

            if ($person->first_name !== $firstName || $person->last_name !== $lastName) {
                app(ContributionService::class)->import($person, [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                ], Importer::MyAnimeList);
            }
        });
    }
}
