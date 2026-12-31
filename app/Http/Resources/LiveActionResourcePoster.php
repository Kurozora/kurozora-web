<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\LiveAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveActionResourcePoster extends JsonResource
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
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        return array_merge(LiveActionResourceIdentity::make($this->resource)->toArray($request), [
            'attributes' => [
                'title'  => $this->resource->title,
                'poster' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
            ],
        ]);
    }
}
