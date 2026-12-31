<?php

namespace App\Http\Resources;

use App\Models\MediaCast;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveActionCastResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaCast $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = LiveActionCastResourceIdentity::make($this->resource)->toArray($request);

        return array_merge($resource, [
            'attributes'    => [
                'role'      => ['name' => $this->resource->castRole->name, 'description' => $this->resource->castRole->description],
                'language'  => $this->resource->language?->name,
            ],
            'relationships' => [
                'people' => [
                    'data' => PersonResource::collection(array_filter([$this->resource->person])),
                ],
                'characters' => [
                    'data' => CharacterResourceBasic::collection(array_filter([$this->resource->character])),
                ],
            ],
        ]);
    }
}
