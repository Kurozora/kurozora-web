<?php

namespace App\Http\Resources;

use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ToolResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Tool|int $resource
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
            'id' => (string) ($this->resource?->id ?? $this->resource),
            'type' => 'tools',
            'href' => route('api.tools.details', $this->resource, false),
        ];
    }
}
