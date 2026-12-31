<?php

namespace App\Http\Resources;

use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaStaff;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaStaffResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaStaff $resource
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
        $resource = [
            'id' => (string) $this->resource->id,
            'type' => 'staff',
            'href' => match ($this->resource->model->getMorphClass()) {
                Episode::class => route('api.episodes.staff', $this->resource->model, false),
                Game::class => route('api.games.staff', $this->resource->model, false),
                LiveAction::class => route('api.live-action.staff', $this->resource->model, false),
                Manga::class => route('api.manga.staff', $this->resource->model, false),
                default => route('api.anime.staff', $this->resource->model, false),
            },
            'attributes' => [
                'role' => [
                    'name' => $this->resource->staffRole->name,
                    'description' => $this->resource->staffRole->description,
                ],
            ]
        ];

        $relationships = [];
        $relationships = array_merge($relationships, $this->getPersonRelationship());

        $resource = array_merge($resource, ['relationships' => $relationships]);

        return $resource;
    }

    /**
     * Returns the person relationship for the resource.
     *
     * @return array
     */
    protected function getPersonRelationship(): array
    {
        return [
            'person' => [
                'href' => route('api.people.details', $this->resource->person, false),
                'data' => PersonResourceBasic::collection([$this->resource->person]),
            ]
        ];
    }
}
