<?php

namespace App\Spiders\AnimePlanet\Models;

use App\Models\Anime;
use App\Models\Manga;
use RoachPHP\ItemPipeline\AbstractItem;

class EntryIDsItem extends AbstractItem
{
    /**
     * The model class the entries belong to.
     *
     * @var class-string<Anime|Manga>
     */
    public string $modelClass;

    /**
     * The Anime-Planet IDs keyed by model ID.
     *
     * @var array<int, int>
     */
    public array $entryIDs;

    public function __construct(string $modelClass, array $entryIDs)
    {
        $this->modelClass = $modelClass;
        $this->entryIDs = $entryIDs;
    }
}
