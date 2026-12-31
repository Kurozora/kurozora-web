<?php

namespace App\Http\Resources;

use App\Models\LiveAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveActionResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var LiveAction $resource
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
        $resource = LiveActionResourceBasic::make($this->resource)->toArray($request);

        if ($this->resource->relationLoaded('mediaProviders')) {
            $resource['attributes']['watchLinks'] = WatchLinkResource::collection($this->resource->watch_links);
        }

        return $resource;
    }
}
