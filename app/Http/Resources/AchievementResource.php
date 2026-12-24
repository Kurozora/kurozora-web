<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Achievement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchievementResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Achievement $resource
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
            'type' => 'achievements',
            'attributes' => [
                'name' => $this->resource->name,
                'description' => $this->resource->description,
                'symbol' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Symbol)
                        ->sortBy('order_column')
                        ->first()
                ),
                'achievedAt' => $this->resource->achieved_at?->timestamp,
                'progress' => ($this->resource->metric !== null && $this->resource->threshold !== null && $this->resource->achieved_at === null)
                    ? [
                        'current' => min($this->resource->current_metric_value ?? 0, $this->resource->threshold),
                        'target' => $this->resource->threshold,
                    ]
                    : null,
            ]
        ];
    }
}
