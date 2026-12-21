<?php

namespace App\Processors\MAL;

use App\Enums\CastRole;
use App\Enums\Importer;
use App\Events\BareBonesCharacterAdded;
use App\Models\Character;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Models\UnmappedImportValue;
use App\Services\ContributionService;
use App\Spiders\MAL\Models\MangaCharacterItem;
use DB;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

final class MangaCharacterProcessor extends CustomItemProcessor
{
    /**
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            MangaCharacterItem::class
        ];
    }

    public function processItem(ItemInterface $item): ItemInterface
    {
        $malID = $item->get('id');
        logger()->channel('stderr')->info('🔄 [MAL_ID:MANGA:' . $malID . '] Processing characters');

        if (ImportRun::current()?->is_dry_run ?? false) {
            $reportedCast = collect($item->get('cast'));
            $characterIDs = $reportedCast->pluck('character.id')->filter()->unique();
            $newCharacterCount = $characterIDs->count() - Character::withoutGlobalScopes()->whereIn('mal_id', $characterIDs->all())->count();
            logger()->channel('stderr')->info('🧪 [DRY-RUN] [MAL_ID:MANGA:' . $malID . '] Would create ' . $newCharacterCount . ' characters, and check ' . $reportedCast->count() . ' cast entries.');

            return $item->drop('Dry run');
        }

        $manga = Manga::withoutGlobalScopes()
            ->firstWhere('mal_id', '=', $malID);

        if (empty($manga)) {
            logger()->channel('stderr')->error('❌ [MAL_ID:MANGA:' . $malID . '] Missing manga; skipping characters.');
            return $item;
        }

        $cast = collect($item->get('cast'));
        $unmappedNames = [
            CastRole::class => [],
        ];

        foreach ($cast->chunk(100) as $castChunk) {
            logger()->channel('stderr')->debug('🛠 [MAL_ID:MANGA:' . $malID . '] Updating characters');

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

            // Add missing characters
            if ($characters->count() !== $characterIDs->count()) {
                $missingIDs = $characterIDs->diff($characters->pluck('mal_id'));

                if ($missingIDs->isNotEmpty()) {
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

            $castEntries = [];
            $castChunk->each(function ($newCast) use ($characters, $malID, &$castEntries, &$unmappedNames) {
                $character = $characters->firstWhere('mal_id', '=', $newCast['character']['id']);

                if (empty($character)) {
                    return;
                }

                $castRoleName = match ($newCast['cast_role']) {
                    'Main' => 'Protagonist',
                    'Supporting' => 'Supporting Character',
                    default => $newCast['cast_role']
                };
                $castRole = CastRole::fromName($castRoleName);

                if ($castRole === null) {
                    logger()->channel('stderr')->warning('🧩 [MAL_ID:MANGA:' . $malID . '] Holding unmapped cast role: ' . $castRoleName);
                    $unmappedNames[CastRole::class][] = $castRoleName;
                    return;
                }

                $castEntries[] = [
                    'character_id' => $character->id,
                    'person_id' => null,
                    'language_id' => null,
                    'cast_role_id' => $castRole->value,
                ];
            });

            app(ContributionService::class)->importListAdditions($manga, 'cast', $castEntries, Importer::MyAnimeList);

            logger()->channel('stderr')->debug('✅️ [MAL_ID:MANGA:' . $malID . '] Done updating characters');
        }

        UnmappedImportValue::sync($manga, Importer::MyAnimeList(), $unmappedNames);

        logger()->channel('stderr')->info('✅️ [MAL_ID:MANGA:' . $malID . '] Done processing characters');
        return $item;
    }
}
