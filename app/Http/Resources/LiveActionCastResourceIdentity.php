<?php

namespace App\Http\Resources;

use App\Models\MediaCast;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveActionCastResourceIdentity extends JsonResource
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
            'type' => 'live-action-cast',
            'href' => route('api.live-action-cast.details', $this->resource, false),
        ];
    }
}
