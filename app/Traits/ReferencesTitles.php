<?php

namespace App\Traits;

use App\Http\Resources\AnimeResourceBasic;
use App\Http\Resources\GameResourceBasic;
use App\Http\Resources\LiteratureResourceBasic;
use App\Http\Resources\LiveActionResourceBasic;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Services\ProfileShowcaseService;
use Illuminate\Support\Collection;

trait ReferencesTitles
{
    /**
     * Returns the relationships with the given titles.
     *
     * @param Collection $titles
     *
     * @return array
     */
    protected function titleRelationships(Collection $titles): array
    {
        return [
            'shows' => [
                'data' => AnimeResourceBasic::collection($this->titlesOfType($titles, Anime::class)),
            ],
            'literatures' => [
                'data' => LiteratureResourceBasic::collection($this->titlesOfType($titles, Manga::class)),
            ],
            'games' => [
                'data' => GameResourceBasic::collection($this->titlesOfType($titles, Game::class)),
            ],
            'liveActions' => [
                'data' => LiveActionResourceBasic::collection($this->titlesOfType($titles, LiveAction::class)),
            ],
        ];
    }

    /**
     * Returns the titles of the given type without repeats.
     *
     * @param Collection $titles
     * @param string     $type
     *
     * @return Collection
     */
    protected function titlesOfType(Collection $titles, string $type): Collection
    {
        return $titles->whereInstanceOf($type)
            ->unique('id')
            ->values();
    }

    /**
     * Returns what tells the given titles apart in the relationships.
     *
     * @param Collection $titles
     *
     * @return Collection
     */
    protected function references(Collection $titles): Collection
    {
        return $titles->map(fn (Anime|Manga|Game|LiveAction $title) => $this->reference($title));
    }

    /**
     * Returns what tells the title apart in the relationships.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return array
     */
    protected function reference(Anime|Manga|Game|LiveAction $title): array
    {
        return [
            'kind' => ProfileShowcaseService::kind($title),
            'id' => (string) $title->id,
        ];
    }
}
