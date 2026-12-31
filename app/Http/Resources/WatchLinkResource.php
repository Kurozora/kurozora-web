<?php

namespace App\Http\Resources;

use App\Models\MediaProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchLinkResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaProvider $resource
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
            'url' => $this->resource->url,
            'countries' => $this->resource->countries,
            'provider' => ProviderResource::make($this->resource->provider),
        ];
    }
}
