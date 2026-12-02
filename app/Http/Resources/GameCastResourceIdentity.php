<?php

namespace App\Http\Resources;

use App\Models\MediaCast;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameCastResourceIdentity extends JsonResource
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
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->resource->id,
            'type' => 'game-cast',
            'href' => route('api.game-cast.details', $this->resource, false),
        ];
    }
}
