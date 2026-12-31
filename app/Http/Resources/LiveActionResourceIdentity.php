<?php

namespace App\Http\Resources;

use App\Models\LiveAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveActionResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var LiveAction|string $resource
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
            'type' => 'live-action',
            'href' => route('api.live-action.view', $this->resource, false),
        ];
    }
}
