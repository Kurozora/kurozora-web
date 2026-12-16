<?php

namespace App\Http\Resources;

use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ToolResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Tool $resource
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
        $resource = ToolResourceIdentity::make($this->resource)->toArray($request);

        return array_merge($resource, [
            'attributes' => [
                'slug' => $this->resource->slug,
                'name' => $this->resource->name,
            ],
        ]);
    }
}
