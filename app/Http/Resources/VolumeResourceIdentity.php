<?php

namespace App\Http\Resources;

use App\Models\Volume;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VolumeResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Volume $resource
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
            'id' => (string) ($this->resource instanceof Volume ? $this->resource->public_id : $this->resource),
            'type' => 'volumes',
            'href' => route('api.volumes.details', $this->resource, false),
        ];
    }
}
