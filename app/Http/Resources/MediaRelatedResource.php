<?php

namespace App\Http\Resources;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRelation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaRelatedResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaRelation $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return match ($this->resource->related?->getMorphClass()) {
            Anime::class => [
                'show' => AnimeResourceBasic::make($this->resource->related),
                'attributes' => [
                    'relation' => ['name' => $this->resource->relation->name, 'description' => $this->resource->relation->description],
                ],
            ],
            Manga::class => [
                'literature' => LiteratureResourceBasic::make($this->resource->related),
                'attributes' => [
                    'relation' => ['name' => $this->resource->relation->name, 'description' => $this->resource->relation->description],
                ],
            ],
            Game::class => [
                'game' => GameResourceBasic::make($this->resource->related),
                'attributes' => [
                    'relation' => ['name' => $this->resource->relation->name, 'description' => $this->resource->relation->description],
                ],
            ],
            LiveAction::class => [
                'liveAction' => LiveActionResourceBasic::make($this->resource->related),
                'attributes' => [
                    'relation' => ['name' => $this->resource->relation->name, 'description' => $this->resource->relation->description],
                ],
            ],
            default => []
        };
    }
}
