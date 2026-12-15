<?php

namespace App\Processors\AnimePlanet;

use App\Enums\Importer;
use App\Models\Anime;
use App\Models\ImportRun;
use App\Models\Manga;
use App\Services\ContributionService;
use App\Spiders\AnimePlanet\Models\EntryIDsItem;
use RoachPHP\ItemPipeline\ItemInterface;
use RoachPHP\ItemPipeline\Processors\CustomItemProcessor;

class EntryIDProcessor extends CustomItemProcessor
{
    /**
     * The item classes the processor handles.
     *
     * @return array<int, class-string<ItemInterface>>
     */
    protected function getHandledItemClasses(): array
    {
        return [
            EntryIDsItem::class,
        ];
    }

    /**
     * Persist the Anime-Planet IDs on the models that are still missing one.
     *
     * @param ItemInterface $item
     *
     * @return ItemInterface
     */
    public function processItem(ItemInterface $item): ItemInterface
    {
        /** @var class-string<Anime|Manga> $modelClass */
        $modelClass = $item->get('modelClass');
        $entryIDs = $item->get('entryIDs');
        $modelName = class_basename($modelClass);

        $assignedEntryIDs = $modelClass::withoutGlobalScopes()
            ->whereIn('animeplanet_id', $entryIDs)
            ->pluck('animeplanet_id')
            ->all();

        if (!empty($assignedEntryIDs)) {
            logger()->channel('stderr')->warning('⚠️ [AnimePlanet:' . $modelName . '] Skipped entry ID(s) already assigned to another row: ' . implode(',', $assignedEntryIDs));
            $entryIDs = array_diff($entryIDs, $assignedEntryIDs);
        }

        if (empty($entryIDs)) {
            return $item;
        }

        $this->importIDs($modelClass, $entryIDs);

        return $item;
    }

    /**
     * Fill in the Anime-Planet ID of each entry still missing one through the import rules.
     *
     * @param class-string<Anime|Manga> $modelClass
     * @param array                     $entryIDs
     *
     * @return void
     */
    private function importIDs(string $modelClass, array $entryIDs): void
    {
        $isDryRun = ImportRun::current()?->is_dry_run ?? false;
        $modelName = class_basename($modelClass);
        $reports = $modelClass::withoutGlobalScopes()
            ->whereKey(array_keys($entryIDs))
            ->whereNull('animeplanet_id')
            ->get()
            ->map(fn (Anime|Manga $entry) => [$entry, ['animeplanet_id' => (int) $entryIDs[$entry->id]]])
            ->all();
        $results = app(ContributionService::class)->importMany($reports, Importer::AnimePlanet);
        $appliedCount = 0;

        foreach ($results as $index => $result) {
            $appliedCount += $result['counts']['applied'];

            if ($isDryRun) {
                foreach (ContributionService::dryRunLines($result) as $line) {
                    logger()->channel('stderr')->info('🧪 [DRY-RUN] [AnimePlanet:' . $modelName . ':' . $reports[$index][0]->animeplanet_slug . '] ' . $line);
                }
            }
        }

        logger()->channel('stderr')->info(($isDryRun ? '🧪 [DRY-RUN] [AnimePlanet:' . $modelName . '] Would save ' : '✅️ [AnimePlanet:' . $modelName . '] Saved ') . $appliedCount . ' entry ID(s)');
    }
}
