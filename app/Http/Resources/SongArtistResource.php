<?php

namespace App\Http\Resources;

use App\Models\MediaArtist;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SongArtistResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaArtist $resource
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
        return [
            'id' => (string) $this->resource->id,
            'type' => 'song-artists',
            'attributes' => [
                'position' => (int) $this->resource->position,
                'language' => $this->resource->language?->name,
            ],
            'relationships' => [
                'people' => [
                    'data' => PersonResourceBasic::collection(array_filter([$this->resource->person])),
                ],
                'characters' => [
                    'data' => CharacterResourceBasic::collection(array_filter([$this->resource->character])),
                ],
            ],
        ];
    }
}
