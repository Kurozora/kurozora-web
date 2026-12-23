<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Platform;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlatformResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Platform $resource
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
        $resource = PlatformResourceIdentity::make($this->resource)->toArray($request);

        return array_merge($resource, [
            'attributes' => [
                'slug' => $this->resource->slug,
                'profile' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Profile)
                        ->sortBy('order_column')
                        ->first()
                ),
                'banner' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Banner)
                        ->sortBy('order_column')
                        ->first()
                ),
                'name' => $this->resource->name,
                'originalName' => $this->resource->original_name,
                'alternativeNames' => $this->resource->alternative_names,
                'tagline' => $this->resource->tagline,
                'about' => $this->resource->about,
                'type' => $this->resource->type === null ? null : [
                    'value' => $this->resource->type->value,
                    'name' => $this->resource->type->description,
                ],
                'generation' => $this->resource->generation,
                'startedAt' => $this->resource->started_at?->timestamp,
                'endedAt' => $this->resource->ended_at?->timestamp,
            ],
        ]);
    }
}
