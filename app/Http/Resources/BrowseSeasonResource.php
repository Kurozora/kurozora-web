<?php

namespace App\Http\Resources;

use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrowseSeasonResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var array $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $key = match ($this->resource['type']) {
            Game::class => 'games',
            Manga::class => 'literatures',
            LiveAction::class => 'live-action',
            default => 'shows',
        };
        $mediaType = $this->resource['mediaType'];

        return [
            'type' => $key . '-season',
            'attributes' => [
                'type' => ['name' => $mediaType->name, 'description' => $mediaType->description],
            ],
            'relationships' => match ($this->resource['type']) {
                Game::class => ['games' => ['data' => GameResource::collection($this->resource['models'])]],
                Manga::class => ['literatures' => ['data' => LiteratureResource::collection($this->resource['models'])]],
                LiveAction::class => ['liveActions' => ['data' => LiveActionResource::collection($this->resource['models'])]],
                default => ['shows' => ['data' => AnimeResource::collection($this->resource['models'])]],
            },
        ];
    }
}
